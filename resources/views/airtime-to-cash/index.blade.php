@extends('layouts.customer')

@section('title', 'Convert your Airtime to Cash| BHK DataSelling')
@section('page-title', 'Convert your Airtime to Cash')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">

    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">


        {{-- =========================================================
             BACK BUTTON
        ========================================================== --}}

        <div class="mb-6">

            <a
                href="{{ route(request()->routeIs('agent.*') ? 'agent.dashboard' : 'dashboard') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >

                <i data-lucide="arrow-left" class="h-4 w-4"></i>

                Back to Dashboard

            </a>

        </div>


        {{-- =========================================================
             PAGE HEADER
        ========================================================== --}}

        <div class="mb-8">

            <div class="mb-3 flex items-center gap-3">

                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-orange-100 text-orange-600">

                    <i
                        data-lucide="arrow-left-right"
                        class="h-6 w-6"
                    ></i>

                </div>

                <div>

                    <p class="text-sm font-semibold text-orange-600">
                        AIRTIME TO CASH
                    </p>

                    <h1 class="text-3xl font-bold tracking-tight text-slate-900">
                        Convert Airtime to Cash
                    </h1>

                </div>

            </div>


            <p class="max-w-2xl text-slate-500">

                Convert your airtime into wallet balance quickly and securely.

                Conversion rates vary by network. Select a network to see your exact payout and service fee.

            </p>

        </div>


        {{-- =========================================================
             SESSION MESSAGES
        ========================================================== --}}

        @if(session('success'))

            <div class="mb-6 rounded-2xl border border-green-200 bg-green-50 p-4">

                <div class="flex items-start gap-3">

                    <i
                        data-lucide="circle-check"
                        class="mt-0.5 h-5 w-5 text-green-600"
                    ></i>

                    <p class="text-sm font-medium text-green-700">

                        {{ session('success') }}

                    </p>

                </div>

            </div>

        @endif


        @if(session('error'))

            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4">

                <div class="flex items-start gap-3">

                    <i
                        data-lucide="circle-alert"
                        class="mt-0.5 h-5 w-5 text-red-600"
                    ></i>

                    <p class="text-sm font-medium text-red-700">

                        {{ session('error') }}

                    </p>

                </div>

            </div>

        @endif


        {{-- =========================================================
             VALIDATION ERRORS
        ========================================================== --}}

        @if($errors->any())

            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4">

                <div class="flex items-start gap-3">

                    <i
                        data-lucide="triangle-alert"
                        class="mt-0.5 h-5 w-5 text-red-600"
                    ></i>

                    <div>

                        <p class="mb-2 text-sm font-semibold text-red-700">
                            Please correct the following:
                        </p>

                        <ul class="space-y-1 text-sm text-red-600">

                            @foreach($errors->all() as $error)

                                <li>
                                    {{ $error }}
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

        <div
            x-data="{
                amount: 0,
                network: '',
                networkDetails: null,
                customerRate: null,
                networkDetailsLoading: false,
                networkDetailsRequestId: 0,
                networkDetailsError: '',
                networkDetailsUrl: @js(request()->routeIs('agent.*') ? route('agent.airtime-to-cash.network-details') : route('airtime-to-cash.network-details')),

                async loadNetworkDetails() {
                    const requestId = ++this.networkDetailsRequestId;
                    const requestedNetwork = this.network;

                    this.networkDetails = null;
                    this.customerRate = null;
                    this.networkDetailsError = '';

                    if (!requestedNetwork) {
                        this.networkDetailsLoading = false;
                        return;
                    }

                    this.networkDetailsLoading = true;

                    try {
                        const response = await fetch(
                            this.networkDetailsUrl + '?network=' + encodeURIComponent(requestedNetwork),
                            {
                                headers: { 'Accept': 'application/json' },
                                cache: 'no-store'
                            }
                        );

                        const result = await response.json();

                        // Ignore responses belonging to an older network selection.
                        if (
                            requestId !== this.networkDetailsRequestId ||
                            this.network !== requestedNetwork
                        ) {
                            return;
                        }

                        if (!response.ok || !result.success) {
                            throw new Error(result.message || 'Receiving details are unavailable.');
                        }

                        if (!result.receiving_number || !result.quote_token) {
                            throw new Error('Valid receiving details and a secure quote were not supplied.');
                        }

                        this.networkDetails = result;
                        this.customerRate = Number(result.customer_rate);
                    } catch (error) {
                        if (
                            requestId === this.networkDetailsRequestId &&
                            this.network === requestedNetwork
                        ) {
                            this.networkDetailsError = error.message || 'Unable to retrieve receiving details.';
                        }
                    } finally {
                        if (requestId === this.networkDetailsRequestId) {
                            this.networkDetailsLoading = false;
                        }
                    }
                },

                get feePercentage() {
                    return this.customerRate !== null
                        ? 100 - this.customerRate
                        : 0;
                },

                get fee() {
                    if (this.customerRate === null) return 0;

                    return Number(this.amount || 0) *
                        (1 - this.customerRate / 100);
                },

                get cashAmount() {
                    if (this.customerRate === null) return 0;

                    return Number(this.amount || 0) *
                        (this.customerRate / 100);
                }
            }"
            class="grid grid-cols-1 gap-6 lg:grid-cols-3"
        >


            {{-- =====================================================
                 FORM
            ====================================================== --}}

            <div class="lg:col-span-2">

                <form
                    method="POST"
                    action="{{ route(request()->routeIs('agent.*') ? 'agent.airtime-to-cash.convert' : 'airtime-to-cash.convert') }}"
                    class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"
                >

                    @csrf

                    <input
                        type="hidden"
                        name="quote_token"
                        x-bind:value="networkDetails?.quote_token ?? ''"
                    >

                    {{-- Form Header --}}

                    <div class="mb-7">

                        <h2 class="text-xl font-bold text-slate-900">
                            Conversion Details
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Enter the airtime information you want to convert.
                        </p>

                    </div>


                    {{-- =================================================
                         NETWORK
                    ================================================== --}}

                    <div class="mb-5">

                        <label
                            for="network"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Network
                        </label>

                        <div class="relative">

                            <i
                                data-lucide="signal"
                                class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                            ></i>

                            <select
                                id="network"
                                name="network"
                                x-model="network"
                                @change="loadNetworkDetails()"
                                required
                                class="w-full appearance-none rounded-xl border border-slate-200 bg-white px-4 py-3 pl-12 text-sm text-slate-700 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                            >

                                <option value="">
                                    Select network
                                </option>

                                <option value="MTN">
                                    MTN
                                </option>

                                <option value="Airtel">
                                    Airtel
                                </option>

                                <option value="Glo">
                                    Glo
                                </option>

                                <option value="9mobile">
                                    9mobile
                                </option>

                            </select>

                        </div>

                    </div>

                    {{-- Provider receiving details --}}
                    <div x-cloak x-show="network" class="mb-6 rounded-2xl border border-orange-200 bg-orange-50 p-5">
                        <div class="flex items-center gap-2 font-semibold text-slate-800">
                            <i data-lucide="building-2" class="h-5 w-5 text-orange-600"></i>
                            Airtime Transfer Details
                        </div>

                        <p x-show="networkDetailsLoading" class="mt-3 text-sm text-slate-600">
                            Retrieving receiving details...
                        </p>

                        <p x-show="networkDetailsError" x-text="networkDetailsError"
                           class="mt-3 text-sm font-medium text-red-600"></p>

                        <div x-show="networkDetails && networkDetails.receiving_number" class="mt-4 space-y-3">
                            <div>
                                <p class="text-xs text-slate-500">Receiving number</p>
                                <p class="text-xl font-bold tracking-wide text-slate-900"
                                   x-text="networkDetails.receiving_number"></p>
                            </div>

                            <div x-show="networkDetails.receiving_name">
                                <p class="text-xs text-slate-500">Account name</p>
                                <p class="font-semibold text-slate-800" x-text="networkDetails.receiving_name"></p>
                            </div>

                            <div x-show="networkDetails.receiving_account">
                                <p class="text-xs text-slate-500">Account details</p>
                                <p class="font-semibold text-slate-800" x-text="networkDetails.receiving_account"></p>
                            </div>

                            <div x-show="networkDetails.conversion_rate">
                                <p class="text-xs text-slate-500">Conversion rate</p>
                                <p class="font-semibold text-slate-800" x-text="networkDetails.conversion_rate"></p>
                            </div>

                            <div x-show="networkDetails.instructions">
                                <p class="text-xs text-slate-500">Transfer instructions</p>
                                <p class="text-sm leading-6 text-slate-700" x-text="networkDetails.instructions"></p>
                            </div>

                            <p class="text-xs text-slate-500">
                                Provider: <span class="font-semibold" x-text="networkDetails.provider"></span>
                            </p>
                        </div>
                    </div>


                    {{-- =================================================
                         PHONE NUMBER
                    ================================================== --}}

                    <div class="mb-5">

                        <label
                            for="phone_number"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Airtime Phone Number
                        </label>

                        <div class="relative">

                            <i
                                data-lucide="phone"
                                class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                            ></i>

                            <input
                                id="phone_number"
                                type="tel"
                                name="phone_number"
                                value="{{ old('phone_number') }}"
                                required
                                placeholder="08012345678"
                                maxlength="11"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 pl-12 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                            >

                        </div>

                    </div>


                    {{-- =================================================
                         AMOUNT
                    ================================================== --}}

                    <div class="mb-6">

                        <label
                            for="amount"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Airtime Amount
                        </label>

                        <div class="relative">

                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-500">
                                ₦
                            </span>

                            <input
                                id="amount"
                                type="number"
                                name="amount"
                                value="{{ old('amount') }}"
                                min="100"
                                max="100000"
                                step="0.01"
                                required
                                x-model.number="amount"
                                placeholder="5000"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 pl-9 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                            >

                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            Minimum ₦100 and maximum ₦100,000.
                        </p>

                    </div>


                    {{-- =================================================
                         SUBMIT BUTTON
                    ================================================== --}}

                    <button
                        type="submit"
                        x-bind:disabled="!networkDetails || !networkDetails.quote_token || networkDetailsLoading"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-orange-600 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    >

                        <i
                            data-lucide="arrow-left-right"
                            class="h-5 w-5"
                        ></i>

                        Convert Airtime to Cash

                    </button>

                </form>

            </div>


            {{-- =====================================================
                 SUMMARY CARD
            ====================================================== --}}

            <div>

                <div class="sticky top-24 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">


                    {{-- Wallet --}}

                    <div class="mb-6 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 p-5 text-white">

                        <div class="flex items-center justify-between">

                            <div>

                                <p class="text-xs font-medium text-white/70">
                                    Current Wallet Balance
                                </p>

                                <p class="mt-2 text-2xl font-bold">

                                    ₦{{ number_format((float) $wallet->balance, 2) }}

                                </p>

                            </div>

                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10">

                                <i
                                    data-lucide="wallet"
                                    class="h-5 w-5"
                                ></i>

                            </div>

                        </div>

                    </div>


                    {{-- Summary Header --}}

                    <div class="mb-5 flex items-center gap-3">

                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-50 text-orange-600">

                            <i
                                data-lucide="receipt"
                                class="h-5 w-5"
                            ></i>

                        </div>

                        <div>

                            <h3 class="font-bold text-slate-900">
                                Conversion Summary
                            </h3>

                            <p class="text-xs text-slate-500">
                                Estimated wallet credit
                            </p>

                        </div>

                    </div>


                    {{-- Summary --}}

                    <div class="space-y-4">


                        {{-- Airtime --}}

                        <div class="flex items-center justify-between gap-4">

                            <span class="text-sm text-slate-500">
                                Airtime Amount
                            </span>

                            <span class="font-semibold text-slate-900">

                                ₦<span
                                    x-text="Number(amount || 0).toLocaleString('en-NG', {
                                        minimumFractionDigits: 2
                                    })"
                                ></span>

                            </span>

                        </div>


                        {{-- Fee --}}

                        <div class="flex items-center justify-between gap-4">

                            <span class="text-sm text-slate-500">

                                Service Fee
                                (<span x-text="feePercentage.toFixed(2) + '%'"></span>)

                            </span>

                            <span class="font-semibold text-red-600">

                                - ₦<span
                                    x-text="Number(fee || 0).toLocaleString('en-NG', {
                                        minimumFractionDigits: 2
                                    })"
                                ></span>

                            </span>

                        </div>


                        {{-- Divider --}}

                        <div class="border-t border-slate-100"></div>


                        {{-- Cash Amount --}}

                        <div class="rounded-2xl bg-green-50 p-4">

                            <div class="flex items-center justify-between gap-4">

                                <div>

                                    <p class="text-xs font-medium text-green-600">
                                        You Receive
                                    </p>

                                    <p class="mt-1 text-2xl font-bold text-green-700">

                                        ₦<span
                                            x-text="Number(cashAmount || 0).toLocaleString('en-NG', {
                                                minimumFractionDigits: 2
                                            })"
                                        ></span>

                                    </p>

                                </div>

                                <i
                                    data-lucide="circle-check"
                                    class="h-6 w-6 text-green-600"
                                ></i>

                            </div>

                        </div>


                        {{-- Information --}}

                        <div class="rounded-2xl bg-slate-50 p-4">

                            <div class="flex items-start gap-3">

                                <i
                                    data-lucide="info"
                                    class="mt-0.5 h-5 w-5 shrink-0 text-blue-600"
                                ></i>

                                <p class="text-xs leading-5 text-slate-500">

                                    After your request is processed, the amount
                                    after the service fee will be credited to
                                    your existing wallet.

                                </p>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


{{-- =============================================================
     LUCIDE ICONS
============================================================= --}}

<script>

    document.addEventListener('DOMContentLoaded', function () {

        if (typeof lucide !== 'undefined') {

            lucide.createIcons();

        }

    });

</script>

@endsection