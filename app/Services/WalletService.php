<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class WalletService
{
    /**
     * Create the user's wallet if it does not already exist.
     *
     * A wallet can be created before email verification.
     * Its wallet number is assigned only after email verification.
     *
     * Once assigned, the wallet number is never replaced.
     */
    public function createWallet(User $user): Wallet
    {
        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            [
                'wallet_number' => null,
                'balance' => '0.00',
                'status' => 'active',
            ]
        );

        if (!$user->email_verified_at || $wallet->wallet_number) {
            return $wallet->fresh();
        }

        $walletNumber = $this->normalizeWalletNumber($user->phone);

        if ($walletNumber === null) {
            return $wallet->fresh();
        }

        try {
            $wallet->newQuery()
                ->whereKey($wallet->id)
                ->whereNull('wallet_number')
                ->update(['wallet_number' => $walletNumber]);
        } catch (\Illuminate\Database\QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? null;
            $errorCode = (int) ($exception->errorInfo[1] ?? 0);

            if ($sqlState !== '23000' || $errorCode !== 1062) {
                throw $exception;
            }

            \Illuminate\Support\Facades\Log::warning(
                'Wallet number assignment skipped because the normalized number is already assigned.',
                ['user_id' => $user->id]
            );
        }

        return $wallet->fresh();
    }

    /**
     * Convert a supported Nigerian phone format
     * to a 10-digit wallet number.
     *
     * 08012345678    => 8012345678
     * 8012345678     => 8012345678
     * +2348012345678 => 8012345678
     */
    private function normalizeWalletNumber(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $phone = preg_replace('/\D+/', '', trim($phone));

        if (str_starts_with($phone, '234') && strlen($phone) === 13) {
            $phone = substr($phone, 3);
        } elseif (strlen($phone) === 11 && str_starts_with($phone, '0')) {
            $phone = substr($phone, 1);
        }

        return preg_match('/^[789][0-9]{9}$/', $phone)
            ? $phone
            : null;
    }

    /**
     * Credit money to a wallet.
     *
     * External references provide idempotency.
     * Repeated successful requests with the same reference
     * return the existing transaction without crediting again.
     */
    public function credit(
        User $user,
        float $amount,
        string $category,
        ?string $description = null,
        ?string $externalReference = null
    ): WalletTransaction {
        $amount = $this->normalizeAmount($amount);

        if ($amount <= 0) {
            throw new RuntimeException(
                'Credit amount must be greater than zero.'
            );
        }

        $externalReference = $this->normalizeExternalReference(
            $externalReference
        );

        return DB::transaction(function () use (
            $user,
            $amount,
            $category,
            $description,
            $externalReference
        ) {
            /*
             * Lock the wallet before checking the reference.
             * This serializes credit operations for the same wallet.
             */
            $wallet = Wallet::where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                $wallet = $this->createWallet($user);

                $wallet = Wallet::where('id', $wallet->id)
                    ->lockForUpdate()
                    ->first();
            }

            if (!$wallet) {
                throw new RuntimeException(
                    'Unable to create or locate the wallet.'
                );
            }

            if (!$wallet->isActive()) {
                throw new RuntimeException(
                    'This wallet is not active.'
                );
            }

            /*
             * Recheck idempotency after locking the wallet.
             */
            if ($externalReference !== null) {
                $existingTransaction = WalletTransaction::where(
                    'external_reference',
                    $externalReference
                )->lockForUpdate()->first();

                if ($existingTransaction) {
                    if (
                        (int) $existingTransaction->user_id !==
                        (int) $user->id
                    ) {
                        throw new RuntimeException(
                            'This payment reference is already associated with another account.'
                        );
                    }

                    if ($existingTransaction->type !== 'credit') {
                        throw new RuntimeException(
                            'This payment reference is already associated with a non-credit transaction.'
                        );
                    }

                    if ($existingTransaction->status !== 'successful') {
                        throw new RuntimeException(
                            'This payment reference is associated with an unsuccessful wallet transaction.'
                        );
                    }

                    if (
                        $this->moneyToMinorUnits(
                            (float) $existingTransaction->amount
                        ) !== $this->moneyToMinorUnits($amount)
                    ) {
                        throw new RuntimeException(
                            'This payment reference was previously used with a different amount.'
                        );
                    }

                    return $existingTransaction;
                }
            }

            $balanceBefore = $this->normalizeAmount(
                (float) $wallet->balance
            );

            $balanceAfter = $this->normalizeAmount(
                $balanceBefore + $amount
            );

            $wallet->update([
                'balance' => number_format(
                    $balanceAfter,
                    2,
                    '.',
                    ''
                ),
            ]);

            /*
             * If transaction creation fails, the database
             * transaction rolls back the wallet balance update.
             */
            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'reference' => $this->generateReference('CRD'),
                'type' => 'credit',
                'category' => $category,
                'amount' => number_format($amount, 2, '.', ''),
                'balance_before' => number_format(
                    $balanceBefore,
                    2,
                    '.',
                    ''
                ),
                'balance_after' => number_format(
                    $balanceAfter,
                    2,
                    '.',
                    ''
                ),
                'status' => 'successful',
                'description' => $description,
                'external_reference' => $externalReference,
            ]);
        }, 5);
    }

    /**
     * Debit money from a wallet.
     *
     * Rechecks the external reference after locking the wallet
     * to prevent duplicate deductions from concurrent requests.
     */
    public function debit(
        User $user,
        float $amount,
        string $category,
        ?string $description = null,
        ?string $externalReference = null
    ): WalletTransaction {
        $amount = $this->normalizeAmount($amount);

        if ($amount <= 0) {
            throw new RuntimeException(
                'Debit amount must be greater than zero.'
            );
        }

        $externalReference = $this->normalizeExternalReference(
            $externalReference
        );

        return DB::transaction(function () use (
            $user,
            $amount,
            $category,
            $description,
            $externalReference
        ) {
            /*
             * Lock the wallet before checking the reference.
             */
            $wallet = Wallet::where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                throw new RuntimeException(
                    'Wallet not found.'
                );
            }

            if (!$wallet->isActive()) {
                throw new RuntimeException(
                    'This wallet is not active.'
                );
            }

            /*
             * Recheck idempotency after acquiring the wallet lock.
             */
            if ($externalReference !== null) {
                $existingTransaction = WalletTransaction::where(
                    'external_reference',
                    $externalReference
                )->lockForUpdate()->first();

                if ($existingTransaction) {
                    if (
                        (int) $existingTransaction->user_id !==
                        (int) $user->id
                    ) {
                        throw new RuntimeException(
                            'This transaction reference is already associated with another account.'
                        );
                    }

                    if ($existingTransaction->type !== 'debit') {
                        throw new RuntimeException(
                            'This transaction reference is already associated with a non-debit transaction.'
                        );
                    }

                    if ($existingTransaction->status !== 'successful') {
                        throw new RuntimeException(
                            'This transaction reference is associated with an unsuccessful wallet transaction.'
                        );
                    }

                    if (
                        $this->moneyToMinorUnits(
                            (float) $existingTransaction->amount
                        ) !== $this->moneyToMinorUnits($amount)
                    ) {
                        throw new RuntimeException(
                            'This transaction reference was previously used with a different amount.'
                        );
                    }

                    return $existingTransaction;
                }
            }

            $balanceBefore = $this->normalizeAmount(
                (float) $wallet->balance
            );

            if (
                $this->moneyToMinorUnits($balanceBefore) <
                $this->moneyToMinorUnits($amount)
            ) {
                throw new RuntimeException(
                    'Insufficient wallet balance.'
                );
            }

            $balanceAfter = $this->normalizeAmount(
                $balanceBefore - $amount
            );

            $wallet->update([
                'balance' => number_format(
                    $balanceAfter,
                    2,
                    '.',
                    ''
                ),
            ]);

            /*
             * If transaction creation fails, the database
             * transaction rolls back the wallet balance update.
             */
            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'reference' => $this->generateReference('DBT'),
                'type' => 'debit',
                'category' => $category,
                'amount' => number_format(
                    $amount,
                    2,
                    '.',
                    ''
                ),
                'balance_before' => number_format(
                    $balanceBefore,
                    2,
                    '.',
                    ''
                ),
                'balance_after' => number_format(
                    $balanceAfter,
                    2,
                    '.',
                    ''
                ),
                'status' => 'successful',
                'description' => $description,
                'external_reference' => $externalReference,
            ]);
        }, 5);
    }

    /**
     * Check whether the wallet has enough money.
     */
    public function hasSufficientBalance(
        User $user,
        float $amount
    ): bool {
        $amount = $this->normalizeAmount($amount);

        $wallet = Wallet::where('user_id', $user->id)->first();

        if (!$wallet || !$wallet->isActive()) {
            return false;
        }

        return $this->moneyToMinorUnits(
            (float) $wallet->balance
        ) >= $this->moneyToMinorUnits($amount);
    }

    /**
     * Normalize money to exactly two decimal places.
     */
    private function normalizeAmount(float $amount): float
    {
        if (!is_finite($amount)) {
            throw new RuntimeException(
                'Invalid wallet amount.'
            );
        }

        if ($amount < 0) {
            throw new RuntimeException(
                'Wallet amount cannot be negative.'
            );
        }

        $rounded = round($amount, 2);

        if (abs($amount - $rounded) > 0.0000001) {
            throw new RuntimeException(
                'Wallet amount cannot contain more than two decimal places.'
            );
        }

        return $rounded;
    }

    /**
     * Convert a monetary amount to minor units for safe comparison.
     *
     * NGN 100.50 becomes 10050 kobo.
     */
    private function moneyToMinorUnits(float $amount): int
    {
        return (int) round(
            $this->normalizeAmount($amount) * 100
        );
    }

    /**
     * Normalize an external reference.
     */
    private function normalizeExternalReference(
        ?string $externalReference
    ): ?string {
        if ($externalReference === null) {
            return null;
        }

        $externalReference = trim($externalReference);

        if ($externalReference === '') {
            return null;
        }

        if (strlen($externalReference) > 255) {
            throw new RuntimeException(
                'Transaction reference is too long.'
            );
        }

        return $externalReference;
    }

    /**
     * Generate a unique internal wallet transaction reference.
     */
    private function generateReference(string $prefix): string
    {
        do {
            $reference = $prefix . '-' . strtoupper(
                Str::random(20)
            );
        } while (
            WalletTransaction::where(
                'reference',
                $reference
            )->exists()
        );

        return $reference;
    }
}
