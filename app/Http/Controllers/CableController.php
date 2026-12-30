<?php

namespace App\Http\Controllers;

use App\Models\CableTransaction;
use App\Services\WalletService;
use App\Services\Treasury\ServiceTransactionAccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class CableController extends Controller
{
    /**
     * Show Cable TV purchase page.
     */
    public function index(
        Request $request,
        WalletService $walletService
    ): View {

        $user = $request->user();

        $wallet = $walletService->createWallet($user);

        /*
        |--------------------------------------------------------------------------
        | Return the correct portal view
        |--------------------------------------------------------------------------
        */

        if ($user->role === 'agent') {
            return view(
                'agent.cable.index',
                compact(
                    'user',
                    'wallet'
                )
            );
        }

        return view(
            'cable.index',
            compact(
                'user',
                'wallet'
            )
        );
    }


    /**
     * Process Cable TV purchase.
     */
    public function purchase(
        Request $request,
        WalletService $walletService,
        ServiceTransactionAccountingService $treasuryAccounting
    ): RedirectResponse {

        $validated = $request->validate([
            'provider' => [
                'required',
                'string',
                'in:DSTV,GOtv,Startimes',
            ],

            'smartcard_number' => [
                'required',
                'string',
                'min:6',
                'max:30',
            ],

            'package' => [
                'required',
                'string',
                'max:100',
            ],

            'amount' => [
                'required',
                'numeric',
                'min:100',
                'max:500000',
            ],
        ]);


        $user = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | Get the authenticated user's wallet
        |--------------------------------------------------------------------------
        |
        | For an Agent, this is the Agent's own wallet.
        | For a Customer, this is the Customer's own wallet.
        |
        */

        $wallet = $walletService->createWallet($user);


        /*
        |--------------------------------------------------------------------------
        | Check Wallet Status
        |--------------------------------------------------------------------------
        */

        if ($wallet->status !== 'active') {

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Your wallet is currently not active.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Check Balance
        |--------------------------------------------------------------------------
        */

        if (
            (float) $wallet->balance
            <
            (float) $validated['amount']
        ) {

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Insufficient wallet balance.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Create Cable Transaction + Debit Wallet
        |--------------------------------------------------------------------------
        */

        try {

            DB::transaction(function () use (
                $validated,
                $user,
                $walletService,
                $treasuryAccounting
            ) {

                /*
                |--------------------------------------------------------------------------
                | Generate Reference
                |--------------------------------------------------------------------------
                */

                $reference = 'CAB-'
                    . strtoupper(
                        Str::random(12)
                    );


                /*
                |--------------------------------------------------------------------------
                | Debit Authenticated User Wallet
                |--------------------------------------------------------------------------
                */

                $walletService->debit(
                    $user,
                    (float) $validated['amount'],
                    'cable_tv',
                    'Cable TV purchase - '
                    . $validated['provider']
                    . ' - '
                    . $validated['package'],
                    $reference
                );


                /*
                |--------------------------------------------------------------------------
                | Create Cable Transaction
                |--------------------------------------------------------------------------
                */

                $serviceTransaction = CableTransaction::create([
                    'user_id' => $user->id,

                    'reference' => $reference,

                    'provider' => $validated['provider'],

                    'smartcard_number' =>
                        $validated['smartcard_number'],

                    'package' =>
                        $validated['package'],

                    'amount' =>
                        $validated['amount'],

                    'commission' => 0,

                    'platform_profit' => 0,

                    'status' => 'pending',
                ]);
            

            $treasuryAccounting->recordPurchaseDebit(
                $serviceTransaction,
                'cable_tv'
            );
});


            /*
            |--------------------------------------------------------------------------
            | Redirect To Correct Dashboard
            |--------------------------------------------------------------------------
            */

            if ($user->role === 'agent') {

                return redirect()
                    ->route('agent.dashboard')
                    ->with(
                        'success',
                        'Cable TV purchase submitted successfully. '
                        . 'Your wallet has been debited.'
                    );
            }

            return redirect()
                ->route('dashboard')
                ->with(
                    'success',
                    'Cable TV purchase submitted successfully. '
                    . 'Your wallet has been debited.'
                );


        } catch (\Throwable $exception) {

            return back()
                ->withInput()
                ->with(
                    'error',
                    $exception->getMessage()
                );
        }
    }


    /**
     * Show Cable TV transactions in admin.
     */
    public function adminIndex(
        Request $request
    ): View {

        $status = $request->input(
            'status',
            'all'
        );

        $search = trim(
            $request->input(
                'search',
                ''
            )
        );


        /*
        |--------------------------------------------------------------------------
        | Base Query
        |--------------------------------------------------------------------------
        */

        $query = CableTransaction::query()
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
                    'smartcard_number',
                    'like',
                    "%{$search}%"
                )

                ->orWhere(
                    'provider',
                    'like',
                    "%{$search}%"
                )

                ->orWhere(
                    'package',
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


        return view(
            'admin.cable.index',
            compact(
                'transactions',
                'status',
                'search'
            )
        );
    }


    /**
     * Approve Cable TV transaction.
     */
    public function approve(
        CableTransaction $transaction
    ): RedirectResponse {
        return back()->with(
            'error',
            'Manual approval is disabled. This transaction must be confirmed by the cable provider before it can be completed.'
        );
    }


    public function reject(
        CableTransaction $transaction,
        WalletService $walletService,
        ServiceTransactionAccountingService $treasuryAccounting
    ): RedirectResponse {
        return back()->with(
            'error',
            'Manual refunds are disabled. This transaction must first be reconciled with the service provider.'
        );



        try {

            DB::transaction(function () use (
                $transaction,
                $walletService,
                $treasuryAccounting
            ) {

                /*
                |--------------------------------------------------------------------------
                | Lock Transaction
                |--------------------------------------------------------------------------
                */

                $lockedTransaction = CableTransaction::query()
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
                    $lockedTransaction->status
                    !==
                    'pending'
                ) {

                    throw new RuntimeException(
                        'This Cable TV transaction has already been processed.'
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | Get User
                |--------------------------------------------------------------------------
                */

                $user = $lockedTransaction->user;


                if (!$user) {

                    throw new RuntimeException(
                        'The customer associated with this transaction could not be found.'
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | Refund User Wallet
                |--------------------------------------------------------------------------
                */

                $refundTransaction = $walletService->credit(
                    $user,
                    (float) $lockedTransaction->amount,
                    'cable_tv_refund',
                    'Cable TV transaction rejected - wallet refund - '
                    . $lockedTransaction->provider
                    . ' - '
                    . $lockedTransaction->smartcard_number,
                    $lockedTransaction->reference
                );

                $treasuryAccounting->recordFailureRefund(
                    $lockedTransaction,
                    'cable_tv',
                    $refundTransaction,
                    'cable_tv_refund',
                    $lockedTransaction->reference
                );


                /*
                |--------------------------------------------------------------------------
                | Mark Transaction Reversed
                |--------------------------------------------------------------------------
                */

                $lockedTransaction->update([
                    'status' => 'reversed',
                ]);
            });


            return back()->with(
                'success',
                'Cable TV transaction rejected and the user wallet has been refunded successfully.'
            );


        } catch (\Throwable $exception) {

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }
}