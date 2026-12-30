<?php



namespace App\Http\Controllers;

use App\Models\DataPlan;
use App\Models\DataTransaction;
use App\Services\Data\DataPurchaseOutboxService;
use App\Services\ProviderRouter;
use App\Services\Providers\ProviderBalanceService;
use App\Services\Providers\ProviderFundReservationService;
use App\Services\WalletService;
use App\Services\Treasury\ServiceTransactionAccountingService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;


use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

class DataController extends Controller
{
    /**
     * Show the data purchase page.
     */
    public function index(WalletService $walletService): View
    {
        $user = request()->user();

        $plans = DataPlan::query()
            ->where('status', 'active')
            ->where('availability', 'Available')
            ->whereIn('provider', ['smeapi', 'vtpass', 'accessvtu'])
            ->where('selling_price', '>', 0)
            ->orderBy('network')
            ->orderBy('provider_price')
            ->get();

        $wallet = $walletService->createWallet($user);

        if ($user->role === 'agent') {
            return view(
                'agent.data.index',
                compact('plans', 'wallet')
            );
        }

        return view(
            'data.index',
            compact('plans', 'wallet')
        );
    }

    /**
     * Process a data purchase through the configured provider.
     *
     * Provider responses remain pending until the provider's
     * fulfilment status can be verified.
     */
    public function purchase(
        Request $request,
        WalletService $walletService,
        ProviderRouter $providerRouter,
        ServiceTransactionAccountingService $treasuryAccounting,
        ProviderBalanceService $providerBalanceService,
        ProviderFundReservationService $providerFundReservationService
    ): RedirectResponse {
        $validated = $request->validate([
            'network' => [
                'required',
                'string',
                'in:MTN,Airtel,Glo,9mobile',
            ],
            'phone_number' => [
                'required',
                'string',
                'regex:/^0[7-9][0-1][0-9]{8}$/',
            ],
            'plan_id' => [
                'required',
                'integer',
            ],

            'submission_token' => [
    'required',
    'string',
    'uuid',
],
        ]);

        $user = $request->user();

        /*
         * Find the plan using the submitted ID and ensure it
         * is still active and available.
         */
        $plan = DataPlan::query()
            ->whereKey($validated['plan_id'])
            ->where('status', 'active')
            ->where('availability', 'Available')
            ->whereIn('provider', ['smeapi', 'vtpass', 'accessvtu'])
            ->first();

        if (!$plan) {
            return $this->redirectToDataPage(
                $user->role,
                'error',
                'The selected data plan is no longer available.'
            );
        }

        if ($plan->network !== $validated['network']) {
            return $this->redirectToDataPage(
                $user->role,
                'error',
                'The selected data plan does not match the chosen network.'
            );
        }

        $amount = round((float) $plan->selling_price, 2);

        if (!is_finite($amount) || $amount <= 0) {
            return $this->redirectToDataPage(
                $user->role,
                'error',
                'This data plan does not have a valid selling price.'
            );
        }

        /*
         * Validate provider configuration and plan identifiers
         * before deducting the customer's wallet.
         */
        try {
            $provider = $providerRouter->provider(
                (string) $plan->provider
            );

            if ($plan->provider === 'smeapi') {
                $providerPlanId = filter_var($plan->variation_id, FILTER_VALIDATE_INT);
                $providerNetworkId = filter_var($plan->network_code, FILTER_VALIDATE_INT);
                if ($providerPlanId === false || $providerPlanId === null || $providerPlanId <= 0
                    || $providerNetworkId === false || $providerNetworkId === null || $providerNetworkId <= 0) {
                    throw new \RuntimeException('The SME API plan or network identifier is invalid.');
                }
            } elseif ($plan->provider === 'vtpass' && trim((string) $plan->variation_id) === '') {
                throw new \RuntimeException('The VTpass variation code is missing.');
            } elseif ($plan->provider === 'accessvtu') {
                $accessVtuPlanId = filter_var($plan->variation_id, FILTER_VALIDATE_INT);
                if ($accessVtuPlanId === false || $accessVtuPlanId === null || $accessVtuPlanId <= 0) {
                    throw new \RuntimeException('The AccessVTU data plan identifier is invalid.');
                }
            }
        } catch (Throwable $exception) {
            Log::warning(
                'Data purchase blocked before wallet debit.',
                [
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'exception_class' => get_class($exception),
                ]
            );

            return $this->redirectToDataPage(
                $user->role,
                'error',
                'This data plan is not ready for purchase. Please try again later.'
            );
        }

        $wallet = $walletService->createWallet($user);

        if (!$wallet->isActive()) {
            return $this->redirectToDataPage(
                $user->role,
                'error',
                'Your wallet is currently inactive.'
            );
        }

        if (!$walletService->hasSufficientBalance($user, $amount)) {
            return $this->redirectToDataPage(
                $user->role,
                'error',
                'Insufficient wallet balance. Please fund your wallet.'
            );
        }

        /*
         * Create a unique application reference for this purchase.
         */
        $reference = 'DAT-' . strtoupper(Str::random(20));

       
        /*
         * Claim this submission token before debiting the wallet
         * or sending any request to the provider.
         */
        try {
            $transaction = DataTransaction::create([
                'user_id' => $user->id,
                'submission_token' => $validated['submission_token'],
                'reference' => $reference,
                'network' => $plan->network,
                'phone_number' => $validated['phone_number'],
                'plan' => $plan->plan_name,
                'plan_validity' => $plan->validity,
                'amount' => $amount,
                'provider_cost' => $plan->provider_price,
                'commission' => 0,
                'platform_profit' => 0,
                'provider' => $provider->name(),
                'provider_reference' => null,
                'status' => 'pending',
                'provider_response' => null,
            ]);
        } catch (QueryException $exception) {
            /*
             * A concurrent request may have claimed this token
             * first. Only handle it as a duplicate if the matching
             * transaction actually exists.
             */
            $existing = DataTransaction::query()
                ->where('user_id', $user->id)
                ->where(
                    'submission_token',
                    $validated['submission_token']
                )
                ->first();

            if (!$existing) {
                throw $exception;
            }

            Log::info('Duplicate data purchase submission blocked.', [
                'user_id' => $user->id,
                'reference' => $existing->reference,
            ]);

            return $this->redirectToDataPage(
                $user->role,
                'error',
                'This purchase request was already submitted. Reference: '
                    . $existing->reference
                    . '. Check its status before trying again.'
            );
        }

        $providerRequestId = null;
        if ($provider->name() === 'vtpass') {
            $providerRequestId = app(\App\Services\Providers\VtpassService::class)->generateRequestId();
            $transaction->update(['provider_reference' => $providerRequestId]);
        }

        $accessVtuReservationCreated = false;

        /*
         * AccessVTU funds must be freshly verified and reserved before
         * the customer's wallet is debited.
         */
        if ($plan->provider === 'accessvtu') {
            try {
                $balanceCheck = $providerBalanceService->refreshAccessVtuBalance();

                if (($balanceCheck['verified'] ?? false) !== true) {
                    throw new \RuntimeException(
                        'AccessVTU wallet balance could not be verified.'
                    );
                }

                $providerCost = (string) $transaction->provider_cost;

                $providerFundReservationService->reserveForDataTransaction(
                    (int) $transaction->id,
                    'accessvtu',
                    $providerCost
                );

                $accessVtuReservationCreated = true;
            } catch (Throwable $exception) {
                $transaction->update([
                    'status' => 'failed',
                    'provider_response' => json_encode([
                        'outcome' => 'not_submitted',
                        'message' => 'Provider balance verification or fund reservation failed.',
                    ]),
                ]);

                Log::warning('AccessVTU data purchase blocked before customer wallet debit.', [
                    'reference' => $transaction->reference,
                    'plan_id' => $plan->id,
                    'exception_class' => get_class($exception),
                ]);

                return $this->redirectToDataPage(
                    $user->role,
                    'error',
                    'This provider cannot safely process the purchase right now. Your wallet was not debited.'
                );
            }
        }

        $debited = false;

        try {
            /*
             * Debit once using the unique data transaction reference.
             */
            // Debit and GL posting must succeed or roll back together.
            DB::transaction(function () use (
                $walletService,
                $treasuryAccounting,
                $user,
                $amount,
                $plan,
                $validated,
                $transaction,
                $providerFundReservationService,
                $accessVtuReservationCreated
            ): void {
                /*
                 * Protect the provider funds before committing the
                 * customer debit and its treasury journal.
                 */
                if ($accessVtuReservationCreated) {
                    $providerFundReservationService->markUncertain(
                        (int) $transaction->id,
                        null,
                        'Customer debit is being committed; provider funds remain protected pending submission.'
                    );
                }

                $walletService->debit(
                    $user,
                    $amount,
                    'data_purchase',
                    'Data purchase - '
                        . $plan->plan_name
                        . ' - '
                        . $plan->network
                        . ' - '
                        . $validated['phone_number'],
                    $transaction->reference
                );

                $treasuryAccounting->recordPurchaseDebit($transaction, 'data');

                /*
                 * Persist the AccessVTU instruction atomically with
                 * the customer debit and treasury purchase entry.
                 */
                if ($accessVtuReservationCreated) {
                    app(DataPurchaseOutboxService::class)->createForAccessVtu(
                        $transaction,
                        $plan->toArray(),
                        $validated['phone_number']
                    );
                }
            }, 3);

            $debited = true;

            /*
             * AccessVTU is processed by the durable outbox worker.
             * Do not submit it directly from this controller.
             */
            if ($accessVtuReservationCreated) {
                Log::info('AccessVTU data purchase durably queued.', [
                    'reference' => $transaction->reference,
                    'user_id' => $user->id,
                    'provider' => 'accessvtu',
                ]);

                return $this->redirectToDataPage(
                    $user->role,
                    'success',
                    'Your data purchase request has been securely queued for processing. Delivery confirmation is pending. Reference: '
                        . $transaction->reference
                );
            }

            /*
             * Submit the purchase through the provider interface.
             *
             * Do not retry automatically if this call times out.
             */
            $purchasePlan = $plan->toArray();
            if ($providerRequestId !== null) {
                $purchasePlan['_provider_request_id'] = $providerRequestId;
            }
            $providerResponse = $provider->purchaseData(
                $purchasePlan,
                $validated['phone_number'],
                $transaction->reference
            );

            /*
             * Store the raw response for reconciliation.
             *
             * HTTP success alone does not prove that the bundle
             * was delivered, so the transaction stays pending.
             */
            $transaction->update([
                'status' => 'pending',
                'provider_reference' => data_get($providerResponse, 'provider_reference', $transaction->provider_reference),
                'provider_response' => json_encode(
                    $providerResponse,
                    JSON_UNESCAPED_SLASHES
                    | JSON_INVALID_UTF8_SUBSTITUTE
                ),
            ]);

            Log::info(
                'Data purchase submitted; fulfilment requires verification.',
                [
                    'reference' => $transaction->reference,
                    'user_id' => $user->id,
                    'provider' => $provider->name(),
                ]
            );

            return $this->redirectToDataPage(
                $user->role,
                'success',
                'Your data purchase request has been submitted. Its delivery status is awaiting confirmation. Reference: '
                    . $transaction->reference
            );
        } catch (ConnectionException $exception) {
            if (!$debited) {
                /*
                 * The wallet debit did not complete, so the provider
                 * request was never submitted.
                 */
                if ($accessVtuReservationCreated) {
                    try {
                        $providerFundReservationService->releaseBeforeSubmission(
                            (int) $transaction->id,
                            'Connection failure occurred before customer wallet debit; provider request was not submitted.'
                        );
                    } catch (Throwable $reservationException) {
                        Log::error('Could not release AccessVTU reservation after pre-submission connection failure.', [
                            'reference' => $transaction->reference,
                            'exception_class' => get_class($reservationException),
                        ]);
                    }
                }

                $transaction->update([
                    'status' => 'failed',
                    'provider_response' => json_encode([
                        'outcome' => 'not_submitted',
                        'message' => 'The connection failed before the customer wallet debit completed.',
                    ]),
                ]);

                Log::warning(
                    'Data purchase stopped before provider submission after connection failure.',
                    [
                        'reference' => $transaction->reference,
                        'user_id' => $user->id,
                    ]
                );

                return $this->redirectToDataPage(
                    $user->role,
                    'error',
                    'The purchase could not be started. Your wallet was not debited.'
                );
            }

            /*
             * The wallet was debited. The provider may have received
             * the request, so preserve the reservation and do not refund.
             */
            $transaction->update([
                'status' => 'pending',
                'provider_response' => json_encode([
                    'outcome' => 'unknown',
                    'message' => 'The provider connection ended before the outcome could be confirmed.',
                ]),
            ]);

            Log::warning(
                'Data purchase outcome is unknown after connection failure.',
                [
                    'reference' => $transaction->reference,
                    'user_id' => $user->id,
                ]
            );

            return $this->redirectToDataPage(
                $user->role,
                'error',
                'We could not confirm the data purchase status. Do not retry yet. Please contact support with reference '
                    . $transaction->reference
            );
        } catch (Throwable $exception) {
            /*
             * If the wallet was already debited, preserve the
             * pending state because the provider outcome may be
             * uncertain. A confirmed-failure refund workflow
             * will be added after response semantics are verified.
             */
            if (!$debited && $accessVtuReservationCreated) {
                try {
                    $providerFundReservationService->releaseBeforeSubmission(
                        (int) $transaction->id,
                        'Customer wallet debit did not complete; provider request was not submitted.'
                    );
                } catch (Throwable $reservationException) {
                    Log::error('Could not release AccessVTU reservation after failed wallet debit.', [
                        'reference' => $transaction->reference,
                        'exception_class' => get_class($reservationException),
                    ]);
                }
            }

            if ($debited) {
                $transaction->update([
                    'status' => 'pending',
                    'provider_response' => json_encode([
                        'outcome' => 'unknown',
                        'message' => 'The purchase requires reconciliation.',
                    ]),
                ]);

                Log::error(
                    'Data purchase requires reconciliation.',
                    [
                        'reference' => $transaction->reference,
                        'user_id' => $user->id,
                        'exception_class' => get_class($exception),
                    ]
                );

                return $this->redirectToDataPage(
                    $user->role,
                    'error',
                    'We could not confirm the purchase outcome. Do not retry yet. Please contact support with reference '
                        . $transaction->reference
                );
            }

            /*
             * No debit was completed, so this transaction can
             * safely be marked failed.
             */
            $transaction->update([
                'status' => 'failed',
                'provider_response' => json_encode([
                    'outcome' => 'not_submitted',
                    'message' => 'The wallet debit did not complete.',
                ]),
            ]);

            Log::warning(
                'Data purchase stopped before provider submission.',
                [
                    'reference' => $transaction->reference,
                    'user_id' => $user->id,
                    'exception_class' => get_class($exception),
                ]
            );

            return $this->redirectToDataPage(
                $user->role,
                'error',
                'The purchase could not be started. Your wallet was not debited.'
            );
        }
    }

    /**
     * Redirect to the appropriate page for the user's role.
     */
    private function redirectToDataPage(
        string $role,
        string $messageType,
        string $message
    ): RedirectResponse {
        $route = $role === 'agent'
            ? 'agent.dashboard'
            : 'dashboard';

        return redirect()
            ->route($route)
            ->with($messageType, $message);
    }
}
