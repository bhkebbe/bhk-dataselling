@extends('layouts.admin')

@section('title', 'Data Management | BHK DataSelling')

@section('page-title', 'Data Plans - Admin')

@section('description', 'Manage data plans, selling prices and agent commissions.')

@section('content')

<div class="min-h-screen bg-slate-50">

    {{-- ============================================================
         ADMIN HEADER
    ============================================================= --}}

    <div class="border-b border-slate-200 bg-white">

        <div class="w-full px-4 py-5 sm:px-6 lg:px-8">

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                <div>

                    <div class="flex items-center gap-3">

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-900 text-white shadow-sm">
                            <i data-lucide="smartphone" class="h-5 w-5"></i>
                        </div>

                        <div>

                            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                                Data Plans
                            </h1>

                            <p class="mt-1 text-sm text-slate-500">
                                Manage data plans, selling prices and agent commissions.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- Header Buttons --}}
                <div class="flex flex-col gap-2 sm:flex-row">

                    {{-- Dashboard --}}
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                    >
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        Dashboard
                    </a>





                    {{-- Bulk Data Plan Pricing --}}
                    <a
                        href="{{ route('admin.data-plans.bulk-pricing') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-violet-700"
                    >
                        <i data-lucide="calculator" class="h-4 w-4"></i>
                        Bulk Pricing
                    </a>

                    {{-- Add Data Plan --}}
                    <a
                        href="{{ route('admin.data-plans.create') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                    >
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        Add Data Plan

                        
                    </a>




                </div>

            </div>

        </div>

    </div>


    {{-- ============================================================
         MAIN CONTENT
    ============================================================= --}}

    <main class="w-full px-4 py-6 sm:px-6 lg:px-8">


        {{-- ========================================================
             FLASH MESSAGES
        ========================================================= --}}

        @if(session('success'))

            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">

                <i
                    data-lucide="check-circle"
                    class="mt-0.5 h-5 w-5 shrink-0"
                ></i>

                <div class="text-sm font-medium">
                    {{ session('success') }}
                </div>

            </div>

        @endif


        @if(session('error'))

            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">

                <i
                    data-lucide="alert-circle"
                    class="mt-0.5 h-5 w-5 shrink-0"
                ></i>

                <div class="text-sm font-medium">
                    {{ session('error') }}
                </div>

            </div>

        @endif


        {{-- ========================================================
             VALIDATION ERRORS
        ========================================================= --}}

        @if($errors->any())

            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">

                <div class="flex items-start gap-3">

                    <i
                        data-lucide="alert-circle"
                        class="mt-0.5 h-5 w-5 shrink-0"
                    ></i>

                    <div>

                        <p class="text-sm font-semibold">
                            Please correct the following errors:
                        </p>

                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">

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


        {{-- ========================================================
             OVERVIEW CARDS
        ========================================================= --}}

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">


            {{-- Total Plans --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Total Plans
                        </p>

                        <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($totalPlans) }}
                        </p>

                        <p class="mt-2 text-xs text-slate-500">
                            Plans imported from provider
                        </p>

                    </div>


                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                        <i
                            data-lucide="database"
                            class="h-5 w-5"
                        ></i>

                    </div>

                </div>

            </div>


            {{-- Active Plans --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Active Plans
                        </p>

                        <p class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">
                            {{ number_format($activePlans) }}
                        </p>

                        <p class="mt-2 text-xs text-slate-500">
                            Available for customers and agents
                        </p>

                    </div>


                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">

                        <i
                            data-lucide="check-circle"
                            class="h-5 w-5"
                        ></i>

                    </div>

                </div>

            </div>


            {{-- Inactive Plans --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Inactive Plans
                        </p>

                        <p class="mt-2 text-3xl font-bold tracking-tight text-red-600">
                            {{ number_format($inactivePlans) }}
                        </p>

                        <p class="mt-2 text-xs text-slate-500">
                            Currently unavailable
                        </p>

                    </div>


                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50 text-red-600">

                        <i
                            data-lucide="circle-off"
                            class="h-5 w-5"
                        ></i>

                    </div>

                </div>

            </div>

        </div>


        {{-- ========================================================
             SEARCH & FILTERS
        ========================================================= --}}

        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

            <form
                method="GET"
                action="{{ route('admin.data-plans.index') }}"
                class="grid grid-cols-1 gap-4 lg:grid-cols-4"
            >

                {{-- Search --}}
                <div class="lg:col-span-2">

                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Search Plans
                    </label>

                    <div class="relative">

                        <i
                            data-lucide="search"
                            class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                        ></i>

                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Search plan, network or variation ID..."
                            class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-2 focus:ring-slate-100"
                        >

                    </div>

                </div>


                {{-- Network --}}
                <div>

                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Network
                    </label>

                    <select
                        name="network"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-100"
                    >

                        <option value="">
                            All Networks
                        </option>

                        @foreach($networks as $item)

                            <option
                                value="{{ $item->network_code }}"
                                @selected($network === $item->network_code)
                            >
                                {{ $item->network }}
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- Provider --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Provider
                    </label>

                    <select
                        name="provider"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-100"
                    >
                        <option value="">All Providers</option>

                        @foreach($providers as $item)
                            <option
                                value="{{ $item }}"
                                @selected($provider === $item)
                            >
                                {{ strtoupper($item) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Status --}}
                <div>

                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Status
                    </label>

                    <select
                        name="status"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-100"
                    >

                        <option value="">
                            All Statuses
                        </option>

                        <option
                            value="active"
                            @selected($status === 'active')
                        >
                            Active
                        </option>

                        <option
                            value="inactive"
                            @selected($status === 'inactive')
                        >
                            Inactive
                        </option>

                    </select>

                </div>


                {{-- Buttons --}}
                <div class="flex flex-wrap items-end gap-2 lg:col-span-4">

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800"
                    >
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Filter
                    </button>


                    <a
                        href="{{ route('admin.data-plans.index') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </a>

                </div>

            </form>

        </div>


        {{-- ========================================================
             DATA PLANS TABLE
        ========================================================= --}}

        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">


            {{-- Table Header --}}
            <div class="flex flex-col gap-4 border-b border-slate-100 p-5 lg:flex-row lg:items-center lg:justify-between">

                <div>

                    <h2 class="font-semibold text-slate-900">
                        Data Plan Catalog
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Configure prices, commissions and availability for each data plan.
                    </p>

                </div>


                <div class="flex items-center gap-2 text-sm text-slate-500">

                    <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 font-medium">

                        <i
                            data-lucide="database"
                            class="h-4 w-4"
                        ></i>

                        {{ $plans->total() }}
                        plan{{ $plans->total() === 1 ? '' : 's' }}

                    </span>

                </div>

            </div>


            {{-- BULK DATA PLAN STATUS ACTIONS --}}
            <div class="border-b border-slate-100 bg-slate-50/70 p-5">
                <form
                    id="bulk-status-form"
                    method="POST"
                    action="{{ route('admin.data-plans.bulk-status') }}"
                    class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center"
                >
                    @csrf

                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input
                            type="checkbox"
                            id="select-all-data-plans"
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        >
                        Select all on this page
                    </label>

                    <span class="text-sm text-slate-500">
                        <span id="selected-data-plan-count" class="font-semibold text-slate-900">0</span>
                        selected
                    </span>

                    <div class="flex flex-wrap gap-2 sm:ml-auto">
                        <button type="submit" name="status" value="active"
                            class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
                            <i data-lucide="check-circle" class="h-4 w-4"></i>
                            Activate Selected
                        </button>

                        <button type="submit" name="status" value="inactive"
                            class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700">
                            <i data-lucide="pause-circle" class="h-4 w-4"></i>
                            Deactivate Selected
                        </button>
                    </div>
                </form>

                @if (session()->has('bulk_status_rejections'))
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <p class="font-semibold text-amber-900">Some plans were not activated</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-amber-800">
                            @foreach (session('bulk_status_rejections', []) as $rejection)
                                <li>
                                    <strong>{{ $rejection['plan'] }}</strong>:
                                    {{ implode(' ', $rejection['reasons']) }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            {{-- Desktop / Tablet Table --}}
   <div class="w-full">
    <table class="w-full table-fixed divide-y divide-slate-100">

        <thead class="bg-slate-50">
            <tr>

                <th class="w-[5%] px-2 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Select
                </th>

                {{-- NETWORK --}}
                <th class="w-[13%] px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Network
                </th>

                {{-- PLAN --}}
                <th class="w-[19%] px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Plan / Provider
                </th>

                {{-- PROVIDER PRICE --}}
                <th class="w-[11%] px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Provider Price
                </th>

                {{-- SELLING PRICE --}}
                <th class="w-[13%] px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Selling Price
                </th>

                {{-- EXPECTED GROSS PROFIT --}}
                <th class="w-[12%] px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Gross Profit
                </th>

                {{-- STATUS --}}
                <th class="w-[10%] px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Status
                </th>

                {{-- ACTIONS --}}
                <th class="w-[18%] px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Actions
                </th>

            </tr>
        </thead>


        <tbody class="divide-y divide-slate-100 bg-white">

            @forelse ($plans as $plan)

                @php
                    $detailsId = 'data-plan-details-' . $plan->id;
                    $formId = 'update-plan-' . $plan->id;
                @endphp


                {{-- =========================================================
                     MAIN ROW
                ========================================================== --}}
                <tr class="transition hover:bg-slate-50">

                    <td class="px-2 py-4 text-center">
                        <input
                            type="checkbox"
                            id="desktop-plan-{{ $plan->id }}"
                            name="plan_ids[]"
                            value="{{ $plan->id }}"
                            form="bulk-status-form"
                            data-plan-id="{{ $plan->id }}"
                            class="bulk-plan-checkbox desktop-plan-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            aria-label="Select {{ $plan->plan_name }}"
                        >
                    </td>

                    {{-- NETWORK --}}
                    <td class="px-4 py-4">

                        <div class="flex min-w-0 items-center gap-3">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <i
                                    data-lucide="signal"
                                    class="h-4 w-4"
                                ></i>
                            </div>

                            <div class="min-w-0">

                                <div class="truncate font-semibold text-slate-900">
                                    {{ $plan->network }}
                                </div>

                                <div class="truncate text-xs text-slate-500">
                                    {{ $plan->network_code }}
                                </div>

                            </div>

                        </div>

                    </td>


                    {{-- PLAN --}}
                    <td class="px-4 py-4">

                        <div class="min-w-0">

                            <div class="truncate font-medium text-slate-900">
                                {{ $plan->plan_name }}
                            </div>

                            @php
                                $providerBadge = match (strtolower($plan->provider)) {
                                    'accessvtu' => 'bg-violet-100 text-violet-700 ring-violet-200',
                                    'smeapi' => 'bg-blue-100 text-blue-700 ring-blue-200',
                                    'vtpass' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
                                    default => 'bg-slate-100 text-slate-700 ring-slate-200',
                                };
                            @endphp
                            <div class="mt-1">
                                <span class="inline-flex rounded-full px-2 py-1 text-[10px] font-bold uppercase tracking-wide ring-1 ring-inset {{ $providerBadge }}">
                                    {{ $plan->provider }}
                                </span>
                            </div>

                        </div>

                    </td>


                    {{-- PROVIDER PRICE --}}
                    <td class="px-4 py-4 text-right">
                        <span class="font-semibold text-slate-700">
                            ₦{{ number_format((float) $plan->provider_price, 2) }}
                        </span>
                    </td>

                    {{-- SELLING PRICE --}}
                    <td class="px-4 py-4 text-right">

                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            name="selling_price"
                            value="{{ $plan->selling_price }}"
                            form="{{ $formId }}"
                            class="w-full max-w-[130px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                    </td>

                    {{-- EXPECTED GROSS PROFIT --}}
                    <td class="px-4 py-4 text-right">
                        @php
                            $grossProfit = (float) $plan->selling_price - (float) $plan->provider_price;
                        @endphp
                        <span class="font-semibold {{ $grossProfit >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                            ₦{{ number_format($grossProfit, 2) }}
                        </span>
                    </td>

                    {{-- STATUS --}}
                    <td class="px-4 py-4 text-center">

                        <select
                            name="status"
                            form="{{ $formId }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm text-slate-700 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                        >

                            <option
                                value="active"
                                @selected($plan->status === 'active')
                                
                            >
                                Active
                            </option>

                            <option
                                value="inactive"
                                @selected($plan->status === 'inactive')
                            >
                                Inactive
                            </option>

                        </select>

                    </td>


                    {{-- ACTIONS --}}
                    <td class="px-4 py-4">

                        <div class="flex items-center justify-end gap-1.5">

                            {{-- EXPAND / COLLAPSE --}}
                            <button
                                type="button"
                                onclick="toggleDataPlanDetails('{{ $detailsId }}', this)"
                                aria-expanded="false"
                                title="Show more details"
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600"
                            >

                                <i
                                    data-lucide="chevron-down"
                                    class="plan-chevron-down h-4 w-4"
                                ></i>

                                <i
                                    data-lucide="chevron-up"
                                    class="plan-chevron-up hidden h-4 w-4"
                                ></i>

                            </button>


                            {{-- SAVE --}}
                            <form
                                id="{{ $formId }}"
                                method="POST"
                                action="{{ route('admin.data-plans.update', $plan) }}"
                            >

                                @csrf
                                @method('PUT')

                                <button
                                    type="submit"
                                    title="Save Price / Commission / Status"
                                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-900 text-white transition hover:bg-slate-700"
                                >

                                    <i
                                        data-lucide="save"
                                        class="h-4 w-4"
                                    ></i>

                                </button>

                            </form>


                            {{-- VIEW --}}
                            <a
                                href="{{ route('admin.data-plans.show', $plan) }}"
                                title="View Data Plan"
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600"
                            >

                                <i
                                    data-lucide="eye"
                                    class="h-4 w-4"
                                ></i>

                            </a>


                            {{-- EDIT --}}
                            <a
                                href="{{ route('admin.data-plans.edit', $plan) }}"
                                title="Edit Data Plan"
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-amber-200 hover:bg-amber-50 hover:text-amber-600"
                            >

                                <i
                                    data-lucide="pencil"
                                    class="h-4 w-4"
                                ></i>

                            </a>


                            {{-- DELETE --}}
                            <form
                                method="POST"
                                action="{{ route('admin.data-plans.destroy', $plan) }}"
                                onsubmit="return confirm('Are you sure you want to delete this data plan? This action cannot be undone.');"
                            >

                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    title="Delete Data Plan"
                                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                                >

                                    <i
                                        data-lucide="trash-2"
                                        class="h-4 w-4"
                                    ></i>

                                </button>

                            </form>

                        </div>

                    </td>

                </tr>


                {{-- =========================================================
                     EXPANDED DETAILS
                ========================================================== --}}
                <tr
                    id="{{ $detailsId }}"
                    class="hidden bg-slate-50"
                >

                    <td
                        colspan="8"
                        class="px-4 py-4"
                    >

                        <div class="rounded-xl border border-slate-200 bg-white p-4">

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">


                                {{-- PROVIDER --}}
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                        Provider
                                    </p>

                                    <p class="mt-1 text-sm font-semibold text-slate-800">
                                        {{ $plan->provider }}
                                    </p>
                                </div>


                                {{-- PROVIDER PRICE --}}
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                        Provider Price
                                    </p>

                                    <p class="mt-1 text-sm font-semibold text-slate-800">
                                        ₦{{ number_format((float) $plan->provider_price, 2) }}
                                    </p>
                                </div>


                                {{-- EXPECTED GROSS PROFIT --}}
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                        Expected Gross Profit
                                    </p>
                                    @php
                                        $grossProfit = (float) $plan->selling_price - (float) $plan->provider_price;
                                    @endphp
                                    <p class="mt-1 text-sm font-bold {{ $grossProfit >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                                        ₦{{ number_format($grossProfit, 2) }}
                                    </p>
                                </div>

                                {{-- VARIATION ID --}}
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                        Variation ID
                                    </p>

                                    <p class="mt-1 break-all font-mono text-sm font-medium text-slate-700">
                                        {{ $plan->variation_id }}
                                    </p>
                                </div>


                                {{-- COMMISSION RATE --}}
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                        Commission
                                    </p>

                                    <div class="mt-1 flex items-center gap-2">

                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            name="commission_rate"
                                            value="{{ $plan->commission_rate }}"
                                            form="{{ $formId }}"
                                            class="w-24 rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                        >

                                        <span class="text-sm font-medium text-slate-500">
                                            %
                                        </span>

                                    </div>

                                    <p class="mt-1 text-xs text-emerald-600">
                                        ₦{{ number_format((float) $plan->commission_amount, 2) }}
                                    </p>

                                </div>

                            </div>

                        </div>

                    </td>

                </tr>


            @empty

                <tr>

                    <td
                        colspan="8"
                        class="px-4 py-16 text-center"
                    >

                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">

                            <i
                                data-lucide="database"
                                class="h-7 w-7 text-slate-400"
                            ></i>

                        </div>

                        <h3 class="mt-4 text-sm font-semibold text-slate-900">
                            No data plans found
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Try changing your search or filters.
                        </p>

                        <a
                            href="{{ route('admin.data-plans.create') }}"
                            class="mt-5 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                        >

                            <i
                                data-lucide="plus"
                                class="h-4 w-4"
                            ></i>

                            Add Data Plan

                        </a>

                    </td>

                </tr>

            @endforelse

        </tbody>

    </table>
</div>


<script>
    function toggleDataPlanDetails(detailsId, button) {
        const detailsRow = document.getElementById(detailsId);

        if (!detailsRow) {
            return;
        }

        const isCurrentlyHidden = detailsRow.classList.contains('hidden');

        detailsRow.classList.toggle('hidden');

        button.setAttribute(
            'aria-expanded',
            isCurrentlyHidden ? 'true' : 'false'
        );

        button.setAttribute(
            'title',
            isCurrentlyHidden
                ? 'Hide details'
                : 'Show more details'
        );

        const downIcon = button.querySelector('.plan-chevron-down');
        const upIcon = button.querySelector('.plan-chevron-up');

        if (isCurrentlyHidden) {
            downIcon.classList.add('hidden');
            upIcon.classList.remove('hidden');
        } else {
            downIcon.classList.remove('hidden');
            upIcon.classList.add('hidden');
        }
    }
</script>

<script>
    function toggleDataPlanDetails(detailsId, button) {
        const detailsRow = document.getElementById(detailsId);

        if (!detailsRow) {
            return;
        }

        const isCurrentlyHidden = detailsRow.classList.contains('hidden');

        detailsRow.classList.toggle('hidden');

        button.setAttribute(
            'aria-expanded',
            isCurrentlyHidden ? 'true' : 'false'
        );

        button.setAttribute(
            'title',
            isCurrentlyHidden
                ? 'Hide details'
                : 'Show more details'
        );

        const downIcon = button.querySelector('.plan-chevron-down');
        const upIcon = button.querySelector('.plan-chevron-up');

        if (isCurrentlyHidden) {
            downIcon.classList.add('hidden');
            upIcon.classList.remove('hidden');
        } else {
            downIcon.classList.remove('hidden');
            upIcon.classList.add('hidden');
        }
    }
</script>


            {{-- ====================================================
                 MOBILE DATA PLAN CARDS
            ===================================================== --}}

            <div class="divide-y divide-slate-100 lg:hidden">

                @forelse ($plans as $plan)

                    <div class="p-5">

                        <div class="mb-4">
                            <label for="mobile-plan-{{ $plan->id }}"
                                class="inline-flex items-center gap-2 text-sm font-medium text-slate-600">
                                <input
                                    type="checkbox"
                                    id="mobile-plan-{{ $plan->id }}"
                                    name="plan_ids[]"
                                    value="{{ $plan->id }}"
                                    form="bulk-status-form"
                                    data-plan-id="{{ $plan->id }}"
                                    class="bulk-plan-checkbox mobile-plan-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                >
                                Select this plan
                            </label>
                        </div>

                        {{-- Mobile Header --}}
                        <div class="flex items-start justify-between gap-4">

                            <div class="flex min-w-0 items-center gap-3">

                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">

                                    <i
                                        data-lucide="smartphone"
                                        class="h-5 w-5"
                                    ></i>

                                </div>


                                <div class="min-w-0">

                                    <h3 class="truncate font-semibold text-slate-900">
                                        {{ $plan->plan_name }}
                                    </h3>

                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $plan->network }}
                                    </p>
                                    @php
                                        $mobileProviderBadge = match (strtolower($plan->provider)) {
                                            'accessvtu' => 'bg-violet-100 text-violet-700',
                                            'smeapi' => 'bg-blue-100 text-blue-700',
                                            'vtpass' => 'bg-emerald-100 text-emerald-700',
                                            default => 'bg-slate-100 text-slate-700',
                                        };
                                    @endphp
                                    <span class="mt-1 inline-flex rounded-full px-2 py-1 text-[10px] font-bold uppercase {{ $mobileProviderBadge }}">
                                        {{ $plan->provider }}
                                    </span>

                                </div>

                            </div>


                            {{-- Status --}}
                            @if ($plan->status === 'active')

                                <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">

                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>

                                    Active

                                </span>

                            @else

                                <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">

                                    <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>

                                    Inactive

                                </span>

                            @endif

                        </div>


                        {{-- Mobile Plan Info --}}
                        <div class="mt-5 grid grid-cols-2 gap-3">

                            <div class="rounded-xl bg-slate-50 p-3">

                                <p class="text-xs text-slate-500">
                                    Provider Price
                                </p>

                                <p class="mt-1 font-semibold text-slate-900">
                                    ₦{{ number_format((float) $plan->provider_price, 2) }}
                                </p>

                            </div>


                            <div class="rounded-xl bg-indigo-50 p-3">

                                <p class="text-xs text-indigo-600">
                                    Selling Price
                                </p>

                                <p class="mt-1 font-semibold text-indigo-700">
                                    ₦{{ number_format((float) $plan->selling_price, 2) }}
                                </p>

                            </div>


                            <div class="rounded-xl bg-emerald-50 p-3">
                                <p class="text-xs text-emerald-600">Expected Gross Profit</p>
                                @php
                                    $grossProfit = (float) $plan->selling_price - (float) $plan->provider_price;
                                @endphp
                                <p class="mt-1 font-semibold {{ $grossProfit >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                                    ₦{{ number_format($grossProfit, 2) }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-amber-50 p-3">

                                <p class="text-xs text-amber-600">
                                    Commission Rate
                                </p>

                                <p class="mt-1 font-semibold text-amber-700">
                                    {{ number_format((float) $plan->commission_rate, 2) }}%
                                </p>

                            </div>


                            <div class="rounded-xl bg-emerald-50 p-3">

                                <p class="text-xs text-emerald-600">
                                    Commission
                                </p>

                                <p class="mt-1 font-semibold text-emerald-700">
                                    ₦{{ number_format((float) $plan->commission_amount, 2) }}
                                </p>

                            </div>

                        </div>


                        {{-- Mobile Quick Edit --}}
                        <form
                            id="mobile-update-plan-{{ $plan->id }}"
                            method="POST"
                            action="{{ route('admin.data-plans.update', $plan) }}"
                            class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4"
                        >

                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

                                <div>

                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                                        Selling Price
                                    </label>

                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="selling_price"
                                        value="{{ $plan->selling_price }}"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                    >

                                </div>


                                <div>

                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                                        Commission %
                                    </label>

                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        name="commission_rate"
                                        value="{{ $plan->commission_rate }}"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                    >

                                </div>


                                <div>

                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                                        Status
                                    </label>

                                    <select
                                        name="status"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                    >

                                        <option
                                            value="active"
                                            @selected($plan->status === 'active')
                                            
                                        >
                                            Active
                                        </option>

                                        <option
                                            value="inactive"
                                            @selected($plan->status === 'inactive')
                                        >
                                            Inactive
                                        </option>

                                    </select>

                                </div>

                            </div>


                            <button
                                type="submit"
                                class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800"
                            >

                                <i
                                    data-lucide="save"
                                    class="h-4 w-4"
                                ></i>

                                Save Changes

                            </button>

                        </form>


                        {{-- Mobile Actions --}}
                        <div class="mt-4 flex flex-wrap gap-2">


                            {{-- View --}}
                            <a
                                href="{{ route('admin.data-plans.show', $plan) }}"
                                class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                            >

                                <i
                                    data-lucide="eye"
                                    class="h-4 w-4"
                                ></i>

                                View

                            </a>


                            {{-- Edit --}}
                            <a
                                href="{{ route('admin.data-plans.edit', $plan) }}"
                                class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-amber-600 transition hover:bg-amber-50"
                            >

                                <i
                                    data-lucide="pencil"
                                    class="h-4 w-4"
                                ></i>

                                Edit

                            </a>


                            {{-- Delete --}}
                            <form
                                method="POST"
                                action="{{ route('admin.data-plans.destroy', $plan) }}"
                                onsubmit="return confirm('Are you sure you want to delete this data plan? This action cannot be undone.');"
                            >

                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                >

                                    <i
                                        data-lucide="trash-2"
                                        class="h-4 w-4"
                                    ></i>

                                    Delete

                                </button>

                            </form>

                        </div>

                    </div>

                @empty

                    <div class="px-6 py-16 text-center">

                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">

                            <i
                                data-lucide="database"
                                class="h-7 w-7 text-slate-400"
                            ></i>

                        </div>

                        <h3 class="mt-4 text-sm font-semibold text-slate-900">
                            No data plans found
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Try changing your search or filters.
                        </p>

                    </div>

                @endforelse

            </div>


            {{-- ====================================================
                 PAGINATION
            ===================================================== --}}

            @if($plans->hasPages())

                <div class="border-t border-slate-100 px-5 py-4">

                    {{ $plans->links() }}

                </div>

            @endif

        </div>

    </main>

</div>


{{-- ================================================================
     LUCIDE ICON INITIALIZATION
================================================================ --}}

@push('scripts')

<script>

    document.addEventListener('DOMContentLoaded', function () {

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

    });

</script>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('bulk-status-form');
    if (!form) return;

    const boxes = Array.from(document.querySelectorAll('.bulk-plan-checkbox'));
    const selectAll = document.getElementById('select-all-data-plans');
    const count = document.getElementById('selected-data-plan-count');

    const planIds = [...new Set(boxes.map(box => box.dataset.planId))];

    function refreshSelection() {
        const selected = new Set(
            boxes.filter(box => box.checked).map(box => box.dataset.planId)
        );

        count.textContent = selected.size;
        selectAll.checked = planIds.length > 0 && selected.size === planIds.length;
        selectAll.indeterminate = selected.size > 0 && selected.size < planIds.length;
    }

    boxes.forEach(box => {
        box.addEventListener('change', function () {
            boxes.forEach(other => {
                if (other.dataset.planId === box.dataset.planId) {
                    other.checked = box.checked;
                }
            });
            refreshSelection();
        });
    });

    selectAll.addEventListener('change', function () {
        boxes.forEach(box => box.checked = selectAll.checked);
        refreshSelection();
    });

    form.addEventListener('submit', function (event) {
        const desktop = window.matchMedia('(min-width: 1024px)').matches;
        const activeClass = desktop ? 'desktop-plan-checkbox' : 'mobile-plan-checkbox';

        const selected = boxes.filter(box =>
            box.checked && box.classList.contains(activeClass)
        );

        if (selected.length === 0) {
            event.preventDefault();
            window.alert('Please select at least one data plan.');
            return;
        }

        const action = event.submitter ? event.submitter.value : '';
        const verb = action === 'active' ? 'activate' : 'deactivate';

        if (!window.confirm(
            'Are you sure you want to ' + verb + ' ' +
            selected.length + ' selected data plan(s)?'
        )) {
            event.preventDefault();
            return;
        }

        // Only submit checkboxes from the currently visible layout.
        boxes.forEach(box => {
            box.disabled = !box.classList.contains(activeClass);
        });
    });

    refreshSelection();
});
</script>

@endpush

@endsection