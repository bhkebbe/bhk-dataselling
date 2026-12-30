@extends('layouts.agent')

@section('title', 'Buy Data')
@section('page-title', 'Buy Data')

@section('content')

<div class="max-w-7xl mx-auto space-y-6">

    {{-- =========================================================
         PAGE HEADER
    ========================================================== --}}

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <div class="flex items-center gap-3">

                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100">
                    <i
                        data-lucide="wifi"
                        class="h-6 w-6 text-emerald-600"
                    ></i>
                </div>

                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                        Buy Data
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Purchase data bundles for your customers.
                    </p>
                </div>

            </div>
        </div>

        {{-- Wallet Balance --}}

        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">

            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                Wallet Balance
            </p>

            <p class="mt-1 text-xl font-bold text-slate-900">
                ₦{{ number_format((float) ($wallet->balance ?? 0), 2) }}
            </p>

        </div>

    </div>


    {{-- =========================================================
         FLASH MESSAGES
    ========================================================== --}}

    @if(session('success'))

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4">

            <div class="flex items-start gap-3">

                <i
                    data-lucide="check-circle"
                    class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600"
                ></i>

                <div>
                    <p class="text-sm font-semibold text-emerald-800">
                        Transaction Successful
                    </p>

                    <p class="mt-1 text-sm text-emerald-700">
                        {{ session('success') }}
                    </p>
                </div>

            </div>

        </div>

    @endif


    @if(session('error'))

        <div class="rounded-2xl border border-red-200 bg-red-50 p-4">

            <div class="flex items-start gap-3">

                <i
                    data-lucide="alert-circle"
                    class="mt-0.5 h-5 w-5 shrink-0 text-red-600"
                ></i>

                <div>
                    <p class="text-sm font-semibold text-red-800">
                        Transaction Failed
                    </p>

                    <p class="mt-1 text-sm text-red-700">
                        {{ session('error') }}
                    </p>
                </div>

            </div>

        </div>

    @endif


    @if($errors->any())

        <div class="rounded-2xl border border-red-200 bg-red-50 p-4">

            <div class="flex items-start gap-3">

                <i
                    data-lucide="alert-circle"
                    class="mt-0.5 h-5 w-5 shrink-0 text-red-600"
                ></i>

                <div>

                    <p class="text-sm font-semibold text-red-800">
                        Please correct the following errors:
                    </p>

                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-700">

                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach

                    </ul>

                </div>

            </div>

        </div>

    @endif


    {{-- =========================================================
         MAIN CONTENT
    ========================================================== --}}

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">


        {{-- =====================================================
             PURCHASE FORM
        ====================================================== --}}

        <div class="lg:col-span-2 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">

            {{-- Card Header --}}

            <div class="mb-6 flex items-center gap-3">

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100">

                    <i
                        data-lucide="shopping-cart"
                        class="h-5 w-5 text-emerald-600"
                    ></i>

                </div>

                <div>

                    <h2 class="text-lg font-bold text-slate-900">
                        Data Purchase
                    </h2>

                    <p class="text-sm text-slate-500">
                        Enter your customer's details and select a plan.
                    </p>

                </div>

            </div>


            {{-- =================================================
                 FORM
            ================================================== --}}

            <form
                method="POST"
                action="{{ route('agent.data.purchase') }}"
                class="space-y-6"
            >

                @csrf

                @csrf

<input
    type="hidden"
    name="submission_token"
    value="{{ old('submission_token', (string) \Illuminate\Support\Str::uuid()) }}"
>

                {{-- =================================================
                     NETWORK
                ================================================== --}}

                <div>

                    <label
                        for="network"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Network
                    </label>

                    <select
                        id="network"
                        name="network"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                    >

                        <option value="">
                            Select Network
                        </option>

                        <option
                            value="MTN"
                            @selected(old('network') === 'MTN')
                        >
                            MTN
                        </option>

                        <option
                            value="Airtel"
                            @selected(old('network') === 'Airtel')
                        >
                            Airtel
                        </option>

                        <option
                            value="Glo"
                            @selected(old('network') === 'Glo')
                        >
                            Glo
                        </option>

                        <option
                            value="9mobile"
                            @selected(old('network') === '9mobile')
                        >
                            9mobile
                        </option>

                    </select>

                    @error('network')

                        <p class="mt-1 text-xs text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- =================================================
                     PHONE NUMBER
                ================================================== --}}

                <div>

                    <label
                        for="phone_number"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Customer Phone Number
                    </label>

                    <input
                        id="phone_number"
                        type="tel"
                        name="phone_number"
                        value="{{ old('phone_number') }}"
                        placeholder="08012345678"
                        maxlength="11"
                        inputmode="numeric"
                        required
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                    >

                    <p class="mt-1.5 text-xs text-slate-500">
                        Enter the customer's 11-digit Nigerian phone number.
                    </p>

                    @error('phone_number')

                        <p class="mt-1 text-xs text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- =================================================
                     DATA PLAN
                ================================================== --}}

                <div>

                    <label
                        for="plan_id"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Data Plan
                    </label>

                    <select
                        id="plan_id"
                        name="plan_id"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                    >

                        <option value="">
                            Select Data Plan
                        </option>

                        @foreach($plans as $plan)

                            <option
                                value="{{ $plan->id }}"
                                data-network="{{ $plan->network }}"
                                data-price="{{ $plan->selling_price }}"
                                data-plan="{{ $plan->plan_name }}"
                                data-validity="{{ $plan->validity }}"
                                @selected((string) old('plan_id') === (string) $plan->id)
                            >
                                {{ $plan->network }}
                                — {{ $plan->plan_name }}
                                @if(filled($plan->validity))
                                    — {{ $plan->validity }}
                                @endif
                                — ₦{{ number_format((float) $plan->selling_price, 2) }}
                            </option>

                        @endforeach

                    </select>

                    @if($plans->isEmpty())

                        <p class="mt-2 text-sm text-red-600">
                            No active data plans are currently available.
                        </p>

                    @else

                        <p class="mt-2 text-xs text-slate-500">
                            Prices are controlled from the admin data-plan settings.
                        </p>

                    @endif

                    @error('plan_id')

                        <p class="mt-1 text-xs text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- =================================================
                     PURCHASE SUMMARY
                ================================================== --}}

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">

                    <div class="flex items-center justify-between gap-4">

                        <div>

                            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                Selected Plan
                            </p>

                            <p
                                id="selected-plan"
                                class="mt-1 font-semibold text-slate-900"
                            >
                                Select a plan
                            </p>

                            <p id="selected-validity" class="mt-1 text-xs text-slate-500 hidden"></p>

                        </div>

                        <div class="text-right">

                            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                Amount
                            </p>

                            <p
                                id="selected-price"
                                class="mt-1 text-xl font-bold text-slate-900"
                            >
                                ₦0.00
                            </p>

                        </div>

                    </div>

                </div>


                {{-- =================================================
                     COMMISSION NOTICE
                ================================================== --}}

                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">

                    <div class="flex items-start gap-3">

                        <i
                            data-lucide="wallet-cards"
                            class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600"
                        ></i>

                        <div>

                            <p class="text-sm font-semibold text-emerald-800">
                                Agent Commission
                            </p>

                            <p class="mt-1 text-xs leading-5 text-emerald-700">
                                Your configured commission will be credited to your
                                wallet after a successful data transaction.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- =================================================
                     BUY BUTTON
                ================================================== --}}

                <button
                    type="submit"
                    @disabled($plans->isEmpty())
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                >

                    <i
                        data-lucide="shopping-cart"
                        class="h-5 w-5"
                    ></i>

                    Buy Data

                </button>


                <p class="text-center text-xs leading-5 text-slate-500">
                    Your wallet will be charged the displayed selling price.
                    Please confirm the customer's phone number before purchasing.
                </p>

            </form>

        </div>


        {{-- =====================================================
             RIGHT INFORMATION PANEL
        ====================================================== --}}

        <div class="space-y-6">


            {{-- Wallet Card --}}

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100">

                        <i
                            data-lucide="wallet"
                            class="h-5 w-5 text-slate-700"
                        ></i>

                    </div>

                    <div>

                        <h3 class="font-bold text-slate-900">
                            Your Wallet
                        </h3>

                        <p class="text-xs text-slate-500">
                            Available balance
                        </p>

                    </div>

                </div>


                <div class="mt-5">

                    <p class="text-2xl font-bold text-slate-900">
                        ₦{{ number_format((float) ($wallet->balance ?? 0), 2) }}
                    </p>

                    <a
                        href="{{ route('agent.wallet.fund') }}"
                        class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >

                        <i
                            data-lucide="plus-circle"
                            class="h-4 w-4"
                        ></i>

                        Fund Wallet

                    </a>

                </div>

            </div>


            {{-- Supported Networks --}}

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100">

                        <i
                            data-lucide="signal"
                            class="h-5 w-5 text-emerald-600"
                        ></i>

                    </div>

                    <div>

                        <h3 class="font-bold text-slate-900">
                            Supported Networks
                        </h3>

                        <p class="text-xs text-slate-500">
                            Available data services
                        </p>

                    </div>

                </div>


                <div class="mt-5 space-y-3">

                    {{-- MTN --}}

                    <div class="flex items-center gap-3 rounded-xl border border-yellow-100 bg-yellow-50 p-3">

                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-yellow-400">
                            <span class="text-xs font-bold text-slate-900">
                                MTN
                            </span>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-slate-900">
                                MTN
                            </p>

                            <p class="text-xs text-slate-500">
                                Data plans available
                            </p>
                        </div>

                    </div>


                    {{-- Airtel --}}

                    <div class="flex items-center gap-3 rounded-xl border border-red-100 bg-red-50 p-3">

                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-500">
                            <span class="text-xs font-bold text-white">
                                A
                            </span>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-slate-900">
                                Airtel
                            </p>

                            <p class="text-xs text-slate-500">
                                Data plans available
                            </p>
                        </div>

                    </div>


                    {{-- Glo --}}

                    <div class="flex items-center gap-3 rounded-xl border border-green-100 bg-green-50 p-3">

                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-green-500">
                            <span class="text-xs font-bold text-white">
                                G
                            </span>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-slate-900">
                                Glo
                            </p>

                            <p class="text-xs text-slate-500">
                                Data plans available
                            </p>
                        </div>

                    </div>


                    {{-- 9mobile --}}

                    <div class="flex items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50 p-3">

                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-600">
                            <span class="text-xs font-bold text-white">
                                9
                            </span>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-slate-900">
                                9mobile
                            </p>

                            <p class="text-xs text-slate-500">
                                Data plans available
                            </p>
                        </div>

                    </div>

                </div>

            </div>


            {{-- Security Notice --}}

            <div class="rounded-3xl border border-blue-100 bg-blue-50 p-5">

                <div class="flex items-start gap-3">

                    <i
                        data-lucide="shield-check"
                        class="mt-0.5 h-5 w-5 shrink-0 text-blue-600"
                    ></i>

                    <div>

                        <p class="text-sm font-semibold text-blue-900">
                            Secure Purchase
                        </p>

                        <p class="mt-1 text-xs leading-5 text-blue-700">
                            Always confirm the customer's phone number and
                            selected data plan before completing the transaction.
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


{{-- =============================================================
     DATA PLAN FILTERING + SUMMARY
============================================================= --}}

<script>
document.addEventListener('DOMContentLoaded', function () {

    const networkSelect = document.getElementById('network');
    const planSelect = document.getElementById('plan_id');
    const selectedPlan = document.getElementById('selected-plan');
    const selectedValidity = document.getElementById('selected-validity');
    const selectedPrice = document.getElementById('selected-price');

    if (!networkSelect || !planSelect) {
        return;
    }

    const allOptions = Array.from(
        planSelect.querySelectorAll('option[data-network]')
    );

    function filterPlans() {

        const network = networkSelect.value;

        let firstVisiblePlan = null;

        allOptions.forEach(function (option) {

            const matches =
                !network ||
                option.dataset.network === network;

            option.hidden = !matches;

            if (matches && !firstVisiblePlan) {
                firstVisiblePlan = option;
            }

        });

        const selectedOption =
            planSelect.options[planSelect.selectedIndex];

        if (
            selectedOption &&
            selectedOption.dataset.network &&
            network &&
            selectedOption.dataset.network !== network
        ) {
            planSelect.value = '';
        }

        updateSummary();
    }


    function updateSummary() {

        const option =
            planSelect.options[planSelect.selectedIndex];

        if (
            !option ||
            !option.value ||
            option.hidden
        ) {

            selectedPlan.textContent = 'Select a plan';
            selectedValidity.textContent = '';
            selectedValidity.classList.add('hidden');
            selectedPrice.textContent = '₦0.00';

            return;
        }

        selectedPlan.textContent =
            option.dataset.plan || option.textContent.trim();

        const validity = option.dataset.validity || '';

        selectedValidity.textContent = validity
            ? 'Validity: ' + validity
            : '';

        selectedValidity.classList.toggle('hidden', !validity);

        const price =
            parseFloat(option.dataset.price || 0);

        selectedPrice.textContent =
            '₦' + price.toLocaleString(
                'en-NG',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );
    }


    networkSelect.addEventListener(
        'change',
        filterPlans
    );

    planSelect.addEventListener(
        'change',
        updateSummary
    );

    filterPlans();

    updateSummary();

});
</script>

@endsection
