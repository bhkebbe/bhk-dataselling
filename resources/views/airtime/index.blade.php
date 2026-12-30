@extends('layouts.customer')

@section('title', 'Buy Airtime | BHK DataSelling')
@section('page-title', 'Buy Airtime')

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">

        {{-- Header --}}
        <div class="mb-8">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-100">
                    <svg class="h-6 w-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>

                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        Buy Airtime
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Recharge any Nigerian network instantly.
                    </p>
                </div>
            </div>
        </div>

        {{-- Success Message --}}
        @if(session('success'))
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-green-600"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M5 13l4 4L19 7"/>
                    </svg>

                    <p class="text-sm font-medium text-green-800">
                        {{ session('success') }}
                    </p>
                </div>
            </div>
        @endif

        {{-- Error Message --}}
        @if(session('error'))
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-600"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M6 18L18 6M6 6l12 12"/>
                    </svg>

                    <p class="text-sm font-medium text-red-800">
                        {{ session('error') }}
                    </p>
                </div>
            </div>
        @endif

        {{-- Validation Errors --}}
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">
                <ul class="space-y-1 text-sm text-red-700">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Purchase Card --}}
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">

            {{-- Card Header --}}
            <div class="border-b border-gray-100 px-6 py-5 sm:px-8">
                <h2 class="text-lg font-semibold text-gray-900">
                    Airtime Recharge
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Enter the recipient details and amount below.
                </p>
            </div>

            {{-- Form --}}
            <form action="{{ route('airtime.purchase') }}" method="POST" class="px-6 py-6 sm:px-8 sm:py-8">
                @csrf
                <input type="hidden" name="submission_token" value="{{ old('submission_token', $submissionToken) }}">
                <div class="space-y-6">

                    {{-- Network --}}
                    <div>
                        <label for="network" class="mb-2 block text-sm font-medium text-gray-700">
                            Network
                        </label>

                        <select
                            name="network"
                            id="network"
                            required
                            class="block w-full rounded-xl border-gray-300 px-4 py-3 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Select network</option>

                            @foreach($pricings as $pricing)
                                <option
                                    value="{{ $pricing->network }}"
                                    data-discount="{{ $pricing->discount_rate }}"
                                    {{ old('network') === $pricing->network ? 'selected' : '' }}
                                >
                                    {{ $pricing->network }}
                                </option>
                            @endforeach
                        </select>

                        <p class="mt-2 text-xs text-gray-500">
                            Select the network you want to recharge.
                        </p>
                    </div>

                    {{-- Phone Number --}}
                    <div>
                        <label for="phone_number" class="mb-2 block text-sm font-medium text-gray-700">
                            Phone Number
                        </label>

                        <input
                            type="tel"
                            name="phone_number"
                            id="phone_number"
                            value="{{ old('phone_number') }}"
                            required
                            maxlength="11"
                            inputmode="numeric"
                            placeholder="08012345678"
                            class="block w-full rounded-xl border-gray-300 px-4 py-3 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            Enter the 11-digit Nigerian phone number.
                        </p>
                    </div>

                    {{-- Amount --}}
                    <div>
                        <label for="amount" class="mb-2 block text-sm font-medium text-gray-700">
                            Airtime Amount
                        </label>

                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                                <span class="text-sm font-medium text-gray-500">₦</span>
                            </div>

                            <input
                                type="number"
                                name="amount"
                                id="amount"
                                value="{{ old('amount') }}"
                                required
                                min="100"
                                max="100000"
                                step="50"
                                inputmode="decimal"
                                placeholder="1000"
                                class="block w-full rounded-xl border-gray-300 py-3 pl-9 pr-4 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                        </div>

                        <p class="mt-2 text-xs text-gray-500">
                            Minimum ₦100 and maximum ₦100,000.
                        </p>
                    </div>

                    {{-- Pricing Summary --}}
                    <div
                        id="pricing-summary"
                        class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5"
                    >
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-gray-900">
                                Payment Summary
                            </h3>

                            <span
                                id="discount-badge"
                                class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700"
                            >
                                0% discount
                            </span>
                        </div>

                        <div class="space-y-3">

                            {{-- Airtime Amount --}}
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">
                                    Airtime Amount
                                </span>

                                <span id="summary-airtime" class="font-medium text-gray-900">
                                    ₦0.00
                                </span>
                            </div>

                            {{-- Discount --}}
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">
                                    Discount
                                </span>

                                <span id="summary-discount-rate" class="font-medium text-green-600">
                                    0%
                                </span>
                            </div>

                            {{-- You Save --}}
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">
                                    You Save
                                </span>

                                <span id="summary-savings" class="font-semibold text-green-600">
                                    ₦0.00
                                </span>
                            </div>

                            <div class="border-t border-indigo-100 pt-3"></div>

                            {{-- Amount Charged --}}
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-gray-900">
                                    Amount Charged
                                </span>

                                <span id="summary-charged" class="text-xl font-bold text-indigo-600">
                                    ₦0.00
                                </span>
                            </div>
                        </div>

                        <p id="summary-message" class="mt-4 text-xs text-gray-500">
                            Select a network and enter an amount to see your discount.
                        </p>
                    </div>

                    {{-- Secure Transaction Info --}}
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <div class="flex items-start gap-3">
                            <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg bg-green-100">
                                <svg class="h-5 w-5 text-green-600"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v2h8z"/>
                                </svg>
                            </div>

                            <div>
                                <p class="text-sm font-medium text-gray-900">
                                    Secure Transaction
                                </p>

                                <p class="mt-1 text-xs leading-5 text-gray-500">
                                    Your wallet will only be charged the discounted amount shown above.
                                    Please confirm the phone number before completing the purchase.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Submit --}}
                    <button
                        type="submit"
                        class="flex w-full items-center justify-center rounded-xl bg-indigo-600 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        <svg class="mr-2 h-5 w-5"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>

                        Buy Airtime
                    </button>

                </div>
            </form>

            {{-- Back --}}
            <div class="border-t border-gray-100 bg-gray-50 px-6 py-4 sm:px-8">
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex items-center text-sm font-medium text-gray-600 hover:text-indigo-600"
                >
                    <svg class="mr-2 h-4 w-4"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M15 19l-7-7 7-7"/>
                    </svg>

                    Back to Dashboard
                </a>
            </div>
        </div>

    </div>
</div>

{{-- Pricing Calculation --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const networkSelect = document.getElementById('network');
    const amountInput = document.getElementById('amount');

    const summaryAirtime = document.getElementById('summary-airtime');
    const summaryDiscountRate = document.getElementById('summary-discount-rate');
    const summarySavings = document.getElementById('summary-savings');
    const summaryCharged = document.getElementById('summary-charged');
    const discountBadge = document.getElementById('discount-badge');
    const summaryMessage = document.getElementById('summary-message');

    function formatNaira(amount) {
        return '₦' + Number(amount).toLocaleString('en-NG', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function updateSummary() {
        const selectedOption = networkSelect.options[networkSelect.selectedIndex];

        const amount = parseFloat(amountInput.value) || 0;
        const discountRate = selectedOption && selectedOption.dataset.discount
            ? parseFloat(selectedOption.dataset.discount)
            : 0;

        const discountAmount = amount * (discountRate / 100);
        const chargedAmount = amount - discountAmount;

        summaryAirtime.textContent = formatNaira(amount);
        summaryDiscountRate.textContent = discountRate.toFixed(2).replace(/\.00$/, '') + '%';
        summarySavings.textContent = formatNaira(discountAmount);
        summaryCharged.textContent = formatNaira(chargedAmount);

        discountBadge.textContent =
            discountRate > 0
                ? discountRate.toFixed(2).replace(/\.00$/, '') + '% discount'
                : '0% discount';

        if (!networkSelect.value) {
            summaryMessage.textContent =
                'Select a network and enter an amount to see your discount.';
        } else if (amount <= 0) {
            summaryMessage.textContent =
                'Enter the airtime amount to calculate your savings.';
        } else if (discountRate > 0) {
            summaryMessage.textContent =
                'Your wallet will be charged ' +
                formatNaira(chargedAmount) +
                ' for ' +
                formatNaira(amount) +
                ' airtime.';
        } else {
            summaryMessage.textContent =
                'No discount is currently configured for this network.';
        }
    }

    networkSelect.addEventListener('change', updateSummary);
    amountInput.addEventListener('input', updateSummary);

    updateSummary();
});
</script>
@endsection
