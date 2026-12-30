<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\VirtualAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PaystackDedicatedAccountService
{
    /**
     * Request a dedicated virtual account for a user.
     *
     * Paystack handles the customer creation/assignment process
     * through the /dedicated_account/assign endpoint.
     */
     
    public function requestDedicatedAccount(User $user): VirtualAccount
    {
        $secretKey = config('services.paystack.secret_key');

        if (!$secretKey) {
            throw new RuntimeException('Paystack payment service is not configured.');
        }

        if (!$user->email) {
            throw new RuntimeException(
                'A valid email address is required before creating a virtual account.'
            );
        }

        if (!$user->phone) {
            throw new RuntimeException(
                'A valid phone number is required before creating a virtual account.'
            );
        }

        [$virtualAccount, $shouldSendRequest] = DB::transaction(function () use ($user) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $existing = VirtualAccount::where('user_id', $user->id)
                ->where('provider', 'paystack')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [$existing, false];
            }

            $created = VirtualAccount::create([
                'user_id' => $user->id,
                'provider' => 'paystack',
                'currency' => 'NGN',
                'status' => 'pending',
                'metadata' => [
                    'assignment_state' => 'prepared',
                    'assignment_prepared_at' => now()->toISOString(),
                ],
            ]);

            return [$created, true];
        });

        if (!$shouldSendRequest) {
            return $virtualAccount;
        }

        $nameParts = $this->splitName($user->name);
        $preferredBank = config('services.paystack.dva_preferred_bank');

        $payload = [
            'email' => $user->email,
            'first_name' => $nameParts['first_name'],
            'last_name' => $nameParts['last_name'],
            'phone' => $user->phone,
            'country' => 'NG',
        ];

        if ($preferredBank) {
            $payload['preferred_bank'] = $preferredBank;
        }

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->asJson()
                ->timeout(30)
                ->connectTimeout(10)
                ->post(
                    rtrim(
                        config('services.paystack.payment_url', 'https://api.paystack.co'),
                        '/'
                    ) . '/dedicated_account/assign',
                    $payload
                );
        } catch (\Throwable $exception) {
            $virtualAccount->update([
                'status' => 'pending',
                'metadata' => array_merge($virtualAccount->metadata ?? [], [
                    'assignment_state' => 'unknown',
                    'assignment_error' => $exception->getMessage(),
                    'assignment_unknown_at' => now()->toISOString(),
                ]),
            ]);

            Log::error('Paystack DVA assignment outcome is unknown.', [
                'user_id' => $user->id,
                'virtual_account_id' => $virtualAccount->id,
                'exception' => $exception->getMessage(),
            ]);

            throw new RuntimeException(
                'The Paystack assignment outcome is unknown. Do not submit another request. Please reconcile this account first.'
            );
        }

        $responseData = $response->json();

        if (
            !$response->successful()
            || !is_array($responseData)
            || ($responseData['status'] ?? false) !== true
        ) {
            $message = is_array($responseData)
                ? trim((string) ($responseData['message'] ?? ''))
                : '';

            $virtualAccount->update([
                'status' => 'failed',
                'metadata' => array_merge($virtualAccount->metadata ?? [], [
                    'assignment_state' => 'rejected',
                    'assignment_error' => $message,
                    'assignment_http_status' => $response->status(),
                    'assignment_response' => $responseData,
                    'assignment_rejected_at' => now()->toISOString(),
                ]),
            ]);

            Log::warning('Paystack rejected DVA assignment.', [
                'user_id' => $user->id,
                'virtual_account_id' => $virtualAccount->id,
                'http_status' => $response->status(),
                'response' => $responseData,
            ]);

            throw new RuntimeException(
                $message !== ''
                    ? $message
                    : 'Paystack could not start the virtual account assignment.'
            );
        }

        $virtualAccount->update([
            'status' => 'pending',
            'metadata' => array_merge($virtualAccount->metadata ?? [], [
                'assignment_state' => 'accepted_pending',
                'assignment_requested_at' => now()->toISOString(),
                'assignment_preferred_bank' => $preferredBank,
                'assignment_response' => $responseData,
            ]),
        ]);

        return $virtualAccount->fresh();
    }

    /**
     * Refresh a user's DVA from Paystack.
     *
     * We query Paystack's dedicated-account list rather than depending
     * on the customer endpoint returning a dedicated_account object.
     */
    public function syncDedicatedAccountFromCustomer(
        VirtualAccount $virtualAccount
    ): VirtualAccount {
        $secretKey = config('services.paystack.secret_key');

        if (!$secretKey) {
            throw new RuntimeException(
                'Paystack payment service is not configured.'
            );
        }

        if (!$virtualAccount->customer_code) {
            throw new RuntimeException(
                'The Paystack customer code is not yet verified for this virtual account. Wait for the assignment confirmation before refreshing it.'
            );
        }

        $query = [
            'customer' => $virtualAccount->customer_code,
        ];

        /*
         * If we already know the provider, use it to narrow the search.
         */
        if ($virtualAccount->bank_slug) {
            $query['provider_slug'] = $virtualAccount->bank_slug;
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
                    ) . '/dedicated_account',
                    $query
                );
        } catch (\Throwable $exception) {
            Log::error(
                'Paystack DVA refresh request failed.',
                [
                    'virtual_account_id' => $virtualAccount->id,
                    'user_id' => $virtualAccount->user_id,
                    'exception' => $exception->getMessage(),
                ]
            );

            throw new RuntimeException(
                'We could not connect to Paystack to refresh your virtual account.'
            );
        }

        $responseData = $response->json();

        if (
            !$response->successful()
            || !is_array($responseData)
            || ($responseData['status'] ?? false) !== true
        ) {
            throw new RuntimeException(
                is_array($responseData)
                    ? (
                        trim((string) ($responseData['message'] ?? ''))
                        ?: 'Paystack could not retrieve the virtual account details.'
                    )
                    : 'Paystack could not retrieve the virtual account details.'
            );
        }

        $accounts = $responseData['data'] ?? [];

        if (!is_array($accounts) || count($accounts) === 0) {
            throw new RuntimeException(
                'Paystack has not assigned a dedicated virtual account yet.'
            );
        }

        /*
         * Find the account belonging to this customer.
         *
         * Paystack's response contains the customer and dedicated
         * account information.
         */
        $dedicatedAccount = null;

        foreach ($accounts as $account) {
            if (!is_array($account)) {
                continue;
            }

            $customer = is_array($account['customer'] ?? null)
                ? $account['customer']
                : [];

            $customerCode = (string) (
                $customer['customer_code'] ?? ''
            );

            if (
                $virtualAccount->customer_code
                && $customerCode === $virtualAccount->customer_code
            ) {
                $dedicatedAccount = $account;
                break;
            }

        }

        if (!is_array($dedicatedAccount)) {
            throw new RuntimeException(
                'Paystack has not assigned a dedicated virtual account yet.'
            );
        }

        return $this->storeDedicatedAccount(
            $virtualAccount,
            $dedicatedAccount
        );
    }

    /**
     * Process Paystack's dedicated-account assignment webhook.
     *
     * The signed event is matched to an existing BHK user and
     * pending virtual-account record. It never creates a new user
     * or virtual-account record.
     */
    public function processAssignmentWebhook(array $event): VirtualAccount
    {
        $eventName = $event['event'] ?? null;
        $data = is_array($event['data'] ?? null) ? $event['data'] : [];
        $customer = is_array($data['customer'] ?? null)
            ? $data['customer']
            : [];

        if (!in_array($eventName, [
            'dedicatedaccount.assign.success',
            'dedicatedaccount.assign.failed',
        ], true)) {
            throw new RuntimeException('Unsupported DVA assignment event.');
        }

        $email = strtolower(trim((string) ($customer['email'] ?? '')));
        $customerCode = trim((string) ($customer['customer_code'] ?? ''));
        $customerId = $customer['id'] ?? null;

        if (
            $email === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !is_scalar($customerId)
            || !ctype_digit((string) $customerId)
            || (int) $customerId < 1
        ) {
            throw new RuntimeException(
                'Paystack assignment event is missing a valid customer identity.'
            );
        }

        return DB::transaction(function () use (
            $eventName,
            $data,
            $customer,
            $email,
            $customerCode,
            $customerId
        ) {
            $user = User::whereRaw('LOWER(email) = ?', [$email])
                ->lockForUpdate()
                ->first();

            if (!$user || !in_array($user->role, ['customer', 'agent'], true)) {
                throw new RuntimeException(
                    'No eligible BHK customer or agent matches this Paystack assignment.'
                );
            }

            $virtualAccount = VirtualAccount::where('user_id', $user->id)
                ->where('provider', 'paystack')
                ->lockForUpdate()
                ->first();

            if (!$virtualAccount) {
                throw new RuntimeException(
                    'No existing BHK Paystack virtual-account request matches this customer.'
                );
            }

            if (
                $virtualAccount->provider_customer_id !== null
                && (string) $virtualAccount->provider_customer_id !== (string) $customerId
            ) {
                throw new RuntimeException(
                    'Paystack customer ID conflicts with the existing BHK virtual-account record.'
                );
            }

            if (
                $virtualAccount->customer_code
                && $customerCode !== ''
                && !hash_equals($virtualAccount->customer_code, $customerCode)
            ) {
                throw new RuntimeException(
                    'Paystack customer code conflicts with the existing BHK virtual-account record.'
                );
            }

            if ($eventName === 'dedicatedaccount.assign.failed') {
                if ($virtualAccount->status === 'active' || $virtualAccount->account_number) {
                    throw new RuntimeException(
                        'A failed assignment event cannot downgrade an account that is already assigned.'
                    );
                }

                $metadata = $virtualAccount->metadata ?? [];
                $metadata['assignment_state'] = 'rejected';
                $metadata['assignment_failed_at'] = now()->toISOString();
                $metadata['assignment_failure_event'] = $data;

                $virtualAccount->update([
                    'provider_customer_id' => (int) $customerId,
                    'customer_code' => $customerCode !== ''
                        ? $customerCode
                        : $virtualAccount->customer_code,
                    'status' => 'failed',
                    'metadata' => $metadata,
                ]);

                return $virtualAccount->fresh();
            }

            $dedicatedAccount = is_array($data['dedicated_account'] ?? null)
                ? $data['dedicated_account']
                : [];

            if (!$dedicatedAccount) {
                throw new RuntimeException(
                    'Paystack assignment-success event has no dedicated-account details.'
                );
            }

            $accountCustomer = is_array($dedicatedAccount['customer'] ?? null)
                ? $dedicatedAccount['customer']
                : [];

            if (
                isset($accountCustomer['id'])
                && (string) $accountCustomer['id'] !== (string) $customerId
            ) {
                throw new RuntimeException(
                    'Dedicated-account customer ID does not match the assignment event.'
                );
            }

            if (
                isset($accountCustomer['customer_code'])
                && $customerCode !== ''
                && !hash_equals(
                    $customerCode,
                    (string) $accountCustomer['customer_code']
                )
            ) {
                throw new RuntimeException(
                    'Dedicated-account customer code does not match the assignment event.'
                );
            }

            $accountNumber = trim(
                (string) ($dedicatedAccount['account_number'] ?? '')
            );

            if (
                !preg_match('/^[0-9]{10}$/D', $accountNumber)
                || ($dedicatedAccount['assigned'] ?? false) !== true
                || ($dedicatedAccount['active'] ?? false) !== true
                || strtoupper((string) ($dedicatedAccount['currency'] ?? '')) !== 'NGN'
                || $customerCode === ''
            ) {
                throw new RuntimeException(
                    'Paystack has not supplied a fully verified NGN dedicated-account assignment.'
                );
            }

            if (
                $virtualAccount->account_number
                && $virtualAccount->account_number !== $accountNumber
            ) {
                throw new RuntimeException(
                    'Paystack returned an account number that conflicts with the existing BHK record.'
                );
            }

            if ($virtualAccount->status === 'active') {
                if (
                    $virtualAccount->account_number === $accountNumber
                    && (string) $virtualAccount->provider_customer_id === (string) $customerId
                    && $virtualAccount->customer_code === $customerCode
                ) {
                    return $virtualAccount;
                }

                throw new RuntimeException(
                    'The active BHK virtual account conflicts with this assignment event.'
                );
            }

            // Normalize Paystack's documented webhook structure for storage.
            $dedicatedAccount['customer'] = $customer;

            return $this->storeDedicatedAccount(
                $virtualAccount,
                $dedicatedAccount
            );
        });
    }

    /**
     * Store Paystack's DVA response locally.
     */
    public function storeDedicatedAccount(
        VirtualAccount $virtualAccount,
        array $dedicatedAccount
    ): VirtualAccount {
        $bank = is_array($dedicatedAccount['bank'] ?? null)
            ? $dedicatedAccount['bank']
            : [];

        $customer = is_array($dedicatedAccount['customer'] ?? null)
            ? $dedicatedAccount['customer']
            : [];

        $assignment = is_array($dedicatedAccount['assignment'] ?? null)
            ? $dedicatedAccount['assignment']
            : [];

        $accountNumber = trim(
            (string) ($dedicatedAccount['account_number'] ?? '')
        );

        if (!preg_match('/^[0-9]{10}$/D', $accountNumber)) {
            throw new RuntimeException(
                'Paystack returned an invalid Nigerian virtual-account number.'
            );
        }

        if (
            ($dedicatedAccount['assigned'] ?? false) !== true
            || ($dedicatedAccount['active'] ?? false) !== true
            || strtoupper((string) ($dedicatedAccount['currency'] ?? '')) !== 'NGN'
        ) {
            throw new RuntimeException(
                'Paystack has not confirmed an active NGN dedicated-account assignment.'
            );
        }

        $customerCode = trim(
            (string) (
                $customer['customer_code']
                ?? $virtualAccount->customer_code
                ?? ''
            )
        );

        $providerCustomerId = $customer['id']
            ?? $virtualAccount->provider_customer_id;

        if (
            $customerCode === ''
            || !is_scalar($providerCustomerId)
            || !ctype_digit((string) $providerCustomerId)
            || (int) $providerCustomerId < 1
        ) {
            throw new RuntimeException(
                'Paystack customer identity is incomplete for this dedicated account.'
            );
        }

        if (
            $virtualAccount->customer_code
            && !hash_equals($virtualAccount->customer_code, $customerCode)
        ) {
            throw new RuntimeException(
                'Paystack customer code conflicts with the existing virtual-account record.'
            );
        }

        if (
            $virtualAccount->provider_customer_id !== null
            && (string) $virtualAccount->provider_customer_id !== (string) $providerCustomerId
        ) {
            throw new RuntimeException(
                'Paystack customer ID conflicts with the existing virtual-account record.'
            );
        }

        if (
            $virtualAccount->account_number
            && $virtualAccount->account_number !== $accountNumber
        ) {
            throw new RuntimeException(
                'Paystack account number conflicts with the existing virtual-account record.'
            );
        }

        $providerAccountId = $dedicatedAccount['id']
            ?? $virtualAccount->provider_account_id;

        $bankId = $bank['id'] ?? null;

        $bankSlug = trim(
            (string) ($bank['slug'] ?? '')
        );

        $bankName = trim(
            (string) ($bank['name'] ?? '')
        );

        $assignedAt = $assignment['assigned_at']
            ?? $dedicatedAccount['created_at']
            ?? now();

        $virtualAccount->update([
            'provider' => 'paystack',

            'provider_customer_id' => $providerCustomerId,

            'customer_code' => $customerCode !== ''
                ? $customerCode
                : null,

            'provider_account_id' => $providerAccountId,

            'account_name' => $dedicatedAccount['account_name']
                ?? null,

            'account_number' => $accountNumber,

            'bank_name' => $bankName !== ''
                ? $bankName
                : null,

            /*
             * The Paystack DVA response calls this value "id".
             * We keep it in the existing bank_code database column
             * because that is the column already present in our model.
             */
            'bank_code' => $bankId !== null
                ? (string) $bankId
                : null,

            'bank_slug' => $bankSlug !== ''
                ? $bankSlug
                : null,

            'currency' => $dedicatedAccount['currency']
                ?? 'NGN',

            'status' => ($dedicatedAccount['active'] ?? false)
                ? 'active'
                : 'inactive',

            'provider_reference' => isset(
                $assignment['assignee_id']
            )
                ? (string) $assignment['assignee_id']
                : null,

            'assigned_at' => $assignedAt,

            'metadata' => array_merge(
                $virtualAccount->metadata ?? [],
                [
                    'paystack_customer' => $customer,
                    'paystack_bank' => $bank,
                    'paystack_assignment' => $assignment,
                    'paystack_dedicated_account' => $dedicatedAccount,
                    'last_synced_at' => now()->toISOString(),
                ]
            ),
        ]);

        return $virtualAccount->fresh();
    }

    /**
     * Split a user's full name into first and last names.
     */
    private function splitName(string $name): array
    {
        $name = trim(
            preg_replace('/\s+/', ' ', $name)
        );

        if ($name === '') {
            return [
                'first_name' => 'Customer',
                'last_name' => 'User',
            ];
        }

        $parts = explode(' ', $name);

        if (count($parts) === 1) {
            return [
                'first_name' => $parts[0],
                'last_name' => 'User',
            ];
        }

        $firstName = array_shift($parts);
        $lastName = implode(' ', $parts);

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
        ];
    }
}