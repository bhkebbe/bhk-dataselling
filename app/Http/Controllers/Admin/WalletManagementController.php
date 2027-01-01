<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', 'all');

        $transactions = WalletTransaction::query()
            ->with(['user', 'wallet'])
            ->when(
                in_array($status, ['pending', 'successful', 'failed', 'reversed']),
                fn ($query) => $query->where('status', $status)
            )
            ->when($request->input('type') === 'credit', fn ($query) => $query->where('type', 'credit'))
            ->when($request->input('type') === 'debit', fn ($query) => $query->where('type', 'debit'))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.wallet.transactions', compact(
            'transactions',
            'search',
            'status'
        ));
    }

    public function wallets(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', 'all');

        $wallets = Wallet::query()
            ->with('user')
            ->when(
                in_array($status, ['active', 'suspended', 'locked']),
                fn ($query) => $query->where('status', $status)
            )
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.wallet.index', compact(
            'wallets',
            'search',
            'status'
        ));
    }
}
