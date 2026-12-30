@extends('layouts.customer')

@section('title', 'Customer Dashboard')
@section('page-title', 'Dashboard')

@section('content')

<div
    x-data="{
        showFundWallet: false,
        showBalance: true,
        copiedWallet: false,
        balance: '0.00',
        balanceTarget: '{{ number_format((float) $wallet->balance, 2, '.', '') }}',
        init() {
            const target = Number(this.balanceTarget);
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (!Number.isFinite(target)) {
                this.balance = '0.00';
                return;
            }

            const formatter = new Intl.NumberFormat('en-NG', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

            if (reducedMotion || target === 0) {
                this.balance = formatter.format(target);
                return;
            }

            const startTime = performance.now();
            const duration = 1400;

            const update = (now) => {
                const progress = Math.min((now - startTime) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 4);

                this.balance = formatter.format(
                    progress === 1 ? target : target * eased
                );

                if (progress < 1) {
                    requestAnimationFrame(update);
                }
            };

            requestAnimationFrame(update);
        }
    }"
    @keydown.escape.window="showFundWallet = false"
    class="relative"
>

<div class="max-w-7xl mx-auto space-y-6">



    {{-- =========================================================
         WALLET BALANCE
    ========================================================= --}}

    <div
        class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-blue-600 via-indigo-600 to-purple-700 p-6 text-white shadow-xl"
    >

        {{-- Decorative circles --}}
        <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/10"></div>

        <div class="absolute -bottom-16 -left-10 h-48 w-48 rounded-full bg-white/5"></div>


        <div class="relative">

            {{-- Header --}}
            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm font-medium text-white/70">
                        Wallet Balance
                    </p>

                    <p class="mt-1 text-xs text-white/60">
                        Available balance
                    </p>

                </div>


                {{-- Show / Hide Balance --}}
                <button
                    type="button"
                    @click="showBalance = !showBalance"
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 transition hover:bg-white/20"
                    :title="showBalance ? 'Hide balance' : 'Show balance'"
                    :aria-label="showBalance ? 'Hide balance' : 'Show balance'"
                >

                    <template x-if="showBalance">

                        <i
                            data-lucide="eye"
                            class="h-5 w-5"
                        ></i>

                    </template>


                    <template x-if="!showBalance">

                        <i
                            data-lucide="eye-off"
                            class="h-5 w-5"
                        ></i>

                    </template>

                </button>

            </div>


            {{-- =====================================================
                 BALANCE
            ====================================================== --}}

            <div class="mt-5">

                {{-- Visible Balance --}}
                <p
                    x-show="showBalance"
                    x-transition
                    class="text-3xl font-bold tracking-tight sm:text-4xl"
                >

                    ₦<span x-text="balance"></span>

                </p>


                {{-- Hidden Balance --}}
                <p
                    x-show="!showBalance"
                    x-transition
                    class="text-3xl font-bold tracking-widest sm:text-4xl"
                >

                    ₦ ••••••••

                </p>

            </div>


            {{-- =====================================================
                 WALLET STATUS
            ====================================================== --}}

            <div class="mt-4 flex items-center gap-2">

                <span
                    class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-medium"
                >

                    <span
                        class="h-2 w-2 rounded-full
                        {{ $wallet->status === 'active'
                            ? 'bg-green-400'
                            : 'bg-red-400' }}"
                    ></span>

                    {{ ucfirst($wallet->status) }}

                </span>

            </div>


            {{-- =====================================================
                 WALLET NUMBER
            ====================================================== --}}

            <div class="mt-4 rounded-2xl border border-white/15 bg-white/10 p-4">
                <p class="text-xs font-medium uppercase tracking-wider text-white/65">
                    Your Wallet Number
                </p>

                <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xl font-bold tracking-wider sm:text-2xl">
                        {{ $wallet->wallet_number ?: 'Not assigned yet' }}
                    </p>

                    @if($wallet->wallet_number)
                        <button
                            type="button"
                            @click="navigator.clipboard.writeText(@js($wallet->wallet_number)).then(() => copiedWallet = true)"
                            class="inline-flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-50"
                        >
                            <i data-lucide="copy" class="h-4 w-4" x-show="!copiedWallet"></i>
                            <i data-lucide="check" class="h-4 w-4" x-show="copiedWallet"></i>
                            <span x-text="copiedWallet ? 'Copied' : 'Copy'"></span>
                        </button>
                    @endif
                </div>

                <p class="mt-2 text-xs text-white/60">
                    Use this number to receive wallet transfers.
                </p>
            </div>


            {{-- =====================================================
                 WALLET ACTIONS
            ====================================================== --}}

            <div class="mt-6 flex flex-wrap gap-3">

                {{-- Fund Wallet --}}
                <button
                    type="button"
                    @click="showFundWallet = true"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-blue-600 shadow-sm transition hover:bg-blue-50"
                >

                    <i
                        data-lucide="plus"
                        class="h-4 w-4"
                    ></i>

                    Fund Wallet

                </button>


                {{-- Wallet --}}
                <a
                    href="{{ route('wallet') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/20"
                >

                    <i
                        data-lucide="wallet"
                        class="h-4 w-4"
                    ></i>

                    Wallet

                </a>

            </div>

        </div>

    </div>


    {{-- =========================================================
         STATISTICS
    ========================================================= --}}

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

        {{-- Total Transactions --}}
        <div class="bg-white rounded-2xl p-5 border shadow-sm hover:shadow-md transition">

            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm text-gray-500">
                        Total Transactions
                    </p>

                    <h3 class="text-2xl font-bold mt-2 text-slate-900">
                        <span data-count-up data-count-value="{{ (float) $totalTransactions }}" data-count-decimals="0">{{ number_format($totalTransactions) }}</span>
                    </h3>

                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-100 text-blue-600">

                    <i data-lucide="arrow-left-right" class="h-5 w-5"></i>

                </div>

            </div>

        </div>


        {{-- Successful Transactions --}}
        <div class="bg-white rounded-2xl p-5 border shadow-sm hover:shadow-md transition">

            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm text-gray-500">
                        Successful
                    </p>

                    <h3 class="text-2xl font-bold text-green-600 mt-2">
                        <span data-count-up data-count-value="{{ (float) $successfulTransactions }}" data-count-decimals="0">{{ number_format($successfulTransactions) }}</span>
                    </h3>

                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-green-100 text-green-600">

                    <i data-lucide="circle-check" class="h-5 w-5"></i>

                </div>

            </div>

        </div>


        {{-- Pending Transactions --}}
        <div class="bg-white rounded-2xl p-5 border shadow-sm hover:shadow-md transition">

            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm text-gray-500">
                        Pending
                    </p>

                    <h3 class="text-2xl font-bold text-yellow-600 mt-2">
                        <span data-count-up data-count-value="{{ (float) $pendingTransactions }}" data-count-decimals="0">{{ number_format($pendingTransactions) }}</span>
                    </h3>

                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-yellow-100 text-yellow-600">

                    <i data-lucide="clock-3" class="h-5 w-5"></i>

                </div>

            </div>

        </div>


        {{-- Total Spent --}}
        <div class="bg-white rounded-2xl p-5 border shadow-sm hover:shadow-md transition">

            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm text-gray-500">
                        Total Spent
                    </p>

                    <h3 class="text-2xl font-bold text-indigo-600 mt-2">
                        ₦<span data-count-up data-count-value="{{ (float) $totalDebits }}" data-count-decimals="2">{{ number_format((float) $totalDebits, 2) }}</span>
                    </h3>

                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600">

                    <i data-lucide="wallet-cards" class="h-5 w-5"></i>

                </div>

            </div>

        </div>

    </div>


    {{-- =========================================================
         SERVICES
    ========================================================= --}}

    <div>

        <div class="flex items-center justify-between mb-4">

            <div>

                <h3 class="text-xl font-bold">
                    Quick Services
                </h3>

                <p class="text-sm text-gray-500">
                    Choose a service to continue
                </p>

            </div>

        </div>


        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            {{-- Airtime --}}
            <a
                href="{{ route('airtime') }}"
                class="bg-white border rounded-2xl p-5 hover:shadow-lg hover:-translate-y-1 transition"
            >

                <div class="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center text-2xl">
                    <i data-lucide="smartphone" class="h-6 w-6"></i>
                </div>

                <h4 class="font-bold mt-4">
                    Airtime
                </h4>

                <p class="text-sm text-gray-500 mt-1">
                    Buy airtime instantly.
                </p>

            </a>


            {{-- Data --}}
            <a
                href="{{ route('data') }}"
                class="bg-white border rounded-2xl p-5 hover:shadow-lg hover:-translate-y-1 transition"
            >

                <div class="w-12 h-12 rounded-xl bg-green-100 flex items-center justify-center text-2xl">
                    <i data-lucide="signal" class="h-6 w-6"></i>
                </div>

                <h4 class="font-bold mt-4">
                    Data
                </h4>

                <p class="text-sm text-gray-500 mt-1">
                    Buy affordable data bundles.
                </p>

            </a>


            {{-- Cable --}}
            <a
                href="{{ route('cable') }}"
                class="bg-white border rounded-2xl p-5 hover:shadow-lg hover:-translate-y-1 transition"
            >

                <div class="w-12 h-12 rounded-xl bg-purple-100 flex items-center justify-center text-2xl">
                    <i data-lucide="tv" class="h-6 w-6"></i>
                </div>

                <h4 class="font-bold mt-4">
                    Cable TV
                </h4>

                <p class="text-sm text-gray-500 mt-1">
                    Renew your TV subscription.
                </p>

            </a>


            {{-- Electricity --}}
            <a
                href="{{ route('electricity') }}"
                class="bg-white border rounded-2xl p-5 hover:shadow-lg hover:-translate-y-1 transition"
            >

                <div class="w-12 h-12 rounded-xl bg-yellow-100 flex items-center justify-center text-2xl">
                    <i data-lucide="zap" class="h-6 w-6"></i>
                </div>

                <h4 class="font-bold mt-4">
                    Electricity
                </h4>

                <p class="text-sm text-gray-500 mt-1">
                    Purchase electricity tokens.
                </p>

            </a>


            {{-- EPIN --}}
            <a
                href="{{ route('epins') }}"
                class="bg-white border rounded-2xl p-5 hover:shadow-lg hover:-translate-y-1 transition"
            >

                <div class="w-12 h-12 rounded-xl bg-red-100 flex items-center justify-center text-2xl">
                    <i data-lucide="graduation-cap" class="h-6 w-6"></i>
                </div>

                <h4 class="font-bold mt-4">
                    EPINs
                </h4>

                <p class="text-sm text-gray-500 mt-1">
                    Purchase educational pins.
                </p>

            </a>


            {{-- Airtime to Cash --}}
            <a
                href="{{ route('airtime-to-cash') }}"
                class="bg-white border rounded-2xl p-5 hover:shadow-lg hover:-translate-y-1 transition"
            >

                <div class="w-12 h-12 rounded-xl bg-orange-100 flex items-center justify-center text-2xl">
                    <i data-lucide="refresh-ccw" class="h-6 w-6"></i>
                </div>

                <h4 class="font-bold mt-4">
                    Airtime to Cash
                </h4>

                <p class="text-sm text-gray-500 mt-1">
                    Convert airtime to money.
                </p>

            </a>


            {{-- Transactions --}}
            <a
                href="{{ route('transactions') }}"
                class="bg-white border rounded-2xl p-5 hover:shadow-lg hover:-translate-y-1 transition"
            >

                <div class="w-12 h-12 rounded-xl bg-gray-100 flex items-center justify-center text-2xl">
                    <i data-lucide="receipt-text" class="h-6 w-6"></i>
                </div>

                <h4 class="font-bold mt-4">
                    Transactions
                </h4>

                <p class="text-sm text-gray-500 mt-1">
                    View your transaction history.
                </p>

            </a>


            {{-- Referrals --}}
            <a
                href="#"
                class="bg-white border rounded-2xl p-5 hover:shadow-lg hover:-translate-y-1 transition"
            >

                <div class="w-12 h-12 rounded-xl bg-pink-100 flex items-center justify-center text-2xl">
                    <i data-lucide="users" class="h-6 w-6"></i>
                </div>

                <h4 class="font-bold mt-4">
                    Referrals
                </h4>

                <p class="text-sm text-gray-500 mt-1">
                    Invite users and earn.
                </p>

            </a>

        </div>

    </div>


    {{-- =========================================================
         RECENT TRANSACTIONS
    ========================================================= --}}

    <div class="bg-white rounded-2xl border shadow-sm overflow-hidden">

        {{-- Header --}}
        <div class="p-5 border-b flex items-center justify-between">

            <div>

                <h3 class="font-bold text-lg text-slate-900">
                    Recent Transactions
                </h3>

                <p class="text-sm text-gray-500 mt-1">
                    Your latest activities
                </p>

            </div>

            <a
                href="{{ route('transactions') }}"
                class="text-sm text-indigo-600 font-semibold hover:text-indigo-700 transition"
            >
                View all
            </a>

        </div>


        {{-- Transactions --}}
        @if($transactions->count() > 0)

            <div class="divide-y divide-slate-100">

                @foreach($transactions as $transaction)

                    @php
                        $isCredit = $transaction->type === 'credit';
                    @endphp

                    <div class="flex items-center justify-between gap-4 p-5 hover:bg-slate-50 transition">

                        {{-- Left --}}
                        <div class="flex items-center gap-4 min-w-0">

                            {{-- Icon --}}
                            <div
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl
                                {{ $isCredit
                                    ? 'bg-green-100 text-green-600'
                                    : 'bg-red-100 text-red-600'
                                }}"
                            >

                                @if($isCredit)

                                    <i
                                        data-lucide="arrow-down-left"
                                        class="h-5 w-5"
                                    ></i>

                                @else

                                    <i
                                        data-lucide="arrow-up-right"
                                        class="h-5 w-5"
                                    ></i>

                                @endif

                            </div>


                            {{-- Information --}}
                            <div class="min-w-0">

                                <p class="font-semibold text-slate-900 truncate">
                                    {{ $transaction->description ?? ucfirst($transaction->category) }}
                                </p>

                                <p class="text-xs text-gray-500 mt-1">
                                    {{ $transaction->reference }}
                                </p>

                                <p class="text-xs text-gray-400 mt-1">
                                    {{ $transaction->created_at->format('d M Y, h:i A') }}
                                </p>

                            </div>

                        </div>


                        {{-- Right --}}
                        <div class="text-right shrink-0">

                            {{-- Amount --}}
                            <p
                                class="font-bold
                                {{ $isCredit
                                    ? 'text-green-600'
                                    : 'text-red-600'
                                }}"
                            >

                                {{ $isCredit ? '+' : '-' }}
                                ₦{{ number_format((float) $transaction->amount, 2) }}

                            </p>


                            {{-- Status --}}
                            <span
                                class="inline-flex items-center mt-1 rounded-full px-2.5 py-1 text-xs font-medium
                                @if($transaction->status === 'successful')
                                    bg-green-100 text-green-700
                                @elseif($transaction->status === 'pending')
                                    bg-yellow-100 text-yellow-700
                                @elseif($transaction->status === 'failed')
                                    bg-red-100 text-red-700
                                @elseif($transaction->status === 'reversed')
                                    bg-purple-100 text-purple-700
                                @else
                                    bg-gray-100 text-gray-700
                                @endif"
                            >
                                {{ ucfirst($transaction->status) }}
                            </span>

                        </div>

                    </div>

                @endforeach

            </div>


        @else

            {{-- Empty State --}}
            <div class="p-10 text-center text-gray-500">

                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100">

                    <i
                        data-lucide="receipt"
                        class="h-8 w-8 text-slate-400"
                    ></i>

                </div>

                <h4 class="font-semibold text-slate-700">
                    No transactions yet
                </h4>

                <p class="text-sm text-gray-500 mt-1">
                    Your wallet activities will appear here.
                </p>

            </div>

        @endif

    </div>

</div>


{{-- =============================================================
     FUND WALLET MODAL
============================================================= --}}

<div
    x-show="showFundWallet"
    x-cloak
    x-transition.opacity
    class="fixed inset-0 z-[100] flex items-center justify-center p-4"
    aria-labelledby="fund-wallet-title"
    role="dialog"
    aria-modal="true"
>

    {{-- Backdrop --}}
    <div
        class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"
        @click="showFundWallet = false"
    ></div>


    {{-- Modal --}}
    <div
        x-show="showFundWallet"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        @click.stop
        class="relative w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl"
    >

        {{-- Modal Header --}}
        <div class="bg-gradient-to-br from-blue-600 via-indigo-600 to-purple-700 px-6 py-5 text-white">

            <div class="flex items-start justify-between gap-4">

                <div>

                    <div class="flex items-center gap-3">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15">

                            <i
                                data-lucide="wallet"
                                class="h-5 w-5"
                            ></i>

                        </div>

                        <div>

                            <h3
                                id="fund-wallet-title"
                                class="text-lg font-bold"
                            >
                                Fund Wallet
                            </h3>

                            <p class="text-sm text-white/70">
                                Add money to your wallet securely.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- Close --}}
                <button
                    type="button"
                    @click="showFundWallet = false"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 transition hover:bg-white/20"
                    aria-label="Close"
                >

                    <i
                        data-lucide="x"
                        class="h-5 w-5"
                    ></i>

                </button>

            </div>

        </div>


        {{-- Modal Body --}}
        <div class="p-6">

            {{-- Current Balance --}}
            <div class="mb-5 rounded-2xl border border-indigo-100 bg-indigo-50 p-4">

                <div class="flex items-center justify-between">

                    <div>

                        <p class="text-xs font-medium text-indigo-600">
                            Current Balance
                        </p>

                        <p class="mt-1 text-xl font-bold text-slate-900">
                            ₦{{ number_format((float) $wallet->balance, 2) }}
                        </p>

                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm">

                        <i
                            data-lucide="wallet"
                            class="h-5 w-5"
                        ></i>

                    </div>

                </div>

            </div>


            {{-- Funding Form --}}
            <div
                id="dashboardFundingNotice"
                class="mb-4 hidden rounded-xl px-4 py-3 text-sm font-semibold"
                role="status"
                aria-live="polite"
            ></div>

            <form
                id="dashboardWalletFundingForm"
                method="POST"
                action="{{ route('wallet.fund.initialize') }}"
                class="space-y-5"
            >

                @csrf


                <div>

                    <label
                        for="dashboard_funding_amount"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Amount to Fund
                    </label>


                    <div class="relative">

                        <span
                            class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-gray-500"
                        >
                            ₦
                        </span>

                        <input
                            id="dashboard_funding_amount"
                            name="amount"
                            type="number"
                            min="100"
                            max="1000000"
                            step="0.01"
                            required
                            autofocus
                            placeholder="Enter amount"
                            class="w-full rounded-xl border border-gray-300 bg-white py-3.5 pl-9 pr-4 text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                        >

                    </div>

                    <p class="mt-2 text-xs text-gray-500">
                        Minimum ₦100 • Maximum ₦1,000,000
                    </p>


                    @error('amount')
                        <p class="mt-2 text-sm text-red-600">
                            {{ $message }}
                        </p>
                    @enderror

                </div>


                {{-- Quick Amounts --}}
                <div>

                    <p class="mb-2 text-xs font-medium text-gray-500">
                        Quick amount
                    </p>

                    <div class="grid grid-cols-4 gap-2">

                        <button
                            type="button"
                            onclick="document.getElementById('dashboard_funding_amount').value = 1000"
                            class="rounded-xl border border-gray-200 bg-gray-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600"
                        >
                            ₦1,000
                        </button>

                        <button
                            type="button"
                            onclick="document.getElementById('dashboard_funding_amount').value = 5000"
                            class="rounded-xl border border-gray-200 bg-gray-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600"
                        >
                            ₦5,000
                        </button>

                        <button
                            type="button"
                            onclick="document.getElementById('dashboard_funding_amount').value = 10000"
                            class="rounded-xl border border-gray-200 bg-gray-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600"
                        >
                            ₦10,000
                        </button>

                        <button
                            type="button"
                            onclick="document.getElementById('dashboard_funding_amount').value = 20000"
                            class="rounded-xl border border-gray-200 bg-gray-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600"
                        >
                            ₦20,000
                        </button>

                    </div>

                </div>


                {{-- Payment Information --}}
                <div class="rounded-xl bg-slate-50 p-4">

                    <div class="flex items-start gap-3">

                        <i
                            data-lucide="shield-check"
                            class="mt-0.5 h-5 w-5 shrink-0 text-green-600"
                        ></i>

                        <div>

                            <p class="text-sm font-semibold text-slate-700">
                                Secure Payment
                            </p>

                            <p class="mt-1 text-xs leading-5 text-gray-500">
                                A secure Paystack payment window will open without leaving this dashboard.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- Buttons --}}
                <div class="flex gap-3 pt-1">

                    <button
                        type="button"
                        @click="showFundWallet = false"
                        class="flex-1 rounded-xl border border-gray-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-gray-50"
                    >
                        Cancel
                    </button>


                    <button
                        type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200"
                    >

                        <i
                            data-lucide="credit-card"
                            class="h-4 w-4"
                        ></i>

                        Continue to Payment

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


{{-- Prevent modal flash before Alpine loads --}}
<style>
    [x-cloak] {
        display: none !important;
    }
</style>

</div>



@push('scripts')
<script src="https://js.paystack.co/v2/inline.js"></script>
<script>
(function () {
    'use strict';

    const form = document.getElementById('dashboardWalletFundingForm');
    if (!form) return;

    const initializeUrl = form.action;
    const verifyUrl = @json(route('wallet.fund.verify'));
    const csrfToken = form.querySelector('input[name="_token"]')?.value
        || document.querySelector('meta[name="csrf-token"]')?.content
        || '';
    const button = form.querySelector('button[type="submit"]');
    const amountInput = form.querySelector('[name="amount"]');
    const originalButtonHtml = button ? button.innerHTML : '';
    const notice = document.getElementById('dashboardFundingNotice');
    let submitting = false;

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
        button.innerHTML = busy ? 'Preparing secure payment...' : originalButtonHtml;
    }

    async function verifyPayment(reference) {
        // Server-side verification is authoritative; the browser never credits the wallet.
        for (let attempt = 0; attempt < 12; attempt++) {
            await new Promise(resolve => setTimeout(resolve, attempt === 0 ? 6000 : 5000));

            const response = await fetch(verifyUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ reference: reference })
            });

            const result = await response.json().catch(() => ({}));

            if (response.ok && result.status === 'successful') {
                showNotice(result.message || 'Payment confirmed. Your wallet has been funded.', 'success');
                window.location.reload();
                return;
            }

            if (result.status === 'failed' || result.status === 'abandoned') {
                showNotice(result.message || 'The payment was not completed. No wallet credit was made.', 'error');
                return;
            }

            if (!response.ok && response.status !== 422) {
                throw new Error(result.message || 'We could not verify the payment yet. Please check your wallet before trying again.');
            }
        }

        showNotice('Your payment is still being confirmed. Please refresh this dashboard shortly; do not pay again while it is pending.', 'pending');
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (submitting) return;

        if (!amountInput || !amountInput.reportValidity()) return;
        if (!csrfToken) {
            showNotice('Your session token is missing. Refresh the page and try again.', 'error');
            return;
        }

        submitting = true;
        setBusy(true);
        if (notice) notice.classList.add('hidden');

        try {
            const response = await fetch(initializeUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ amount: amountInput.value })
            });

            const result = await response.json().catch(() => ({}));
            const accessCode = result.data?.access_code;
            const reference = result.data?.reference;

            if (!response.ok || !result.success || !accessCode || !reference) {
                throw new Error(result.message || 'Unable to initialize payment. Please try again.');
            }

            if (typeof PaystackPop === 'undefined') {
                throw new Error('Paystack Popup did not load. Check your connection, refresh the page, and try again.');
            }

            // Keep the user on this dashboard and open Paystack's hosted payment popup.
            const popup = new PaystackPop();
            popup.resumeTransaction(accessCode);
            showNotice('Complete the payment in the Paystack window. We will verify it before updating your wallet.', 'pending');
            verifyPayment(reference).catch(function (error) {
                showNotice(error.message || 'Payment verification is pending. Please check your wallet before trying again.', 'pending');
            });
        } catch (error) {
            showNotice(error.message || 'A network error occurred. Please try again.', 'error');
        } finally {
            submitting = false;
            setBusy(false);
        }
    });

    // Keep quick-amount buttons synchronized with native input validation.
    document.querySelectorAll('[onclick*="dashboard_funding_amount"]').forEach(function (quickButton) {
        quickButton.addEventListener('click', function () {
            if (amountInput) amountInput.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
})();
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
