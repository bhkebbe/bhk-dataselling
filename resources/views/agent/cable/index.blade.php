@extends('layouts.agent')

@section('title', 'Cable TV')
@section('page-title', 'Cable TV')

@section('content')

<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">

    {{-- =========================================================
        PAGE HEADER
    ========================================================== --}}
    <div class="mb-8">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div class="flex items-center gap-3">

                <div
                    class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600"
                >
                    <i
                        data-lucide="tv"
                        class="h-6 w-6"
                    ></i>
                </div>

                <div>
                    <h1 class="text-2xl font-black text-slate-900 sm:text-3xl">
                        Cable TV
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Subscribe to DStv, GOtv or Startimes using your agent wallet.
                    </p>
                </div>

            </div>

            <a
                href="{{ route('agent.wallet') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
            >
                <i data-lucide="wallet" class="h-4 w-4"></i>
                Wallet
            </a>

        </div>

    </div>


    {{-- =========================================================
        SUCCESS MESSAGE
    ========================================================== --}}
    @if(session('success'))

        <div
            class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4"
        >

            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600"
            >
                <i data-lucide="circle-check" class="h-5 w-5"></i>
            </div>

            <div>
                <p class="font-bold text-emerald-800">
                    Cable TV Purchase Successful
                </p>

                <p class="mt-1 text-sm leading-6 text-emerald-700">
                    {{ session('success') }}
                </p>
            </div>

        </div>

    @endif


    {{-- =========================================================
        ERROR MESSAGE
    ========================================================== --}}
    @if(session('error'))

        <div
            class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4"
        >

            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600"
            >
                <i data-lucide="circle-alert" class="h-5 w-5"></i>
            </div>

            <div>
                <p class="font-bold text-red-800">
                    Cable TV Purchase Failed
                </p>

                <p class="mt-1 text-sm leading-6 text-red-700">
                    {{ session('error') }}
                </p>
            </div>

        </div>

    @endif


    {{-- =========================================================
        VALIDATION ERRORS
    ========================================================== --}}
    @if($errors->any())

        <div
            class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-5"
        >

            <div class="flex items-start gap-3">

                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600"
                >
                    <i data-lucide="alert-circle" class="h-5 w-5"></i>
                </div>

                <div>

                    <p class="font-bold text-red-800">
                        Please correct the following:
                    </p>

                    <ul class="mt-2 space-y-1 text-sm text-red-700">

                        @foreach($errors->all() as $error)

                            <li class="flex items-start gap-2">

                                <span
                                    class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-red-500"
                                ></span>

                                <span>
                                    {{ $error }}
                                </span>

                            </li>

                        @endforeach

                    </ul>

                </div>

            </div>

        </div>

    @endif


    {{-- =========================================================
        MAIN CONTENT
    ========================================================== --}}
    <div class="grid gap-6 lg:grid-cols-3">

        {{-- =====================================================
            CABLE SUBSCRIPTION FORM
        ====================================================== --}}
        <div class="lg:col-span-2">

            <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">

                {{-- Header --}}
                <div class="border-b border-slate-100 p-6 sm:p-7">

                    <div class="flex items-center gap-3">

                        <div
                            class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"
                        >
                            <i data-lucide="tv" class="h-5 w-5"></i>
                        </div>

                        <div>

                            <h2 class="text-lg font-black text-slate-900">
                                Subscription Details
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Enter the customer's cable TV subscription details.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- Form --}}
                <form
                    method="POST"
                    action="{{ route('agent.cable.purchase') }}"
                    class="p-6 sm:p-7"
                >

                    @csrf


                    {{-- =================================================
                        PROVIDER
                    ================================================== --}}
                    <div>

                        <label
                            for="provider"
                            class="block text-sm font-bold text-slate-700"
                        >
                            Cable Provider
                        </label>

                        <div class="relative mt-2">

                            <select
                                id="provider"
                                name="provider"
                                required
                                class="w-full appearance-none rounded-xl border border-slate-300 bg-white px-4 py-3.5 pr-11 text-sm font-semibold text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >

                                <option value="">
                                    Select provider
                                </option>

                                <option
                                    value="DSTV"
                                    @selected(old('provider') === 'DSTV')
                                >
                                    DStv
                                </option>

                                <option
                                    value="GOtv"
                                    @selected(old('provider') === 'GOtv')
                                >
                                    GOtv
                                </option>

                                <option
                                    value="Startimes"
                                    @selected(old('provider') === 'Startimes')
                                >
                                    Startimes
                                </option>

                            </select>

                            <i
                                data-lucide="chevron-down"
                                class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            ></i>

                        </div>

                    </div>


                    {{-- =================================================
                        SMARTCARD NUMBER
                    ================================================== --}}
                    <div class="mt-6">

                        <label
                            for="smartcard_number"
                            class="block text-sm font-bold text-slate-700"
                        >
                            Smartcard / IUC Number
                        </label>

                        <div class="relative mt-2">

                            <span
                                class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                            >
                                <i
                                    data-lucide="credit-card"
                                    class="h-5 w-5"
                                ></i>
                            </span>

                            <input
                                id="smartcard_number"
                                name="smartcard_number"
                                type="text"
                                inputmode="numeric"
                                value="{{ old('smartcard_number') }}"
                                placeholder="Enter smartcard number"
                                minlength="6"
                                maxlength="30"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white py-3.5 pl-12 pr-4 text-sm font-semibold text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >

                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            Enter the customer's valid smartcard or IUC number.
                        </p>

                    </div>


                    {{-- =================================================
                        PACKAGE
                    ================================================== --}}
                    <div class="mt-6">

                        <label
                            for="package"
                            class="block text-sm font-bold text-slate-700"
                        >
                            Subscription Package
                        </label>

                        <div class="relative mt-2">

                            <span
                                class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                            >
                                <i
                                    data-lucide="layers"
                                    class="h-5 w-5"
                                ></i>
                            </span>

                            <input
                                id="package"
                                name="package"
                                type="text"
                                value="{{ old('package') }}"
                                placeholder="e.g. DStv Compact, GOtv Max"
                                maxlength="100"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white py-3.5 pl-12 pr-4 text-sm font-semibold text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >

                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            Enter the exact package name.
                        </p>

                    </div>


                    {{-- =================================================
                        AMOUNT
                    ================================================== --}}
                    <div class="mt-6">

                        <label
                            for="amount"
                            class="block text-sm font-bold text-slate-700"
                        >
                            Amount
                        </label>

                        <div class="relative mt-2">

                            <span
                                class="absolute left-4 top-1/2 -translate-y-1/2 text-base font-black text-slate-500"
                            >
                                ₦
                            </span>

                            <input
                                id="amount"
                                name="amount"
                                type="number"
                                min="100"
                                max="500000"
                                step="0.01"
                                value="{{ old('amount') }}"
                                placeholder="5000"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white py-3.5 pl-10 pr-4 text-sm font-semibold text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >

                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            Minimum ₦100 and maximum ₦500,000.
                        </p>

                    </div>


                    {{-- =================================================
                        QUICK AMOUNTS
                    ================================================== --}}
                    <div class="mt-6">

                        <p class="text-sm font-bold text-slate-700">
                            Quick Amount
                        </p>

                        <div class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-6">

                            @foreach([1000, 2000, 3000, 5000, 10000, 20000] as $quickAmount)

                                <button
                                    type="button"
                                    onclick="setCableAmount({{ $quickAmount }})"
                                    class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                                >
                                    ₦{{ number_format($quickAmount) }}
                                </button>

                            @endforeach

                        </div>

                    </div>


                    {{-- =================================================
                        SUBMIT
                    ================================================== --}}
                    <div class="mt-8">

                        <button
                            type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-4 text-sm font-black text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100"
                        >

                            <i
                                data-lucide="tv"
                                class="h-5 w-5"
                            ></i>

                            Continue Cable TV Purchase

                        </button>

                    </div>

                </form>

            </div>

        </div>


        {{-- =====================================================
            RIGHT SIDEBAR
        ====================================================== --}}
        <div class="space-y-6">

            {{-- =================================================
                WALLET CARD
            ================================================== --}}
            <div
                class="overflow-hidden rounded-3xl bg-slate-900 p-6 text-white shadow-sm"
            >

                <div class="flex items-center justify-between">

                    <div>

                        <p class="text-xs font-bold uppercase tracking-widest text-slate-400">
                            Agent Wallet
                        </p>

                        <p class="mt-2 text-2xl font-black">
                            ₦{{ number_format((float) $wallet->balance, 2) }}
                        </p>

                    </div>

                    <div
                        class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10"
                    >
                        <i
                            data-lucide="wallet"
                            class="h-5 w-5"
                        ></i>
                    </div>

                </div>

                <div class="mt-5">

                    @if($wallet->status === 'active')

                        <div class="flex items-center gap-2 text-xs font-semibold text-emerald-300">

                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>

                            Wallet active

                        </div>

                    @else

                        <div class="flex items-center gap-2 text-xs font-semibold text-red-300">

                            <span class="h-2 w-2 rounded-full bg-red-400"></span>

                            Wallet inactive

                        </div>

                    @endif

                </div>

                <a
                    href="{{ route('agent.wallet') }}"
                    class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/15"
                >
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                    Manage Wallet
                </a>

            </div>


            {{-- =================================================
                AVAILABLE PROVIDERS
            ================================================== --}}
            <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 p-6">

                    <div class="flex items-center gap-3">

                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"
                        >
                            <i data-lucide="radio" class="h-5 w-5"></i>
                        </div>

                        <div>

                            <h3 class="font-black text-slate-900">
                                Available Providers
                            </h3>

                            <p class="mt-1 text-xs text-slate-500">
                                Supported cable networks
                            </p>

                        </div>

                    </div>

                </div>

                <div class="space-y-3 p-6">

                    <div
                        class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-4"
                    >

                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700"
                        >
                            <i data-lucide="tv" class="h-5 w-5"></i>
                        </div>

                        <div>

                            <p class="text-sm font-bold text-slate-800">
                                DStv
                            </p>

                            <p class="text-xs text-slate-500">
                                Digital satellite television
                            </p>

                        </div>

                    </div>


                    <div
                        class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-4"
                    >

                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700"
                        >
                            <i data-lucide="tv" class="h-5 w-5"></i>
                        </div>

                        <div>

                            <p class="text-sm font-bold text-slate-800">
                                GOtv
                            </p>

                            <p class="text-xs text-slate-500">
                                Digital terrestrial television
                            </p>

                        </div>

                    </div>


                    <div
                        class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-4"
                    >

                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700"
                        >
                            <i data-lucide="tv" class="h-5 w-5"></i>
                        </div>

                        <div>

                            <p class="text-sm font-bold text-slate-800">
                                Startimes
                            </p>

                            <p class="text-xs text-slate-500">
                                Digital television service
                            </p>

                        </div>

                    </div>

                </div>

            </div>


            {{-- =================================================
                IMPORTANT INFORMATION
            ================================================== --}}
            <div class="rounded-3xl border border-amber-200 bg-amber-50 p-6">

                <div class="flex items-start gap-3">

                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700"
                    >
                        <i
                            data-lucide="triangle-alert"
                            class="h-5 w-5"
                        ></i>
                    </div>

                    <div>

                        <h3 class="font-black text-amber-900">
                            Before You Purchase
                        </h3>

                        <ul class="mt-3 space-y-2 text-xs leading-5 text-amber-800">

                            <li>
                                • Confirm the smartcard/IUC number.
                            </li>

                            <li>
                                • Confirm the package and amount.
                            </li>

                            <li>
                                • Make sure your wallet has enough balance.
                            </li>

                        </ul>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


{{-- =========================================================
    JAVASCRIPT
========================================================== --}}
<script>
    function setCableAmount(amount) {

        const input = document.getElementById('amount');

        if (!input) {
            return;
        }

        input.value = amount;
        input.focus();
    }

    document.addEventListener('DOMContentLoaded', function () {

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

    });
</script>

@endsection