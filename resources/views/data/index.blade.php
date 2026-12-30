@extends('layouts.customer')

@section('title', 'Buy Data')
@section('page-title', 'Buy Data')

@section('content')

<div class="max-w-6xl mx-auto space-y-6">

    {{-- PAGE HEADER --}}
    <div>
        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">
            Buy Data
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Purchase affordable data bundles instantly.
        </p>
    </div>


    {{-- MAIN CONTENT --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">


        {{-- DATA PURCHASE FORM --}}
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200 shadow-sm p-6">

            {{-- CARD HEADER --}}
            <div class="flex items-center gap-3 mb-6">

                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100">

                    <i
                        data-lucide="wifi"
                        class="h-6 w-6 text-green-600"
                    ></i>

                </div>

                <div>

                    <h2 class="text-lg font-bold text-slate-900">
                        Data Purchase
                    </h2>

                    <p class="text-sm text-slate-500">
                        Select network and data plan
                    </p>

                </div>

            </div>


            {{-- SUCCESS MESSAGE --}}
            @if(session('success'))

                <div class="mb-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">

                    <div class="flex items-center gap-2">

                        <i
                            data-lucide="check-circle"
                            class="h-5 w-5"
                        ></i>

                        <span>
                            {{ session('success') }}
                        </span>

                    </div>

                </div>

            @endif


            {{-- ERROR MESSAGE --}}
            @if(session('error'))

                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">

                    <div class="flex items-center gap-2">

                        <i
                            data-lucide="alert-circle"
                            class="h-5 w-5"
                        ></i>

                        <span>
                            {{ session('error') }}
                        </span>

                    </div>

                </div>

            @endif


            {{-- VALIDATION ERRORS --}}
            @if($errors->any())

                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4">

                    <div class="flex items-center gap-2 text-sm font-semibold text-red-700">

                        <i
                            data-lucide="alert-circle"
                            class="h-5 w-5"
                        ></i>

                        Please correct the following errors:

                    </div>

                    <ul class="mt-2 list-disc pl-5 text-sm text-red-600">

                        @foreach($errors->all() as $error)

                            <li>
                                {{ $error }}
                            </li>

                        @endforeach

                    </ul>

                </div>

            @endif


            {{-- FORM --}}
            <form
                method="POST"
                action="{{ route('data.purchase') }}"
                class="space-y-5"
            >

                @csrf

@csrf

<input
    type="hidden"
    name="submission_token"
    value="{{ old('submission_token', (string) \Illuminate\Support\Str::uuid()) }}"
>
                {{-- NETWORK --}}
                <div>

                    <label
                        for="network"
                        class="block text-sm font-semibold text-slate-700 mb-2"
                    >
                        Network
                    </label>

                    <select
                        id="network"
                        name="network"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-700 outline-none transition focus:border-green-500 focus:ring-2 focus:ring-green-100"
                    >

                        <option value="">
                            Select Network
                        </option>

                        <option
                            value="MTN"
                            {{ old('network') == 'MTN' ? 'selected' : '' }}
                        >
                            MTN
                        </option>

                        <option
                            value="Airtel"
                            {{ old('network') == 'Airtel' ? 'selected' : '' }}
                        >
                            Airtel
                        </option>

                        <option
                            value="Glo"
                            {{ old('network') == 'Glo' ? 'selected' : '' }}
                        >
                            Glo
                        </option>

                        <option
                            value="9mobile"
                            {{ old('network') == '9mobile' ? 'selected' : '' }}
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


                {{-- PHONE NUMBER --}}
                <div>

                    <label
                        for="phone_number"
                        class="block text-sm font-semibold text-slate-700 mb-2"
                    >
                        Phone Number
                    </label>

                    <input
                        id="phone_number"
                        type="tel"
                        name="phone_number"
                        value="{{ old('phone_number') }}"
                        placeholder="08012345678"
                        maxlength="11"
                        required
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-700 outline-none transition focus:border-green-500 focus:ring-2 focus:ring-green-100"
                    >

                    @error('phone_number')

                        <p class="mt-1 text-xs text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- DATA PLAN --}}
                <div>

                    <label
                        for="plan_id"
                        class="block text-sm font-semibold text-slate-700 mb-2"
                    >
                        Data Plan
                    </label>

                    <select
                        id="plan_id"
                        name="plan_id"
                        required
                        disabled
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-700 outline-none transition focus:border-green-500 focus:ring-2 focus:ring-green-100 disabled:bg-slate-100 disabled:text-slate-400 focus:border-green-500 focus:ring-2 focus:ring-green-100"
                    >

                        <option value="">
                            Select Network First
                        </option>

                        @foreach($plans as $plan)

                            <option
                                value="{{ $plan->id }}"
                                data-network="{{ $plan->network }}"
                                data-price="{{ $plan->selling_price }}"
                                data-plan="{{ $plan->plan_name }}"
                                data-validity="{{ $plan->validity }}"
                                {{ old('plan_id') == $plan->id ? 'selected' : '' }}
                            >
                                {{ $plan->plan_name }}
                                @if(filled($plan->validity))
                                    — {{ $plan->validity }}
                                @endif
                                — ₦{{ number_format((float) $plan->selling_price, 2) }}
                            </option>

                        @endforeach

                    </select>

                    @error('plan_id')

                        <p class="mt-1 text-xs text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                    <p
                        id="no-plans-message"
                        class="hidden mt-2 text-xs text-red-600"
                    >
                        No data plans are currently available for this network.
                    </p>

                </div>


                {{-- PURCHASE SUMMARY --}}
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4">

                    <div class="flex items-center justify-between">

                        <div>

                            <p class="text-xs text-slate-500">
                                Purchase
                            </p>

                            <p
                                id="summary-plan"
                                class="font-semibold text-slate-800"
                            >
                                Data Bundle
                            </p>

                            <p id="summary-validity" class="mt-1 text-xs text-slate-500 hidden"></p>

                        </div>

                        <div class="text-right">

                            <p class="text-xs text-slate-500">
                                Amount
                            </p>

                            <p
                                id="summary-amount"
                                class="font-bold text-slate-900"
                            >
                                Select plan
                            </p>

                        </div>

                    </div>

                </div>


                {{-- BUY DATA BUTTON --}}
                <button
                    type="submit"
                    id="buy-data-button"
                    disabled
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-green-600 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                >

                    <i
                        data-lucide="shopping-cart"
                        class="h-5 w-5"
                    ></i>

                    Buy Data

                </button>


                <p class="text-center text-xs text-slate-500">
                    Your wallet will be charged when the transaction is processed.
                </p>

            </form>

        </div>


        {{-- INFORMATION CARD --}}
        <div class="rounded-3xl bg-white border border-slate-200 shadow-sm p-6">

            {{-- ICON --}}
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100">

                <i
                    data-lucide="info"
                    class="h-6 w-6 text-green-600"
                ></i>

            </div>


            {{-- HEADING --}}
            <h3 class="mt-5 text-xl font-bold text-slate-900">
                Fast Data Purchase
            </h3>


            {{-- DESCRIPTION --}}
            <p class="mt-3 text-sm leading-6 text-slate-600">
                Buy mobile data quickly and conveniently. Select your network,
                enter the customer's phone number, choose a data plan and
                click the <strong>Buy Data</strong> button to continue.
            </p>


            {{-- SUPPORTED NETWORKS --}}
            <div class="mt-6">

                <p class="text-sm font-semibold text-slate-900 mb-3">
                    Supported Networks
                </p>


                <div class="space-y-3">

                    {{-- MTN --}}
                    <div class="flex items-center gap-3 rounded-xl bg-yellow-50 border border-yellow-100 p-3">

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
                                Data bundles available
                            </p>

                        </div>

                    </div>


                    {{-- AIRTEL --}}
                    <div class="flex items-center gap-3 rounded-xl bg-red-50 border border-red-100 p-3">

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
                                Data bundles available
                            </p>

                        </div>

                    </div>


                    {{-- GLO --}}
                    <div class="flex items-center gap-3 rounded-xl bg-green-50 border border-green-100 p-3">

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
                                Data bundles available
                            </p>

                        </div>

                    </div>


                    {{-- 9MOBILE --}}
                    <div class="flex items-center gap-3 rounded-xl bg-emerald-50 border border-emerald-100 p-3">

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
                                Data bundles available
                            </p>

                        </div>

                    </div>

                </div>

            </div>


            {{-- NOTICE --}}
            <div class="mt-6 rounded-xl bg-blue-50 border border-blue-100 p-4">

                <div class="flex gap-3">

                    <i
                        data-lucide="shield-check"
                        class="h-5 w-5 shrink-0 text-blue-600"
                    ></i>

                    <p class="text-xs leading-5 text-blue-700">
                        Please confirm the phone number and selected data plan
                        before completing your purchase.
                    </p>

                </div>

            </div>

        </div>

    </div>

</div>


{{-- =========================================================
     DATA PLAN JAVASCRIPT
========================================================= --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    const networkSelect = document.getElementById('network');
    const planSelect = document.getElementById('plan_id');

    const summaryPlan = document.getElementById('summary-plan');
    const summaryValidity = document.getElementById('summary-validity');
    const summaryAmount = document.getElementById('summary-amount');

    const buyButton = document.getElementById('buy-data-button');
    const noPlansMessage = document.getElementById('no-plans-message');

    const allPlanOptions = Array.from(
        planSelect.querySelectorAll('option[data-network]')
    );

    function resetPlanSelection() {

        planSelect.value = '';

        summaryPlan.textContent = 'Data Bundle';
        summaryValidity.textContent = '';
        summaryValidity.classList.add('hidden');
        summaryAmount.textContent = 'Select plan';

        buyButton.disabled = true;

    }


    function filterPlans() {

        const selectedNetwork = networkSelect.value;

        resetPlanSelection();

        noPlansMessage.classList.add('hidden');

        if (!selectedNetwork) {

            planSelect.disabled = true;

            planSelect.innerHTML = '<option value="">Select Network First</option>';

            allPlanOptions.forEach(function (option) {

                planSelect.appendChild(option.cloneNode(true));

            });

            return;
        }


        planSelect.disabled = false;

        planSelect.innerHTML = '<option value="">Select Data Plan</option>';

        let availablePlans = 0;


        allPlanOptions.forEach(function (option) {

            if (option.dataset.network === selectedNetwork) {

                planSelect.appendChild(
                    option.cloneNode(true)
                );

                availablePlans++;

            }

        });


        if (availablePlans === 0) {

            planSelect.disabled = true;

            noPlansMessage.classList.remove('hidden');

        }

    }


    function updateSummary() {

        const selectedOption =
            planSelect.options[planSelect.selectedIndex];


        if (
            !selectedOption ||
            !selectedOption.value
        ) {

            summaryPlan.textContent = 'Data Bundle';
            summaryValidity.textContent = '';
            summaryValidity.classList.add('hidden');
            summaryAmount.textContent = 'Select plan';

            buyButton.disabled = true;

            return;

        }


        const planName =
            selectedOption.dataset.plan;

        const price =
            parseFloat(selectedOption.dataset.price);


        summaryPlan.textContent = planName;

        const validity = selectedOption.dataset.validity || '';

        summaryValidity.textContent = validity
            ? 'Validity: ' + validity
            : '';

        summaryValidity.classList.toggle('hidden', !validity);

        summaryAmount.textContent =
            '₦' + price.toLocaleString(
                'en-NG',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );


        buyButton.disabled = false;

    }


    networkSelect.addEventListener(
        'change',
        filterPlans
    );


    planSelect.addEventListener(
        'change',
        updateSummary
    );


    /*
     * Initialize the page.
     */
    filterPlans();


    /*
     * Restore previous plan after validation error.
     */
    const oldPlanId =
        @json(old('plan_id'));


    if (oldPlanId) {

        const matchingOption =
            Array.from(
                planSelect.options
            ).find(function (option) {

                return option.value == oldPlanId;

            });


        if (matchingOption) {

            planSelect.value = oldPlanId;

            updateSummary();

        }

    }


    /*
     * Initialize Lucide icons if available.
     */
    if (typeof lucide !== 'undefined') {

        lucide.createIcons();

    }

});

</script>

@endsection