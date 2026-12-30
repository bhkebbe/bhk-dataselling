<?php

namespace App\Http\Controllers;

use App\Models\AirtimeToCashTransaction;
use App\Models\AirtimeToCashProvider;
use App\Models\AirtimeToCashSetting;
use App\Services\AirtimeToCash\AirtimeToCashAccountingService;
use App\Services\WalletService;
use App\Services\AirtimeToCash\Providers\AirtimeToCashProviderRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class AirtimeToCashController extends Controller
{
    /**
     * Show Airtime To Cash page.
     */
    public function index(
        Request $request,
        WalletService $walletService
    ): View {
        $user = $request->user();

        $wallet = $walletService->createWallet($user);


        return view(
            'airtime-to-cash.index',
            compact(
                'user',
                'wallet'
            )
        );
    }


    /**
     * Retrieve the selected provider's receiving details for a network.
     */
    public function networkDetails(
        Request $request,
        AirtimeToCashProviderRegistry $registry
    ) {
        $validated = $request->validate([
            'network' => ['required', 'string', 'in:MTN,Airtel,Glo,9mobile'],
        ]);

        try {
            $settings = AirtimeToCashSetting::where('network', $validated['network'])
                ->where('is_enabled', true)
                ->first();

            if (! $settings) {
                return response()->json([
                    'success' => false,
                    'message' => 'Conversion is currently unavailable for this network.',
                ], 422);
            }

            $selection = $registry->selectForNetwork($validated['network']);

            $details = $selection['adapter']->getNetworkDetails(
                $validated['network']
            );

            if (empty($details['http_successful'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'The selected provider could not retrieve receiving details. Please try again later.',
                ], 503);
            }

            if (blank($details['receiving_number'] ?? null)) {
                return response()->json([
                    'success' => false,
                    'message' => 'The selected provider has not supplied a valid receiving number.',
                ], 503);
            }

            $quoteIssuedAt = now()->timestamp;

            $quote = [
                'user_id' => (string) $request->user()->getAuthIdentifier(),
                'network' => $validated['network'],
                'provider_id' => (int) $selection['provider']->getKey(),
                'receiving_number' => trim((string) $details['receiving_number']),
                'receiving_name' => is_scalar($details['receiving_name'] ?? null)
                    ? trim((string) $details['receiving_name'])
                    : null,
                'receiving_account' => is_scalar($details['receiving_account'] ?? null)
                    ? trim((string) $details['receiving_account'])
                    : null,
                'customer_rate' => (float) $settings->customer_rate,
                'issued_at' => $quoteIssuedAt,
                'expires_at' => $quoteIssuedAt + 600,
            ];

            $quoteToken = Crypt::encryptString(
                json_encode($quote, JSON_THROW_ON_ERROR)
            );

            return response()->json([
                'success' => true,
                'quote_token' => $quoteToken,
                'quote_expires_at' => $quote['expires_at'],
                'network' => $validated['network'],
                'provider' => $selection['provider']->name,
                'receiving_number' => $details['receiving_number'] ?? null,
                'receiving_name' => $details['receiving_name'] ?? null,
                'receiving_account' => $details['receiving_account'] ?? null,
                'conversion_rate' => $details['conversion_rate'] ?? null,
                'customer_rate' => (float) $settings->customer_rate,
                'minimum_amount' => $details['minimum_amount'] ?? null,
                'maximum_amount' => $details['maximum_amount'] ?? null,
                'instructions' => $details['instructions'] ?? null,
                'message' => 'Receiving details retrieved.',
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Airtime-to-Cash operation failed.', [
                'exception' => get_class($exception),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Receiving details are currently unavailable for this network.',
            ], 503);
        }
    }

    /**
     * Submit Airtime To Cash conversion request.
     *
     * IMPORTANT:
     * The wallet is NOT credited here.
     * The request remains pending until an admin approves it.
     */
    public function convert(
        Request $request,
        AirtimeToCashProviderRegistry $registry
    ): RedirectResponse {
        $validated = $request->validate([
            'network' => ['required', 'string', 'in:MTN,Airtel,Glo,9mobile'],
            'phone_number' => ['required', 'string', 'regex:/^0[7-9][0-1][0-9]{8}$/'],
            'amount' => ['required', 'numeric', 'min:100', 'max:100000'],
            'quote_token' => ['required', 'string', 'max:10000'],
        ]);

        $user = $request->user();
        $network = $validated['network'];
        $amount = round((float) $validated['amount'], 2);

        try {
            $settings = AirtimeToCashSetting::query()
                ->where('network', $network)
                ->where('is_enabled', true)
                ->first();

            if (! $settings) {
                throw new RuntimeException(
                    "Airtime-to-Cash conversion is currently unavailable for {$network}."
                );
            }

            if (
                $amount < (float) $settings->minimum_amount ||
                $amount > (float) $settings->maximum_amount
            ) {
                throw new RuntimeException(
                    'The amount is outside the configured customer limits for this network.'
                );
            }

            // Decrypt and validate the quote issued with the displayed receiving details.
            $quote = json_decode(
                Crypt::decryptString($validated['quote_token']),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (! is_array($quote)) {
                throw new RuntimeException('The receiving-details quote is invalid. Please refresh the network details.');
            }

            $now = now()->timestamp;
            $issuedAt = $quote['issued_at'] ?? null;
            $expiresAt = $quote['expires_at'] ?? null;
            $quotedProviderId = $quote['provider_id'] ?? null;

            if (
                (string) ($quote['user_id'] ?? '') !== (string) $user->getAuthIdentifier() ||
                ($quote['network'] ?? null) !== $network ||
                ! is_numeric($issuedAt) ||
                ! is_numeric($expiresAt) ||
                (int) $issuedAt > $now + 30 ||
                (int) $expiresAt <= $now ||
                (int) $expiresAt <= (int) $issuedAt ||
                ((int) $expiresAt - (int) $issuedAt) > 600 ||
                ! is_numeric($quotedProviderId) ||
                (int) $quotedProviderId < 1
            ) {
                throw new RuntimeException('The receiving-details quote is invalid or expired. Please refresh the network details.');
            }

            // Resolve only the provider that issued the displayed quote.
            $provider = AirtimeToCashProvider::query()
                ->with([
                    'networks' => function ($query) use ($network) {
                        $query->where('network', $network)
                            ->where('is_enabled', true);
                    },
                ])
                ->whereKey((int) $quotedProviderId)
                ->where('is_enabled', true)
                ->where('health_status', 'healthy')
                ->whereHas('networks', function ($query) use ($network) {
                    $query->where('network', $network)
                        ->where('is_enabled', true);
                })
                ->first();

            if (! $provider) {
                throw new RuntimeException('The provider assigned to this quote is no longer available. Please refresh the receiving details.');
            }

            $providerNetwork = $provider->networks->first();

            if (! $providerNetwork) {
                throw new RuntimeException('The provider network configuration is no longer available. Please refresh the receiving details.');
            }

            $adapter = $registry->adapterForProvider($provider);

            if (
                $providerNetwork->minimum_amount !== null &&
                $amount < (float) $providerNetwork->minimum_amount
            ) {
                throw new RuntimeException('The amount is below this provider minimum.');
            }

            if (
                $providerNetwork->maximum_amount !== null &&
                $amount > (float) $providerNetwork->maximum_amount
            ) {
                throw new RuntimeException('The amount exceeds this provider maximum.');
            }

            // Refresh receiving details from the SAME provider before accepting the claim.
            $details = $adapter->getNetworkDetails($network);

            if (
                empty($details['http_successful']) ||
                blank($details['receiving_number'] ?? null)
            ) {
                throw new RuntimeException('The quoted provider could not confirm valid receiving details. Please try again later.');
            }

            $normalizeQuoteValue = static function ($value): string {
                return is_scalar($value) ? trim((string) $value) : '';
            };

            foreach (['receiving_number', 'receiving_name', 'receiving_account'] as $field) {
                if (
                    $normalizeQuoteValue($quote[$field] ?? null) !==
                    $normalizeQuoteValue($details[$field] ?? null)
                ) {
                    throw new RuntimeException('The provider receiving details have changed. Please refresh the network details and verify the new instructions before submitting.');
                }
            }

            $quotedRate = $quote['customer_rate'] ?? null;

            if (
                ! is_numeric($quotedRate) ||
                round((float) $quotedRate, 4) !== round((float) $settings->customer_rate, 4)
            ) {
                throw new RuntimeException('The conversion rate has changed. Please refresh the network details before submitting.');
            }

            $customerRate = (float) $settings->customer_rate;
            $cashAmount = round($amount * ($customerRate / 100), 2);
            $customerFee = round($amount - $cashAmount, 2);
            $providerRate = $providerNetwork->provider_rate !== null
                ? (float) $providerNetwork->provider_rate
                : null;
            $providerFee = (float) ($providerNetwork->provider_fee ?? 0);

            if ($cashAmount <= 0 || $cashAmount > $amount) {
                throw new RuntimeException('The configured customer conversion rate is invalid.');
            }

            $reference = 'ATC-' . strtoupper(Str::random(16));

            // Save the transaction before contacting the provider.
            $transaction = AirtimeToCashTransaction::create([
                'user_id' => $user->id,
                'reference' => $reference,
                'network' => $network,
                'phone_number' => $validated['phone_number'],
                'airtime_amount' => $amount,
                'fee' => $customerFee,
                'cash_amount' => $cashAmount,
                'status' => 'pending',
                'provider_id' => $provider->id,
                'customer_rate' => $customerRate,
                'customer_fee' => $customerFee,
                'provider_rate' => $providerRate,
                'provider_fee' => $providerFee,
                'provider' => $provider->code,
                'resolution_note' => 'Claim created. Awaiting provider confirmation.',
            ]);

            try {
                $submission = $adapter->submitSwap([
                    'network' => $network,
                    'phone_number' => $validated['phone_number'],
                    'amount' => $amount,
                    'reference' => $reference,
                    'receiving_number' => $details['receiving_number'],
                    'receiving_name' => $details['receiving_name'] ?? null,
                    'receiving_account' => $details['receiving_account'] ?? null,
                ]);

                $providerReference = $submission['provider_reference'] ?? null;
$transaction->provider_reference = is_scalar($providerReference)
    ? (trim((string) $providerReference) !== ''
        ? trim((string) $providerReference)
        : null)
    : null;

$providerStatus = $submission['provider_status'] ?? null;
$transaction->provider_status = is_scalar($providerStatus)
    ? (string) $providerStatus
    : null;

$transaction->provider_response = [
    'receiving_details' => $details,
    'submission' => $submission,
];

if (($submission['http_successful'] ?? null) === true) {
    $transaction->resolution_note = filled($transaction->provider_reference)
        ? 'Provider accepted the submission request. Awaiting verified final transaction status.'
        : 'Provider returned a successful HTTP response without a transaction reference. Outcome requires investigation; no wallet credit has been issued.';
} elseif (($submission['http_successful'] ?? null) === false) {
    $transaction->resolution_note = 'Provider returned an unsuccessful HTTP response. Submission outcome is uncertain; verify with the provider before resolving. No automatic retry or wallet credit has been issued.';
} else {
    $transaction->resolution_note = filled($transaction->provider_reference)
        ? 'Submission response received. Awaiting verified provider status.'
        : 'Submission response received without a provider reference. Outcome requires investigation; no wallet credit has been issued.';
}

$transaction->save();
            } catch (\Throwable $submissionException) {
                // A timeout may mean the provider received the request.
                // Never retry automatically or assume the claim failed.
                Log::warning('Airtime-to-Cash provider submission outcome is uncertain.', [
                    'transaction_id' => $transaction->id,
                    'provider_id' => $provider->id,
                    'exception' => get_class($submissionException),
                ]);

                $transaction->update([
                    'resolution_note' => 'Provider submission outcome is uncertain. Reconciliation or investigation is required; no wallet credit has been issued.',
                    'provider_response' => [
                        'receiving_details' => $details,
                        'submission_error' => 'Provider submission failed; outcome is uncertain.',
                    ],
                ]);
            }

            return redirect()
                ->route(
                    $request->routeIs('agent.*')
                        ? 'agent.airtime-to-cash'
                        : 'airtime-to-cash'
                )
                ->with(
                    'success',
                    'Your Airtime-to-Cash claim has been recorded. It will remain pending until the provider confirms receipt.'
                );
        } catch (\Throwable $exception) {
            Log::warning('Airtime-to-Cash operation failed.', [
                'exception' => get_class($exception),
            ]);

            return back()
                ->withInput()
                ->with('error', 'The Airtime-to-Cash operation could not be completed. Please review the transaction and try again.');
        }
    }


    /**
     * Admin Airtime To Cash request list.
     */
    public function adminIndex(
        Request $request
    ): View {
        $status = $request->input(
            'status',
            'all'
        );

        $search = trim(
            $request->input('search', '')
        );


        /*
        |--------------------------------------------------------------------------
        | Query
        |--------------------------------------------------------------------------
        */

        $query = AirtimeToCashTransaction::query()
            ->with('user')
            ->latest();


        /*
        |--------------------------------------------------------------------------
        | Status Filter
        |--------------------------------------------------------------------------
        */

        if ($status !== 'all') {
            $query->where(
                'status',
                $status
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if ($search !== '') {

            $query->where(function ($q) use ($search) {

                $q->where(
                    'reference',
                    'like',
                    "%{$search}%"
                )

                ->orWhere(
                    'phone_number',
                    'like',
                    "%{$search}%"
                )

                
                ->orWhere('provider_reference', 'like', "%{$search}%")
                ->orWhere('resolution_note', 'like', "%{$search}%")
                ->orWhere(
                    'network',
                    'like',
                    "%{$search}%"
                )

                ->orWhereHas(
                    'user',
                    function ($userQuery) use ($search) {

                        $userQuery
                            ->where(
                                'name',
                                'like',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'email',
                                'like',
                                "%{$search}%"
                            );
                    }
                );
            });
        }


        /*
        |--------------------------------------------------------------------------
        | Pagination
        |--------------------------------------------------------------------------
        */

        $transactions = $query
            ->paginate(20)
            ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | Admin View
        |--------------------------------------------------------------------------
        */

        return view(
            'admin.airtime-to-cash.index',
            compact(
                'transactions',
                'status',
                'search'
            )
        );
    }



    private function storeAdminEvidence(UploadedFile $file): array
    {
        $sha256 = hash_file('sha256', $file->getRealPath());

        if (! is_string($sha256)) {
            throw new RuntimeException('Unable to calculate evidence hash.');
        }

        $path = $file->store('treasury/airtime-to-cash-evidence', 'local');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Unable to store evidence privately.');
        }

        return [
            'evidence_path' => $path,
            'evidence_original_name' => $file->getClientOriginalName(),
            'evidence_mime' => (string) $file->getMimeType(),
            'evidence_size_bytes' => (int) $file->getSize(),
            'evidence_sha256' => $sha256,
            'evidence_uploaded_at' => now()->toIso8601String(),
        ];
    }

    public function downloadAdminEvidence(
        Request $request,
        AirtimeToCashTransaction $transaction,
        int $historyIndex
    ) {
        abort_unless($request->user()?->role === 'admin', 403);

        $history = $transaction->status_history ?? [];
        $entry = $history[$historyIndex] ?? null;

        abort_unless(
            is_array($entry)
            && in_array($entry['action'] ?? null, ['admin_approved', 'admin_rejected'], true),
            404
        );

        $path = $entry['evidence_path'] ?? null;

        abort_unless(
            is_string($path)
            && str_starts_with($path, 'treasury/airtime-to-cash-evidence/')
            && ! str_contains($path, '..'),
            404
        );

        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download(
            $path,
            'airtime-to-cash-evidence-' . $transaction->id . '.' . pathinfo($path, PATHINFO_EXTENSION)
        );
    }

    /**
     * Admin approves Airtime To Cash request.
     *
     * This is the ONLY place where the customer's wallet
     * is credited for the conversion.
     */
    public function approve(
        Request $request,
        AirtimeToCashTransaction $transaction,
        WalletService $walletService,
        AirtimeToCashAccountingService $accountingService
    ): RedirectResponse {
        $validated = $request->validate([
            'verification_reference' => ['required', 'string', 'max:120'],
            'verification_notes' => ['required', 'string', 'max:2000'],
            'verification_evidence' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $accountingAttempted = false;
        $evidence = null;

        try {
            $evidence = $this->storeAdminEvidence(
                $request->file('verification_evidence')
            );

            DB::transaction(function () use (
                $transaction,
                $walletService,
                $accountingService,
                $validated,
                $request,
                $evidence,
                &$accountingAttempted
            ) {

                /*
                |--------------------------------------------------------------------------
                | Lock Transaction
                |--------------------------------------------------------------------------
                */

                $lockedTransaction =
                    AirtimeToCashTransaction::query()
                        ->where(
                            'id',
                            $transaction->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();


                /*
                |--------------------------------------------------------------------------
                | Make Sure It Is Still Pending
                |--------------------------------------------------------------------------
                */

                if (
                    $lockedTransaction->status !==
                    'pending'
                ) {

                    throw new RuntimeException(
                        'This Airtime-to-Cash request has already been processed.'
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | Get Customer
                |--------------------------------------------------------------------------
                */

                $user = $lockedTransaction->user;


                if (!$user) {

                    throw new RuntimeException(
                        'The user associated with this transaction could not be found.'
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | Credit Customer Wallet
                |--------------------------------------------------------------------------
                */

                $walletTransaction = $walletService->credit(
                    $user,
                    (float) $lockedTransaction->cash_amount,
                    'airtime_to_cash',
                    'Airtime-to-Cash approved - '
                        . $lockedTransaction->network
                        . ' - '
                        . $lockedTransaction->phone_number,
                    'ATC-CREDIT-' . $lockedTransaction->reference
                );

                $accountingAttempted = true;

                $accountingService->recordWalletCredit(
                    $lockedTransaction,
                    $walletTransaction,
                    (int) $request->user()->getAuthIdentifier()
                );

                /*
                |--------------------------------------------------------------------------
                | Record Admin Verification and Wallet Credit
                |--------------------------------------------------------------------------
                */

                $history = $lockedTransaction->status_history ?? [];
                $history[] = [
                    'action' => 'admin_approved',
                    'actor_id' => (int) $request->user()->getAuthIdentifier(),
                    'verification_reference' => trim($validated['verification_reference']),
                    'verification_notes' => trim($validated['verification_notes']),
                    ...$evidence,
                    'wallet_transaction_id' => $walletTransaction->id,
                    'recorded_at' => now()->toIso8601String(),
                ];

                $lockedTransaction->update([
                    'status' => 'successful',
                    'wallet_transaction_id' => $walletTransaction->id,
                    'resolved_at' => now(),
                    'resolution_note' => 'Manually approved by an administrator after recording verification evidence.',
                    'status_history' => $history,
                ]);
            });


            /*
            |--------------------------------------------------------------------------
            | Success
            |--------------------------------------------------------------------------
            */

            return back()->with(
                'success',
                'Airtime-to-Cash request approved and wallet credited successfully.'
            );

        } catch (\Throwable $exception) {

            if (is_array($evidence) && isset($evidence['evidence_path'])) {
                Storage::disk('local')->delete($evidence['evidence_path']);
            }

            if ($accountingAttempted) {
                $accountingService->recordWalletCreditFailure(
                    $transaction,
                    $exception
                );
            }

            return back()->with(
                'error',
                'The Airtime-to-Cash operation could not be completed. Please review the transaction and try again.'
            );
        }
    }


    /**
     * Admin rejects Airtime To Cash request.
     */
    public function reject(
        Request $request,
        AirtimeToCashTransaction $transaction
    ): RedirectResponse {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:2000'],
            'verification_evidence' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $evidence = null;

        try {
            $evidence = $this->storeAdminEvidence(
                $request->file('verification_evidence')
            );

            DB::transaction(function () use (
                $transaction,
                $validated,
                $request,
                $evidence
            ) {

                /*
                |--------------------------------------------------------------------------
                | Lock Transaction
                |--------------------------------------------------------------------------
                */

                $lockedTransaction =
                    AirtimeToCashTransaction::query()
                        ->where(
                            'id',
                            $transaction->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();


                /*
                |--------------------------------------------------------------------------
                | Check Status
                |--------------------------------------------------------------------------
                */

                if (
                    $lockedTransaction->status !==
                    'pending'
                ) {

                    throw new RuntimeException(
                        'This Airtime-to-Cash request has already been processed.'
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | Mark As Failed / Rejected
                |--------------------------------------------------------------------------
                */

                $history = $lockedTransaction->status_history ?? [];
                $history[] = [
                    'action' => 'admin_rejected',
                    'actor_id' => (int) $request->user()->getAuthIdentifier(),
                    'rejection_reason' => trim($validated['rejection_reason']),
                    ...$evidence,
                    'recorded_at' => now()->toIso8601String(),
                ];

                $lockedTransaction->update([
                    'status' => 'failed',
                    'resolved_at' => now(),
                    'resolution_note' => trim($validated['rejection_reason']),
                    'status_history' => $history,
                ]);
            });


            /*
            |--------------------------------------------------------------------------
            | Success
            |--------------------------------------------------------------------------
            */

            return back()->with(
                'success',
                'Airtime-to-Cash request rejected successfully.'
            );

        } catch (\Throwable $exception) {

            if (is_array($evidence) && isset($evidence['evidence_path'])) {
                Storage::disk('local')->delete($evidence['evidence_path']);
            }

            return back()->with(
                'error',
                'The Airtime-to-Cash operation could not be completed. Please review the transaction and try again.'
            );
        }
    }
}
