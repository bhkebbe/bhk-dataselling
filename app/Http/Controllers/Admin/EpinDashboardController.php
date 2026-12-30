<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EpinInventory;
use App\Models\EpinProduct;
use App\Models\EpinTransaction;
use Illuminate\View\View;

class EpinDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_transactions' => EpinTransaction::count(),
            'pending_transactions' => EpinTransaction::where(
                'status',
                'pending'
            )->count(),
            'total_products' => EpinProduct::count(),
            'available_stock' => EpinInventory::where(
                'status',
                'available'
            )->count(),
        ];

        $recentTransactions = EpinTransaction::query()
            ->with(['user', 'product'])
            ->latest()
            ->limit(8)
            ->get();

        return view(
            'admin.epin.dashboard',
            compact('stats', 'recentTransactions')
        );
    }
}
