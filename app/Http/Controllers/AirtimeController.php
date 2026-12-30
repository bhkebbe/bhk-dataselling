<?php

namespace App\Http\Controllers;

use App\Services\Airtime\AirtimeTransactionProcessor;
use App\Services\Airtime\AirtimeProviderStatusCheckArchive;
use App\Models\AirtimePricing;
use App\Models\AirtimeTransaction;
use App\Services\Airtime\AirtimeProviderRouter;
use App\Services\WalletService;
use App\Services\Treasury\ServiceTransactionAccountingService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class AirtimeController extends Controller
{
    /**
     * Show airtime purchase page.
     */
    public function index(WalletService $walletService): View
    {
        $user = Auth::user();

        $pricings = AirtimePricing::query()
            ->where('status', true)
            ->orderBy('network_code')
            ->get();

        $wallet = $walletService->createWallet($user);

        $submissionToken = (string) Str::uuid();

        if ($user->role === 'agent') {
            return view('agent.airtime.index', compact(
                'pricings',
                'wallet',
                'submissionToken'
            ));
        }

        return view('airtime.index', compact(
            'pricings',
            'wallet',
            'submissionToken'
        ));
    }

    /**
     * Process an airtime purchase.
     *
     * Provider selection happens before wallet debit.
     * An uncertain provider response remains pending.
     */

    public function purchase(
        Request $request,
        WalletService $walletService,
        AirtimeProviderRouter $airtimeProviderRouter,
        ServiceTransactionAccountingService $treasuryAccounting
    ): RedirectResponse {

        $validated = $request->validate([
            'submission_token' => ['required', 'uuid'],

            // Supported AccessVTU airtime networks.
            'network' => ['required', 'string', 'in:MTN,Airtel,Glo,9mobile'],

            'phone_number' => [
                'required',
                'string',
                'regex:/^0[7-9][0-1][0-9]{8}$/',
            ],

            'amount' => [
                'required',
                'numeric',
                'min:100',
                'max:100000',
            ],
        ]);

        $user = Auth::user();

        /*
         * Check for an existing submission first.
         */
        $existing = AirtimeTransaction::query()
            ->where('user_id', $user->id)
            ->where('submission_token', $validated['submission_token'])
            ->first();

        if ($existing) {
            return $this->airtimeRedirect(
                $user->role,
                'This submission has already been received. '
                . 'Reference: ' . $existing->reference
                . '. Current status: ' . ucfirst($existing->status)
            );
        }
        /*
         * Select an enabled and configured provider BEFORE
         * creating a transaction or debiting the wallet.
         */
        try {
            // AccessVTU is the only provider permitted for new airtime purchases.
            // Never select another adapter when AccessVTU is unavailable.
            $airtimeProvider = $airtimeProviderRouter->get('accessvtu');
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Airtime service is temporarily unavailable. '
                    . 'Please try again later.'
                );
        }

        $network = $validated['network'];

        /*
         * Get active pricing for the selected network.
         */
        $pricing = AirtimePricing::query()
            ->where('network', $network)
            ->where('status', true)
            ->first();

        if (!$pricing) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    $network . ' Airtime is currently unavailable.'
                );
        }

        /*
         * Calculate airtime discount.
         */
        $amount = round((float) $validated['amount'], 2);
        $discountRate = (float) $pricing->discount_rate;

        if ($discountRate < 0 || $discountRate >= 100) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Invalid Airtime discount configuration.'
                );
        }

        $discountAmount = round(
            $amount * ($discountRate / 100),
            2
        );

        $chargedAmount = round(
            $amount - $discountAmount,
            2
        );

        /*
         * Generate a unique transaction reference.
         */
        $reference = 'AIR-' . strtoupper(Str::random(16));

        try {
            /*
             * Create the transaction and debit the wallet atomically.
             */
            $transaction = DB::transaction(function () use (
                $validated,
                $user,
                $walletService,
                $treasuryAccounting,
                $airtimeProvider,
                $amount,
                $discountRate,
                $discountAmount,
                $chargedAmount,
                $reference,
                $network
            ) {

                $transaction = AirtimeTransaction::create([
                    'user_id' => $user->id,
                    'submission_token' => $validated['submission_token'],
                    'reference' => $reference,
                    'network' => $network,
                    'phone_number' => $validated['phone_number'],

                    'amount' => $amount,
                    'discount_rate' => $discountRate,
                    'discount_amount' => $discountAmount,
                    'charged_amount' => $chargedAmount,

                    'commission' => 0,
                    'platform_profit' => 0,

                    'provider' => $airtimeProvider->name(),
                    'provider_reference' => $reference,

                    'status' => 'pending',
                ]);

                /*
                 * Debit the discounted amount from the wallet.
                 */
                $walletService->debit(
                    $user,
                    $chargedAmount,
                    'airtime',
                    'Airtime purchase - ' . $network . ' - '
                    . $validated['phone_number']
                    . ' - NGN '
                    . number_format($amount, 2),
                    $reference
                );

                // Keep the original wallet debit and its GL journal atomic.
                $treasuryAccounting->recordPurchaseDebit($transaction, 'airtime');

                return $transaction;
            });

        } catch (QueryException $exception) {

            /*
             * Another simultaneous request may have inserted
             * the same user/submission token.
             */
            $existing = AirtimeTransaction::query()
                ->where('user_id', $user->id)
                ->where('submission_token', $validated['submission_token'])
                ->first();

            if ($existing) {
                return $this->airtimeRedirect(
                    $user->role,
                    'This submission has already been received. '
                    . 'Reference: ' . $existing->reference
                    . '. Current status: ' . ucfirst($existing->status)
                );
            }

            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'We could not initiate your Airtime transaction. '
                    . 'Please check your wallet before trying again.'
                );

        } catch (Throwable $exception) {

            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'We could not initiate your Airtime transaction. '
                    . 'Please check your wallet before trying again.'
                );
        }

        /*
         * Submit outside the database transaction.
         *
         * Never automatically retry an uncertain purchase.
         */
        try {

            // The same stable reference is sent to AccessVTU as its idempotency key.
            // It is persisted before the request and reused for status lookup.
            $providerRequestReference = $transaction->reference;

            $providerResponse = $airtimeProvider->purchase(
                $network,
                $amount,
                $transaction->phone_number,
                $providerRequestReference
            );

            /*
             * Save the provider response and actual provider reference.
             *
             * HTTP acceptance is not proof of delivery.
             * Keep the transaction pending until verified.
             */
            $returnedProviderReference = trim((string) (
                $providerResponse['provider_reference'] ?? ''
            ));

            $invalidProviderReferences = [
                '',
                'not generated',
                'not_generated',
                'n/a',
                'na',
                'null',
                'none',
                'undefined',
                '-',
            ];

            $providerReference = in_array(
                strtolower($returnedProviderReference),
                $invalidProviderReferences,
                true
            )
                ? $transaction->reference
                : $returnedProviderReference;

            $transaction->update([
                'provider' => $providerResponse['provider']
                    ?? $airtimeProvider->name(),

                'provider_reference' => $providerReference,

                'provider_response' => json_encode(
                    $providerResponse,
                    JSON_UNESCAPED_UNICODE
                    | JSON_INVALID_UTF8_SUBSTITUTE
                ),

                'status' => 'pending',
            ]);
            
            

            /*
             * IMPORTANT:
             * The initial purchase response is not treated as final delivery
             * or final failure. The provider may have accepted the request
             * while fulfilment is still pending. The scheduled status checker
             * will query this exact provider reference without resubmitting.
             * No refund or provider failover is performed from this response.
             */

        } catch (ConnectionException $exception) {

            report($exception);

            $transaction->update([
                'status' => 'pending',

                'provider_response' => json_encode([
                    'result' => 'unknown',
                    'message' => 'Provider connection outcome is unknown.',
                    'reference' => $transaction->reference,
                    'provider' => $airtimeProvider->name(),
                ]),
            ]);

            return $this->airtimeRedirect(
                $user->role,
                'Your Airtime transaction is pending verification. '
                . 'Do not submit another purchase. Reference: '
                . $transaction->reference
            );

        } catch (Throwable $exception) {

            report($exception);

            $transaction->update([
                'status' => 'pending',

                'provider_response' => json_encode([
                    'result' => 'unknown',
                    'message' => 'Provider outcome requires investigation.',
                    'reference' => $transaction->reference,
                    'provider' => $airtimeProvider->name(),
                ]),
            ]);

            return $this->airtimeRedirect(
                $user->role,
                'Your Airtime transaction is pending verification. '
                . 'Do not submit another purchase. Reference: '
                . $transaction->reference
            );
        }

        /*
         * All provider responses remain pending until delivery
         * has been reliably verified.
         */
        return $this->airtimeRedirect(
            $user->role,
            'Your ' . $network . ' Airtime request has been submitted. '
            . 'Delivery is awaiting verification. Reference: '
            . $transaction->reference
        );
    }

    /**
     * Display Airtime transactions in the admin panel.
     */
    public function adminIndex(Request $request): View
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));
        $provider = trim((string) $request->query('provider', 'all'));

        $allowedStatuses = [
            'all',
            'pending',
            'successful',
            'failed',
            'reversed',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $providers = AirtimeTransaction::query()
            ->whereNotNull('provider')
            ->distinct()
            ->orderBy('provider')
            ->pluck('provider');

        $allowedProviders = $providers->all();

        if ($provider !== 'all' && !in_array($provider, $allowedProviders, true)) {
            $provider = 'all';
        }

        $transactions = AirtimeTransaction::query()
            ->with(['user', 'resolvedBy'])
            ->when($status !== 'all', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($provider !== 'all', function ($query) use ($provider) {
                $query->where('provider', $provider);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('reference', 'like', "%{$search}%")
                        ->orWhere('provider_reference', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%")
                        ->orWhere('network', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.airtime.index', compact(
            'transactions',
            'status',
            'search',
            'provider',
            'providers'
        ));
    }
    
    
    
    
/**
 * Check the original provider for an airtime transaction's status.
 * Definitive provider classifications are passed to the idempotent processor.
 */
public function checkProviderStatus(
    Request $request,
    AirtimeTransaction $transaction,
    AirtimeProviderRouter $providerRouter,
    AirtimeTransactionProcessor $processor,
    AirtimeProviderStatusCheckArchive $archive
): RedirectResponse {
    if ($transaction->status !== 'pending') {
        return back()->with(
            'error',
            'Only pending airtime transactions can be reconciled.'
        );
    }

    $providerName = strtolower(trim((string) $transaction->provider));

    $invalidProviderReferences = [
        'not generated',
        'not_generated',
        'n/a',
        'na',
        'null',
        'none',
        'undefined',
        '-',
    ];

    $providerReference = trim(
        (string) $transaction->provider_reference
    );

    if (
        $providerName === ''
        || $providerReference === ''
        || in_array(
            strtolower($providerReference),
            $invalidProviderReferences,
            true
        )
    ) {
        return back()->with(
            'error',
            'The original provider or transaction reference is missing.'
        );
    }

    try {
        // Query the provider recorded on this transaction, even if it is
        // disabled for new purchases. Never submit another purchase here.
        $provider = $providerRouter->getForStatusCheck($providerName);
        $result = $provider->checkStatus($providerReference);

        $classification = strtolower(trim((string) ($result['status'] ?? 'unknown')));
        if (!in_array($classification, ['delivered', 'failed', 'pending'], true)) {
            $classification = 'unknown';
        }

        // Archive the complete provider response before any transaction resolution.
        $archiveId = $archive->record(
            $transaction,
            $providerName,
            $providerReference,
            'admin_provider_status_check',
            $classification,
            $result
        );

        $processed = $processor->processVerifiedOutcome(
            $transaction,
            $classification,
            [
                'verification_source' => 'admin_provider_status_check',
                'provider' => $providerName,
                'provider_reference' => $providerReference,
                'status_check_archive_id' => $archiveId,
                'status_check' => [
                    'checked_at' => now()->toIso8601String(),
                    'provider' => $providerName,
                    'provider_reference' => $providerReference,
                    'adapter_classification' => $classification,
                    'archive_id' => $archiveId,
                ],
            ]
        );

        $message = match ($processed->status) {
            'successful' => 'Provider confirmed delivery. Airtime transaction marked successful.',
            'reversed' => 'Transaction reversed. Verify the refund ledger before confirming the customer.',
            default => 'Provider status checked and recorded. The transaction remains pending verification.',
        };

        return back()->with('success', $message);
    } catch (Throwable $exception) {
        report($exception);

        return back()->with(
            'error',
            'Provider status could not be verified or processed. The transaction remains pending. Do not submit another purchase.'
        );
    }
}

    /**
     * Approve an airtime transaction after documenting delivery verification.
     */
    public function approve(
        Request $request,
        AirtimeTransaction $transaction,
        AirtimeTransactionProcessor $processor
    ): RedirectResponse {
        $validated = $request->validate([
            'resolution_note' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $processed = $processor->processVerifiedOutcome(
            $transaction,
            'delivered',
            [
                'verification_source' => 'manual_admin_resolution',
                'resolution_note' => $validated['resolution_note'],
                'resolved_by' => $request->user()->id,
                'admin_confirmation' => true,
            ]
        );

        if ($processed->status !== 'successful') {
            return back()->with(
                'error',
                'This transaction has already been resolved or could not be approved.'
            );
        }

        return back()->with(
            'success',
            'Airtime delivery approved and recorded in the Central Ledger.'
        );
    }

    /**
     * Reject a confirmed failed airtime transaction
     * and refund the customer.
     */
    public function reject(
        Request $request,
        AirtimeTransaction $transaction,
        AirtimeTransactionProcessor $processor
    ): RedirectResponse {
        $validated = $request->validate([
            'resolution_note' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $processed = $processor->processVerifiedOutcome(
            $transaction,
            'failed',
            [
                'verification_source' => 'manual_admin_resolution',
                'resolution_note' => $validated['resolution_note'],
                'resolved_by' => $request->user()->id,
                'admin_confirmation' => true,
            ]
        );

        if ($processed->status !== 'reversed') {
            return back()->with(
                'error',
                'This transaction has already been resolved or could not be rejected.'
            );
        }

        return back()->with(
            'success',
            'Airtime transaction reversed, customer refunded, and Central Ledger updated.'
        );
    }

    /**
     * Redirect to the correct customer or agent dashboard.
     * Transaction status and verification messages remain unchanged.
     */
    private function airtimeRedirect(
        string $role,
        string $message
    ): RedirectResponse {

        $route = $role === 'agent'
            ? 'agent.dashboard'
            : 'dashboard';

        return redirect()
            ->route($route)
            ->with('success', $message);
    }
}
