<?php

namespace App\Http\Controllers;

use App\Models\Earning;
use App\Models\ElectricityTransaction;
use App\Services\WalletService;
use App\Services\Treasury\ServiceTransactionAccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class ElectricityController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CUSTOMER / AGENT
    |--------------------------------------------------------------------------
    */

    /**
     * Show electricity purchase page.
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
                'agent.electricity.index',
                compact(
                    'user',
                    'wallet'
                )
            );
        }

        return view(
            'electricity.index',
            compact(
                'user',
                'wallet'
            )
        );
    }


    /**
     * Process electricity purchase.
     */
    public function purchase(
        Request $request,
        WalletService $walletService,
        ServiceTransactionAccountingService $treasuryAccounting
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([

            'disco' => [
                'required',
                'string',
                'in:IBEDC,IKEDC,EKEDC,AEDC,JED,KEDCO,EEDC,YEDC,BEDC,KAEDCO',
            ],

            'meter_number' => [
                'required',
                'string',
                'min:6',
                'max:30',
            ],

            'meter_type' => [
                'required',
                'string',
                'in:prepaid,postpaid',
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
        | Get authenticated user's wallet
        |--------------------------------------------------------------------------
        |
        | Customer → customer wallet
        | Agent    → agent wallet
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
        | Create Transaction + Debit Wallet
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $validated,
            $user,
            $walletService,
            $treasuryAccounting
        ) {

            $reference = 'ELE-'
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
                'electricity',
                'Electricity purchase - '
                    . $validated['disco']
                    . ' - '
                    . $validated['meter_type'],
                $reference
            );


            /*
            |--------------------------------------------------------------------------
            | Create Electricity Transaction
            |--------------------------------------------------------------------------
            */

            $serviceTransaction = ElectricityTransaction::create([

                'user_id' =>
                    $user->id,

                'reference' =>
                    $reference,

                'disco' =>
                    $validated['disco'],

                'meter_number' =>
                    $validated['meter_number'],

                'meter_type' =>
                    $validated['meter_type'],

                'amount' =>
                    $validated['amount'],

                'customer_name' =>
                    null,

                'customer_address' =>
                    null,

                'commission' =>
                    0,

                'platform_profit' =>
                    0,

                'provider' =>
                    null,

                'provider_reference' =>
                    null,

                'token' =>
                    null,

                'status' =>
                    'pending',

                'provider_response' =>
                    null,
            ]);
        

            $treasuryAccounting->recordPurchaseDebit(
                $serviceTransaction,
                'electricity'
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
                    'Electricity purchase submitted successfully. Your wallet has been debited.'
                );
        }

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'Electricity purchase submitted successfully. Your wallet has been debited.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | ADMIN
    |--------------------------------------------------------------------------
    */

    /**
     * Show electricity transactions in admin.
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

        $query = ElectricityTransaction::query()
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
                    'meter_number',
                    'like',
                    "%{$search}%"
                )

                ->orWhere(
                    'disco',
                    'like',
                    "%{$search}%"
                )

                ->orWhere(
                    'meter_type',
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
            'admin.electricity.index',
            compact(
                'transactions',
                'status',
                'search'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | APPROVE ELECTRICITY TRANSACTION
    |--------------------------------------------------------------------------
    */

    /**
     * Approve electricity transaction.
     */
    public function approve(
        ElectricityTransaction $transaction
    ): RedirectResponse {
        return back()->with(
            'error',
            'Manual approval is disabled. This transaction must be confirmed by the electricity provider before it can be completed.'
        );
    }

    public function reject(
        ElectricityTransaction $transaction,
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

                $lockedTransaction = ElectricityTransaction::query()
                    ->where(
                        'id',
                        $transaction->id
                    )
                    ->lockForUpdate()
                    ->firstOrFail();


                /*
                |--------------------------------------------------------------------------
                | Prevent Double Processing
                |--------------------------------------------------------------------------
                */

                if (
                    $lockedTransaction->status
                    !==
                    'pending'
                ) {

                    throw new RuntimeException(
                        'This Electricity transaction has already been processed.'
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | Find User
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
                | Refund User Wallet
                |--------------------------------------------------------------------------
                */

                $refundTransaction = $walletService->credit(
                    $user,
                    (float) $lockedTransaction->amount,
                    'electricity_refund',
                    'Electricity transaction rejected - wallet refund - '
                        . $lockedTransaction->disco
                        . ' - '
                        . $lockedTransaction->meter_number,
                    $lockedTransaction->reference
                );

                $treasuryAccounting->recordFailureRefund(
                    $lockedTransaction,
                    'electricity',
                    $refundTransaction,
                    'electricity_refund',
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
                'Electricity transaction rejected and the user wallet has been refunded successfully.'
            );


        } catch (\Throwable $exception) {

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }
}