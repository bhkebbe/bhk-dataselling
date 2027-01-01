@extends('layouts.admin')

@section('title', 'Wallet Management | BHK DataSelling')
@section('page-title', 'Wallet Management - Admin')
@section('description', 'View and monitor customer wallet balances and statuses.')

@section('content')
<div class="min-h-screen bg-slate-50">

    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="mb-2 flex items-center gap-2 text-sm text-slate-500">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-900">Admin</a>
                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        <span class="text-slate-700">Wallets</span>
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Wallet Management
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Monitor customer wallet balances and account statuses.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.dashboard') }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        Dashboard
                    </a>
                    <a href="{{ route('admin.wallet.transactions') }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700">
                        <i data-lucide="receipt-text" class="h-4 w-4"></i>
                        Wallet Transactions
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

        @if (session('success'))
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Wallets Found</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">
                    {{ number_format($wallets->total()) }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Current Page</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">
                    {{ number_format($wallets->count()) }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Page Number</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">
                    {{ number_format($wallets->currentPage()) }}
                </p>
            </div>
        </div>

        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('admin.wallet.index') }}"
                  class="grid grid-cols-1 gap-3 md:grid-cols-3">

                <div class="md:col-span-2">
                    <label for="search" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Search customer
                    </label>
                    <input id="search" name="search" type="search"
                           value="{{ $search }}"
                           placeholder="Name, email or phone number"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-100">
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Wallet status
                    </label>
                    <select id="status" name="status"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-slate-400">
                        <option value="all" @selected($status === 'all')>All statuses</option>
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="suspended" @selected($status === 'suspended')>Suspended</option>
                        <option value="locked" @selected($status === 'locked')>Locked</option>
                    </select>
                </div>

                <div class="flex flex-wrap gap-2 md:col-span-3">
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Search
                    </button>
                    <a href="{{ route('admin.wallet.index') }}"
                       class="inline-flex items-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Clear filters
                    </a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Customer Wallets</h2>
                <p class="mt-1 text-sm text-slate-500">Wallet records matching your filters.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Customer</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Phone</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Balance</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Created</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($wallets as $wallet)
                            <tr class="transition hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="text-sm font-semibold text-slate-900">
                                        {{ optional($wallet->user)->name ?? 'User unavailable' }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ optional($wallet->user)->email ?? '—' }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                    {{ optional($wallet->user)->phone ?? '—' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-bold tabular-nums text-slate-900">
                                    ₦{{ number_format((float) $wallet->balance, 2) }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    @php
                                        $statusClasses = [
                                            'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                                            'suspended' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                            'locked' => 'bg-red-50 text-red-700 ring-red-600/20',
                                        ];
                                        $walletStatus = strtolower((string) $wallet->status);
                                    @endphp
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClasses[$walletStatus] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">
                                        {{ ucfirst($walletStatus ?: 'Unknown') }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">
                                    {{ $wallet->created_at?->format('d M Y, h:i A') ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center">
                                    <i data-lucide="wallet" class="mx-auto h-9 w-9 text-slate-300"></i>
                                    <p class="mt-3 text-sm font-semibold text-slate-700">No wallets found</p>
                                    <p class="mt-1 text-sm text-slate-500">Try changing your search or status filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($wallets->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $wallets->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
