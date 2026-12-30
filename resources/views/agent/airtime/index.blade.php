@extends('layouts.agent')

@section('title', 'Buy Airtime')
@section('page-title', 'Buy Airtime')

@section('content')

<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">

    {{-- =========================================================
        PAGE HEADER
    ========================================================== --}}
    <div class="mb-8">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <div class="flex items-center gap-3">

                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600"
                    >
                        <i
                            data-lucide="smartphone"
                            class="h-6 w-6"
                        ></i>
                    </div>

                    <div>
                        <h1 class="text-2xl font-black text-slate-900 sm:text-3xl">
                            Buy Airtime
                        </h1>

                        <p class="mt-1 text-sm text-slate-500">
                            Purchase airtime instantly from your agent wallet.
                        </p>
                    </div>

                </div>
            </div>

            <a
                href="{{ route('agent.wallet') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
            >
                <i
                    data-lucide="wallet"
                    class="h-4 w-4"
                ></i>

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
                <i
                    data-lucide="circle-check"
                    class="h-5 w-5"
                ></i>
            </div>

            <div class="min-w-0">

                <p class="font-bold text-emerald-800">
                    Airtime Purchase Successful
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
                <i
                    data-lucide="circle-alert"
                    class="h-5 w-5"
                ></i>
            </div>

            <div class="min-w-0">

                <p class="font-bold text-red-800">
                    Airtime Purchase Failed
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
                    <i
                        data-lucide="alert-circle"
                        class="h-5 w-5"
                    ></i>
                </div>

                <div>

                    <p class="font-bold text-red-800">
                        Please correct the following:
                    </p>

                    <ul class="mt-2 space-y-1 text-sm text-red-700">

                        @foreach($errors->all() as $error)

                            <li class="flex items-start gap-2">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-red-500"></span>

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
        MAIN GRID
    ========================================================== --}}
    <div class="grid gap-6 lg:grid-cols-3">

        {{-- =====================================================
            PURCHASE FORM
        ====================================================== --}}
        <div class="lg:col-span-2">

            <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">

                {{-- Card Header --}}
                <div class="border-b border-slate-100 p-6 sm:p-7">

                    <div class="flex items-center gap-3">

                        <div
                            class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"
                        >
                            <i
                                data-lucide="phone"
                                class="h-5 w-5"
                            ></i>
                        </div>

                        <div>

                            <h2 class="text-lg font-black text-slate-900">
                                Airtime Details
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Enter the recipient details below.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- Form --}}
                <form
                    method="POST"
                    action="{{ route('agent.airtime.purchase') }}"
                    class="p-6 sm:p-7"
                >

                    @csrf

                    <input type="hidden" name="submission_token" value="{{ old('submission_token', $submissionToken) }}">
                    {{-- Network --}}
                    <div>
                        <label
                            for="network"
                            class="block text-sm font-bold text-slate-700"
                        >
                            Network
                        </label>

                        <div class="relative mt-2">
                            <select
                                id="network"
                                name="network"
                                required
                                class="w-full appearance-none rounded-xl border border-slate-300 bg-white px-4 py-3.5 pr-11 text-sm font-semibold text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >
                                <option value="">Select network</option>

                                @foreach($pricings as $pricing)
                                    <option
                                        value="{{ $pricing->network }}"
                                        data-discount="{{ $pricing->discount_rate }}"
                                        @selected(old('network') === $pricing->network)
                                    >
                                        {{ $pricing->network }} ({{ number_format((float) $pricing->discount_rate, 2) }}% discount)
                                    </option>
                                @endforeach
                            </select>

                            <i
                                data-lucide="chevron-down"
                                class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            ></i>
                        </div>
                    </div>


                    {{-- Phone Number --}}
                    <div class="mt-6">

                        <label
                            for="phone_number"
                            class="block text-sm font-bold text-slate-700"
                        >
                            Phone Number
                        </label>

                        <div class="relative mt-2">

                            <span
                                class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                            >
                                <i
                                    data-lucide="phone"
                                    class="h-5 w-5"
                                ></i>
                            </span>

                            <input
                                id="phone_number"
                                name="phone_number"
                                type="tel"
                                inputmode="numeric"
                                maxlength="11"
                                value="{{ old('phone_number') }}"
                                placeholder="08012345678"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white py-3.5 pl-12 pr-4 text-sm font-semibold text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >

                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            Enter a valid Nigerian mobile number.
                        </p>

                    </div>


                    {{-- Amount --}}
                    <div class="mt-6">

                        <label
                            for="amount"
                            class="block text-sm font-bold text-slate-700"
                        >
                            Airtime Amount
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
                                max="100000"
                                step="0.01"
                                value="{{ old('amount') }}"
                                placeholder="100"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white py-3.5 pl-10 pr-4 text-sm font-semibold text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >

                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            Minimum ₦100 and maximum ₦100,000.
                        </p>

                        {{-- Live Payment Summary --}}
                        <div
                            id="airtimeSummary"
                            class="mt-5 rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4"
                        >
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <h3 class="text-sm font-bold text-slate-800">
                                    Payment Summary
                                </h3>
                                <span
                                    id="discountBadge"
                                    class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700"
                                >
                                    0.00% discount
                                </span>
                            </div>

                            <div class="space-y-3 text-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-slate-600">Airtime amount</span>
                                    <span id="summaryAirtime" class="font-semibold text-slate-800">₦0.00</span>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-slate-600">Discount</span>
                                    <span id="summaryDiscount" class="font-semibold text-emerald-600">-₦0.00</span>
                                </div>

                                <div class="border-t border-indigo-100 pt-3">
                                    <div class="flex items-center justify-between gap-4">
                                        <span class="font-bold text-slate-800">Wallet debit</span>
                                        <span id="summaryCharged" class="text-lg font-black text-indigo-700">₦0.00</span>
                                    </div>
                                </div>
                            </div>

                            <p class="mt-3 text-xs leading-5 text-slate-500">
                                This is an estimate. The final wallet debit is calculated securely by the server.
                            </p>
                        </div>

                    </div>


                    {{-- Quick Amounts --}}
                    <div class="mt-6">

                        <p class="text-sm font-bold text-slate-700">
                            Quick Amount
                        </p>

                        <div class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-6">

                            @foreach([100, 200, 500, 1000, 2000, 5000] as $quickAmount)

                                <button
                                    type="button"
                                    onclick="setAirtimeAmount({{ $quickAmount }})"
                                    class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                                >
                                    ₦{{ number_format($quickAmount) }}
                                </button>

                            @endforeach

                        </div>

                    </div>


                    {{-- Submit --}}
                    <div class="mt-8">

                        <button
                            type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-4 text-sm font-black text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100"
                        >

                            <i
                                data-lucide="send"
                                class="h-5 w-5"
                            ></i>

                            Purchase Airtime

                        </button>

                    </div>

                </form>

            </div>

        </div>


        {{-- =====================================================
            SIDE INFORMATION
        ====================================================== --}}
        <div class="space-y-6">

            {{-- Network Pricing --}}
            <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 p-6">

                    <div class="flex items-center gap-3">

                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"
                        >
                            <i
                                data-lucide="badge-percent"
                                class="h-5 w-5"
                            ></i>
                        </div>

                        <div>

                            <h3 class="font-black text-slate-900">
                                Airtime Pricing
                            </h3>

                            <p class="mt-1 text-xs text-slate-500">
                                Current network discounts
                            </p>

                        </div>

                    </div>

                </div>


                <div class="divide-y divide-slate-100">

                    @forelse($pricings as $pricing)

                        <div class="flex items-center justify-between gap-4 px-6 py-4">

                            <div>

                                <p class="text-sm font-bold text-slate-800">
                                    {{ $pricing->network }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    Airtime purchase
                                </p>

                            </div>

                            <div
                                class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-black text-emerald-700"
                            >
                                {{ number_format((float) $pricing->discount_rate, 2) }}% off
                            </div>

                        </div>

                    @empty

                        <div class="p-6 text-center">

                            <i
                                data-lucide="circle-help"
                                class="mx-auto h-8 w-8 text-slate-300"
                            ></i>

                            <p class="mt-3 text-sm font-semibold text-slate-500">
                                No airtime pricing available.
                            </p>

                        </div>

                    @endforelse

                </div>

            </div>


            {{-- How It Works --}}
            <div class="rounded-3xl bg-slate-900 p-6 text-white shadow-sm">

                <div class="flex items-center gap-3">

                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10"
                    >
                        <i
                            data-lucide="zap"
                            class="h-5 w-5"
                        ></i>
                    </div>

                    <h3 class="font-black">
                        How It Works
                    </h3>

                </div>

                <div class="mt-6 space-y-5">

                    <div class="flex gap-3">

                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-500 text-xs font-black"
                        >
                            1
                        </div>

                        <div>

                            <p class="text-sm font-bold">
                                Select network
                            </p>

                            <p class="mt-1 text-xs leading-5 text-slate-300">
                                Choose the customer's mobile network.
                            </p>

                        </div>

                    </div>


                    <div class="flex gap-3">

                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-500 text-xs font-black"
                        >
                            2
                        </div>

                        <div>

                            <p class="text-sm font-bold">
                                Enter number and amount
                            </p>

                            <p class="mt-1 text-xs leading-5 text-slate-300">
                                Enter the recipient's number and airtime value.
                            </p>

                        </div>

                    </div>


                    <div class="flex gap-3">

                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-500 text-xs font-black"
                        >
                            3
                        </div>

                        <div>

                            <p class="text-sm font-bold">
                                Complete purchase
                            </p>

                            <p class="mt-1 text-xs leading-5 text-slate-300">
                                Your agent wallet is debited automatically.
                            </p>

                        </div>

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
    function formatNaira(value) {
        return '₦' + Number(value || 0).toLocaleString('en-NG', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function updateAirtimeSummary() {
        const networkSelect = document.getElementById('network');
        const amountInput = document.getElementById('amount');

        if (!networkSelect || !amountInput) return;

        const selectedOption = networkSelect.options[networkSelect.selectedIndex];
        const amount = Math.max(0, parseFloat(amountInput.value) || 0);
        const discountRate = selectedOption && selectedOption.value
            ? (parseFloat(selectedOption.dataset.discount) || 0)
            : 0;

        const discountAmount = amount * (discountRate / 100);
        const chargedAmount = amount - discountAmount;

        const airtimeDisplay = document.getElementById('summaryAirtime');
        const discountDisplay = document.getElementById('summaryDiscount');
        const chargedDisplay = document.getElementById('summaryCharged');
        const badge = document.getElementById('discountBadge');

        if (airtimeDisplay) airtimeDisplay.textContent = formatNaira(amount);
        if (discountDisplay) discountDisplay.textContent = '-' + formatNaira(discountAmount);
        if (chargedDisplay) chargedDisplay.textContent = formatNaira(chargedAmount);
        if (badge) badge.textContent = discountRate.toFixed(2) + '% discount';
    }

    function setAirtimeAmount(amount) {
        const input = document.getElementById('amount');
        if (!input) return;

        input.value = amount;
        updateAirtimeSummary();
        input.focus();
    }

    document.addEventListener('DOMContentLoaded', function () {
        const networkSelect = document.getElementById('network');
        const amountInput = document.getElementById('amount');

        if (networkSelect) {
            networkSelect.addEventListener('change', updateAirtimeSummary);
        }

        if (amountInput) {
            amountInput.addEventListener('input', updateAirtimeSummary);
        }

        updateAirtimeSummary();

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

@endsection
