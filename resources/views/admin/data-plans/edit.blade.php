@extends('layouts.admin')

@section('title', 'Edit Data Plan | BHK DataSelling')

@section('page-title', 'Edit Data Plan - Admin')

@section('description', 'Update an existing BHK DataSelling data plan.')

@section('content')

<div class="w-full">

    {{-- ============================================================
         PAGE HEADER
    ============================================================= --}}

    <div class="mb-6">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>

                {{-- Breadcrumb --}}
                <div class="mb-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">

                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="transition hover:text-indigo-600"
                    >
                        Dashboard
                    </a>

                    <i data-lucide="chevron-right" class="h-4 w-4"></i>

                    <a
                        href="{{ route('admin.data-plans.index') }}"
                        class="transition hover:text-indigo-600"
                    >
                        Data Plans
                    </a>

                    <i data-lucide="chevron-right" class="h-4 w-4"></i>

                    <span class="text-slate-700">
                        Edit Plan
                    </span>

                </div>


                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600">
                        <i data-lucide="database-zap" class="h-5 w-5"></i>
                    </div>

                    <div>

                        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                            Edit Data Plan
                        </h1>

                        <p class="mt-1 text-sm text-slate-500">
                            Update {{ $dataPlan->plan_name }}.
                        </p>

                    </div>

                </div>

            </div>


            {{-- Header Buttons --}}
            <div class="flex flex-col gap-2 sm:flex-row">

                <a
                    href="{{ route('admin.data-plans.show', $dataPlan) }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <i data-lucide="eye" class="h-4 w-4"></i>
                    View
                </a>

                <a
                    href="{{ route('admin.data-plans.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    Data Plans
                </a>

            </div>

        </div>

    </div>


    {{-- ============================================================
         VALIDATION ERRORS
    ============================================================= --}}

    @if ($errors->any())

        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4">

            <div class="flex items-start gap-3">

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100">
                    <i
                        data-lucide="circle-alert"
                        class="h-5 w-5 text-red-600"
                    ></i>
                </div>

                <div class="flex-1">

                    <h3 class="text-sm font-semibold text-red-800">
                        Please correct the following errors
                    </h3>

                    <ul class="mt-2 space-y-1 text-sm text-red-700">

                        @foreach ($errors->all() as $error)

                            <li>
                                {{ $error }}
                            </li>

                        @endforeach

                    </ul>

                </div>

            </div>

        </div>

    @endif


    {{-- ============================================================
         MAIN CARD
    ============================================================= --}}

    <div class="w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">


        {{-- Card Header --}}
        <div class="border-b border-slate-200 bg-white px-6 py-5">

            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50">

                        <i
                            data-lucide="settings-2"
                            class="h-5 w-5 text-indigo-600"
                        ></i>

                    </div>

                    <div>

                        <h2 class="text-lg font-semibold text-slate-900">
                            Plan Configuration
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Update plan details, pricing and availability.
                        </p>

                    </div>

                </div>


                {{-- Current Status --}}
                <div>

                    @if($dataPlan->status === 'active')

                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Currently Active
                        </span>

                    @else

                        <span class="inline-flex items-center gap-2 rounded-full bg-red-100 px-3 py-1.5 text-xs font-semibold text-red-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                            Currently Inactive
                        </span>

                    @endif

                </div>

            </div>

        </div>


        {{-- Form --}}
        <form
            method="POST"
            action="{{ route('admin.data-plans.update', $dataPlan) }}"
            id="edit-data-plan-form"
        >

            @csrf
            @method('PATCH')


            <div class="px-6 py-6">


                {{-- =================================================
                     PLAN IDENTIFICATION
                ================================================== --}}

                <div>

                    <div class="mb-4">

                        <h3 class="text-sm font-semibold text-slate-900">
                            Plan Identification
                        </h3>

                        <p class="mt-1 text-xs text-slate-500">
                            Information used to identify the plan and its provider.
                        </p>

                    </div>


                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">


                        {{-- Provider --}}
                        <div>

                            <label
                                for="provider"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Provider
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="server"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                                <select
                                    id="provider"
                                    name="provider"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                >
                                    <option value="smeapi" @selected(old('provider', $dataPlan->provider) === 'smeapi')>SMEAPI</option>
                                    <option value="vtpass" @selected(old('provider', $dataPlan->provider) === 'vtpass')>VTpass</option>
                                    <option value="accessvtu" @selected(old('provider', $dataPlan->provider) === 'accessvtu')>AccessVTU</option>
                                </select>

                            </div>

                            @error('provider')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Variation ID --}}
                        <div>

                            <label
                                for="variation_id"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Variation ID
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="fingerprint"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                                <input
                                    type="text"
                                    id="variation_id"
                                    name="variation_id"
                                    value="{{ old('variation_id', $dataPlan->variation_id) }}"
                                    required
                                    maxlength="255"
                                    class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 font-mono text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                >

                            </div>

                            @error('variation_id')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Network --}}
                        <div>

                            <label
                                for="network"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Network
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="signal"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                                <input
                                    type="text"
                                    id="network"
                                    name="network"
                                    value="{{ old('network', $dataPlan->network) }}"
                                    required
                                    maxlength="255"
                                    class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                >

                            </div>

                            @error('network')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Network Code --}}
                        <div>

                            <label
                                for="network_code"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Network Code
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="code"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                                <input
                                    type="text"
                                    id="network_code"
                                    name="network_code"
                                    value="{{ old('network_code', $dataPlan->network_code) }}"
                                    required
                                    maxlength="255"
                                    class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 font-mono text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                >

                            </div>

                            @error('network_code')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Plan Name --}}
                        <div class="md:col-span-2">

                            <label
                                for="plan_name"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Plan Name
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="tag"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                                <input
                                    type="text"
                                    id="plan_name"
                                    name="plan_name"
                                    value="{{ old('plan_name', $dataPlan->plan_name) }}"
                                    required
                                    maxlength="255"
                                    class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                >

                            </div>

                            @error('plan_name')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>

                        {{-- Plan Validity --}}
                        <div>
                            <label
                                for="validity"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Plan Validity <span class="font-normal text-slate-400">(Optional)</span>
                            </label>

                            <input
                                type="text"
                                id="validity"
                                name="validity"
                                value="{{ old('validity', $dataPlan->validity) }}"
                                maxlength="100"
                                placeholder="e.g. 1 day, 7 days, 30 days"
                                class="w-full rounded-xl border border-slate-300 bg-white py-3 px-4 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                            >

                            @error('validity')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                    </div>

                </div>


                {{-- Divider --}}
                <div class="my-8 border-t border-slate-200"></div>


                {{-- =================================================
                     PRICING
                ================================================== --}}

                <div>

                    <div class="mb-4">

                        <h3 class="text-sm font-semibold text-slate-900">
                            Pricing & Commission
                        </h3>

                        <p class="mt-1 text-xs text-slate-500">
                            Configure the provider cost, selling price and agent commission.
                        </p>

                    </div>


                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">


                        {{-- Provider Price --}}
                        <div>

                            <label
                                for="provider_price"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Provider Price (₦)
                            </label>

                            <div class="relative">

                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400">
                                    ₦
                                </span>

                                <input
                                    type="number"
                                    id="provider_price"
                                    name="provider_price"
                                    value="{{ old('provider_price', $dataPlan->provider_price) }}"
                                    required
                                    min="0"
                                    step="0.01"
                                    class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-9 pr-4 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                >

                            </div>

                            @error('provider_price')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Selling Price --}}
                        <div>

                            <label
                                for="selling_price"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Selling Price (₦)
                            </label>

                            <div class="relative">

                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-indigo-400">
                                    ₦
                                </span>

                                <input
                                    type="number"
                                    id="selling_price"
                                    name="selling_price"
                                    value="{{ old('selling_price', $dataPlan->selling_price) }}"
                                    required
                                    min="0"
                                    step="0.01"
                                    class="w-full rounded-xl border border-indigo-200 bg-indigo-50 py-3 pl-9 pr-4 text-sm font-semibold text-indigo-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                >

                            </div>

                            @error('selling_price')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Commission Rate --}}
                        <div>

                            <label
                                for="commission_rate"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Commission Rate (%)
                            </label>

                            <div class="relative">

                                <input
                                    type="number"
                                    id="commission_rate"
                                    name="commission_rate"
                                    value="{{ old('commission_rate', $dataPlan->commission_rate) }}"
                                    required
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="w-full rounded-xl border border-amber-200 bg-amber-50 py-3 pl-4 pr-10 text-sm font-semibold text-amber-900 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
                                >

                                <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-amber-600">
                                    %
                                </span>

                            </div>

                            @error('commission_rate')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>

                    </div>


                    {{-- Commission Preview --}}
                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">


                        {{-- Commission Amount --}}
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5">

                            <div class="flex items-start justify-between gap-4">

                                <div>

                                    <p class="text-xs font-medium uppercase tracking-wide text-emerald-600">
                                        Commission Amount
                                    </p>

                                    <p
                                        id="commission-preview"
                                        class="mt-2 text-2xl font-bold tracking-tight text-emerald-700"
                                    >
                                        ₦{{ number_format((float) $dataPlan->commission_amount, 2) }}
                                    </p>

                                </div>

                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                                    <i data-lucide="coins" class="h-5 w-5"></i>
                                </div>

                            </div>

                            <p class="mt-2 text-xs text-emerald-700">
                                Automatically calculated from selling price × commission rate.
                            </p>

                        </div>


                        {{-- Estimated Margin --}}
                        <div class="rounded-2xl border border-blue-100 bg-blue-50 p-5">

                            <div class="flex items-start justify-between gap-4">

                                <div>

                                    <p class="text-xs font-medium uppercase tracking-wide text-blue-600">
                                        Price Difference
                                    </p>

                                    <p
                                        id="margin-preview"
                                        class="mt-2 text-2xl font-bold tracking-tight text-blue-700"
                                    >
                                        ₦{{ number_format((float) $dataPlan->selling_price - (float) $dataPlan->provider_price, 2) }}
                                    </p>

                                </div>

                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                                    <i data-lucide="trending-up" class="h-5 w-5"></i>
                                </div>

                            </div>

                            <p class="mt-2 text-xs text-blue-700">
                                Selling price minus provider price.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- Divider --}}
                <div class="my-8 border-t border-slate-200"></div>


                {{-- =================================================
                     AVAILABILITY
                ================================================== --}}

                <div>

                    <div class="mb-4">

                        <h3 class="text-sm font-semibold text-slate-900">
                            Availability & Status
                        </h3>

                        <p class="mt-1 text-xs text-slate-500">
                            Control whether this plan can be offered to customers.
                        </p>

                    </div>


                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">


                        {{-- Status --}}
                        <div>

                            <label
                                for="status"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Status
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="circle-check"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                                <select
                                    id="status"
                                    name="status"
                                    required
                                    class="w-full appearance-none rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-10 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                >

                                    <option
                                        value="active"
                                        @selected(old('status', $dataPlan->status) === 'active')
                                    >
                                        Active
                                    </option>

                                    <option
                                        value="inactive"
                                        @selected(old('status', $dataPlan->status) === 'inactive')
                                    >
                                        Inactive
                                    </option>

                                </select>

                                <i
                                    data-lucide="chevron-down"
                                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                            </div>

                            @error('status')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>


                        {{-- Availability --}}
                        <div>

                            <label
                                for="availability"
                                class="mb-2 block text-sm font-semibold text-slate-700"
                            >
                                Availability
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="badge-check"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                                <input
                                    type="text"
                                    id="availability"
                                    name="availability"
                                    value="{{ old('availability', $dataPlan->availability) }}"
                                    maxlength="255"
                                    placeholder="e.g. Available"
                                    class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                >

                            </div>

                            @error('availability')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>

                    </div>

                </div>


                {{-- Important Information --}}
                <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4">

                    <div class="flex items-start gap-3">

                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100">
                            <i
                                data-lucide="triangle-alert"
                                class="h-5 w-5 text-amber-600"
                            ></i>
                        </div>

                        <div>

                            <h3 class="text-sm font-semibold text-amber-900">
                                Important
                            </h3>

                            <p class="mt-1 text-sm leading-6 text-amber-800">
                                Changes to the provider, variation ID, network or network code
                                should match the values expected by your data provider.
                                Incorrect values may affect plan fulfillment.
                            </p>

                        </div>

                    </div>

                </div>

            </div>


            {{-- =====================================================
                 FORM FOOTER
            ====================================================== --}}

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">

                {{-- Delete --}}
                <div>

                    <form
                        method="POST"
                        action="{{ route('admin.data-plans.destroy', $dataPlan) }}"
                        onsubmit="return confirm('Are you sure you want to delete this data plan? This action cannot be undone.');"
                    >

                        @csrf
                        @method('DELETE')

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-600 transition hover:bg-red-100"
                        >
                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                            Delete Plan
                        </button>

                    </form>

                </div>


                {{-- Save / Cancel --}}
                <div class="flex flex-col-reverse gap-3 sm:flex-row">

                    <a
                        href="{{ route('admin.data-plans.index') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                    >
                        <i data-lucide="x" class="h-4 w-4"></i>
                        Cancel
                    </a>

                    <button
                        type="submit"
                        form="edit-data-plan-form"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        <i data-lucide="save" class="h-4 w-4"></i>
                        Save Changes
                    </button>

                </div>

            </div>

        </form>

    </div>

</div>


{{-- ================================================================
     LIVE PRICE / COMMISSION CALCULATION
================================================================ --}}

@push('scripts')

<script>

document.addEventListener('DOMContentLoaded', function () {

    const sellingPriceInput = document.getElementById('selling_price');
    const commissionRateInput = document.getElementById('commission_rate');
    const providerPriceInput = document.getElementById('provider_price');

    const commissionPreview = document.getElementById('commission-preview');
    const marginPreview = document.getElementById('margin-preview');


    function formatNaira(amount) {

        return new Intl.NumberFormat('en-NG', {
            style: 'currency',
            currency: 'NGN',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(amount);

    }


    function calculateValues() {

        const sellingPrice = parseFloat(
            sellingPriceInput.value
        ) || 0;

        const commissionRate = parseFloat(
            commissionRateInput.value
        ) || 0;

        const providerPrice = parseFloat(
            providerPriceInput.value
        ) || 0;


        const commissionAmount =
            sellingPrice * (commissionRate / 100);


        const margin =
            sellingPrice - providerPrice;


        commissionPreview.textContent =
            formatNaira(commissionAmount);


        marginPreview.textContent =
            formatNaira(margin);

    }


    sellingPriceInput.addEventListener(
        'input',
        calculateValues
    );


    commissionRateInput.addEventListener(
        'input',
        calculateValues
    );


    providerPriceInput.addEventListener(
        'input',
        calculateValues
    );


    calculateValues();


    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

});

</script>

@endpush

@endsection