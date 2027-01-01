@extends('layouts.admin')

@section('title', 'Admin Dashboard')
@section('description', 'BHK DataSelling administration dashboard.')

@section('content')

<div class="min-h-screen bg-slate-50">

    {{-- ============================================================
         ADMIN HEADER
    ============================================================= --}}



        @if(session('success'))

            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">

                <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>

                <div class="text-sm font-medium">
                    {{ session('success') }}
                </div>

            </div>

        @endif


        @if(session('error'))

            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">

                <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>

                <div class="text-sm font-medium">
                    {{ session('error') }}
                </div>

            </div>

        @endif





    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                <div>
                    <div class="flex items-center gap-3">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-900 text-white shadow-sm">
                            <i data-lucide="shield-check" class="h-5 w-5"></i>
                        </div>

                        <div>
                            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                                Admin Dashboard
                            </h1>

                            <p class="mt-1 text-sm text-slate-500">
                                Monitor your platform, users, wallets and transactions.
                            </p>
                        </div>

                    </div>
                </div>

                <div class="flex items-center gap-2">

                    <a
                        href="{{ route('admin.users.index') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800"
                    >
                        <i data-lucide="users" class="h-4 w-4"></i>
                        Manage Users
                    </a>

                </div>

            </div>

        </div>
    </div>
    


    {{-- ============================================================
         MAIN CONTENT
    ============================================================= --}}

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">


        {{-- ========================================================
             FLASH MESSAGES
        ========================================================= --}}

        

        {{-- ========================================================
             OVERVIEW CARDS
        ========================================================= --}}

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            {{-- Total Users --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Total Users
                        </p>

                        <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                            <span data-count-up data-count-value="{{ (float) $totalUsers }}" data-count-decimals="0">{{ number_format($totalUsers) }}</span>
                        </p>

                        <p class="mt-2 text-xs text-slate-500">
                            All registered accounts
                        </p>
                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <i data-lucide="users" class="h-5 w-5"></i>
                    </div>

                </div>

            </div>


            {{-- Customers --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Customers
                        </p>

                        <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                            <span data-count-up data-count-value="{{ (float) $totalCustomers }}" data-count-decimals="0">{{ number_format($totalCustomers) }}</span>
                        </p>

                        <p class="mt-2 text-xs text-slate-500">
                            Customer accounts
                        </p>
                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i data-lucide="user" class="h-5 w-5"></i>
                    </div>

                </div>

            </div>


            {{-- Agents --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Agents
                        </p>

                        <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                            <span data-count-up data-count-value="{{ (float) $totalAgents }}" data-count-decimals="0">{{ number_format($totalAgents) }}</span>
                        </p>

                        <p class="mt-2 text-xs text-slate-500">
                            Registered agents
                        </p>
                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                        <i data-lucide="briefcase-business" class="h-5 w-5"></i>
                    </div>

                </div>

            </div>


            {{-- Administrators --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Administrators
                        </p>

                        <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                            <span data-count-up data-count-value="{{ (float) $totalAdmins }}" data-count-decimals="0">{{ number_format($totalAdmins) }}</span>
                        </p>

                        <p class="mt-2 text-xs text-slate-500">
                            Admin accounts
                        </p>
                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <i data-lucide="shield" class="h-5 w-5"></i>
                    </div>

                </div>

            </div>

        </div>


        {{-- ========================================================
             FINANCIAL OVERVIEW
        ========================================================= --}}

        <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">

            {{-- Total Wallet Balance --}}
            <div class="rounded-2xl bg-slate-900 p-6 text-white shadow-sm">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm font-medium text-slate-300">
                            Total Wallet Balance
                        </p>

                        <p class="mt-3 text-3xl font-bold tracking-tight">
                            ₦<span data-count-up data-count-value="{{ (float) ($totalWalletBalance ?? 0) }}" data-count-decimals="2">{{ number_format((float) ($totalWalletBalance ?? 0), 2) }}</span>
                        </p>

                        <p class="mt-2 text-xs text-slate-400">
                            Combined balance across all wallets
                        </p>
                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/10">
                        <i data-lucide="wallet" class="h-6 w-6"></i>
                    </div>

                </div>

            </div>


            {{-- Total Credits --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Successful Credits
                        </p>

                        <p class="mt-3 text-3xl font-bold tracking-tight text-emerald-600">
                            ₦<span data-count-up data-count-value="{{ (float) $totalCredits }}" data-count-decimals="2">{{ number_format((float) $totalCredits, 2) }}</span>
                        </p>

                        <p class="mt-2 text-xs text-slate-500">
                            Successful money added to wallets
                        </p>
                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i data-lucide="trending-up" class="h-6 w-6"></i>
                    </div>

                </div>

            </div>


            {{-- Total Debits --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Successful Debits
                        </p>

                        <p class="mt-3 text-3xl font-bold tracking-tight text-red-600">
                            ₦<span data-count-up data-count-value="{{ (float) $totalDebits }}" data-count-decimals="2">{{ number_format((float) $totalDebits, 2) }}</span>
                        </p>

                        <p class="mt-2 text-xs text-slate-500">
                            Successful money deducted
                        </p>
                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-red-50 text-red-600">
                        <i data-lucide="trending-down" class="h-6 w-6"></i>
                    </div>

                </div>

            </div>

        </div>


        {{-- ========================================================
             CONFIRMED BUSINESS FINANCIALS
        ========================================================= --}}
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-semibold text-slate-900">Confirmed Business Financials</h2>
                    <p class="mt-1 text-sm text-slate-500">Successful service transactions recorded in NGN. Reversed entries are excluded.</p>
                </div>
                <span class="text-xs font-medium text-slate-500">All time · NGN</span>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Confirmed Sales</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">₦<span data-count-up data-count-value="{{ (float) ($financialSummary['sales'] ?? 0) }}" data-count-decimals="2">{{ number_format((float) ($financialSummary['sales'] ?? 0), 2) }}</span></p>
                    <p class="mt-1 text-xs text-slate-500"><span data-count-up data-count-value="{{ (float) ($financialSummary['entry_count'] ?? 0) }}" data-count-decimals="0">{{ number_format((int) ($financialSummary['entry_count'] ?? 0)) }}</span> successful entries</p>
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Verified Provider Costs</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">₦<span data-count-up data-count-value="{{ (float) ($financialSummary['verified_provider_costs'] ?? 0) }}" data-count-decimals="2">{{ number_format((float) ($financialSummary['verified_provider_costs'] ?? 0), 2) }}</span></p>
                    <p class="mt-1 text-xs text-slate-500">Only recorded, verified costs</p>
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Gross Profit — Known Costs</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-700">₦<span data-count-up data-count-value="{{ (float) ($financialSummary['gross_profit'] ?? 0) }}" data-count-decimals="2">{{ number_format((float) ($financialSummary['gross_profit'] ?? 0), 2) }}</span></p>
                    <p class="mt-1 text-xs text-slate-500">Excludes entries with unknown costs</p>
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Net Contribution — Known Costs</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-700">₦<span data-count-up data-count-value="{{ (float) ($financialSummary['net_profit'] ?? 0) }}" data-count-decimals="2">{{ number_format((float) ($financialSummary['net_profit'] ?? 0), 2) }}</span></p>
                    <p class="mt-1 text-xs text-slate-500">After recorded agent commissions</p>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 border-t border-slate-100 pt-4 text-sm">
                <p class="text-slate-600">
                    Verified cost entries:
                    <span class="font-semibold text-slate-900"><span data-count-up data-count-value="{{ (float) ($financialSummary['known_cost_entries'] ?? 0) }}" data-count-decimals="0">{{ number_format((int) ($financialSummary['known_cost_entries'] ?? 0)) }}</span></span>
                </p>
                <p class="text-amber-700">
                    Unknown provider cost:
                    <span class="font-semibold"><span data-count-up data-count-value="{{ (float) ($financialSummary['unknown_cost_entries'] ?? 0) }}" data-count-decimals="0">{{ number_format((int) ($financialSummary['unknown_cost_entries'] ?? 0)) }}</span> entries</span>
                </p>
            </div>

            @if(($financialSummary['unknown_cost_entries'] ?? 0) > 0)
                <p class="mt-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
                    Profit figures cover only successful entries with verified provider costs. They are not a complete profit figure while provider costs remain unknown.
                </p>
            @endif
        </section>

        {{-- ========================================================
             WALLET + TRANSACTION STATUS
        ========================================================= --}}

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">

            {{-- Wallet Status --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 p-5">

                    <div class="flex items-center justify-between">

                        <div>
                            <h2 class="font-semibold text-slate-900">
                                Wallet Overview
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Current wallet status across the platform.
                            </p>
                        </div>

                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                            <i data-lucide="wallet-cards" class="h-5 w-5"></i>
                        </div>

                    </div>

                </div>

                <div class="grid grid-cols-3 divide-x divide-slate-100">

                    <div class="p-5 text-center">
                        <p class="text-2xl font-bold text-slate-900">
                            <span data-count-up data-count-value="{{ (float) $totalWallets }}" data-count-decimals="0">{{ number_format($totalWallets) }}</span>
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Total
                        </p>
                    </div>

                    <div class="p-5 text-center">
                        <p class="text-2xl font-bold text-emerald-600">
                            <span data-count-up data-count-value="{{ (float) $activeWallets }}" data-count-decimals="0">{{ number_format($activeWallets) }}</span>
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Active
                        </p>
                    </div>

                    <div class="p-5 text-center">
                        <p class="text-2xl font-bold text-red-600">
                            <span data-count-up data-count-value="{{ (float) $inactiveWallets }}" data-count-decimals="0">{{ number_format($inactiveWallets) }}</span>
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Inactive
                        </p>
                    </div>

                </div>

            </div>


            {{-- Transaction Status --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 p-5">

                    <div class="flex items-center justify-between">

                        <div>
                            <h2 class="font-semibold text-slate-900">
                                Transaction Overview
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Current transaction processing status.
                            </p>
                        </div>

                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                            <i data-lucide="activity" class="h-5 w-5"></i>
                        </div>

                    </div>

                </div>

                <div class="grid grid-cols-2 divide-y divide-slate-100 sm:grid-cols-4 sm:divide-x sm:divide-y-0">

                    <div class="p-5 text-center">
                        <p class="text-2xl font-bold text-slate-900">
                            <span data-count-up data-count-value="{{ (float) $totalTransactions }}" data-count-decimals="0">{{ number_format($totalTransactions) }}</span>
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Total
                        </p>
                    </div>

                    <div class="p-5 text-center">
                        <p class="text-2xl font-bold text-emerald-600">
                            <span data-count-up data-count-value="{{ (float) $successfulTransactions }}" data-count-decimals="0">{{ number_format($successfulTransactions) }}</span>
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Successful
                        </p>
                    </div>

                    <div class="p-5 text-center">
                        <p class="text-2xl font-bold text-amber-600">
                            <span data-count-up data-count-value="{{ (float) $pendingTransactions }}" data-count-decimals="0">{{ number_format($pendingTransactions) }}</span>
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Pending
                        </p>
                    </div>

                    <div class="p-5 text-center">
                        <p class="text-2xl font-bold text-red-600">
                            <span data-count-up data-count-value="{{ (float) $failedTransactions }}" data-count-decimals="0">{{ number_format($failedTransactions) }}</span>
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Failed
                        </p>
                    </div>

                </div>

            </div>

        </div>


        {{-- ========================================================
             TODAY'S ACTIVITY
        ========================================================= --}}

        <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-100 p-5">

                <div class="flex items-center gap-3">

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <i data-lucide="calendar-days" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2 class="font-semibold text-slate-900">
                            Today's Activity
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Platform activity for {{ now()->format('d M Y') }}.
                        </p>
                    </div>

                </div>

            </div>

            <div class="grid grid-cols-1 divide-y sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4 lg:divide-x">

                <div class="p-5">
                    <p class="text-sm text-slate-500">
                        Transactions
                    </p>

                    <p class="mt-2 text-2xl font-bold text-slate-900">
                        <span data-count-up data-count-value="{{ (float) $todayTransactions }}" data-count-decimals="0">{{ number_format($todayTransactions) }}</span>
                    </p>
                </div>

                <div class="p-5">
                    <p class="text-sm text-slate-500">
                        Successful
                    </p>

                    <p class="mt-2 text-2xl font-bold text-emerald-600">
                        <span data-count-up data-count-value="{{ (float) $todaySuccessfulTransactions }}" data-count-decimals="0">{{ number_format($todaySuccessfulTransactions) }}</span>
                    </p>
                </div>

                <div class="p-5">
                    <p class="text-sm text-slate-500">
                        Credits
                    </p>

                    <p class="mt-2 text-2xl font-bold text-blue-600">
                        ₦<span data-count-up data-count-value="{{ (float) $todayCredits }}" data-count-decimals="2">{{ number_format((float) $todayCredits, 2) }}</span>
                    </p>
                </div>

                <div class="p-5">
                    <p class="text-sm text-slate-500">
                        Debits
                    </p>

                    <p class="mt-2 text-2xl font-bold text-red-600">
                        ₦<span data-count-up data-count-value="{{ (float) $todayDebits }}" data-count-decimals="2">{{ number_format((float) $todayDebits, 2) }}</span>
                    </p>
                </div>

            </div>

        </div>


        {{-- ========================================================
             RECENT USERS + RECENT TRANSACTIONS
        ========================================================= --}}

        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-5">

            {{-- Recent Users --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">

                <div class="flex items-center justify-between border-b border-slate-100 p-5">

                    <div>
                        <h2 class="font-semibold text-slate-900">
                            Recent Users
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Latest registered accounts.
                        </p>
                    </div>

                    <a
                        href="{{ route('admin.users.index') }}"
                        class="inline-flex items-center gap-1 text-sm font-semibold text-slate-700 hover:text-slate-900"
                    >
                        View all
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </a>

                </div>

                <div class="divide-y divide-slate-100">

                    @forelse($recentUsers as $user)

                        <div class="flex items-center gap-3 p-4">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-700">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>

                            <div class="min-w-0 flex-1">

                                <p class="truncate text-sm font-semibold text-slate-900">
                                    {{ $user->name }}
                                </p>

                                <p class="truncate text-xs text-slate-500">
                                    {{ $user->email }}
                                </p>

                            </div>

                            @php
                                $role = $user->role ?? 'customer';

                                $roleClasses = match ($role) {
                                    'admin' => 'bg-red-50 text-red-700 ring-red-600/10',
                                    'agent' => 'bg-violet-50 text-violet-700 ring-violet-600/10',
                                    default => 'bg-blue-50 text-blue-700 ring-blue-600/10',
                                };
                            @endphp

                            <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset {{ $roleClasses }}">
                                {{ $role }}
                            </span>

                        </div>

                    @empty

                        <div class="p-8 text-center">

                            <i data-lucide="users-round" class="mx-auto h-8 w-8 text-slate-300"></i>

                            <p class="mt-3 text-sm font-medium text-slate-500">
                                No users found.
                            </p>

                        </div>

                    @endforelse

                </div>

            </div>


            {{-- Recent Transactions --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-3">

                <div class="flex items-center justify-between border-b border-slate-100 p-5">

                    <div>
                        <h2 class="font-semibold text-slate-900">
                            Recent Transactions
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Latest wallet activity.
                        </p>
                    </div>

                    <a
                        href="{{ route('admin.wallet.transactions') }}"
                        class="inline-flex items-center gap-1 text-sm font-semibold text-slate-700 hover:text-slate-900"
                    >
                        View all
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </a>

                </div>

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-slate-100">

                        <thead class="bg-slate-50">

                            <tr>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    User
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Reference
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Type
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Amount
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Status
                                </th>

                            </tr>

                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">

                            @forelse($recentTransactions as $transaction)

                                <tr class="transition hover:bg-slate-50">

                                    <td class="whitespace-nowrap px-5 py-4">

                                        <div class="flex items-center gap-3">

                                            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-700">
                                                {{ strtoupper(substr(optional($transaction->user)->name ?? 'U', 0, 1)) }}
                                            </div>

                                            <div>

                                                <p class="max-w-[150px] truncate text-sm font-medium text-slate-900">
                                                    {{ optional($transaction->user)->name ?? 'Unknown User' }}
                                                </p>

                                                <p class="text-xs text-slate-500">
                                                    {{ $transaction->created_at?->format('d M, H:i') }}
                                                </p>

                                            </div>

                                        </div>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4">

                                        <span class="font-mono text-xs text-slate-600">
                                            {{ $transaction->reference }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4">

                                        @if($transaction->type === 'credit')

                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600">
                                                <i data-lucide="arrow-down-left" class="h-3.5 w-3.5"></i>
                                                Credit
                                            </span>

                                        @else

                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-red-600">
                                                <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                                                Debit
                                            </span>

                                        @endif

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-right">

                                        <span class="font-semibold {{ $transaction->type === 'credit' ? 'text-emerald-600' : 'text-red-600' }}">
                                            {{ $transaction->type === 'credit' ? '+' : '-' }}₦{{ number_format((float) $transaction->amount, 2) }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-right">

                                        @php
                                            $status = strtolower($transaction->status ?? 'pending');

                                            $statusClasses = match ($status) {
                                                'successful' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/10',
                                                'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/10',
                                                'failed', 'reversed' => 'bg-red-50 text-red-700 ring-red-600/10',
                                                default => 'bg-slate-50 text-slate-700 ring-slate-600/10',
                                            };
                                        @endphp

                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset {{ $statusClasses }}">
                                            {{ $status }}
                                        </span>

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="5" class="px-5 py-12 text-center">

                                        <i data-lucide="receipt" class="mx-auto h-9 w-9 text-slate-300"></i>

                                        <p class="mt-3 text-sm font-medium text-slate-500">
                                            No transactions yet.
                                        </p>

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        {{-- ========================================================
             QUICK ACTIONS
        ========================================================= --}}

        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

            <div class="mb-5">

                <h2 class="font-semibold text-slate-900">
                    Quick Actions
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Quickly access frequently used administration areas.
                </p>

            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">

                <a
                    href="{{ route('admin.users.index') }}"
                    class="group flex items-center gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-slate-300 hover:bg-slate-50"
                >

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-100">
                        <i data-lucide="users" class="h-5 w-5"></i>
                    </div>

                    <div>

                        <p class="text-sm font-semibold text-slate-900">
                            Manage Users
                        </p>

                        <p class="text-xs text-slate-500">
                            View and manage accounts
                        </p>

                    </div>

                </a>


                <a
                    href="{{ route('admin.data-plans.index') }}"
                    class="group flex items-center gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-slate-300 hover:bg-slate-50"
                >

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-100">
                        <i data-lucide="database" class="h-5 w-5"></i>
                    </div>

                    <div>

                        <p class="text-sm font-semibold text-slate-900">
                            Data Plans
                        </p>

                        <p class="text-xs text-slate-500">
                            Manage prices and commissions
                        </p>

                    </div>

                </a>


                <a
                    href="{{ route('admin.wallet.transactions') }}"
                    class="group flex items-center gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-slate-300 hover:bg-slate-50"
                >

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600 transition group-hover:bg-violet-100">
                        <i data-lucide="receipt-text" class="h-5 w-5"></i>
                    </div>

                    <div>

                        <p class="text-sm font-semibold text-slate-900">
                            Transactions
                        </p>

                        <p class="text-xs text-slate-500">
                            Review wallet activity
                        </p>

                    </div>

                </a>


                <a
                    href="{{ route('admin.wallet.index') }}"
                    class="group flex items-center gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-slate-300 hover:bg-slate-50"
                >

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 transition group-hover:bg-emerald-100">
                        <i data-lucide="wallet" class="h-5 w-5"></i>
                    </div>

                    <div>

                        <p class="text-sm font-semibold text-slate-900">
                            Wallet
                        </p>

                        <p class="text-xs text-slate-500">
                            Open wallet management
                        </p>

                    </div>

                </a>

            </div>

        </div>

    </main>

</div>


{{-- ================================================================
     LUCIDE ICON INITIALIZATION
================================================================ --}}

@push('scripts')

<script>
    document.addEventListener('DOMContentLoaded', function () {

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

    });
</script>

@endpush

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
