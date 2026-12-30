<?php

namespace App\Http\Controllers;

use App\Models\WalletFunding;
use App\Services\PaymentService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use App\Models\WalletTransfer;


class WalletController extends Controller
{
    /**
     * Display wallet.
     */

/**
 * Display wallet.
 */

public function index(
    WalletService $walletService
): View {
    $user = Auth::user();

    $wallet = $walletService->createWallet($user);

    // Existing wallet transaction history.
    $transactions = $wallet
        ->transactions()
        ->latest()
        ->paginate(15);

    // Incoming and outgoing wallet transfers.
    $transfers = WalletTransfer::with([
        'sender',
        'recipient',
    ])
        ->where(function ($query) use ($user) {
            $query->where('sender_user_id', $user->id)
                ->orWhere('recipient_user_id', $user->id);
        })
        ->latest()
        ->paginate(10, ['*'], 'transfers_page');

    $virtualAccount = $user->virtualAccount;

    if ($user->role === 'agent') {
        return view(
            'agent.wallet.index',
            compact(
                'wallet',
                'transactions',
                'transfers',
                'virtualAccount'
            )
        );
    }

    return view(
        'wallet.index',
        compact(
            'wallet',
            'transactions',
            'transfers',
            'virtualAccount'
        )
    );
}


     
    /**
     * Show wallet funding page.
     */
    public function fund(
        WalletService $walletService
    ): View {
        $user = Auth::user();

        $wallet = $walletService->createWallet($user);

        if ($user->role === 'agent') {
            return view(
                'agent.wallet.fund',
                compact('wallet')
            );
        }

        return view(
            'wallet.fund',
            compact('wallet')
        );
    }

    /**
     * Initialize wallet funding for SPA payment.
     *
     * The browser receives JSON instead of being redirected
     * to Paystack.
     */
    public function initializeFunding(
        Request $request,
        PaymentService $paymentService
    ): JsonResponse {
        $validated = $request->validate([
            'amount' => [
                'required',
                'numeric',
                'min:100',
                'max:1000000',
            ],
        ]);

        $user = Auth::user();

        try {
            $funding = $paymentService->initializeWalletFunding(
                $user,
                (float) $validated['amount']
            );

            $metadata = is_array($funding->metadata)
                ? $funding->metadata
                : [];

            $accessCode = $metadata['paystack_access_code']
                ?? null;

            if (!$accessCode) {
                throw new \RuntimeException(
                    'Paystack did not return a payment access code.'
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment initialized successfully.',
                'data' => [
                    'reference' => $funding->reference,
                    'access_code' => $accessCode,
                    'amount' => (float) $funding->amount,
                    'currency' => $funding->currency,
                ],
            ]);
        } catch (\Throwable $exception) {
            Log::error(
                'Wallet funding initialization failed.',
                [
                    'user_id' => $user->id,
                    'amount' => $validated['amount'] ?? null,
                    'error' => $exception->getMessage(),
                    'exception' => get_class($exception),
                ]
            );

            return response()->json([
                'success' => false,
                'message' =>
                    'Unable to start the payment right now. '
                    . 'Please try again.',
            ], 422);
        }
    }

    /**
     * Verify and fulfill a wallet funding from the SPA.
     *
     * Paystack reference is received from the browser,
     * but the actual payment verification happens server-side.
     */
    public function verifyFunding(
        Request $request,
        PaymentService $paymentService
    ): JsonResponse {
        $validated = $request->validate([
            'reference' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        $user = Auth::user();

        try {
            $funding = WalletFunding::where(
                'reference',
                $validated['reference']
            )->first();

            if (!$funding) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment record was not found.',
                ], 404);
            }

            /*
             * Security:
             * A user may only verify their own wallet funding.
             */
            if ((int) $funding->user_id !== (int) $user->id) {
                Log::warning(
                    'Unauthorized wallet funding verification attempt.',
                    [
                        'authenticated_user_id' => $user->id,
                        'funding_user_id' => $funding->user_id,
                        'funding_id' => $funding->id,
                        'reference' => $validated['reference'],
                    ]
                );

                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized payment verification.',
                ], 403);
            }

            /*
             * Already completed.
             */
            if ($funding->isSuccessful()) {
                return response()->json([
                    'success' => true,
                    'status' => 'successful',
                    'message' =>
                        'This payment has already been credited.',
                    'data' => [
                        'reference' => $funding->reference,
                        'amount' => (float) $funding->amount,
                    ],
                ]);
            }

            /*
             * Existing PaymentService performs:
             *
             * - Paystack verification
             * - reference verification
             * - currency verification
             * - exact amount verification
             * - customer email verification
             * - transaction ID verification
             * - wallet locking
             * - duplicate protection
             * - wallet credit
             */
            $funding = $paymentService
                ->verifyAndFulfillWalletFunding(
                    $validated['reference']
                );

            if ($funding->isSuccessful()) {
                $wallet = $funding->wallet()->first();

                return response()->json([
                    'success' => true,
                    'status' => 'successful',
                    'message' =>
                        '₦'
                        . number_format(
                            (float) $funding->amount,
                            2
                        )
                        . ' has been added to your wallet successfully.',
                    'data' => [
                        'reference' => $funding->reference,
                        'amount' => (float) $funding->amount,
                        'balance' => $wallet
                            ? (float) $wallet->fresh()->balance
                            : null,
                    ],
                ]);
            }

            if ($funding->isPending()) {
                return response()->json([
                    'success' => true,
                    'status' => 'pending',
                    'message' =>
                        'Your payment is still being processed. '
                        . 'Your wallet will be credited automatically '
                        . 'once Paystack confirms the payment.',
                ]);
            }

            return response()->json([
                'success' => false,
                'status' => $funding->status,
                'message' =>
                    'The payment was not completed successfully.',
            ]);
        } catch (\Throwable $exception) {
            Log::error(
                'SPA wallet funding verification failed.',
                [
                    'user_id' => $user->id,
                    'reference' =>
                        $validated['reference'] ?? null,
                    'error' => $exception->getMessage(),
                    'exception' => get_class($exception),
                ]
            );

            return response()->json([
                'success' => false,
                'message' =>
                    'We could not confirm this payment right now. '
                    . 'Please check your wallet again shortly.',
            ], 422);
        }
    }

    /**
     * Existing Paystack callback.
     *
     * Kept for compatibility with the existing hosted checkout flow.
     * The new SPA flow does not use this redirect.
     */
    public function fundingCallback(
        Request $request,
        PaymentService $paymentService
    ): RedirectResponse {
        $user = Auth::user();

        if (!in_array(
            $user->role,
            ['customer', 'agent'],
            true
        )) {
            abort(403);
        }

        $reference = trim(
            (string) $request->query('reference')
        );

        if ($reference === '') {
            return redirect()
                ->route(
                    $this->walletFundRouteName(
                        $user->role
                    )
                )
                ->withErrors([
                    'amount' =>
                        'Payment reference was not provided.',
                ]);
        }

        $funding = WalletFunding::where(
            'reference',
            $reference
        )->first();

        if (!$funding) {
            return redirect()
                ->route(
                    $this->walletFundRouteName(
                        $user->role
                    )
                )
                ->withErrors([
                    'amount' =>
                        'Payment record was not found.',
                ]);
        }

        if ((int) $funding->user_id !== (int) $user->id) {
            abort(403);
        }

        try {
            $funding = $paymentService
                ->verifyAndFulfillWalletFunding(
                    $reference
                );

            if ($funding->isSuccessful()) {
                $dashboardRoute = $user->role === 'agent'
                    ? 'agent.dashboard'
                    : 'dashboard';

                return redirect()
                    ->route($dashboardRoute)
                    ->with(
                        'success',
                        '₦'
                        . number_format(
                            (float) $funding->amount,
                            2
                        )
                        . ' has been added to your wallet successfully.'
                    );
            }

            return redirect()
                ->route(
                    $this->walletFundRouteName(
                        $user->role
                    )
                )
                ->withErrors([
                    'amount' =>
                        'The payment was not completed successfully.',
                ]);
        } catch (\Throwable $exception) {
            Log::error(
                'Wallet funding callback verification failed.',
                [
                    'user_id' => $user->id,
                    'reference' => $reference,
                    'error' => $exception->getMessage(),
                ]
            );

            return redirect()
                ->route(
                    $this->walletFundRouteName(
                        $user->role
                    )
                )
                ->withErrors([
                    'amount' =>
                        'We could not confirm this payment right now.',
                ]);
        }
    }

    private function walletRouteName(
        string $role
    ): string {
        return $role === 'agent'
            ? 'agent.wallet'
            : 'wallet';
    }

    private function walletFundRouteName(
        string $role
    ): string {
        return $role === 'agent'
            ? 'agent.wallet.fund'
            : 'wallet.fund';
    }
}