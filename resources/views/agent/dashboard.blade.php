@extends('layouts.agent')

@section('title', 'Agent Dashboard')

@section('description', 'BHK DataSelling Agent Dashboard')

@section('content')

<div class="min-h-screen bg-slate-50">

 

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

        {{-- Success Message --}}
        @if(session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        {{-- Error Message --}}
        @if(session('error'))
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ session('error') }}
            </div>
        @endif


        {{-- Wallet Card --}}
        <section class="mb-8 overflow-hidden rounded-3xl bg-slate-900 shadow-lg">

            <div class="p-6 sm:p-8">

                <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-300">
                            Available Wallet Balance
                        </p>

                        <div class="mt-2 flex items-baseline gap-2">

                            <span class="text-3xl font-bold tracking-tight text-white sm:text-4xl">
                                ₦<span data-count-up data-count-value="{{ (float) $walletBalance }}" data-count-decimals="2">{{ number_format($walletBalance, 2) }}</span>
                            </span>

                        </div>

                        <p class="mt-3 text-sm text-slate-400">
                            Available funds for your digital service transactions.
                        </p>

                    </div>


                    <div class="flex flex-wrap gap-3">

                        <button type="button" onclick="openAgentDashboardFundWalletModal()"
                            class="inline-flex items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-semibold text-slate-900 transition hover:bg-slate-100"
                        >Fund Wallet</button>

                        <a
                            href="{{ route('agent.wallet') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-white/20 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10"
                        >
                            View Wallet
                        </a>

                    </div>

                </div>

            </div>

        </section>


        {{-- Statistics --}}
        <section class="mb-10">

            <div class="mb-4">
                <h2 class="text-xl font-bold text-slate-900">
                    Account Overview
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    A quick summary of your agent account activity.
                </p>
            </div>


            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

                {{-- Total Transactions --}}
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">

                    <p class="text-sm font-medium text-slate-500">
                        Total Transactions
                    </p>

                    <p class="mt-2 text-2xl font-bold text-slate-900">
                        <span data-count-up data-count-value="{{ (float) $totalTransactions }}" data-count-decimals="0">{{ number_format($totalTransactions) }}</span>
                    </p>

                </div>


                {{-- Successful --}}
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">

                    <p class="text-sm font-medium text-slate-500">
                        Successful
                    </p>

                    <p class="mt-2 text-2xl font-bold text-emerald-600">
                        <span data-count-up data-count-value="{{ (float) $successfulTransactions }}" data-count-decimals="0">{{ number_format($successfulTransactions) }}</span>
                    </p>

                </div>


                {{-- Pending --}}
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">

                    <p class="text-sm font-medium text-slate-500">
                        Pending
                    </p>

                    <p class="mt-2 text-2xl font-bold text-amber-600">
                        <span data-count-up data-count-value="{{ (float) $pendingTransactions }}" data-count-decimals="0">{{ number_format($pendingTransactions) }}</span>
                    </p>

                </div>


                {{-- Total Debits --}}
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">

                    <p class="text-sm font-medium text-slate-500">
                        Total Spending
                    </p>

                    <p class="mt-2 text-2xl font-bold text-slate-900">
                        ₦<span data-count-up data-count-value="{{ (float) $totalDebits }}" data-count-decimals="2">{{ number_format((float) $totalDebits, 2) }}</span>
                    </p>

                </div>

            </div>

        </section>


        {{-- Agent Services --}}
        <section class="mb-10">

            <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">

                <div>

                    <h2 class="text-xl font-bold text-slate-900">
                        Agent Services
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Access the digital services available to your agent account.
                    </p>

                </div>

            </div>


            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">

                {{-- Airtime --}}
                <a
                    href="{{ route('airtime') }}"
                    class="group rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 transition duration-200 hover:-translate-y-1 hover:shadow-lg"
                >

                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-orange-50 text-orange-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M9 22h6a2 2 0 002-2V4a2 2 0 00-2-2H9a2 2 0 00-2 2v16a2 2 0 002 2z"/>
                        </svg>
                    </div>

                    <h3 class="font-bold text-slate-900 group-hover:text-indigo-600">
                        Airtime
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Purchase airtime for customers across supported networks.
                    </p>

                </a>


                {{-- Data --}}
                <a
                    href="{{ route('data') }}"
                    class="group rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 transition duration-200 hover:-translate-y-1 hover:shadow-lg"
                >

                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m-4-4v14m-8-5l4 4 4-4"/>
                        </svg>
                    </div>

                    <h3 class="font-bold text-slate-900 group-hover:text-indigo-600">
                        Data
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Purchase data bundles for all supported networks.
                    </p>

                </a>


                {{-- Cable TV --}}
                <a
                    href="{{ route('cable') }}"
                    class="group rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 transition duration-200 hover:-translate-y-1 hover:shadow-lg"
                >

                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-purple-50 text-purple-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M5 7v10a2 2 0 002 2h10a2 2 0 002-2V7M8 4l2-2m4 2l2-2"/>
                        </svg>
                    </div>

                    <h3 class="font-bold text-slate-900 group-hover:text-indigo-600">
                        Cable TV
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Process DSTV, GOtv and Startimes subscriptions.
                    </p>

                </a>


                {{-- Electricity --}}
                <a
                    href="{{ route('electricity') }}"
                    class="group rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 transition duration-200 hover:-translate-y-1 hover:shadow-lg"
                >

                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-yellow-50 text-yellow-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>

                    <h3 class="font-bold text-slate-900 group-hover:text-indigo-600">
                        Electricity
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Process prepaid and postpaid electricity payments.
                    </p>

                </a>


                {{-- ePINs --}}
                <a
                    href="{{ route('epins') }}"
                    class="group rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 transition duration-200 hover:-translate-y-1 hover:shadow-lg"
                >

                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a3 3 0 11-6 0 3 3 0 016 0zM5 21a7 7 0 0114 0M17 11h4m-2-2v4"/>
                        </svg>
                    </div>

                    <h3 class="font-bold text-slate-900 group-hover:text-indigo-600">
                        ePINs
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Purchase WAEC, NECO, JAMB and other examination PINs.
                    </p>

                </a>


                {{-- Airtime To Cash --}}
                <a
                    href="{{ route('airtime-to-cash') }}"
                    class="group rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 transition duration-200 hover:-translate-y-1 hover:shadow-lg"
                >

                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-pink-50 text-pink-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 1.343-3 3s1.343 3 3 3m0-6V6m0 8v2m6-5a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                    </div>

                    <h3 class="font-bold text-slate-900 group-hover:text-indigo-600">
                        Airtime to Cash
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Convert eligible airtime into wallet funds.
                    </p>

                </a>


                {{-- Transactions --}}
                <a
                    href="{{ route('transactions') }}"
                    class="group rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 transition duration-200 hover:-translate-y-1 hover:shadow-lg"
                >

                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5h6M9 9h6m-7 4h8m-8 4h5M6 3h12a2 2 0 012 2v14a2 2 0 01-2 2H6a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                        </svg>
                    </div>

                    <h3 class="font-bold text-slate-900 group-hover:text-indigo-600">
                        Transactions
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        View and monitor your complete transaction history.
                    </p>

                </a>

            </div>

        </section>


        {{-- Quick Actions + Profile --}}
        <section class="mb-10 grid grid-cols-1 gap-6 lg:grid-cols-3">

            {{-- Quick Actions --}}
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 lg:col-span-2">

                <h2 class="text-lg font-bold text-slate-900">
                    Quick Actions
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Frequently used account actions.
                </p>


                <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">

                    <a
                        href="{{ route('agent.wallet') }}"
                        class="flex items-center justify-between rounded-xl border border-slate-200 p-4 transition hover:border-indigo-200 hover:bg-indigo-50"
                    >
                        <div>
                            <p class="font-semibold text-slate-900">
                                Fund Wallet
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Add money to your wallet.
                            </p>
                        </div>

                        <span class="text-indigo-600">
                            →
                        </span>
                    </a>


                    <a
                        href="{{ route('agent.wallet') }}"
                        class="flex items-center justify-between rounded-xl border border-slate-200 p-4 transition hover:border-indigo-200 hover:bg-indigo-50"
                    >
                        <div>
                            <p class="font-semibold text-slate-900">
                                Wallet
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Manage your wallet.
                            </p>
                        </div>

                        <span class="text-indigo-600">
                            →
                        </span>
                    </a>


                    <a
                        href="{{ route('transactions') }}"
                        class="flex items-center justify-between rounded-xl border border-slate-200 p-4 transition hover:border-indigo-200 hover:bg-indigo-50"
                    >
                        <div>
                            <p class="font-semibold text-slate-900">
                                Transactions
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Review your transactions.
                            </p>
                        </div>

                        <span class="text-indigo-600">
                            →
                        </span>
                    </a>


                    <a
                        href="{{ route('profile.edit') }}"
                        class="flex items-center justify-between rounded-xl border border-slate-200 p-4 transition hover:border-indigo-200 hover:bg-indigo-50"
                    >
                        <div>
                            <p class="font-semibold text-slate-900">
                                My Profile
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Update your account details.
                            </p>
                        </div>

                        <span class="text-indigo-600">
                            →
                        </span>
                    </a>

                </div>

            </div>


            {{-- Agent Profile --}}
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">

                <div class="flex items-center justify-between">

                    <h2 class="text-lg font-bold text-slate-900">
                        Agent Profile
                    </h2>

                    <a
                        href="{{ route('profile.edit') }}"
                        class="text-sm font-semibold text-indigo-600 hover:text-indigo-700"
                    >
                        Edit
                    </a>

                </div>


                <div class="mt-5 space-y-4">

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                            Name
                        </p>

                        <p class="mt-1 font-medium text-slate-900">
                            {{ $user->name }}
                        </p>
                    </div>


                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                            Email
                        </p>

                        <p class="mt-1 break-all font-medium text-slate-900">
                            {{ $user->email }}
                        </p>
                    </div>


                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                            Account Role
                        </p>

                        <p class="mt-1">
                            <span class="inline-flex rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold capitalize text-indigo-700">
                                {{ $user->role }}
                            </span>
                        </p>
                    </div>


                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                            Wallet Status
                        </p>

                        <p class="mt-1">
                            @if($wallet && $wallet->status === 'active')

                                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                    Active
                                </span>

                            @else

                                <span class="inline-flex rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">
                                    Inactive
                                </span>

                            @endif
                        </p>
                    </div>

                </div>

            </div>

        </section>


        {{-- Recent Transactions --}}
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">

            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center sm:justify-between">

                <div>

                    <h2 class="text-lg font-bold text-slate-900">
                        Recent Transactions
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Your latest wallet activity.
                    </p>

                </div>

                <a
                    href="{{ route('transactions') }}"
                    class="text-sm font-semibold text-indigo-600 hover:text-indigo-700"
                >
                    View all transactions →
                </a>

            </div>


            @if($transactions->count())

                <div class="divide-y divide-slate-100">

                    @foreach($transactions as $transaction)

                        <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">

                            <div class="min-w-0">

                                <p class="truncate font-medium text-slate-900">
                                    {{ $transaction->description ?? 'Wallet transaction' }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                </p>

                            </div>


                            <div class="shrink-0 sm:text-right">

                                <p class="font-semibold {{ $transaction->type === 'credit' ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ $transaction->type === 'credit' ? '+' : '-' }}
                                    ₦{{ number_format((float) $transaction->amount, 2) }}
                                </p>

                                <span class="text-xs capitalize text-slate-500">
                                    {{ $transaction->status }}
                                </span>

                            </div>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="px-5 py-12 text-center">

                    <p class="font-medium text-slate-900">
                        No transactions yet
                    </p>

                    <p class="mt-1 text-sm text-slate-500">
                        Your agent transactions will appear here.
                    </p>

                </div>

            @endif

        </section>

    </main>

</div>


{{-- AGENT DASHBOARD FUND WALLET MODAL --}}
<div
    id="agentDashboardFundWalletModal"
    class="fixed inset-0 z-[100] hidden overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="agentDashboardFundWalletTitle"
>
    <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm" onclick="closeAgentDashboardFundWalletModal()"></div>

    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative my-4 max-h-[calc(100vh-2rem)] w-full max-w-md overflow-y-auto rounded-3xl bg-white shadow-2xl">
            <div class="bg-gradient-to-br from-blue-600 via-indigo-600 to-purple-700 px-6 py-5 text-white">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15">
                            <i data-lucide="wallet" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <h2 id="agentDashboardFundWalletTitle" class="text-lg font-bold">Fund Wallet</h2>
                            <p class="text-sm text-white/75">Add money to your agent wallet securely.</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeAgentDashboardFundWalletModal()" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 transition hover:bg-white/20" aria-label="Close">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>
            </div>

            <div class="p-6">
                <div class="mb-5 rounded-2xl border border-indigo-100 bg-indigo-50 p-4">
                    <p class="text-xs font-medium text-indigo-600">Current Balance</p>
                    <p class="mt-1 text-xl font-bold text-slate-900">₦{{ number_format((float) $walletBalance, 2) }}</p>
                </div>

                <div id="agentDashboardFundingNotice" class="mb-4 hidden rounded-xl px-4 py-3 text-sm font-semibold" role="status" aria-live="polite"></div>

                <form id="agentDashboardWalletFundingForm" action="{{ route('agent.wallet.fund.initialize') }}" method="POST" class="space-y-5">
                    @csrf
                    <div>
                        <label for="agent_dashboard_funding_amount" class="mb-2 block text-sm font-semibold text-slate-700">Amount to Fund</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-500">₦</span>
                            <input id="agent_dashboard_funding_amount" name="amount" type="number" min="100" max="1000000" step="100" required inputmode="numeric" placeholder="Enter amount" class="w-full rounded-xl border border-slate-300 bg-white py-3.5 pl-9 pr-4 text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Minimum ₦100 • Maximum ₦1,000,000</p>
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-medium text-slate-500">Quick amount</p>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <button type="button" onclick="document.getElementById('agent_dashboard_funding_amount').value=1000" class="rounded-xl border border-slate-200 bg-slate-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600">₦1,000</button>
                            <button type="button" onclick="document.getElementById('agent_dashboard_funding_amount').value=5000" class="rounded-xl border border-slate-200 bg-slate-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600">₦5,000</button>
                            <button type="button" onclick="document.getElementById('agent_dashboard_funding_amount').value=10000" class="rounded-xl border border-slate-200 bg-slate-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600">₦10,000</button>
                            <button type="button" onclick="document.getElementById('agent_dashboard_funding_amount').value=20000" class="rounded-xl border border-slate-200 bg-slate-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600">₦20,000</button>
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="shield-check" class="mt-0.5 h-5 w-5 shrink-0 text-green-600"></i>
                            <div>
                                <p class="text-sm font-semibold text-slate-700">Secure Payment</p>
                                <p class="mt-1 text-xs leading-5 text-slate-500">A secure Paystack payment window will open without leaving this dashboard.</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row">
                        <button type="button" onclick="closeAgentDashboardFundWalletModal()" class="flex-1 rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                        <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                            <i data-lucide="credit-card" class="h-4 w-4"></i>
                            <span>Continue to Payment</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://js.paystack.co/v2/inline.js"></script>
<script>
(function () {
    'use strict';

    const modal = document.getElementById('agentDashboardFundWalletModal');
    const form = document.getElementById('agentDashboardWalletFundingForm');
    if (!modal || !form) return;

    const notice = document.getElementById('agentDashboardFundingNotice');
    const button = form.querySelector('button[type="submit"]');
    const amount = form.querySelector('[name="amount"]');
    const originalButton = button ? button.innerHTML : '';
    const verifyUrl = @json(route('agent.wallet.fund.verify'));
    const csrf = form.querySelector('input[name="_token"]')?.value ||
        document.querySelector('meta[name="csrf-token"]')?.content || '';
    let submitting = false;

    window.openAgentDashboardFundWalletModal = function () {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        setTimeout(() => amount?.focus(), 100);
        if (typeof lucide !== 'undefined') lucide.createIcons();
    };

    window.closeAgentDashboardFundWalletModal = function () {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    function showNotice(message, type) {
        if (!notice) return;
        notice.textContent = message;
        notice.className = 'mb-4 rounded-xl px-4 py-3 text-sm font-semibold ' +
            (type === 'error'
                ? 'border border-red-200 bg-red-50 text-red-700'
                : type === 'pending'
                    ? 'border border-amber-200 bg-amber-50 text-amber-800'
                    : 'border border-green-200 bg-green-50 text-green-700');
        notice.classList.remove('hidden');
    }

    function setBusy(busy) {
        if (!button) return;
        button.disabled = busy;
        button.classList.toggle('cursor-not-allowed', busy);
        button.classList.toggle('opacity-70', busy);
        button.innerHTML = busy ? 'Preparing secure payment...' : originalButton;
    }

    async function verifyPayment(reference) {
        for (let attempt = 0; attempt < 22; attempt++) {
            const delay = attempt === 0 ? 6000 : attempt < 12 ? 5000 : 30000;
            await new Promise(resolve => setTimeout(resolve, delay));

            const response = await fetch(verifyUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ reference })
            });

            const result = await response.json().catch(() => ({}));

            if (response.ok && result.status === 'successful') {
                showNotice(result.message || 'Payment confirmed. Your wallet has been funded.', 'success');
                window.location.reload();
                return;
            }

            if (result.status === 'failed' || result.status === 'abandoned') {
                showNotice(result.message || 'Payment was not completed. No wallet credit was made.', 'error');
                return;
            }

            if (!response.ok && response.status !== 422) {
                throw new Error(result.message || 'Unable to verify the payment yet. Please check your wallet before trying again.');
            }
        }

        showNotice('Your payment is still being confirmed. Please check your wallet shortly; do not pay again while it is pending.', 'pending');
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (submitting) return;
        if (!amount || !amount.reportValidity()) return;

        if (!csrf) {
            showNotice('Your session token is missing. Refresh the page and try again.', 'error');
            return;
        }

        submitting = true;
        setBusy(true);
        notice?.classList.add('hidden');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ amount: amount.value })
            });

            const result = await response.json().catch(() => ({}));
            const accessCode = result.data?.access_code;
            const reference = result.data?.reference;

            if (!response.ok || !result.success || !accessCode || !reference) {
                throw new Error(result.message || 'Unable to initialize payment. Please try again.');
            }

            if (typeof PaystackPop === 'undefined') {
                throw new Error('Paystack Popup did not load. Refresh the page and try again.');
            }

            const popup = new PaystackPop();
            popup.resumeTransaction(accessCode);
            showNotice('Complete payment in the Paystack window. We will verify it before updating your wallet.', 'pending');

            verifyPayment(reference).catch(error => {
                showNotice(error.message || 'Payment verification is pending. Please check your wallet shortly.', 'pending');
            });
        } catch (error) {
            showNotice(error.message || 'A network error occurred. Please try again.', 'error');
        } finally {
            submitting = false;
            setBusy(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
            window.closeAgentDashboardFundWalletModal();
        }
    });

    if (typeof lucide !== 'undefined') lucide.createIcons();
})();
</script>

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
