<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessFinancialEntry;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index(): View
    {
        /*
        |--------------------------------------------------------------------------
        | USER STATISTICS
        |--------------------------------------------------------------------------
        */

        $totalUsers = User::count();

        $totalCustomers = User::where('role', 'customer')->count();

        $totalAgents = User::where('role', 'agent')->count();

        $totalAdmins = User::where('role', 'admin')->count();


        /*
        |--------------------------------------------------------------------------
        | WALLET STATISTICS
        |--------------------------------------------------------------------------
        */

        $totalWallets = Wallet::count();

        $activeWallets = Wallet::where('status', 'active')->count();

        $inactiveWallets = Wallet::where('status', '!=', 'active')->count();

        $totalWalletBalance = Wallet::sum('balance');


        /*
        |--------------------------------------------------------------------------
        | TRANSACTION STATISTICS
        |--------------------------------------------------------------------------
        */

        $totalTransactions = WalletTransaction::count();

        $successfulTransactions = WalletTransaction::where(
            'status',
            'successful'
        )->count();

        $pendingTransactions = WalletTransaction::where(
            'status',
            'pending'
        )->count();

        $failedTransactions = WalletTransaction::whereIn(
            'status',
            ['failed', 'reversed']
        )->count();


        /*
        |--------------------------------------------------------------------------
        | CREDIT / DEBIT TOTALS
        |--------------------------------------------------------------------------
        */

        $totalCredits = WalletTransaction::where('type', 'credit')
            ->where('status', 'successful')
            ->sum('amount');

        $totalDebits = WalletTransaction::where('type', 'debit')
            ->where('status', 'successful')
            ->sum('amount');


        /*
        |--------------------------------------------------------------------------
        | TODAY'S TRANSACTIONS
        |--------------------------------------------------------------------------
        */

        $todayTransactions = WalletTransaction::whereDate(
            'created_at',
            today()
        )->count();

        $todaySuccessfulTransactions = WalletTransaction::whereDate(
            'created_at',
            today()
        )
            ->where('status', 'successful')
            ->count();

        $todayCredits = WalletTransaction::whereDate(
            'created_at',
            today()
        )
            ->where('type', 'credit')
            ->where('status', 'successful')
            ->sum('amount');

        $todayDebits = WalletTransaction::whereDate(
            'created_at',
            today()
        )
            ->where('type', 'debit')
            ->where('status', 'successful')
            ->sum('amount');


        /*
        |--------------------------------------------------------------------------
        | RECENT USERS
        |--------------------------------------------------------------------------
        */

        $recentUsers = User::latest()
            ->take(5)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | RECENT TRANSACTIONS
        |--------------------------------------------------------------------------
        */

        $recentTransactions = WalletTransaction::with('user')
            ->latest()
            ->take(10)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | CONFIRMED BUSINESS FINANCIALS (NGN)
        |--------------------------------------------------------------------------
        */

        $financialSummary = BusinessFinancialEntry::successful()
            ->where('currency', 'NGN')
            ->selectRaw('COUNT(*) as entry_count')
            ->selectRaw('COALESCE(SUM(sales_amount), 0) as sales')
            ->selectRaw('COALESCE(SUM(provider_cost), 0) as verified_provider_costs')
            ->selectRaw('COALESCE(SUM(gross_profit), 0) as gross_profit')
            ->selectRaw('COALESCE(SUM(net_profit), 0) as net_profit')
            ->selectRaw('SUM(CASE WHEN provider_cost IS NOT NULL THEN 1 ELSE 0 END) as known_cost_entries')
            ->selectRaw('SUM(CASE WHEN provider_cost IS NULL THEN 1 ELSE 0 END) as unknown_cost_entries')
            ->first();

        $financialSummary = (array) $financialSummary;

        /*
        |--------------------------------------------------------------------------
        | SEND DATA TO DASHBOARD
        |--------------------------------------------------------------------------
        */

        return view('admin.dashboard', compact(
            'financialSummary',
            'totalUsers',
            'totalCustomers',
            'totalAgents',
            'totalAdmins',

            'totalWallets',
            'activeWallets',
            'inactiveWallets',
            'totalWalletBalance',

            'totalTransactions',
            'successfulTransactions',
            'pendingTransactions',
            'failedTransactions',

            'totalCredits',
            'totalDebits',

            'todayTransactions',
            'todaySuccessfulTransactions',
            'todayCredits',
            'todayDebits',

            'recentUsers',
            'recentTransactions'
        ));
    }
}