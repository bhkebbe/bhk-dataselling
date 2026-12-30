@extends('layouts.customer')
@section('title', 'Buy Electricity | BHK DataSelling')

@section('page-title', 'Electricity Bills')
@section('content')

<div class="min-h-screen bg-slate-50 py-8">

    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">

        {{-- =========================================================
             PAGE HEADER
        ========================================================== --}}

        <div class="mb-8">

            <div class="flex items-center gap-3">

                <a
                    href="{{ route('dashboard') }}"
                    class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-100 hover:text-blue-600"
                    title="Back to Dashboard"
                >
                    <i data-lucide="arrow-left" class="h-5 w-5"></i>
                </a>

                <div>

                    <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">
                        Electricity
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Pay your electricity bill quickly and securely.
                    </p>

                </div>

            </div>

        </div>


        {{-- =========================================================
             SUCCESS MESSAGE
        ========================================================== --}}

        @if(session('success'))

            <div
                x-data="{ show: true }"
                x-show="show"
                x-transition
                class="mb-6 flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 p-4 text-green-800"
            >

                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-green-100">

                    <i
                        data-lucide="check-circle"
                        class="h-5 w-5 text-green-600"
                    ></i>

                </div>

                <div class="flex-1">

                    <p class="font-semibold">
                        Successful
                    </p>

                    <p class="mt-1 text-sm">
                        {{ session('success') }}
                    </p>

                </div>

                <button
                    type="button"
                    @click="show = false"
                    class="text-green-600 hover:text-green-800"
                >
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>

            </div>

        @endif


        {{-- =========================================================
             ERROR MESSAGE
        ========================================================== --}}

        @if(session('error'))

            <div
                x-data="{ show: true }"
                x-show="show"
                x-transition
                class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800"
            >

                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-100">

                    <i
                        data-lucide="circle-alert"
                        class="h-5 w-5 text-red-600"
                    ></i>

                </div>

                <div class="flex-1">

                    <p class="font-semibold">
                        Transaction Failed
                    </p>

                    <p class="mt-1 text-sm">
                        {{ session('error') }}
                    </p>

                </div>

                <button
                    type="button"
                    @click="show = false"
                    class="text-red-600 hover:text-red-800"
                >
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>

            </div>

        @endif


        {{-- =========================================================
             VALIDATION ERRORS
        ========================================================== --}}

        @if($errors->any())

            <div
                class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4"
            >

                <div class="flex items-center gap-2 text-red-700">

                    <i
                        data-lucide="triangle-alert"
                        class="h-5 w-5"
                    ></i>

                    <p class="font-semibold">
                        Please correct the following:
                    </p>

                </div>

                <ul class="mt-3 space-y-1 text-sm text-red-600">

                    @foreach($errors->all() as $error)

                        <li class="flex items-start gap-2">

                            <span>•</span>

                            <span>
                                {{ $error }}
                            </span>

                        </li>

                    @endforeach

                </ul>

            </div>

        @endif


        {{-- =========================================================
             MAIN GRID
        ========================================================== --}}

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">


            {{-- =====================================================
                 PURCHASE FORM
            ====================================================== --}}

            <div class="lg:col-span-2">

                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">

                    {{-- Card Header --}}

                    <div class="border-b border-slate-100 p-6">

                        <div class="flex items-center gap-4">

                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-yellow-100">

                                <i
                                    data-lucide="zap"
                                    class="h-6 w-6 text-yellow-600"
                                ></i>

                            </div>

                            <div>

                                <h2 class="text-lg font-bold text-slate-900">
                                    Pay Electricity Bill
                                </h2>

                                <p class="text-sm text-slate-500">
                                    Enter your meter information below.
                                </p>

                            </div>

                        </div>

                    </div>


                    {{-- Form --}}

                    <form
                        method="POST"
                        action="{{ route('electricity.purchase') }}"
                        x-data="{ submitting: false }"
                        @submit="submitting = true"
                        class="p-6"
                    >

                        @csrf


                        {{-- =================================================
                             DISCO
                        ================================================== --}}

                        <div class="mb-5">

                            <label
                                for="disco"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Electricity Provider
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="building-2"
                                    class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                                ></i>

                                <select
                                    id="disco"
                                    name="disco"
                                    required
                                    class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-3.5 pl-12 pr-10 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                                >

                                    <option value="">
                                        Select electricity provider
                                    </option>

                                    <option value="IBEDC" {{ old('disco') == 'IBEDC' ? 'selected' : '' }}>
                                        IBEDC
                                    </option>

                                    <option value="IKEDC" {{ old('disco') == 'IKEDC' ? 'selected' : '' }}>
                                        IKEDC
                                    </option>

                                    <option value="EKEDC" {{ old('disco') == 'EKEDC' ? 'selected' : '' }}>
                                        EKO / EKEDC
                                    </option>

                                    <option value="AEDC" {{ old('disco') == 'AEDC' ? 'selected' : '' }}>
                                        AEDC
                                    </option>

                                    <option value="JED" {{ old('disco') == 'JED' ? 'selected' : '' }}>
                                        JED
                                    </option>

                                    <option value="KEDCO" {{ old('disco') == 'KEDCO' ? 'selected' : '' }}>
                                        KEDCO
                                    </option>

                                    <option value="EEDC" {{ old('disco') == 'EEDC' ? 'selected' : '' }}>
                                        EEDC
                                    </option>

                                    <option value="YEDC" {{ old('disco') == 'YEDC' ? 'selected' : '' }}>
                                        YEDC
                                    </option>

                                    <option value="BEDC" {{ old('disco') == 'BEDC' ? 'selected' : '' }}>
                                        BEDC
                                    </option>

                                    <option value="KAEDCO" {{ old('disco') == 'KAEDCO' ? 'selected' : '' }}>
                                        KAEDCO
                                    </option>

                                </select>

                                <i
                                    data-lucide="chevron-down"
                                    class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                            </div>

                        </div>


                        {{-- =================================================
                             METER NUMBER
                        ================================================== --}}

                        <div class="mb-5">

                            <label
                                for="meter_number"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Meter Number
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="hash"
                                    class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                                ></i>

                                <input
                                    type="text"
                                    id="meter_number"
                                    name="meter_number"
                                    value="{{ old('meter_number') }}"
                                    placeholder="Enter meter number"
                                    required
                                    maxlength="30"
                                    class="w-full rounded-xl border border-slate-200 py-3.5 pl-12 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                                >

                            </div>

                        </div>


                        {{-- =================================================
                             METER TYPE
                        ================================================== --}}

                        <div class="mb-5">

                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Meter Type
                            </label>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">

                                {{-- Prepaid --}}

                                <label
                                    class="cursor-pointer"
                                    x-data="{ selected: '{{ old('meter_type', 'prepaid') }}' }"
                                >

                                    <input
                                        type="radio"
                                        name="meter_type"
                                        value="prepaid"
                                        class="peer sr-only"
                                        {{ old('meter_type', 'prepaid') === 'prepaid' ? 'checked' : '' }}
                                    >

                                    <div class="rounded-xl border border-slate-200 p-4 transition peer-checked:border-blue-500 peer-checked:bg-blue-50 hover:border-slate-300">

                                        <div class="flex items-center gap-3">

                                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100">

                                                <i
                                                    data-lucide="credit-card"
                                                    class="h-5 w-5 text-blue-600"
                                                ></i>

                                            </div>

                                            <div>

                                                <p class="font-semibold text-slate-900">
                                                    Prepaid
                                                </p>

                                                <p class="text-xs text-slate-500">
                                                    Buy electricity units
                                                </p>

                                            </div>

                                        </div>

                                    </div>

                                </label>


                                {{-- Postpaid --}}

                                <label class="cursor-pointer">

                                    <input
                                        type="radio"
                                        name="meter_type"
                                        value="postpaid"
                                        class="peer sr-only"
                                        {{ old('meter_type') === 'postpaid' ? 'checked' : '' }}
                                    >

                                    <div class="rounded-xl border border-slate-200 p-4 transition peer-checked:border-blue-500 peer-checked:bg-blue-50 hover:border-slate-300">

                                        <div class="flex items-center gap-3">

                                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-purple-100">

                                                <i
                                                    data-lucide="receipt"
                                                    class="h-5 w-5 text-purple-600"
                                                ></i>

                                            </div>

                                            <div>

                                                <p class="font-semibold text-slate-900">
                                                    Postpaid
                                                </p>

                                                <p class="text-xs text-slate-500">
                                                    Pay electricity bill
                                                </p>

                                            </div>

                                        </div>

                                    </div>

                                </label>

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
                                Amount
                            </label>

                            <div class="relative">

                                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-lg font-bold text-slate-400">
                                    ₦
                                </span>

                                <input
                                    type="number"
                                    id="amount"
                                    name="amount"
                                    value="{{ old('amount') }}"
                                    placeholder="Enter amount"
                                    min="100"
                                    max="500000"
                                    step="0.01"
                                    required
                                    class="w-full rounded-xl border border-slate-200 py-3.5 pl-10 pr-4 text-sm font-semibold text-slate-700 outline-none transition placeholder:font-normal placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                                >

                            </div>

                            <p class="mt-2 text-xs text-slate-500">
                                Minimum amount: ₦100
                            </p>

                        </div>


                        {{-- =================================================
                             SUBMIT BUTTON
                        ================================================== --}}

                        <button
                            type="submit"
                            :disabled="submitting"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-70"
                        >

                            <template x-if="!submitting">

                                <span class="flex items-center gap-2">

                                    <i
                                        data-lucide="zap"
                                        class="h-5 w-5"
                                    ></i>

                                    Pay Electricity

                                </span>

                            </template>

                            <template x-if="submitting">

                                <span class="flex items-center gap-2">

                                    <i
                                        data-lucide="loader-circle"
                                        class="h-5 w-5 animate-spin"
                                    ></i>

                                    Processing...

                                </span>

                            </template>

                        </button>


                        {{-- Security Notice --}}

                        <div class="mt-4 flex items-center justify-center gap-2 text-xs text-slate-500">

                            <i
                                data-lucide="shield-check"
                                class="h-4 w-4 text-green-600"
                            ></i>

                            Your transaction is processed securely.

                        </div>

                    </form>

                </div>

            </div>


            {{-- =====================================================
                 WALLET CARD
            ====================================================== --}}

            <div class="lg:col-span-1">

                <div
                    x-data="{ showBalance: true }"
                    class="sticky top-28 overflow-hidden rounded-3xl bg-gradient-to-br from-blue-600 via-indigo-600 to-purple-700 p-6 text-white shadow-xl"
                >

                    {{-- Decorative shapes --}}

                    <div class="absolute -right-12 -top-12 h-40 w-40 rounded-full bg-white/10"></div>

                    <div class="absolute -bottom-16 -left-12 h-48 w-48 rounded-full bg-white/5"></div>


                    <div class="relative">

                        {{-- Header --}}

                        <div class="flex items-start justify-between">

                            <div>

                                <p class="text-sm font-medium text-white/70">
                                    Wallet Balance
                                </p>

                                <p class="mt-1 text-xs text-white/60">
                                    Available balance
                                </p>

                            </div>


                            {{-- Show / Hide --}}

                            <button
                                type="button"
                                @click="showBalance = !showBalance"
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 transition hover:bg-white/20"
                                :title="showBalance ? 'Hide balance' : 'Show balance'"
                            >

                                <i
                                    x-show="showBalance"
                                    data-lucide="eye"
                                    class="h-5 w-5"
                                ></i>

                                <i
                                    x-show="!showBalance"
                                    data-lucide="eye-off"
                                    class="h-5 w-5"
                                ></i>

                            </button>

                        </div>


                        {{-- Balance --}}

                        <div class="mt-6">

                            <p
                                x-show="showBalance"
                                x-transition
                                class="break-words text-3xl font-bold tracking-tight sm:text-4xl"
                            >
                                ₦{{ number_format((float) $wallet->balance, 2) }}
                            </p>

                            <p
                                x-show="!showBalance"
                                x-transition
                                class="text-3xl font-bold tracking-[0.25em] sm:text-4xl"
                            >
                                ₦••••••••
                            </p>

                        </div>


                        {{-- Wallet Status --}}

                        <div class="mt-4">

                            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-medium">

                                <span class="h-2 w-2 rounded-full bg-green-400"></span>

                                {{ ucfirst($wallet->status) }}

                            </span>

                        </div>


                        {{-- Wallet Button --}}

                        <div class="mt-6">

                            <a
                                href="{{ route('wallet') }}"
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/20"
                            >

                                <i
                                    data-lucide="wallet"
                                    class="h-4 w-4"
                                ></i>

                                Manage Wallet

                            </a>

                        </div>

                    </div>

                </div>


                {{-- =====================================================
                     INFORMATION CARD
                ====================================================== --}}

                <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <div class="flex items-center gap-3">

                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100">

                            <i
                                data-lucide="info"
                                class="h-5 w-5 text-green-600"
                            ></i>

                        </div>

                        <div>

                            <h3 class="font-semibold text-slate-900">
                                Before you pay
                            </h3>

                            <p class="text-xs text-slate-500">
                                Please verify your details.
                            </p>

                        </div>

                    </div>


                    <ul class="mt-4 space-y-3 text-sm text-slate-600">

                        <li class="flex gap-2">

                            <i
                                data-lucide="check"
                                class="mt-0.5 h-4 w-4 shrink-0 text-green-600"
                            ></i>

                            Make sure your meter number is correct.

                        </li>

                        <li class="flex gap-2">

                            <i
                                data-lucide="check"
                                class="mt-0.5 h-4 w-4 shrink-0 text-green-600"
                            ></i>

                            Select the correct meter type.

                        </li>

                        <li class="flex gap-2">

                            <i
                                data-lucide="check"
                                class="mt-0.5 h-4 w-4 shrink-0 text-green-600"
                            ></i>

                            Ensure your wallet has enough balance.

                        </li>

                    </ul>

                </div>

            </div>

        </div>

    </div>

</div>


{{-- =========================================================
     LUCIDE ICON INITIALIZATION
========================================================== --}}

@push('scripts')

<script>

document.addEventListener('DOMContentLoaded', function () {

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

});

document.addEventListener('alpine:init', function () {

    setTimeout(function () {

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

    }, 100);

});

</script>

@endpush

@endsection
