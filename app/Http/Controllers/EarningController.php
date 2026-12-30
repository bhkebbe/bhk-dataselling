<?php

namespace App\Http\Controllers;

use App\Models\Earning;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EarningController extends Controller
{
    /**
     * Display the logged-in user's earnings.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Get this user's earnings
        |--------------------------------------------------------------------------
        |
        | The earnings table uses agent_id to identify the user
        | who received the commission.
        |
        */

        $earningsQuery = Earning::query()
            ->where('agent_id', $user->id);

        /*
        |--------------------------------------------------------------------------
        | Earnings Summary
        |--------------------------------------------------------------------------
        */

        $totalEarnings = (clone $earningsQuery)
            ->where('status', 'successful')
            ->sum('commission_amount');

        $todayEarnings = (clone $earningsQuery)
            ->where('status', 'successful')
            ->whereDate('created_at', today())
            ->sum('commission_amount');

        $totalTransactions = (clone $earningsQuery)
            ->where('status', 'successful')
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Earnings List
        |--------------------------------------------------------------------------
        */

        $earnings = $earningsQuery
            ->latest()
            ->paginate(20)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | ROLE-BASED VIEW
        |--------------------------------------------------------------------------
        |
        | Customer keeps:
        | resources/views/earnings/index.blade.php
        |
        | Agent gets:
        | resources/views/agent/earnings/index.blade.php
        |
        */

        $view = $user->role === 'agent'
            ? 'agent.earnings.index'
            : 'earnings.index';

        return view($view, compact(
            'user',
            'earnings',
            'totalEarnings',
            'todayEarnings',
            'totalTransactions'
        ));
    }
}
