@extends('layouts.admin')

@section('title', 'Add Data Plan | BHK DataSelling')

@section('page-title', 'Add Data Plan - Admin')

@section('description', 'Create a new data plan for BHK DataSelling customers.')

@section('content')

<div class="w-full">

    {{-- Page Header --}}
    <div class="mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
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
                        Add Plan
                    </span>

                </div>

                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Add Data Plan
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Add a new data plan to your platform.
                </p>
            </div>

            <a
                href="{{ route('admin.data-plans.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Plans
            </a>

        </div>
    </div>


    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4">

            <div class="flex items-start gap-3">

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100">
                    <i
                        data-lucide="circle-alert"
                        class="h-5 w-5 text-red-600"
                    ></i>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-red-800">
                        Please correct the following errors
                    </h3>

                    <ul class="mt-2 space-y-1 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>

            </div>

        </div>
    @endif


    {{-- Main Card --}}
    <div class="w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-6 py-5">

            <div class="flex items-center gap-3">

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100">
                    <i
                        data-lucide="database"
                        class="h-5 w-5 text-indigo-600"
                    ></i>
                </div>

                <div>
                    <h2 class="text-lg font-semibold text-slate-900">
                        Plan Information
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Enter the provider, network and pricing information.
                    </p>
                </div>

            </div>

        </div>


        <form
            method="POST"
            action="{{ route('admin.data-plans.store') }}"
        >

            @csrf

            <div class="px-6 py-6">

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                    {{-- Provider --}}
                    <div>
                        <label
                            for="provider"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Provider
                        </label>

                        <select
                            id="provider"
                            name="provider"
                            required
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >
                            <option value="smeapi" @selected(old('provider', 'smeapi') === 'smeapi')>SMEAPI</option>
                            <option value="vtpass" @selected(old('provider') === 'vtpass')>VTpass</option>
                            <option value="accessvtu" @selected(old('provider') === 'accessvtu')>AccessVTU</option>
                        </select>

                        @error('provider')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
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

                        <input
                            type="text"
                            id="variation_id"
                            name="variation_id"
                            value="{{ old('variation_id') }}"
                            required
                            placeholder="Provider variation ID"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                        @error('variation_id')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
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

                        <input
                            type="text"
                            id="network"
                            name="network"
                            value="{{ old('network') }}"
                            required
                            placeholder="e.g. MTN"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                        @error('network')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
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

                        <input
                            type="text"
                            id="network_code"
                            name="network_code"
                            value="{{ old('network_code') }}"
                            required
                            placeholder="e.g. mtn"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                        @error('network_code')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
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

                        <input
                            type="text"
                            id="plan_name"
                            name="plan_name"
                            value="{{ old('plan_name') }}"
                            required
                            placeholder="e.g. MTN 1GB - 30 Days"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                        @error('plan_name')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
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
                            value="{{ old('validity') }}"
                            maxlength="100"
                            placeholder="e.g. 1 day, 7 days, 30 days"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                        @error('validity')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Provider Price --}}
                    <div>
                        <label
                            for="provider_price"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Provider Price (₦)
                        </label>

                        <input
                            type="number"
                            id="provider_price"
                            name="provider_price"
                            value="{{ old('provider_price') }}"
                            required
                            min="0"
                            step="0.01"
                            placeholder="0.00"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                        @error('provider_price')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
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

                        <input
                            type="number"
                            id="selling_price"
                            name="selling_price"
                            value="{{ old('selling_price') }}"
                            required
                            min="0"
                            step="0.01"
                            placeholder="0.00"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                        @error('selling_price')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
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

                        <input
                            type="number"
                            id="commission_rate"
                            name="commission_rate"
                            value="{{ old('commission_rate', 0) }}"
                            required
                            min="0"
                            max="100"
                            step="0.01"
                            placeholder="0"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                        @error('commission_rate')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>


                    {{-- Status --}}
                    <div>
                        <label
                            for="status"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Status
                        </label>

                        <select
                            id="status"
                            name="status"
                            required
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >
                            <option
                                value="active"
                                @selected(old('status', 'active') === 'active')
                            >
                                Active
                            </option>

                            <option
                                value="inactive"
                                @selected(old('status') === 'inactive')
                            >
                                Inactive
                            </option>
                        </select>

                        @error('status')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>


                    {{-- Availability --}}
                    <div class="md:col-span-2">
                        <label
                            for="availability"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Availability
                        </label>

                        <input
                            type="text"
                            id="availability"
                            name="availability"
                            value="{{ old('availability', 'Available') }}"
                            placeholder="e.g. Available"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                        @error('availability')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>


                {{-- Commission Information --}}
                <div class="mt-6 rounded-2xl border border-indigo-100 bg-indigo-50 p-4">

                    <div class="flex items-start gap-3">

                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100">
                            <i data-lucide="percent" class="h-5 w-5 text-indigo-600"></i>
                        </div>

                        <div>
                            <h3 class="text-sm font-semibold text-indigo-900">
                                Commission Calculation
                            </h3>

                            <p class="mt-1 text-sm leading-6 text-indigo-800">
                                Commission amount is calculated automatically using
                                the selling price and commission rate.
                            </p>
                        </div>

                    </div>

                </div>

            </div>


            {{-- Footer --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-5 sm:flex-row sm:justify-end">

                <a
                    href="{{ route('admin.data-plans.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                >
                    <i data-lucide="x" class="h-4 w-4"></i>
                    Cancel
                </a>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700"
                >
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Create Data Plan
                </button>

            </div>

        </form>

    </div>

</div>

@endsection