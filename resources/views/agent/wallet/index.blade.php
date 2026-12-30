@extends('layouts.agent')

@section('title', 'Agent Wallet | BHK DataSelling')

@section('page-title', 'Wallet & Transactions')

@section('content')

<section class="min-h-screen w-full min-w-0 overflow-x-hidden bg-slate-50 py-8">

    <div class="mx-auto w-full min-w-0 max-w-6xl px-4 sm:px-6 lg:px-8">

        {{-- =========================================================
             WALLET BALANCE
             ========================================================= --}}
        <div class="rounded-3xl bg-blue-600 p-7 text-white shadow-xl sm:p-9">

            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">

                <div>

                    <p class="text-sm font-medium text-blue-100">
                        Available Balance
                    </p>

                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <p
                            id="walletBalanceValue"
                            data-wallet-balance
                            class="text-4xl font-black tracking-tight sm:text-5xl"
                            data-visible="true"
                            data-balance="&#8358;{{ number_format((float) $wallet->balance, 2) }}"
                        >₦{{ number_format((float) $wallet->balance, 2) }}</p>

                        <button
                            type="button"
                            id="toggleWalletBalance"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-white transition hover:bg-white/25"
                            aria-label="Hide wallet balance"
                            aria-pressed="true"
                            title="Hide balance"
                        >
                            <i data-lucide="eye-off" class="h-5 w-5"></i>
                        </button>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-2 text-sm text-blue-100 sm:grid-cols-2">
                        <p>
                            <span class="font-semibold text-white">Wallet owner:</span>
                            {{ auth()->user()->name }}
                        </p>

                        <p>
                            <span class="font-semibold text-white">BHK DataSelling wallet number:</span>
                            <span class="font-bold tracking-wide text-white">
                                {{ $wallet->wallet_number ?: 'Not assigned yet' }}
                            </span>
                        </p>
                    </div>

                    <div class="mt-4 flex items-center gap-2 text-sm text-blue-100">
                        <span class="h-2 w-2 rounded-full bg-green-400"></span>
                        Wallet {{ ucfirst($wallet->status) }}
                    </div>

                </div>

                {{-- Fund Wallet Button --}}
                <button
                    type="button"
                    onclick="openFundWalletModal()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 font-bold text-blue-600 shadow-sm transition hover:bg-blue-50"
                >
                    <i data-lucide="plus-circle" class="h-5 w-5"></i>
                    Fund Wallet
                </button>

            </div>
        </div>

        {{-- DEDICATED VIRTUAL ACCOUNT --}}
        <div class="mt-6">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">

                <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">

                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                            <i data-lucide="landmark" class="h-6 w-6"></i>
                        </div>

                        <div>
                            <h2 class="text-lg font-black text-slate-900">
                                Dedicated Virtual Account
                            </h2>

                            @if($virtualAccount?->isActive() && $virtualAccount->account_number)
                                <p class="mt-1 text-sm text-slate-500">
                                    Transfer money directly to your account to fund your wallet.
                                </p>
                            @elseif($virtualAccount?->isPending())
                                <p class="mt-1 text-sm text-amber-600">
                                    Your virtual account is being processed by Paystack.
                                </p>
                            @elseif($virtualAccount?->isFailed())
                                <p class="mt-1 text-sm text-red-600">
                                    Your previous virtual account request failed.
                                </p>
                            @else
                                <p class="mt-1 text-sm text-slate-500">
                                    Get your own bank account for direct wallet funding.
                                </p>
                            @endif
                        </div>
                    </div>

                    <button
                        type="button"
                        onclick="openVirtualAccountModal()"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800"
                    >
                        <i data-lucide="landmark" class="h-5 w-5"></i>

                        @if($virtualAccount?->isActive() && $virtualAccount->account_number)
                            View Account
                        @elseif($virtualAccount)
                            Check Account
                        @else
                            Get Account
                        @endif
                    </button>

                </div>

                @if($virtualAccount?->isActive() && $virtualAccount->account_number)

                    <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">

                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Account Name
                            </p>

                            <p class="mt-2 break-words font-black text-slate-900">
                                {{ $virtualAccount->account_name ?: auth()->user()->name }}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Account Number
                            </p>

                            <p class="mt-2 font-black tracking-wide text-slate-900">
                                {{ $virtualAccount->account_number }}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Bank
                            </p>

                            <p class="mt-2 break-words font-black text-slate-900">
                                {{ $virtualAccount->bank_name ?: 'Bank assignment pending' }}
                            </p>
                        </div>

                    </div>

                @endif

            </div>
        </div>

        {{-- =========================================================
             WALLET QUICK ACTIONS
             ========================================================= --}}
        <div class="mt-8">

            <div class="flex items-center justify-between">

                <div>
                    <h2 class="text-xl font-black text-slate-900">
                        Wallet
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Manage your agent wallet and account.
                    </p>
                </div>

            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">

                {{-- Dashboard --}}
                <a
                    href="{{ route('agent.dashboard') }}"
                    class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:border-blue-200 hover:shadow-md"
                >

                    <div class="flex items-center gap-4">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-100">
                            <i data-lucide="layout-dashboard" class="h-5 w-5"></i>
                        </div>

                        <div>



                                                        <p class="text-sm font-bold text-slate-900">
                                Agent Dashboard
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Return to your dashboard
                            </p>

                        </div>

                    </div>

                </a>

                {{-- Profile --}}
                <a
                    href="{{ route('agent.profile.edit') }}"
                    class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:border-blue-200 hover:shadow-md"
                >

                    <div class="flex items-center gap-4">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-purple-50 text-purple-600 transition group-hover:bg-purple-100">
                            <i data-lucide="user-round" class="h-5 w-5"></i>
                        </div>

                        <div>
                            <p class="text-sm font-bold text-slate-900">
                                My Profile
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Manage your personal information
                            </p>
                        </div>

                    </div>

                </a>

            </div>

        </div>

        {{-- =========================================================
             TRANSACTION HISTORY
             ========================================================= --}}

{{-- Customer and Agent Wallet Transfers --}}
@include('wallet.partials.transfer-panel')
        <div id="walletTransactionSection" class="mt-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                <div>
                    <h2 class="text-xl font-black text-slate-900">
                        Transaction History
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Review your recent wallet transactions.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700">
                        {{ $transactions->total() }} Transactions
                    </span>
                </div>

            </div>

            <div class="mt-6 overflow-x-auto">

                <table class="w-full min-w-[650px] text-left">

                    <thead>
                        <tr class="border-b border-slate-100 text-xs uppercase tracking-wide text-slate-500">
                            <th class="px-4 py-3 font-bold">Reference</th>
                            <th class="px-4 py-3 font-bold">Description</th>
                            <th class="px-4 py-3 font-bold">Type</th>
                            <th class="px-4 py-3 font-bold">Amount</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Date</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        @forelse($transactions as $transaction)

                            <tr class="text-sm transition hover:bg-slate-50">

                                <td class="px-4 py-4 font-semibold text-slate-700">
                                    {{ $transaction->reference ?? 'N/A' }}
                                </td>

                                <td class="px-4 py-4 text-slate-600">
                                    {{ $transaction->description ?? 'Wallet transaction' }}
                                </td>

                                <td class="px-4 py-4">
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                                        {{ ucfirst($transaction->type ?? 'N/A') }}
                                    </span>
                                </td>

                                <td class="px-4 py-4 font-bold text-slate-900">
                                    ₦{{ number_format((float) $transaction->amount, 2) }}
                                </td>

                                <td class="px-4 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold
                                        {{ strtolower($transaction->status ?? '') === 'success' ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ ucfirst($transaction->status ?? 'Pending') }}
                                    </span>
                                </td>

                                <td class="px-4 py-4 text-slate-500">
                                    {{ $transaction->created_at?->format('d M Y, h:i A') ?? 'N/A' }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center">

                                    <div class="flex flex-col items-center">
                                        <i data-lucide="receipt" class="h-10 w-10 text-slate-300"></i>

                                        <p class="mt-3 font-bold text-slate-700">
                                            No transactions yet
                                        </p>

                                        <p class="mt-1 text-sm text-slate-500">
                                            Your wallet transactions will appear here.
                                        </p>
                                    </div>

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="mt-5">
                {{ $transactions->links() }}
            </div>

        </div>

    </div>

</section>

{{-- Pagination --}}
            <div class="mt-5">
                {{ $transactions->links() }}
            </div>

        </div>

    </div>

</section>


{-- FUND WALLET MODAL --}
<div
    id="fundWalletModal"
    class="fixed inset-0 z-[100] hidden overflow-y-auto"
    aria-labelledby="fundWalletModalTitle"
    role="dialog"
    aria-modal="true"
>
    <div
        class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm"
        onclick="closeFundWalletModal()"
    ></div>

    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative my-4 max-h-[calc(100vh-2rem)] w-full max-w-md overflow-y-auto rounded-3xl bg-white shadow-2xl">

            <div class="bg-gradient-to-br from-blue-600 via-indigo-600 to-purple-700 px-6 py-5 text-white">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15">
                            <i data-lucide="wallet" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <h2 id="fundWalletModalTitle" class="text-lg font-bold">Fund Wallet</h2>
                            <p class="text-sm text-white/75">Add money to your agent wallet securely.</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onclick="closeFundWalletModal()"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 transition hover:bg-white/20"
                        aria-label="Close"
                    >
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>
            </div>

            <div class="p-6">
                <div class="mb-5 rounded-2xl border border-indigo-100 bg-indigo-50 p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-indigo-600">Current Balance</p>
                            <p class="mt-1 text-xl font-bold text-slate-900" data-wallet-balance>
                                ₦{{ number_format((float) $wallet->balance, 2) }}
                            </p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm">
                            <i data-lucide="wallet" class="h-5 w-5"></i>
                        </div>
                    </div>
                </div>

                @if($errors->any())
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4">
                        <p class="text-sm font-semibold text-red-800">Please check the following:</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-700">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form
                    action="{{ route('agent.wallet.fund.initialize') }}"
                    id="walletFundingForm"
                    method="POST"
                    class="space-y-5"
                >
                    @csrf

                    <div>
                        <label for="fund_amount" class="mb-2 block text-sm font-semibold text-slate-700">
                            Amount to Fund
                        </label>

                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-500">₦</span>
                            <input
                                id="fund_amount"
                                name="amount"
                                type="number"
                                min="100"
                                max="1000000"
                                step="100"
                                value="{{ old('amount') }}"
                                inputmode="numeric"
                                autocomplete="off"
                                required
                                placeholder="Enter amount"
                                class="w-full rounded-xl border border-slate-300 bg-white py-3.5 pl-9 pr-4 text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Minimum ₦100 • Maximum ₦1,000,000</p>
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-medium text-slate-500">Quick amount</p>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <button type="button" onclick="setFundAmount(1000)" class="rounded-xl border border-slate-200 bg-slate-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600">₦1,000</button>
                            <button type="button" onclick="setFundAmount(5000)" class="rounded-xl border border-slate-200 bg-slate-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600">₦5,000</button>
                            <button type="button" onclick="setFundAmount(10000)" class="rounded-xl border border-slate-200 bg-slate-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600">₦10,000</button>
                            <button type="button" onclick="setFundAmount(20000)" class="rounded-xl border border-slate-200 bg-slate-50 px-2 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600">₦20,000</button>
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="shield-check" class="mt-0.5 h-5 w-5 shrink-0 text-green-600"></i>
                            <div>
                                <p class="text-sm font-semibold text-slate-700">Secure Payment</p>
                                <p class="mt-1 text-xs leading-5 text-slate-500">
                                    A secure Paystack payment window will open without leaving this page.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row">
                        <button
                            type="button"
                            onclick="closeFundWalletModal()"
                            class="flex-1 rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                        >Cancel</button>

                        <button
                            type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200"
                        >
                            <i data-lucide="credit-card" class="h-4 w-4"></i>
                            <span class="fund-wallet-button-text">Continue to Payment</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>


{{-- VIRTUAL ACCOUNT MODAL --}}
<div
    id="virtualAccountModal"
    class="fixed inset-0 z-[110] hidden"
    aria-labelledby="virtualAccountModalTitle"
    role="dialog"
    aria-modal="true"
>
    <div
        class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"
        onclick="closeVirtualAccountModal()"
    ></div>

    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">

            {{-- HEADER --}}
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <i data-lucide="landmark" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2 id="virtualAccountModalTitle" class="text-lg font-black text-slate-900">
                            Dedicated Virtual Account
                        </h2>
                        <p class="text-xs text-slate-500">
                            Use this account to fund your wallet
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    onclick="closeVirtualAccountModal()"
                    class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                    aria-label="Close"
                >
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            {{-- CONTENT --}}
            <div class="px-6 py-6">
                @if(session('success'))
                    <div class="mb-5 rounded-xl border border-green-200 bg-green-50 p-4">
                        <div class="flex gap-3">
                            <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-green-600"></i>
                            <p class="text-sm font-semibold text-green-800">
                                {{ session('success') }}
                            </p>
                        </div>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4">
                        <div class="flex gap-3">
                            <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0 text-red-600"></i>
                            <p class="text-sm font-semibold text-red-800">
                                {{ session('error') }}
                            </p>
                        </div>
                    </div>
                @endif

                                {{-- ACTIVE ACCOUNT --}}
                @if($virtualAccount?->isActive() && $virtualAccount->account_number)

                    <div class="rounded-2xl border border-green-200 bg-green-50 p-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100 text-green-600">
                                <i data-lucide="check-circle" class="h-5 w-5"></i>
                            </div>

                            <div>
                                <p class="font-black text-green-900">Account Ready</p>
                                <p class="text-xs text-green-700">
                                    You can now receive transfers into your wallet.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 space-y-3">
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Account Name
                            </p>
                            <p class="mt-2 break-words text-lg font-black text-slate-900">
                                {{ $virtualAccount->account_name }}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Account Number
                            </p>
                            <p class="mt-2 text-2xl font-black tracking-widest text-slate-900">
                                {{ $virtualAccount->account_number }}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Bank
                            </p>
                            <p class="mt-2 text-lg font-black text-slate-900">
                                {{ $virtualAccount->bank_name ?: 'N/A' }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 rounded-xl border border-blue-100 bg-blue-50 p-4">
                        <div class="flex gap-3">
                            <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-blue-600"></i>
                            <p class="text-xs leading-5 text-blue-800">
                                Transfer money to this dedicated account from your bank.
                                Once Paystack confirms the transfer, the money will be
                                credited to your wallet automatically.
                            </p>
                        </div>
                    </div>

                    {{-- REFRESH --}}
                    <form
                        action="{{ route('agent.wallet.virtual-account.refresh') }}"
                        method="POST"
                        class="mt-5 js-loading-form js-spa-virtual-account-form"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="js-loading-button inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50"
                        >
                            <i data-lucide="refresh-cw" class="js-loading-icon h-5 w-5"></i>
                            <span class="js-loading-text">Refresh Account Details</span>
                        </button>
                    </form>

                {{-- PENDING --}}
                @elseif($virtualAccount?->isPending())

                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                        <div class="flex gap-3">
                            <i data-lucide="clock-3" class="mt-0.5 h-6 w-6 shrink-0 text-amber-600"></i>

                            <div>
                                <p class="font-black text-amber-900">
                                    Account Assignment Pending
                                </p>
                                <p class="mt-2 text-sm leading-6 text-amber-800">
                                    Paystack is still processing your dedicated virtual
                                    account assignment.
                                </p>
                            </div>
                        </div>
                    </div>

                    <form
                        action="{{ route('agent.wallet.virtual-account.refresh') }}"
                        method="POST"
                        class="mt-5 js-loading-form js-spa-virtual-account-form"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="js-loading-button inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-blue-700"
                        >
                            <i data-lucide="refresh-cw" class="js-loading-icon h-5 w-5"></i>
                            <span class="js-loading-text">Check Account Status</span>
                        </button>
                    </form>

                {{-- NO ACCOUNT --}}
                @else

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <div class="flex gap-3">
                            <i data-lucide="landmark" class="mt-0.5 h-6 w-6 shrink-0 text-blue-600"></i>

                            <div>
                                <p class="font-black text-slate-900">
                                    Get Your Dedicated Account
                                </p>
                                <p class="mt-2 text-sm leading-6 text-slate-600">
                                    Create your personal dedicated virtual account.
                                    You can use it to receive bank transfers directly
                                    into your wallet.
                                </p>
                            </div>
                        </div>
                    </div>

                    <form
                        action="{{ route('agent.wallet.virtual-account.create') }}"
                        method="POST"
                        class="mt-5 js-loading-form js-spa-virtual-account-form"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="js-loading-button inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700"
                        >
                            <i data-lucide="plus-circle" class="js-loading-icon h-5 w-5"></i>
                            <span class="js-loading-text">Create Virtual Account</span>
                        </button>
                    </form>

                @endif

                <button
                    type="button"
                    onclick="closeVirtualAccountModal()"
                    class="mt-3 inline-flex w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50"
                >
                    Close
                </button>

            </div>
        </div>
    </div>
</div>


<script src="https://js.paystack.co/v2/inline.js"></script>
<script>
(function () {
    'use strict';
    const initializeUrl = "{{ route('agent.wallet.fund.initialize') }}";
    const verifyUrl = "{{ route('agent.wallet.fund.verify') }}";
    const csrfToken = document.querySelector('#walletFundingForm input[name="_token"]')?.value || document.querySelector('meta[name="csrf-token"]')?.content || '';

    function notice(message, type = 'success') {
        let el = document.getElementById('walletSpaNotice');
        if (!el) {
            el = document.createElement('div');
            el.id = 'walletSpaNotice';
            el.setAttribute('role', 'status');
            document.body.appendChild(el);
        }
        el.className = 'fixed right-4 top-4 z-[200] max-w-sm rounded-xl px-4 py-3 text-sm font-semibold shadow-xl ' +
            (type === 'error' ? 'bg-red-600 text-white' : type === 'pending' ? 'bg-amber-500 text-white' : 'bg-green-600 text-white');
        el.textContent = message;
        clearTimeout(el._timer);
        el._timer = setTimeout(() => el.remove(), 7000);
    }

    window.openFundWalletModal = function () {
        const modal = document.getElementById('fundWalletModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        setTimeout(() => document.getElementById('fund_amount')?.focus(), 100);
        if (typeof lucide !== 'undefined') lucide.createIcons();
    };
    window.closeFundWalletModal = function () {
        const modal = document.getElementById('fundWalletModal');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };
    window.setFundAmount = function (amount) {
        const input = document.getElementById('fund_amount');
        if (input) { input.value = amount; input.focus(); }
    };
    window.openVirtualAccountModal = function () {
        const modal = document.getElementById('virtualAccountModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (typeof lucide !== 'undefined') lucide.createIcons();
    };
    window.closeVirtualAccountModal = function () {
        const modal = document.getElementById('virtualAccountModal');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    async function refreshWalletPage() {
        const response = await fetch(window.location.href, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
        });
        if (!response.ok) return;
        const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
        const freshBalance = parsed.getElementById('walletBalanceValue');
        const currentBalance = document.getElementById('walletBalanceValue');
        if (freshBalance && currentBalance) {
            currentBalance.dataset.balance = freshBalance.dataset.balance || '';
            currentBalance.textContent = currentBalance.dataset.visible === 'false' ? '₦ ••••••' : freshBalance.textContent.trim();
            document.querySelectorAll('[data-wallet-balance]').forEach(node => {
                node.dataset.balance = freshBalance.dataset.balance || '';
                if (node !== currentBalance) node.textContent = freshBalance.textContent.trim();
            });
        }
        const freshHistory = parsed.getElementById('walletTransactionSection');
        const currentHistory = document.getElementById('walletTransactionSection');
        if (freshHistory && currentHistory) currentHistory.replaceWith(freshHistory);
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    document.addEventListener('submit', async function (event) {
        const form = event.target.closest('#walletFundingForm');
        if (!form) return;
        event.preventDefault();
        const button = event.submitter || form.querySelector('button[type="submit"]');
        const amount = form.querySelector('[name="amount"]');
        if (!button || button.disabled || !amount || !amount.reportValidity()) return;
        const originalText = button.textContent.trim();
        button.disabled = true;
        button.classList.add('cursor-not-allowed', 'opacity-70');
        button.textContent = 'Preparing secure payment...';
        try {
            const response = await fetch(initializeUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json', 'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ amount: amount.value })
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || !result.success || !result.data?.access_code || !result.data?.reference) {
                throw new Error(result.message || 'Unable to initialize payment. Please try again.');
            }
            if (typeof PaystackPop === 'undefined') throw new Error('Paystack Popup did not load. Refresh and try again.');
            window.closeFundWalletModal();
            const popup = new PaystackPop();

            popup.resumeTransaction(result.data.access_code, {
    onSuccess: () => {
        verifyPayment(result.data.reference).catch(error => {
            notice(error.message || 'Payment verification is pending. Please check your wallet shortly.', 'pending');
        });
    },
    onCancel: () => {
        notice('Payment window closed. Checking the payment status...', 'pending');
        verifyPayment(result.data.reference).catch(error => {
            notice(error.message || 'Payment verification is pending. Please check your wallet shortly.', 'pending');
        });
    },
    onError: (error) => {
        notice(error?.message || 'Paystack encountered a checkout error. Checking the payment status...', 'pending');
        verifyPayment(result.data.reference).catch(verifyError => {
            notice(verifyError.message || 'Payment verification is pending. Please check your wallet shortly.', 'pending');
        });
    }
});

        } catch (error) {
            notice(error.message || 'A network error occurred. Please try again.', 'error');
        } finally {
            button.disabled = false;
            button.classList.remove('cursor-not-allowed', 'opacity-70');
            button.textContent = originalText;
        }
    });


async function verifyPayment(reference) {
    // Laravel verifies Paystack and handles wallet credit securely.
    for (let attempt = 0; attempt < 22; attempt++) {

        const delay = attempt === 0
            ? 6000
            : attempt < 12
                ? 5000
                : 30000;

        await new Promise(resolve => setTimeout(resolve, delay));

        const response = await fetch(verifyUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ reference })
        });

        const data = await response.json().catch(() => ({}));

        if (response.ok && data.status === 'successful') {
            notice(data.message || 'Your wallet has been funded successfully.');
            window.location.assign(@json(route('agent.dashboard')));
            return;
        }

        if (data.status === 'failed') {
            notice(data.message || 'The payment was not successful.', 'error');
            return;
        }

        if (!response.ok && response.status !== 422) {
            throw new Error(
                data.message || 'Unable to verify this payment right now.'
            );
        }
    }

    notice(
        'Your payment is taking longer to confirm. Please wait; your wallet will update when Paystack confirms it.',
        'pending'
    );
}


    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        const fund = document.getElementById('fundWalletModal');
        const account = document.getElementById('virtualAccountModal');
        if (fund && !fund.classList.contains('hidden')) window.closeFundWalletModal();
        if (account && !account.classList.contains('hidden')) window.closeVirtualAccountModal();
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') lucide.createIcons();
        @if($errors->any()) window.openFundWalletModal(); @endif
        @if(session('open_virtual_account')) window.openVirtualAccountModal(); @endif
        document.querySelectorAll('.js-loading-form:not(.js-spa-virtual-account-form)').forEach(form => {
            form.addEventListener('submit', function () {
                const button = form.querySelector('.js-loading-button');
                if (!button || button.disabled) return;
                button.disabled = true;
                button.classList.add('cursor-not-allowed', 'opacity-70');
                const label = button.querySelector('.js-loading-text');
                if (label) label.textContent = 'Processing...';
            });
        });
        const balance = document.getElementById('walletBalanceValue');
        const toggle = document.getElementById('toggleWalletBalance');
        if (balance && toggle) toggle.addEventListener('click', function () {
            const visible = balance.dataset.visible !== 'false';
            document.querySelectorAll('[data-wallet-balance]').forEach(node => {
                node.textContent = visible ? '₦ ••••••' : (node.dataset.balance || balance.dataset.balance || '₦0.00');
            });
            balance.dataset.visible = visible ? 'false' : 'true';
            toggle.setAttribute('aria-pressed', visible ? 'false' : 'true');
            toggle.setAttribute('aria-label', visible ? 'Show wallet balance' : 'Hide wallet balance');
            const icon = toggle.querySelector('[data-lucide]');
            if (icon) icon.setAttribute('data-lucide', visible ? 'eye' : 'eye-off');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        });
    });
})();
</script>


@endsection
