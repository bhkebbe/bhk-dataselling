@extends('layouts.admin')

@section('title', 'Wallet Transactions | BHK DataSelling')
@section('page-title', 'Wallet Transactions - Admin')
@section('description', 'Monitor customer wallet credits, debits and transaction statuses.')

@section('content')
<div class="min-h-screen bg-slate-50">

    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="mb-2 flex items-center gap-2 text-sm text-slate-500">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-900">Admin</a>
                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        <a href="{{ route('admin.wallet.index') }}" class="hover:text-slate-900">Wallets</a>
                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        <span class="text-slate-700">Transactions</span>
                    </div>

                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Wallet Transactions
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Review customer wallet credits, debits and transaction records.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.wallet.index') }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                        <i data-lucide="wallet" class="h-4 w-4"></i>
                        All Wallets
                    </a>

                    <a href="{{ route('admin.dashboard') }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700">
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Transactions Found</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">
                    {{ number_format($transactions->total()) }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Current Page</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">
                    {{ number_format($transactions->count()) }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Page Number</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">
                    {{ number_format($transactions->currentPage()) }}
                </p>
            </div>
        </div>

        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('admin.wallet.transactions') }}"
                  class="grid grid-cols-1 gap-3 md:grid-cols-4">

                <div class="md:col-span-2">
                    <label for="search" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Search transactions
                    </label>
                    <input id="search" name="search" type="search"
                           value="{{ $search }}"
                           placeholder="Reference, customer, email or description"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-100">
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Transaction status
                    </label>
                    <select id="status" name="status"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-slate-400">
                        <option value="all" @selected($status === 'all')>All statuses</option>
                        <option value="pending" @selected($status === 'pending')>Pending</option>
                        <option value="successful" @selected($status === 'successful')>Successful</option>
                        <option value="failed" @selected($status === 'failed')>Failed</option>
                        <option value="reversed" @selected($status === 'reversed')>Reversed</option>
                    </select>
                </div>

                <div>
                    <label for="type" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Transaction type
                    </label>
                    <select id="type" name="type"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-slate-400">
                        <option value="all" @selected(request('type', 'all') === 'all')>All types</option>
                        <option value="credit" @selected(request('type') === 'credit')>Credit</option>
                        <option value="debit" @selected(request('type') === 'debit')>Debit</option>
                    </select>
                </div>

                <div class="flex flex-wrap gap-2 md:col-span-4">
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Search
                    </button>

                    <a href="{{ route('admin.wallet.transactions') }}"
                       class="inline-flex items-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Clear filters
                    </a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Transaction Records</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Wallet transaction history matching your filters.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Customer</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Reference</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Type / Category</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Amount</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Balance Before</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Balance After</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Date</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($transactions as $transaction)
                            <tr class="transition hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="text-sm font-semibold text-slate-900">
                                        {{ optional($transaction->user)->name ?? 'User unavailable' }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ optional($transaction->user)->email ?? '—' }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="text-sm font-semibold text-slate-800">
                                        {{ $transaction->reference }}
                                    </p>
                                    @if ($transaction->external_reference)
                                        <p class="mt-1 text-xs text-slate-500">
                                            External: {{ $transaction->external_reference }}
                                        </p>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    @php
                                        $transactionType = strtolower((string) $transaction->type);
                                    @endphp
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $transactionType === 'credit' ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700' }}">
                                        {{ ucfirst($transactionType) }}
                                    </span>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $transaction->category ?: '—' }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-bold tabular-nums {{ $transactionType === 'credit' ? 'text-emerald-700' : 'text-slate-900' }}">
                                    {{ $transactionType === 'credit' ? '+' : '−' }}₦{{ number_format((float) $transaction->amount, 2) }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm tabular-nums text-slate-600">
                                    ₦{{ number_format((float) $transaction->balance_before, 2) }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold tabular-nums text-slate-900">
                                    ₦{{ number_format((float) $transaction->balance_after, 2) }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    @php
                                        $transactionStatus = strtolower((string) $transaction->status);
                                        $statusClasses = [
                                            'successful' => 'bg-emerald-50 text-emerald-700',
                                            'pending' => 'bg-amber-50 text-amber-700',
                                            'failed' => 'bg-red-50 text-red-700',
                                            'reversed' => 'bg-slate-100 text-slate-700',
                                        ];
                                    @endphp
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses[$transactionStatus] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ ucfirst($transactionStatus ?: 'Unknown') }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">
                                    {{ $transaction->created_at?->format('d M Y, h:i A') ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center">
                                    <i data-lucide="receipt-text" class="mx-auto h-9 w-9 text-slate-300"></i>
                                    <p class="mt-3 text-sm font-semibold text-slate-700">No transactions found</p>
                                    <p class="mt-1 text-sm text-slate-500">
                                        Try changing your search or filters.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transactions->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
