<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgentDashboardController extends Controller
{
    /**
     * Display the agent dashboard.
     */
    public function index(
        Request $request,
        WalletService $walletService
    ): View {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Agent Wallet
        |--------------------------------------------------------------------------
        |
        | Every agent should have a wallet automatically.
        |
        */
        $wallet = $walletService->createWallet($user);

        $walletBalance = (float) $wallet->balance;

        /*
        |--------------------------------------------------------------------------
        | Recent Transactions
        |--------------------------------------------------------------------------
        */

        $transactions = $wallet->transactions()
            ->latest()
            ->take(10)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Transaction Statistics
        |--------------------------------------------------------------------------
        */

        $totalTransactions = $wallet->transactions()->count();

        $successfulTransactions = $wallet->transactions()
            ->where('status', 'successful')
            ->count();

        $pendingTransactions = $wallet->transactions()
            ->where('status', 'pending')
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Wallet Credit / Debit Totals
        |--------------------------------------------------------------------------
        */

        $totalCredits = $wallet->transactions()
            ->where('type', 'credit')
            ->where('status', 'successful')
            ->sum('amount');

        $totalDebits = $wallet->transactions()
            ->where('type', 'debit')
            ->where('status', 'successful')
            ->sum('amount');

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        return view('agent.dashboard', compact(
            'user',
            'wallet',
            'walletBalance',
            'transactions',
            'totalTransactions',
            'successfulTransactions',
            'pendingTransactions',
            'totalCredits',
            'totalDebits'
        ));
    }
}
