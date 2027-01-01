@extends('layouts.customer')

@section('title', 'My Wallet | BHK DataSelling')

@section('page-title', 'Wallet & Transactions')

@section('content')

<section class="min-h-screen bg-slate-50 py-10">

    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">

        {{-- Wallet Balance --}}
        <div class="mt-8 rounded-3xl bg-blue-600 p-7 text-white shadow-xl sm:p-9">

            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">

                <div>

                    <p class="text-sm font-medium text-blue-100">
                        Available Balance
                    </p>

                    <p id="walletBalanceValue" data-wallet-balance data-balance="&#8358;{{ number_format((float) $wallet->balance, 2) }}" class="mt-2 text-4xl font-black tracking-tight sm:text-5xl">
                        &#8358;{{ number_format((float) $wallet->balance, 2) }}
                    </p>

                    <div class="mt-4 flex items-center gap-2 text-sm text-blue-100">

                        <span class="h-2 w-2 rounded-full bg-green-400"></span>

                        Wallet {{ ucfirst($wallet->status) }}

                    </div>

                </div>


                {{-- Fund Wallet Button --}}
                <button
                    type="button"
                    onclick="openFundWalletModal()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 font-bold text-blue-600 transition hover:bg-blue-50"
                >

                    <i
                        data-lucide="plus"
                        class="h-5 w-5"
                    ></i>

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
                        {{ $virtualAccount->account_name ?: $user?->name ?? auth()->user()->name }}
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


        {{-- Quick Services --}}
        <div class="mt-8">

            <h2 class="text-xl font-black text-slate-900">
                Quick Services
            </h2>


            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">

                {{-- Airtime --}}
                <a
                    href="{{ route('airtime') }}"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
                >

                    <i
                        data-lucide="smartphone"
                        class="h-6 w-6 text-blue-600"
                    ></i>

                    <p class="mt-3 text-sm font-bold">
                        Airtime
                    </p>

                </a>


                {{-- Data --}}
                <a
                    href="{{ route('data') }}"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
                >

                    <i
                        data-lucide="wifi"
                        class="h-6 w-6 text-blue-600"
                    ></i>

                    <p class="mt-3 text-sm font-bold">
                        Data
                    </p>

                </a>


                {{-- Cable TV --}}
                <a
                    href="{{ route('cable') }}"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
                >

                    <i
                        data-lucide="tv"
                        class="h-6 w-6 text-blue-600"
                    ></i>

                    <p class="mt-3 text-sm font-bold">
                        Cable TV
                    </p>

                </a>


                {{-- Electricity --}}
                <a
                    href="{{ route('electricity') }}"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
                >

                    <i
                        data-lucide="zap"
                        class="h-6 w-6 text-blue-600"
                    ></i>

                    <p class="mt-3 text-sm font-bold">
                        Electricity
                    </p>

                </a>

            </div>

        </div>


        {{-- Transactions --}}


{{-- Customer and Agent Wallet Transfers --}}
@include('wallet.partials.transfer-panel')
        <div class="mt-10">


            <div class="flex items-center justify-between">

                <div>

                    <h2 class="text-xl font-black text-slate-900">
                        Recent Transactions
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Your latest wallet activities.
                    </p>

                </div>

            </div>


            <div id="walletTransactionSection" class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                @forelse($transactions as $transaction)

                    <div class="flex flex-col gap-4 border-b border-slate-100 p-5 last:border-b-0 sm:flex-row sm:items-center sm:justify-between">

                        <div class="flex items-center gap-4">

                            <div
                                class="flex h-11 w-11 items-center justify-center rounded-xl
                                {{ $transaction->type === 'credit'
                                    ? 'bg-green-50 text-green-600'
                                    : 'bg-red-50 text-red-600'
                                }}"
                            >

                                <i
                                    data-lucide="{{ $transaction->type === 'credit'
                                        ? 'arrow-down-left'
                                        : 'arrow-up-right'
                                    }}"
                                    class="h-5 w-5"
                                ></i>

                            </div>


                            <div>

                                <p class="font-bold text-slate-900">
                                    {{ ucfirst(str_replace('_', ' ', $transaction->category)) }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $transaction->reference }}
                                </p>

                            </div>

                        </div>


                        <div class="text-left sm:text-right">

                            <p
                                class="font-black
                                {{ $transaction->type === 'credit'
                                    ? 'text-green-600'
                                    : 'text-red-600'
                                }}"
                            >

                                {{ $transaction->type === 'credit' ? '+' : '-' }}

                                &#8358;{{ number_format((float) $transaction->amount, 2) }}

                            </p>


                            <p class="mt-1 text-xs text-slate-500">

                                {{ $transaction->created_at->format('d M Y, h:i A') }}

                            </p>

                        </div>

                    </div>

                @empty

                    <div class="p-12 text-center">

                        <i
                            data-lucide="wallet"
                            class="mx-auto h-10 w-10 text-slate-300"
                        ></i>

                        <h3 class="mt-4 font-bold text-slate-900">
                            No transactions yet
                        </h3>

                        <p class="mt-2 text-sm text-slate-500">
                            Your wallet transactions will appear here.
                        </p>

                    </div>

                @endforelse

            </div>


            {{-- Pagination --}}
            <div class="mt-5">
                {{ $transactions->links() }}
            </div>

        </div>

    </div>

</section>


{{-- FUND WALLET MODAL --}}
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
                            <p class="text-sm text-white/75">Add money to your wallet securely.</p>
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
                    action="{{ route('wallet.fund.initialize') }}"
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

            {{-- Header --}}
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <i data-lucide="landmark" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2
                            id="virtualAccountModalTitle"
                            class="text-lg font-black text-slate-900"
                        >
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

                @if($virtualAccount?->isActive() && $virtualAccount->account_number)

                    <div class="rounded-2xl border border-green-200 bg-green-50 p-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100 text-green-600">
                                <i data-lucide="check-circle" class="h-5 w-5"></i>
                            </div>

                            <div>
                                <p class="font-black text-green-900">
                                    Account Ready
                                </p>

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

                    <form
                        action="{{ route('wallet.virtual-account.refresh') }}"
                        method="POST"
                        class="mt-5 js-loading-form"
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
                        action="{{ route('wallet.virtual-account.refresh') }}"
                        method="POST"
                        class="mt-5 js-loading-form"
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
                        action="{{ route('wallet.virtual-account.create') }}"
                        method="POST"
                        class="mt-5 js-loading-form"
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




<script>
    function openVirtualAccountModal() {
        const modal = document.getElementById('virtualAccountModal');

        if (!modal) {
            return;
        }

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    function closeVirtualAccountModal() {
        const modal = document.getElementById('virtualAccountModal');

        if (!modal) {
            return;
        }

        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            const modal = document.getElementById('virtualAccountModal');

            if (modal && !modal.classList.contains('hidden')) {
                closeVirtualAccountModal();
            }
        }
    });

    document.addEventListener('DOMContentLoaded', function () {

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        /*
        |--------------------------------------------------------------------------
        | Automatically reopen DVA modal after create/refresh
        |--------------------------------------------------------------------------
        */
        @if(session('open_virtual_account'))
            openVirtualAccountModal();
        @endif

        /*
        |--------------------------------------------------------------------------
        | Prevent double submission + show processing spinner
        |--------------------------------------------------------------------------
        */
        document.querySelectorAll('.js-loading-form').forEach(function (form) {

            form.addEventListener('submit', function () {

                const button = form.querySelector('.js-loading-button');

                if (!button || button.disabled) {
                    return;
                }

                button.disabled = true;
                button.classList.add('cursor-not-allowed', 'opacity-70');

                const icon = button.querySelector('.js-loading-icon');
                const text = button.querySelector('.js-loading-text');

                if (icon) {
                    icon.setAttribute('data-lucide', 'loader-circle');
                    icon.classList.add('animate-spin');
                }

                if (text) {
                    text.textContent = 'Processing...';
                }

                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            });
        });
    });
</script>

{{-- =========================================================
     FUND WALLET MODAL JAVASCRIPT
     ========================================================= --}}

<script src="https://js.paystack.co/v2/inline.js"></script>
<script>
(function () {
    'use strict';
    const initializeUrl = "{{ route('wallet.fund.initialize') }}";
    const verifyUrl = "{{ route('wallet.fund.verify') }}";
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
            currentBalance.textContent = currentBalance.dataset.visible === 'false' ? 'â‚¦ â€¢â€¢â€¢â€¢â€¢â€¢' : freshBalance.textContent.trim();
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

    async function verifyPayment(reference) {
        // The browser only asks for verification. Paystack status, amount and wallet credit
        // are checked by the existing server-side PaymentService.
        for (let attempt = 0; attempt < 12; attempt++) {
            await new Promise(resolve => setTimeout(resolve, attempt === 0 ? 6000 : 5000));
            const response = await fetch(verifyUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json', 'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ reference })
            });
            const data = await response.json().catch(() => ({}));
            if (response.ok && data.status === 'successful') {
                notice(data.message || 'Your wallet has been funded successfully.');
                window.location.assign(@json(route('dashboard')));
                return;
            }
           
           
           if (data.status === 'failed') {
    notice(data.message || 'The payment was not successful.', 'error');
    return;
}
            
            if (!response.ok && response.status !== 422) {
                throw new Error(data.message || 'Unable to verify this payment right now.');
            }
        }
        notice('Payment is still being confirmed. Your wallet will update when Paystack confirms it.', 'pending');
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

    // Agent virtual-account forms retain their existing in-page AJAX behavior.
    document.addEventListener('submit', async function (event) {
        const form = event.target.closest('.js-spa-virtual-account-form');
        if (!form) return;
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        if (!button || button.disabled) return;
        const label = form.querySelector('.js-loading-text');
        const originalText = label?.textContent || 'Continue';
        button.disabled = true;
        button.classList.add('cursor-not-allowed', 'opacity-70');
        if (label) label.textContent = 'Processing...';
        try {
            const response = await fetch(form.action, {
                method: (form.method || 'POST').toUpperCase(), body: new FormData(form),
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || result.success === false) throw new Error(result.message || 'Request could not be completed.');
            notice(result.message || 'Virtual account request processed.');
            const page = await fetch(window.location.href, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } });
            if (page.ok) {
                const parsed = new DOMParser().parseFromString(await page.text(), 'text/html');
                const fresh = parsed.getElementById('virtualAccountModal');
                const current = document.getElementById('virtualAccountModal');
                if (fresh && current) current.replaceWith(fresh);
                window.openVirtualAccountModal();
            }
        } catch (error) {
            notice(error.message || 'A network error occurred.', 'error');
        } finally {
            button.disabled = false;
            button.classList.remove('cursor-not-allowed', 'opacity-70');
            if (label) label.textContent = originalText;
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
    });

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
                node.textContent = visible ? 'â‚¦ â€¢â€¢â€¢â€¢â€¢â€¢' : (node.dataset.balance || balance.dataset.balance || 'â‚¦0.00');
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
