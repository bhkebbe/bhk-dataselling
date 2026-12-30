<?php

namespace App\Http\Controllers;

use App\Models\AirtimeToCashTransaction;
use App\Models\AirtimeTransaction;
use App\Models\DataTransaction;
use App\Models\ElectricityTransaction;
use App\Models\WalletFunding;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Customer dashboard.
     */
    public function index(
        Request $request,
        WalletService $walletService
    ): View {

        // Currently authenticated customer
        $user = $request->user();

        // Get or create customer's wallet
        $wallet = $walletService->createWallet($user);


        /*
        |--------------------------------------------------------------------------
        | Latest Wallet Transactions
        |--------------------------------------------------------------------------
        */

        $transactions = $wallet->transactions()
            ->latest()
            ->take(10)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Wallet Transaction Statistics
        |--------------------------------------------------------------------------
        */

        $walletTransactions = $wallet->transactions();

        $totalWalletTransactions = $walletTransactions->count();

        $successfulWalletTransactions = $walletTransactions
            ->where('status', 'successful')
            ->count();

        $pendingWalletTransactions = $walletTransactions
            ->where('status', 'pending')
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Service Transaction Statistics
        |--------------------------------------------------------------------------
        */

        // Airtime
        $totalAirtimeTransactions = AirtimeTransaction::where(
            'user_id',
            $user->id
        )->count();

        $successfulAirtimeTransactions = AirtimeTransaction::where(
            'user_id',
            $user->id
        )
            ->where('status', 'successful')
            ->count();

        $pendingAirtimeTransactions = AirtimeTransaction::where(
            'user_id',
            $user->id
        )
            ->where('status', 'pending')
            ->count();


        // Data
        $totalDataTransactions = DataTransaction::where(
            'user_id',
            $user->id
        )->count();

        $successfulDataTransactions = DataTransaction::where(
            'user_id',
            $user->id
        )
            ->where('status', 'successful')
            ->count();

        $pendingDataTransactions = DataTransaction::where(
            'user_id',
            $user->id
        )
            ->where('status', 'pending')
            ->count();


        // Airtime-to-Cash
        $totalAirtimeToCashTransactions =
            AirtimeToCashTransaction::where(
                'user_id',
                $user->id
            )->count();

        $successfulAirtimeToCashTransactions =
            AirtimeToCashTransaction::where(
                'user_id',
                $user->id
            )
            ->where('status', 'successful')
            ->count();

        $pendingAirtimeToCashTransactions =
            AirtimeToCashTransaction::where(
                'user_id',
                $user->id
            )
            ->where('status', 'pending')
            ->count();


        // Electricity
        $totalElectricityTransactions = ElectricityTransaction::where(
            'user_id',
            $user->id
        )->count();

        $successfulElectricityTransactions = ElectricityTransaction::where(
            'user_id',
            $user->id
        )
            ->where('status', 'successful')
            ->count();

        $pendingElectricityTransactions = ElectricityTransaction::where(
            'user_id',
            $user->id
        )
            ->where('status', 'pending')
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Wallet Funding Statistics
        |--------------------------------------------------------------------------
        */

        $totalWalletFundings = WalletFunding::where(
            'user_id',
            $user->id
        )->count();

        $successfulWalletFundings = WalletFunding::where(
            'user_id',
            $user->id
        )
            ->where('status', 'successful')
            ->count();

        $pendingWalletFundings = WalletFunding::where(
            'user_id',
            $user->id
        )
            ->where('status', 'pending')
            ->count();


        /*
        |--------------------------------------------------------------------------
        | General Transaction Statistics
        |--------------------------------------------------------------------------
        */

        $totalTransactions =
            $totalWalletFundings
            + $totalAirtimeTransactions
            + $totalDataTransactions
            + $totalAirtimeToCashTransactions
            + $totalElectricityTransactions;


        $successfulTransactions =
            $successfulWalletFundings
            + $successfulAirtimeTransactions
            + $successfulDataTransactions
            + $successfulAirtimeToCashTransactions
            + $successfulElectricityTransactions;


        $pendingTransactions =
            $pendingWalletFundings
            + $pendingAirtimeTransactions
            + $pendingDataTransactions
            + $pendingAirtimeToCashTransactions
            + $pendingElectricityTransactions;


        /*
        |--------------------------------------------------------------------------
        | Total Money Credited
        |--------------------------------------------------------------------------
        */

        $totalCredits = $wallet->transactions()
            ->where('type', 'credit')
            ->where('status', 'successful')
            ->sum('amount');


        /*
        |--------------------------------------------------------------------------
        | Total Money Spent
        |--------------------------------------------------------------------------
        */

        $totalDebits = $wallet->transactions()
            ->where('type', 'debit')
            ->where('status', 'successful')
            ->sum('amount');


        /*
        |--------------------------------------------------------------------------
        | Dashboard View
        |--------------------------------------------------------------------------
        */

        return view('dashboard', compact(
            'user',
            'wallet',
            'transactions',

            'totalTransactions',
            'successfulTransactions',
            'pendingTransactions',

            'totalWalletTransactions',
            'successfulWalletTransactions',
            'pendingWalletTransactions',

            'totalAirtimeTransactions',
            'successfulAirtimeTransactions',
            'pendingAirtimeTransactions',

            'totalDataTransactions',
            'successfulDataTransactions',
            'pendingDataTransactions',

            'totalAirtimeToCashTransactions',
            'successfulAirtimeToCashTransactions',
            'pendingAirtimeToCashTransactions',

            'totalElectricityTransactions',
            'successfulElectricityTransactions',
            'pendingElectricityTransactions',

            'totalWalletFundings',
            'successfulWalletFundings',
            'pendingWalletFundings',

            'totalCredits',
            'totalDebits'
        ));
    }
}
