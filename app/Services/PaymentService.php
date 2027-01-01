<?php

namespace App\Services;

use App\Models\PaymentLog;
use App\Models\User;
use App\Models\WalletFunding;
use App\Models\WalletTransaction;
use App\Notifications\TransactionNotification;
use App\Models\VirtualAccount;
use App\Services\Treasury\FinancialEventProcessor;
use App\Services\Treasury\JournalPostingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PaymentService
{
    public function __construct(
        private readonly WalletService $walletService,
        private readonly FinancialEventProcessor $financialEventProcessor,
        private readonly JournalPostingService $journalPostingService
    ) {
    }

    /**
     * Initialize a Paystack wallet funding transaction.
     *
     * IMPORTANT:
     * If Paystack initialization fails ambiguously because of a network,
     * timeout, or transport problem, the funding remains PENDING.
     *
     * We must not mark it failed automatically because Paystack may have
     * accepted the transaction even though our application did not receive
     * the response.
     */
    public function initializeWalletFunding(
        User $user,
        float $amount
    ): WalletFunding {
        $amount = $this->normalizeAmount($amount);

        if ($amount < 100) {
            throw new RuntimeException(
                'Minimum wallet funding amount is ₦100.'
            );
        }

        if ($amount > 1_000_000) {
            throw new RuntimeException(
                'Maximum wallet funding amount is ₦1,000,000.'
            );
        }

        $secretKey = config('services.paystack.secret_key');

        if (!$secretKey) {
            throw new RuntimeException(
                'Payment service is not configured.'
            );
        }

        $wallet = $this->walletService->createWallet($user);

        if (!$wallet->isActive()) {
            throw new RuntimeException(
                'This wallet is not active.'
            );
        }

        $callbackRoute = match ($user->role) {
            'agent' => 'agent.wallet.fund.callback',
            default => 'wallet.fund.callback',
        };

        $reference = $this->generateReference();

        $funding = WalletFunding::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'reference' => $reference,
            'authorization_url' => null,
            'provider' => 'paystack',
            'provider_reference' => null,
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => 'NGN',
            'status' => 'pending',
            'metadata' => [
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'role' => $user->role,
            ],
        ]);

        $this->createPaymentLog(
            reference: $reference,
            event: 'transaction.initialize',
            status: 'processing',
            payload: [
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => 'NGN',
            ]
        );

        $callbackUrl = route($callbackRoute);

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->timeout(30)
                ->connectTimeout(10)
                ->post(
                    rtrim(
                        config(
                            'services.paystack.payment_url',
                            'https://api.paystack.co'
                        ),
                        '/'
                    ) . '/transaction/initialize',
                    [
                        'email' => $user->email,
                        'amount' => $this->amountToKobo($amount),
                        'currency' => 'NGN',
                        'reference' => $reference,
                        'callback_url' => $callbackUrl,
                        'metadata' => [
                            'wallet_funding_id' => $funding->id,
                            'user_id' => $user->id,
                            'wallet_id' => $wallet->id,
                            'role' => $user->role,
                        ],
                    ]
                );

            /*
             * A normal HTTP response means we received an actual response
             * from Paystack, so it is safe to inspect its success state.
             */
            if (!$response->successful()) {
                $httpStatus = $response->status();
                $responseBody = $response->json();

                $providerMessage = is_array($responseBody)
                    ? substr((string) ($responseBody['message'] ?? ''), 0, 200)
                    : '';

                $diagnosticPayload = [
                    'http_status' => $httpStatus,
                    'provider_message' => $providerMessage,
                ];

                if (
                    $httpStatus >= 500
                    || in_array($httpStatus, [408, 429], true)
                ) {
                    Log::warning(
                        'Paystack initialization returned an ambiguous HTTP response.',
                        array_merge(
                            ['reference' => $reference],
                            $diagnosticPayload
                        )
                    );

                    $this->updatePaymentLog($reference, [
                        'status' => 'pending',
                        'error_message' =>
                            'Paystack initialization could not be confirmed.',
                        'payload' => $diagnosticPayload,
                    ]);

                    throw new RuntimeException(
                        'Payment initialization could not be confirmed. '
                        . 'Please retry verification later.'
                    );
                }

                $this->failPaymentLog(
                    $reference,
                    'Paystack rejected the initialization request.',
                    $diagnosticPayload
                );

                $this->markFundingFailed($funding);

                throw new RuntimeException(
                    'Payment initialization was rejected by the payment provider.'
                );
            }

            $responseData = $response->json();

            // An explicit Paystack API rejection is a confirmed rejection.
            if (
                is_array($responseData)
                && ($responseData['status'] ?? null) === false
            ) {
                $providerMessage = substr(
                    (string) ($responseData['message'] ?? ''),
                    0,
                    200
                );

                $this->failPaymentLog(
                    $reference,
                    'Paystack rejected the initialization request.',
                    [
                        'provider_message' => $providerMessage,
                    ]
                );

                $this->markFundingFailed($funding);

                throw new RuntimeException(
                    'Payment initialization was rejected by the payment provider.'
                );
            }


            if (
                !is_array($responseData)
                || ($responseData['status'] ?? false) !== true
                || !isset($responseData['data'])
                || !is_array($responseData['data'])
            ) {
                $this->updatePaymentLog($reference, [
                    'status' => 'pending',
                    'error_message' =>
                        'Paystack initialization response could not be confirmed.',
                    'payload' => [
                        'http_status' => $response->status(),
                        'response_incomplete' => true,
                    ],
                ]);

                Log::warning('Paystack initialization response was incomplete.', [
                    'reference' => $reference,
                    'http_status' => $response->status(),
                ]);

                throw new RuntimeException(
                    'Payment initialization returned an incomplete response.'
                );
            }

            $authorizationUrl =
                $responseData['data']['authorization_url'] ?? null;

            $providerReference =
                $responseData['data']['reference'] ?? null;

            $accessCode =
                $responseData['data']['access_code'] ?? null;

            if (
                !is_string($providerReference)
                || trim($providerReference) !== $reference
            ) {
                $this->updatePaymentLog($reference, [
                    'status' => 'pending',
                    'error_message' =>
                        'Paystack returned a reference that could not be matched.',
                    'payload' => ['reference_mismatch' => true],
                ]);

                Log::warning('Paystack initialization reference mismatch.', [
                    'local_reference' => $reference,
                    'provider_reference' => is_string($providerReference)
                        ? substr($providerReference, 0, 100)
                        : null,
                ]);

                throw new RuntimeException(
                    'Payment initialization returned an unmatched reference.'
                );
            }

            if (
                !is_string($authorizationUrl)
                || trim($authorizationUrl) === ''
            ) {
                $funding->update([
                    'provider_reference' => $providerReference,
                    'status' => 'pending',
                    'metadata' => array_merge(
                        $funding->metadata ?? [],
                        ['paystack_access_code' => $accessCode]
                    ),
                ]);

                $this->updatePaymentLog($reference, [
                    'status' => 'pending',
                    'error_message' =>
                        'Paystack did not return an authorization URL.',
                    'payload' => ['authorization_url_missing' => true],
                ]);

                throw new RuntimeException(
                    'Payment initialization returned without an authorization URL.'
                );
            }

            $funding->update([
    'authorization_url' => $authorizationUrl,
    'provider_reference' => $providerReference,
    'status' => 'pending',
    'metadata' => array_merge(
        $funding->metadata ?? [],
        [
            'paystack_access_code' => $accessCode,
        ]
    ),
]);

            // Initialization is not payment completion.
            // Keep the log pending until Paystack verification succeeds.
            $this->updatePaymentLog($reference, [
                'status' => 'pending',
            ]);

            return $funding->fresh();
        } catch (\Throwable $exception) {
            /*
             * IMPORTANT:
             *
             * Do NOT mark the funding as failed here.
             *
             * A network timeout can happen after Paystack has accepted the
             * payment. The local application may simply have failed to
             * receive the response.
             *
             * The funding remains pending and can be verified later using
             * the same unique reference.
             */
            if (
                $exception instanceof RuntimeException
                && str_contains(
                    $exception->getMessage(),
                    'Payment initialization was rejected'
                )
            ) {
                throw $exception;
            }

            if (
                $exception instanceof RuntimeException
                && str_contains(
                    $exception->getMessage(),
                    'Payment initialization returned'
                )
            ) {
                throw $exception;
            }

            Log::warning(
                'Ambiguous Paystack initialization failure. '
                . 'Wallet funding remains pending for later verification.',
                [
                    'funding_id' => $funding->id,
                    'user_id' => $user->id,
                    'reference' => $reference,
                    'amount' => $amount,
                    'error' => $exception->getMessage(),
                    'exception' => get_class($exception),
                ]
            );

            $this->updatePaymentLog(
                $reference,
                [
                    'status' => 'pending',
                    'error_message' =>
                        'Paystack initialization response could not be confirmed.',
                ]
            );

            /*
             * Do not expose the original exception message to the customer.
             */
            throw new RuntimeException(
                'We could not confirm the payment connection right now. '
                . 'Please try again or contact support if you were charged.'
            );
        }
    }

    /**
     * Verify a transaction directly with Paystack.
     */
    public function verifyTransaction(string $reference): array
    {
        $reference = trim($reference);

        if ($reference === '') {
            throw new RuntimeException(
                'Payment reference is required.'
            );
        }

        $secretKey = config('services.paystack.secret_key');

        if (!$secretKey) {
            throw new RuntimeException(
                'Payment service is not configured.'
            );
        }

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->timeout(30)
                ->connectTimeout(10)
                ->get(
                    rtrim(
                        config(
                            'services.paystack.payment_url',
                            'https://api.paystack.co'
                        ),
                        '/'
                    ) . '/transaction/verify/' . urlencode($reference)
                );
        } catch (\Throwable $exception) {
            Log::warning('Paystack verification request failed.', [
                'reference' => $reference,
                'exception' => get_class($exception),
                'error' => $exception->getMessage(),
            ]);

            throw new RuntimeException(
                'Unable to reach Paystack to verify payment. Please retry later.',
                0,
                $exception
            );
        }

        if (!$response->successful()) {
            $responseBody = $response->json();
            $providerMessage = is_array($responseBody)
                ? (string) ($responseBody['message'] ?? '')
                : '';

            Log::warning('Paystack verification returned an HTTP error.', [
                'reference' => $reference,
                'http_status' => $response->status(),
                'provider_message' => substr($providerMessage, 0, 200),
            ]);

            throw new RuntimeException(
                'Paystack verification returned HTTP '
                . $response->status() . '.'
            );
        }

        $data = $response->json();

        if (
            !is_array($data)
            || ($data['status'] ?? false) !== true
            || !isset($data['data'])
            || !is_array($data['data'])
        ) {
            throw new RuntimeException(
                'Payment verification returned an invalid response.'
            );
        }

        return $data['data'];
    }

    /**
     * Verify a wallet funding and credit the wallet exactly once.
     */
    public function verifyAndFulfillWalletFunding(
        string $reference
    ): WalletFunding {
        $reference = trim($reference);

        if ($reference === '') {
            throw new RuntimeException(
                'Payment reference is required.'
            );
        }

        $funding = WalletFunding::where(
            'reference',
            $reference
        )->first();

        if (!$funding) {
            throw new RuntimeException(
                'Wallet funding record was not found.'
            );
        }

        /*
         * Idempotent early exit.
         */
        if ($funding->isSuccessful()) {
            return $funding;
        }

        $paymentData = $this->verifyTransaction($reference);

        $providerReference = trim(
            (string) ($paymentData['reference'] ?? '')
        );

        if ($providerReference !== $reference) {
            throw new RuntimeException(
                'Payment reference verification failed.'
            );
        }

        $status = strtolower(
            trim((string) ($paymentData['status'] ?? ''))
        );

       
       
       /*
 * Payment has not completed yet.
 * An abandoned checkout is not treated as a final failure.
 */
if ($status === 'abandoned') {
            DB::transaction(function () use (
                $funding,
                $reference,
                $paymentData
            ): void {
                $lockedFunding = WalletFunding::where(
                    'id',
                    $funding->id
                )->lockForUpdate()->firstOrFail();

                if ($lockedFunding->isSuccessful()) {
                    return;
                }

                $lockedFunding->update([
                    'status' => 'abandoned',
                    'provider_reference' => $reference,
                    'metadata' => array_merge(
                        $lockedFunding->metadata ?? [],
                        ['verification' => $paymentData]
                    ),
                ]);

                $this->updatePaymentLog($reference, [
                    'status' => 'failed',
                    'event' => 'wallet.funding.abandoned',
                    'payload' => $paymentData,
                ]);
            });

            return $funding->fresh();
        }

        if (!in_array($status, ['success', 'failed'], true)) {
    DB::transaction(function () use (
        $funding,
        $reference,
        $paymentData
    ): void {
        $lockedFunding = WalletFunding::where(
            'id',
            $funding->id
        )->lockForUpdate()->firstOrFail();

        if ($lockedFunding->isSuccessful()) {
            return;
        }

        $lockedFunding->update([
            'status' => 'pending',
            'provider_reference' => $reference,
            'metadata' => array_merge(
                $lockedFunding->metadata ?? [],
                [
                    'verification' => $paymentData,
                ]
            ),
        ]);

        $this->updatePaymentLog(
            $reference,
            [
                'status' => 'pending',
                'payload' => $paymentData,
            ]
        );
    });

    return $funding->fresh();
}

/*
 * Only a confirmed failed payment is marked as failed.
 */
if ($status === 'failed') {
    DB::transaction(function () use (
        $funding,
        $reference,
        $paymentData
    ): void {
        $lockedFunding = WalletFunding::where(
            'id',
            $funding->id
        )->lockForUpdate()->firstOrFail();

        if ($lockedFunding->isSuccessful()) {
            return;
        }

        $lockedFunding->update([
            'status' => 'failed',
            'provider_reference' => $reference,
            'metadata' => array_merge(
                $lockedFunding->metadata ?? [],
                [
                    'verification' => $paymentData,
                ]
            ),
        ]);

        $this->failPaymentLog(
            $reference,
            'Paystack payment was not successful.',
            [
                'payment_status' => $paymentData['status'] ?? null,
            ]
        );
    });

    return $funding->fresh();
}
       
        $currency = strtoupper(
            trim((string) ($paymentData['currency'] ?? ''))
        );

        if ($currency !== 'NGN') {
            throw new RuntimeException(
                'Payment currency verification failed.'
            );
        }

        /*
         * Validate exact amount in kobo.
         */
        $providerAmount = (int) ($paymentData['amount'] ?? 0);
        $expectedAmount = $this->amountToKobo(
            (float) $funding->amount
        );

        if ($providerAmount !== $expectedAmount) {
            throw new RuntimeException(
                'Payment amount verification failed.'
            );
        }

        /*
         * Validate the customer email.
         */
        $providerEmail = strtolower(
            trim((string) ($paymentData['customer']['email'] ?? ''))
        );

        $fundingEmail = strtolower(
            trim((string) $funding->user->email)
        );

        if (
            $providerEmail === ''
            || $fundingEmail === ''
            || $providerEmail !== $fundingEmail
        ) {
            throw new RuntimeException(
                'Payment customer verification failed.'
            );
        }

        /*
         * Paystack transaction ID is required for idempotency.
         */
        $transactionId = $paymentData['id'] ?? null;

        if (!$transactionId) {
            throw new RuntimeException(
                'Payment transaction identifier was not provided.'
            );
        }

        $transactionExternalReference = (string) $transactionId;

        $paidAtRaw = trim((string) ($paymentData['paid_at'] ?? ''));

        if ($paidAtRaw === '') {
            throw new RuntimeException(
                'Verified Paystack payment timestamp is missing.'
            );
        }

        try {
            $providerPaidAt = \Illuminate\Support\Carbon::parse($paidAtRaw)
                ->setTimezone(config('app.timezone', 'UTC'));
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Verified Paystack payment timestamp is invalid.',
                0,
                $exception
            );
        }


        /*
         * Lock the local funding first, then the wallet.
         *
         * This prevents concurrent webhook/callback requests from crediting
         * the same funding twice.
         */
        $shouldNotify = false;

        try {
            $completedFunding = DB::transaction(function () use (
                &$shouldNotify,
                $funding,
                $reference,
                $paymentData,
                $transactionExternalReference,
                $providerPaidAt
            ): WalletFunding {
            $lockedFunding = WalletFunding::where(
                'id',
                $funding->id
            )->lockForUpdate()->firstOrFail();

            /*
             * Another request may have completed the funding while this
             * request was verifying Paystack.
             */
            if ($lockedFunding->isSuccessful()) {
                return $lockedFunding;
            }

            $wallet = $lockedFunding->wallet()
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                throw new RuntimeException(
                    'Wallet associated with this payment was not found.'
                );
            }


            if (
    (int) $wallet->user_id !==
    (int) $lockedFunding->user_id
) {
    throw new RuntimeException(
        'The funding wallet does not belong to the funding account.'
    );
}

            /*
             * Final idempotency check using the Paystack transaction ID.
             */
            $existingTransaction = WalletTransaction::where(
                'external_reference',
                $transactionExternalReference
            )
                ->lockForUpdate()
                ->first();

            if ($existingTransaction) {
                if (
                    (int) $existingTransaction->wallet_id
                    !== (int) $wallet->id
                ) {
                    throw new RuntimeException(
                        'Payment transaction is associated with another wallet.'
                    );
                }

                if (
                    (int) $existingTransaction->user_id
                    !== (int) $lockedFunding->user_id
                ) {
                    throw new RuntimeException(
                        'Payment transaction is associated with another account.'
                    );
                }

                if ($existingTransaction->type !== 'credit') {
                    throw new RuntimeException(
                        'Payment transaction is not a wallet credit.'
                    );
                }


if ($existingTransaction->status !== 'successful') {
    throw new RuntimeException(
        'Existing wallet transaction is not successful.'
    );
}


                $existingAmount = $this->amountToKobo(
                    (float) $existingTransaction->amount
                );

                $fundingAmount = $this->amountToKobo(
                    (float) $lockedFunding->amount
                );

                if ($existingAmount !== $fundingAmount) {
                    throw new RuntimeException(
                        'Payment transaction amount does not match the funding amount.'
                    );
                }

                /*
                 * The transaction already credited the wallet.
                 * Mark the local funding successful without crediting again.
                 */
                $this->postWalletFundingJournal($lockedFunding, $existingTransaction, $transactionExternalReference, $providerPaidAt);

                $lockedFunding->update([
                    'provider_reference' => $reference,
                    'status' => 'successful',
                    'paid_at' => $providerPaidAt,
                    'metadata' => array_merge(
                        $lockedFunding->metadata ?? [],
                        [
                            'verification' => $paymentData,
                            'wallet_transaction_id' =>
                                $existingTransaction->id,
                        ]
                    ),
                ]);

                $shouldNotify = true;

                $this->completePaymentLog(
                    $reference,
                    [
                        'provider_reference' => $reference,
                        'provider_transaction_id' =>
                            $transactionExternalReference,
                        'wallet_transaction_id' =>
                            $existingTransaction->id,
                    ]
                );

                return $lockedFunding;
            }

            /*
             * Credit the wallet exactly once.
             *
             * WalletService also has a unique external_reference safeguard,
             * giving us a second layer of protection.
             */
            $walletTransaction = $this->walletService->credit(
                $lockedFunding->user,
                (float) $lockedFunding->amount,
                'wallet_funding',
                'Wallet funded through Paystack.',
                $transactionExternalReference
            );

            $this->postWalletFundingJournal($lockedFunding, $walletTransaction, $transactionExternalReference, $providerPaidAt);

            $lockedFunding->update([
                'provider_reference' => $reference,
                'status' => 'successful',
                'paid_at' => $providerPaidAt,
                'metadata' => array_merge(
                    $lockedFunding->metadata ?? [],
                    [
                        'verification' => $paymentData,
                        'wallet_transaction_id' =>
                            $walletTransaction->id,
                    ]
                ),
            ]);

            $shouldNotify = true;

            $this->completePaymentLog(
                $reference,
                [
                    'provider_reference' => $reference,
                    'provider_transaction_id' =>
                        $transactionExternalReference,
                    'wallet_transaction_id' =>
                        $walletTransaction->id,
                ]
            );

                return $lockedFunding;
            });

            if ($shouldNotify && $completedFunding->user) {
                try {
                    $completedFunding->user->notify(new TransactionNotification(
                        'Wallet funded successfully',
                        'Your BHK wallet has been credited with ₦' .
                            number_format((float) $completedFunding->amount, 2) . '.',
                        'success'
                    ));
                } catch (Throwable $notificationException) {
                    Log::warning(
                        'Paystack wallet funding notification could not be delivered.',
                        [
                            'funding_id' => $completedFunding->id,
                            'user_id' => $completedFunding->user_id,
                            'exception' => $notificationException->getMessage(),
                        ]
                    );
                }
            }

            return $completedFunding;
        } catch (Throwable $exception) {
            $this->financialEventProcessor->recordFailure(
                'paystack.wallet_funding',
                $reference,
                WalletFunding::class,
                (int) $funding->id,
                $exception
            );

            throw $exception;
        }
    }


    /**
     * Verify and fulfil a Paystack Dedicated Virtual Account deposit.
     *
     * DVA ownership is established by the verified receiving bank account,
     * never by the sender's email address.
     */
    public function verifyAndFulfillDvaWalletFunding(
        string $reference
    ): WalletFunding {
        $reference = trim($reference);

        if ($reference === '') {
            throw new RuntimeException('Paystack transaction reference is required.');
        }

        $paymentData = $this->verifyTransaction($reference);

        if (
            trim((string) ($paymentData['reference'] ?? '')) !== $reference
            || strtolower(trim((string) ($paymentData['status'] ?? ''))) !== 'success'
        ) {
            throw new RuntimeException('The DVA payment is not verified as successful.');
        }

        if (strtoupper(trim((string) ($paymentData['currency'] ?? ''))) !== 'NGN') {
            throw new RuntimeException('Only NGN DVA deposits are supported.');
        }

        $authorization = is_array($paymentData['authorization'] ?? null)
            ? $paymentData['authorization']
            : [];

        if (($authorization['channel'] ?? null) !== 'dedicated_nuban') {
            throw new RuntimeException('The verified transaction is not a dedicated-account transfer.');
        }

        $receiverAccount = preg_replace(
            '/\D+/',
            '',
            (string) ($authorization['receiver_bank_account_number'] ?? '')
        );

        if (!$receiverAccount || strlen($receiverAccount) !== 10) {
            throw new RuntimeException('Paystack did not provide a valid receiving DVA account number.');
        }

        $transactionId = $paymentData['id'] ?? null;

        if (!is_numeric($transactionId) || (int) $transactionId <= 0) {
            throw new RuntimeException('The verified Paystack transaction ID is invalid.');
        }

        $transactionExternalReference = (string) (int) $transactionId;
        $amountKobo = $paymentData['amount'] ?? null;

        if (!is_int($amountKobo) && !is_string($amountKobo)) {
            throw new RuntimeException('The verified DVA deposit amount is invalid.');
        }

        $amountKoboString = (string) $amountKobo;

        if (!preg_match('/^[0-9]+$/D', $amountKoboString)) {
            throw new RuntimeException('The verified DVA deposit amount is invalid.');
        }

        $normalizedAmountKobo = ltrim($amountKoboString, '0');

        if ($normalizedAmountKobo === '') {
            throw new RuntimeException('The verified DVA deposit amount must be greater than zero.');
        }

        $maximumKobo = (string) PHP_INT_MAX;

        if (
            strlen($normalizedAmountKobo) > strlen($maximumKobo)
            || (
                strlen($normalizedAmountKobo) === strlen($maximumKobo)
                && strcmp($normalizedAmountKobo, $maximumKobo) > 0
            )
        ) {
            throw new RuntimeException('The verified DVA deposit amount is outside the supported range.');
        }

        $amountKoboInt = (int) $normalizedAmountKobo;
        $amount = number_format($amountKoboInt / 100, 2, '.', '');
        $paidAtRaw = trim((string) ($paymentData['paid_at'] ?? ''));

        if ($paidAtRaw === '') {
            throw new RuntimeException('The verified DVA payment timestamp is missing.');
        }

        try {
            $providerPaidAt = \Illuminate\Support\Carbon::parse($paidAtRaw)
                ->setTimezone(config('app.timezone', 'UTC'));
        } catch (Throwable $exception) {
            throw new RuntimeException('The verified DVA payment timestamp is invalid.', 0, $exception);
        }

        try {
            [$funding, $shouldNotify] = DB::transaction(function () use (
                $reference,
                $paymentData,
                $receiverAccount,
                $transactionExternalReference,
                $amount,
                $amountKoboInt,
                $providerPaidAt
            ): array {
                $virtualAccount = VirtualAccount::where('provider', 'paystack')
                    ->where('account_number', $receiverAccount)
                    ->lockForUpdate()
                    ->first();

                if (!$virtualAccount || !$virtualAccount->isActive()) {
                    throw new RuntimeException('The receiving DVA is not linked to an active BHK account.');
                }

                $user = User::whereKey($virtualAccount->user_id)
                    ->lockForUpdate()
                    ->first();

                if (!$user || !in_array($user->role, ['customer', 'agent'], true)) {
                    throw new RuntimeException('The receiving DVA does not belong to an eligible BHK wallet owner.');
                }

                $wallet = $user->wallet()->lockForUpdate()->first();

                if (!$wallet || !$wallet->isActive()) {
                    throw new RuntimeException('The receiving BHK wallet is missing or inactive.');
                }

                $funding = WalletFunding::where(
                    'provider_reference',
                    $reference
                )->lockForUpdate()->first();

                if ($funding) {
                    if (
                        (int) $funding->user_id !== (int) $user->id
                        || (int) $funding->wallet_id !== (int) $wallet->id
                        || ($funding->metadata['funding_source'] ?? null) !== 'dva'
                    ) {
                        throw new RuntimeException('This Paystack transaction reference is already associated with another funding record.');
                    }

                    if ($funding->isSuccessful()) {
                        return [$funding, false];
                    }
                } else {
                    $funding = WalletFunding::create([
                        'user_id' => $user->id,
                        'wallet_id' => $wallet->id,
                        'reference' => $this->generateReference(),
                        'authorization_url' => null,
                        'provider' => 'paystack',
                        'provider_reference' => $reference,
                        'amount' => $amount,
                        'currency' => 'NGN',
                        'status' => 'pending',
                        'metadata' => [
                            'funding_source' => 'dva',
                            'receiving_account_number' => $receiverAccount,
                            'paystack_transaction_id' => $transactionExternalReference,
                            'verification' => $paymentData,
                        ],
                    ]);
                }

                if (
                    $this->amountToKobo((float) $funding->amount) !== $amountKoboInt
                    || (int) $funding->user_id !== (int) $user->id
                ) {
                    throw new RuntimeException('The DVA funding record does not match the verified payment.');
                }

                $existingTransaction = WalletTransaction::where(
                    'external_reference',
                    $transactionExternalReference
                )->lockForUpdate()->first();

                if ($existingTransaction) {
                    if (
                        (int) $existingTransaction->wallet_id !== (int) $wallet->id
                        || (int) $existingTransaction->user_id !== (int) $user->id
                        || $existingTransaction->type !== 'credit'
                        || $existingTransaction->category !== 'wallet_funding'
                        || $existingTransaction->status !== 'successful'
                        || $this->amountToKobo((float) $existingTransaction->amount) !== $amountKoboInt
                    ) {
                        throw new RuntimeException('The Paystack transaction ID is already associated with an incompatible wallet transaction.');
                    }

                    $walletTransaction = $existingTransaction;
                } else {
                    $walletTransaction = $this->walletService->credit(
                        $user,
                        (float) $amount,
                        'wallet_funding',
                        'Wallet funded through Paystack dedicated virtual account.',
                        $transactionExternalReference
                    );
                }

                $liabilityAccount = $user->role === 'agent' ? '2110' : '2100';

                $journal = $this->financialEventProcessor->process(
                    'paystack.dva_wallet_funding',
                    $reference,
                    WalletFunding::class,
                    (int) $funding->id,
                    function () use ($funding, $amount, $liabilityAccount, $providerPaidAt) {
                        return $this->journalPostingService->post(
                            [
                                'entry_number' => 'PS-DVA-WF-' . $funding->id,
                                'reference' => 'PAYSTACK-DVA-WALLET-FUNDING-' . $funding->id,
                                'event_type' => 'wallet_funding',
                                'source_type' => WalletFunding::class,
                                'source_id' => (int) $funding->id,
                                'description' => 'Verified Paystack DVA wallet funding: ' . $funding->reference,
                                'transaction_date' => $providerPaidAt->format('Y-m-d H:i:s'),
                                'currency' => 'NGN',
                            ],
                            [
                                [
                                    'account_code' => '1120',
                                    'debit' => $amount,
                                    'credit' => '0.00',
                                ],
                                [
                                    'account_code' => $liabilityAccount,
                                    'debit' => '0.00',
                                    'credit' => $amount,
                                ],
                            ],
                            null
                        );
                    }
                );

                if (!$journal || $journal->status !== 'posted') {
                    throw new RuntimeException('The DVA wallet-funding journal could not be confirmed as posted.');
                }

                $funding->update([
                    'status' => 'successful',
                    'paid_at' => $providerPaidAt,
                    'metadata' => array_merge($funding->metadata ?? [], [
                        'funding_source' => 'dva',
                        'receiving_account_number' => $receiverAccount,
                        'paystack_transaction_id' => $transactionExternalReference,
                        'verification' => $paymentData,
                        'wallet_transaction_id' => $walletTransaction->id,
                    ]),
                ]);

                return [$funding->fresh(['user']), true];
            }, 5);
        } catch (Throwable $exception) {
            /*
             * The transaction closure has its own scope. After rollback,
             * look up only a funding record that actually persisted.
             * If creation rolled back, the webhook inbox remains the
             * durable recovery record and no invalid source ID is written.
             */
            try {
                $persistedFunding = WalletFunding::where(
                    'provider_reference',
                    $reference
                )->first();

                if ($persistedFunding) {
                    $this->financialEventProcessor->recordFailure(
                        'paystack.dva_wallet_funding',
                        $reference,
                        WalletFunding::class,
                        (int) $persistedFunding->id,
                        $exception
                    );
                }
            } catch (Throwable $recordingException) {
                Log::error('DVA financial failure could not be recorded.', [
                    'reference' => $reference,
                    'original_error' => $exception->getMessage(),
                    'recording_error' => $recordingException->getMessage(),
                ]);
            }

            throw $exception;
        }

        if ($shouldNotify && $funding->user) {
            try {
                $funding->user->notify(new TransactionNotification(
                    'Wallet funded successfully',
                    'Your BHK wallet has been credited with ₦' . number_format((float) $funding->amount, 2) . '.',
                    'success'
                ));
            } catch (Throwable $exception) {
                Log::warning('DVA wallet funding notification could not be delivered.', [
                    'funding_id' => $funding->id,
                    'user_id' => $funding->user_id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        return $funding;
    }

    /**
     * Convert an exact two-decimal Naira amount to integer kobo.
     */
    private function ledgerAmountToKobo(string $amount): int
    {
        if (!preg_match('/^(0|[1-9][0-9]*)\.([0-9]{2})$/', $amount, $matches)) {
            throw new RuntimeException(
                'Invalid exact decimal amount for ledger validation.'
            );
        }

        $naira = (int) $matches[1];
        $kobo = (int) $matches[2];

        if ($naira > intdiv(PHP_INT_MAX - $kobo, 100)) {
            throw new RuntimeException(
                'Amount exceeds the supported ledger limit.'
            );
        }

        return ($naira * 100) + $kobo;
    }
    /**
     * Post verified Paystack wallet funding to the double-entry ledger.
     *
     * Debit: Paystack Settlement Receivable (1120)
     * Credit: Customer Wallet Liability (2100)
     * Credit: Agent Wallet Liability (2110), for agents.
     *
     * This method never credits the wallet itself.
     */
    private function postWalletFundingJournal(
        WalletFunding $funding,
        WalletTransaction $walletTransaction,
        string $verifiedTransactionReference,
        \Illuminate\Support\Carbon $providerPaidAt
    ): void {
        if (
            $walletTransaction->status !== 'successful' ||
            $walletTransaction->type !== 'credit' ||
            $walletTransaction->category !== 'wallet_funding'
        ) {
            throw new RuntimeException(
                'Invalid Paystack wallet-funding transaction for ledger posting.'
            );
        }

        if (
            trim((string) $walletTransaction->external_reference) !==
            trim($verifiedTransactionReference)
        ) {
            throw new RuntimeException(
                'Wallet transaction does not match the verified Paystack transaction reference.'
            );
        }
        if (
            (int) $walletTransaction->wallet_id !== (int) $funding->wallet_id ||
            (int) $walletTransaction->user_id !== (int) $funding->user_id
        ) {
            throw new RuntimeException(
                'The wallet transaction does not belong to this funding record.'
            );
        }

        if (
            $funding->provider !== 'paystack' ||
            strtoupper((string) $funding->currency) !== 'NGN'
        ) {
            throw new RuntimeException(
                'Only NGN Paystack funding is supported by this ledger posting.'
            );
        }

        $fundingKobo = $this->ledgerAmountToKobo((string) $funding->amount);
        $walletKobo = $this->ledgerAmountToKobo((string) $walletTransaction->amount);

        if ($fundingKobo !== $walletKobo) {
            throw new RuntimeException(
                'Wallet transaction amount does not match verified funding amount.'
            );
        }
        $amount = (string) $funding->amount;

        if (
            !preg_match('/^(?:0|[1-9][0-9]*)\.[0-9]{2}$/', $amount) ||
            $amount === '0.00'
        ) {
            throw new RuntimeException(
                'Invalid wallet-funding amount for ledger posting.'
            );
        }

        $user = $funding->user;

        if (!$user) {
            throw new RuntimeException(
                'The wallet-funding owner could not be found.'
            );
        }

        $liabilityAccount = $user->role === 'agent' ? '2110' : '2100';

        $journal = $this->financialEventProcessor->process(
            'paystack.wallet_funding',
            (string) $funding->reference,
            WalletFunding::class,
            (int) $funding->id,
            function () use ($funding, $amount, $liabilityAccount, $providerPaidAt) {
                $entryNumber = 'PS-WF-' . $funding->id;

                return $this->journalPostingService->post(
                    [
                        'entry_number' => $entryNumber,
                        'reference' => 'PAYSTACK-WALLET-FUNDING-' . $funding->id,
                        'event_type' => 'wallet_funding',
                        'source_type' => WalletFunding::class,
                        'source_id' => (int) $funding->id,
                        'description' => 'Verified Paystack wallet funding: ' . $funding->reference,
                        'transaction_date' => $providerPaidAt->format('Y-m-d H:i:s'),
                        'currency' => 'NGN',
                    ],
                    [
                        [
                            'account_code' => '1120',
                            'debit' => $amount,
                            'credit' => '0.00',
                        ],
                        [
                            'account_code' => $liabilityAccount,
                            'debit' => '0.00',
                            'credit' => $amount,
                        ],
                    ],
                    null
                );
            }
        );

        if (!$journal || $journal->status !== 'posted') {
            throw new RuntimeException(
                'Paystack funding could not be confirmed in the General Ledger.'
            );
        }
    }
    /**
     * Create a payment log.
     */
    private function createPaymentLog(
        string $reference,
        string $event,
        string $status = 'pending',
        ?array $payload = null
    ): PaymentLog {
        return PaymentLog::firstOrCreate(
            [
                'reference' => $reference,
            ],
            [
                'provider' => 'paystack',
                'event' => $event,
                'status' => $status,
                'payload' => $payload,
            ]
        );
    }

    /**
     * Update an existing payment log.
     */
    private function updatePaymentLog(
        string $reference,
        array $attributes
    ): void {
        $log = PaymentLog::where(
            'reference',
            $reference
        )->first();

        if (!$log) {
            $log = $this->createPaymentLog(
                reference: $reference,
                event: 'wallet.funding',
                status: 'pending'
            );
        }

        if (array_key_exists('payload', $attributes)) {
            $existingPayload = is_array($log->payload)
                ? $log->payload
                : [];

            $newPayload = is_array($attributes['payload'])
                ? $attributes['payload']
                : [];

            $attributes['payload'] = array_merge(
                $existingPayload,
                $newPayload
            );
        }

        $log->update($attributes);
    }

    /**
     * Mark payment processing as completed.
     */
    private function completePaymentLog(
        string $reference,
        array $additionalPayload = []
    ): void {
        $log = PaymentLog::where(
            'reference',
            $reference
        )->first();

        if (!$log) {
            $log = $this->createPaymentLog(
                reference: $reference,
                event: 'wallet.funding',
                status: 'processing'
            );
        }

        $existingPayload = is_array($log->payload)
            ? $log->payload
            : [];

        $log->update([
            'status' => 'completed',
            'payload' => array_merge(
                $existingPayload,
                $additionalPayload
            ),
            'error_message' => null,
            'processed_at' => now(),
        ]);
    }

    /**
     * Mark payment processing as failed.
     */
    private function failPaymentLog(
        string $reference,
        string $errorMessage,
        array $additionalPayload = []
    ): void {
        $log = PaymentLog::where(
            'reference',
            $reference
        )->first();

        if (!$log) {
            $log = $this->createPaymentLog(
                reference: $reference,
                event: 'wallet.funding',
                status: 'failed'
            );
        }

        $existingPayload = is_array($log->payload)
            ? $log->payload
            : [];

        $log->update([
            'status' => 'failed',
            'payload' => array_merge(
                $existingPayload,
                $additionalPayload
            ),
            'error_message' => $errorMessage,
            'processed_at' => now(),
        ]);
    }

    /**
     * Normalize money to exactly two decimal places.
     */
    private function normalizeAmount(float $amount): float
    {
        if (!is_finite($amount)) {
            throw new RuntimeException(
                'Invalid payment amount.'
            );
        }

        if ($amount < 0) {
            throw new RuntimeException(
                'Payment amount cannot be negative.'
            );
        }

        $rounded = round($amount, 2);

        if (abs($amount - $rounded) > 0.0000001) {
            throw new RuntimeException(
                'Payment amount cannot contain more than two decimal places.'
            );
        }

        return $rounded;
    }

    /**
     * Convert Naira to Kobo.
     */
    private function amountToKobo(float $amount): int
    {
        return (int) round(
            $this->normalizeAmount($amount) * 100
        );
    }

    /**
     * Mark local funding as failed.
     *
     * This is used only when we received a definite negative/invalid
     * response from Paystack. It is NOT used for ambiguous network failures.
     */
    private function markFundingFailed(
        WalletFunding $funding
    ): void {
        $funding->update([
            'status' => 'failed',
        ]);
    }

    /**
     * Generate a unique local payment reference.
     */
    private function generateReference(): string
    {
        do {
            $reference =
                'BHK-' .
                now()->format('YmdHis') .
                '-' .
                strtoupper(Str::random(12));
        } while (
            WalletFunding::where(
                'reference',
                $reference
            )->exists()
        );

        return $reference;
    }
}
