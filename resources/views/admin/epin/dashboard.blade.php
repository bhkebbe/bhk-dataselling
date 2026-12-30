@extends('layouts.admin')

@section('title', 'E-PIN Management')
@section('page-title', 'E-PIN Management')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-gray-500">
                Manage examination PIN products, transactions and inventory.
            </p>
            <h2 class="mt-1 text-xl font-semibold text-gray-900">
                E-PIN Overview
            </h2>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.epin.index') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                <i data-lucide="receipt" class="h-4 w-4"></i>
                Transactions
            </a>

            <a href="{{ route('admin.epin-products.index') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                <i data-lucide="package" class="h-4 w-4"></i>
                Products
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-gray-500">Total Transactions</span>
                <span class="rounded-xl bg-indigo-50 p-2.5 text-indigo-600">
                    <i data-lucide="receipt" class="h-5 w-5"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-gray-900">
                <span data-count-up data-count-value="{{ (float) $stats['total_transactions'] }}" data-count-decimals="0">{{ number_format($stats['total_transactions']) }}</span>
            </p>
            <p class="mt-1 text-xs text-gray-500">All recorded E-PIN transactions</p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-gray-500">Pending Transactions</span>
                <span class="rounded-xl bg-amber-50 p-2.5 text-amber-600">
                    <i data-lucide="clock-3" class="h-5 w-5"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-gray-900">
                <span data-count-up data-count-value="{{ (float) $stats['pending_transactions'] }}" data-count-decimals="0">{{ number_format($stats['pending_transactions']) }}</span>
            </p>
            <p class="mt-1 text-xs text-gray-500">Awaiting resolution</p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-gray-500">Products</span>
                <span class="rounded-xl bg-sky-50 p-2.5 text-sky-600">
                    <i data-lucide="package" class="h-5 w-5"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-gray-900">
                <span data-count-up data-count-value="{{ (float) $stats['total_products'] }}" data-count-decimals="0">{{ number_format($stats['total_products']) }}</span>
            </p>
            <p class="mt-1 text-xs text-gray-500">Registered E-PIN products</p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-gray-500">Available PIN Stock</span>
                <span class="rounded-xl bg-emerald-50 p-2.5 text-emerald-600">
                    <i data-lucide="warehouse" class="h-5 w-5"></i>
                </span>
            </div>
            <p class="mt-4 text-3xl font-bold text-gray-900">
                <span data-count-up data-count-value="{{ (float) $stats['available_stock'] }}" data-count-decimals="0">{{ number_format($stats['available_stock']) }}</span>
            </p>
            <p class="mt-1 text-xs text-gray-500">Inventory marked as available</p>
        </div>

    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm xl:col-span-2">
            <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-semibold text-gray-900">Recent Transactions</h3>
                    <p class="mt-1 text-sm text-gray-500">Latest E-PIN purchase activity</p>
                </div>

                <a href="{{ route('admin.epin.index') }}"
                   class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-800">
                    View all
                    <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                            <th class="px-3 py-3 font-medium">Reference</th>
                            <th class="px-3 py-3 font-medium">Customer</th>
                            <th class="px-3 py-3 font-medium">Product</th>
                            <th class="px-3 py-3 font-medium">Amount</th>
                            <th class="px-3 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($recentTransactions as $transaction)
                            @php
                                $statusClasses = match ($transaction->status) {
                                    'pending' => 'bg-amber-50 text-amber-700',
                                    'delivered', 'successful', 'completed' => 'bg-emerald-50 text-emerald-700',
                                    'reversed', 'failed' => 'bg-rose-50 text-rose-700',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-3 py-3 font-medium text-gray-800">
                                    {{ $transaction->reference }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-gray-600">
                                    {{ $transaction->user?->name ?? 'Unknown user' }}
                                </td>
                                <td class="px-3 py-3 text-gray-600">
                                    {{ $transaction->product?->name ?? $transaction->product ?? 'E-PIN' }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 font-medium text-gray-800">
                                    ₦{{ number_format((float) $transaction->amount, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClasses }}">
                                        {{ ucfirst($transaction->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-10 text-center">
                                    <div class="flex flex-col items-center gap-2 text-gray-400">
                                        <i data-lucide="receipt" class="h-8 w-8"></i>
                                        <p class="text-sm">No E-PIN transactions recorded yet.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-gray-900">Catalogue Management</h3>
            <p class="mt-1 text-sm text-gray-500">
                Manage the examination categories and products available to customers.
            </p>

            <div class="mt-5 space-y-3">
                <a href="{{ route('admin.epin-exam-types.index') }}"
                   class="flex items-center justify-between rounded-xl border border-gray-100 p-3 transition hover:border-indigo-200 hover:bg-indigo-50/50">
                    <span class="flex items-center gap-3">
                        <span class="rounded-lg bg-indigo-50 p-2 text-indigo-600">
                            <i data-lucide="graduation-cap" class="h-5 w-5"></i>
                        </span>
                        <span>
                            <span class="block text-sm font-medium text-gray-800">Examination Types</span>
                            <span class="block text-xs text-gray-500">Manage examination categories</span>
                        </span>
                    </span>
                    <i data-lucide="chevron-right" class="h-4 w-4 text-gray-400"></i>
                </a>

                <a href="{{ route('admin.epin-product-types.index') }}"
                   class="flex items-center justify-between rounded-xl border border-gray-100 p-3 transition hover:border-indigo-200 hover:bg-indigo-50/50">
                    <span class="flex items-center gap-3">
                        <span class="rounded-lg bg-sky-50 p-2 text-sky-600">
                            <i data-lucide="layers" class="h-5 w-5"></i>
                        </span>
                        <span>
                            <span class="block text-sm font-medium text-gray-800">Product Types</span>
                            <span class="block text-xs text-gray-500">Manage catalogue product types</span>
                        </span>
                    </span>
                    <i data-lucide="chevron-right" class="h-4 w-4 text-gray-400"></i>
                </a>

                <a href="{{ route('admin.epin-products.index') }}"
                   class="flex items-center justify-between rounded-xl border border-gray-100 p-3 transition hover:border-indigo-200 hover:bg-indigo-50/50">
                    <span class="flex items-center gap-3">
                        <span class="rounded-lg bg-emerald-50 p-2 text-emerald-600">
                            <i data-lucide="package" class="h-5 w-5"></i>
                        </span>
                        <span>
                            <span class="block text-sm font-medium text-gray-800">E-PIN Products</span>
                            <span class="block text-xs text-gray-500">Manage products and pricing</span>
                        </span>
                    </span>
                    <i data-lucide="chevron-right" class="h-4 w-4 text-gray-400"></i>
                </a>
            </div>

            <div class="mt-5 space-y-3">
                <a href="{{ route('admin.epin-inventory.create') }}"
                   class="flex items-center justify-between rounded-xl border border-indigo-100 bg-indigo-50/50 p-3 transition hover:border-indigo-300 hover:bg-indigo-50">
                    <span class="flex items-center gap-3">
                        <span class="rounded-lg bg-indigo-100 p-2 text-indigo-700">
                            <i data-lucide="upload" class="h-5 w-5"></i>
                        </span>
                        <span>
                            <span class="block text-sm font-medium text-gray-800">Import Inventory</span>
                            <span class="block text-xs text-gray-500">Receive and securely import PIN stock</span>
                        </span>
                    </span>
                    <i data-lucide="chevron-right" class="h-4 w-4 text-gray-400"></i>
                </a>

                <a href="{{ route('admin.epin-inventory.index') }}"
                   class="flex items-center justify-between rounded-xl border border-gray-100 p-3 transition hover:border-indigo-200 hover:bg-indigo-50/50">
                    <span class="flex items-center gap-3">
                        <span class="rounded-lg bg-sky-50 p-2 text-sky-600">
                            <i data-lucide="warehouse" class="h-5 w-5"></i>
                        </span>
                        <span>
                            <span class="block text-sm font-medium text-gray-800">Stock Batch History</span>
                            <span class="block text-xs text-gray-500">Review imports and rejected rows</span>
                        </span>
                    </span>
                    <i data-lucide="chevron-right" class="h-4 w-4 text-gray-400"></i>
                </a>
            </div>
        </div>

    </div>
</div>
<script>
(function () {
    'use strict';

    function animateDashboardCounters() {
        const counters = document.querySelectorAll('[data-count-up]:not([data-count-started])');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        counters.forEach(function (counter) {
            const target = Number(counter.dataset.countValue);
            const decimals = Number(counter.dataset.countDecimals || 0);

            if (!Number.isFinite(target)) return;

            counter.dataset.countStarted = 'true';

            const formatter = new Intl.NumberFormat('en-NG', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            });

            if (reducedMotion || target === 0) {
                counter.textContent = formatter.format(target);
                return;
            }

            const duration = 1400;
            const startTime = performance.now();

            counter.textContent = formatter.format(0);

            function update(now) {
                const progress = Math.min((now - startTime) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 4);
                const current = target * eased;

                counter.textContent = formatter.format(
                    progress === 1 ? target : current
                );

                if (progress < 1) {
                    requestAnimationFrame(update);
                }
            }

            requestAnimationFrame(update);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', animateDashboardCounters, { once: true });
    } else {
        animateDashboardCounters();
    }
})();
</script>
@endsection
