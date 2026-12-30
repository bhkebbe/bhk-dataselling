@extends('layouts.customer')

@section('title', 'Transaction History| BHK DataSelling')
@section('page-title', 'Transaction History')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

    {{-- ============================================================
         HEADER
    ============================================================= --}}
    <div class="mb-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Transaction History
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    View your airtime, data, Airtime-to-Cash and electricity transaction history.
                </p>
            </div>

            <a
                href="{{ route('dashboard') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Dashboard
            </a>
        </div>
    </div>


    {{-- ============================================================
         SEARCH & FILTERS
    ============================================================= --}}
    <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">

                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <i data-lucide="search" class="h-5 w-5"></i>
                </div>

                <div>
                    <h2 class="font-semibold text-slate-900">
                        Search & Filter
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Find a transaction by reference, phone number, network, plan, meter number or DISCO.
                    </p>
                </div>

            </div>
        </div>


        <form
            method="GET"
            action="{{ route('transactions') }}"
            class="px-5 py-5 sm:px-6"
        >

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                {{-- Search --}}
                <div>
                    <label
                        for="search"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Search
                    </label>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Reference, phone, meter..."
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>


                {{-- Transaction Type --}}
                <div>
                    <label
                        for="type"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Transaction Type
                    </label>

                    <select
                        id="type"
                        name="type"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                        <option value="all" {{ $type === 'all' ? 'selected' : '' }}>
                            All Transactions
                        </option>

                        <option value="airtime" {{ $type === 'airtime' ? 'selected' : '' }}>
                            Airtime Only
                        </option>

                        <option value="data" {{ $type === 'data' ? 'selected' : '' }}>
                            Data Only
                        </option>

                        <option value="airtime-to-cash" {{ $type === 'airtime-to-cash' ? 'selected' : '' }}>
                            Airtime-to-Cash Only
                        </option>

                        <option value="electricity" {{ $type === 'electricity' ? 'selected' : '' }}>
                            Electricity Only
                        </option>
                        
                        <option value="epin" {{ $type === 'epin' ? 'selected' : '' }}>
    E-PIN
</option>
                    </select>
                </div>


                {{-- Status --}}
                <div>
                    <label
                        for="status"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Status
                    </label>

                    <select
                        id="status"
                        name="status"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>
                            All Statuses
                        </option>

                        <option value="successful" {{ $status === 'successful' ? 'selected' : '' }}>
                            Successful
                        </option>

                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>
                            Pending
                        </option>

                        <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>
                            Failed
                        </option>

                        <option value="reversed" {{ $status === 'reversed' ? 'selected' : '' }}>
                            Reversed
                        </option>
                    </select>
                </div>

            </div>


            <div class="mt-4 flex flex-col gap-2 sm:flex-row">

                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700"
                >
                    <i data-lucide="search" class="h-4 w-4"></i>
                    Apply Filters
                </button>

                <a
                    href="{{ route('transactions') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                >
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </a>

            </div>

        </form>

    </div>


    {{-- ============================================================
         AIRTIME TRANSACTIONS
    ============================================================= --}}
    @if($type === 'all' || $type === 'airtime')

        <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <i data-lucide="smartphone" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2 class="font-semibold text-slate-900">
                            Airtime Transactions
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Your airtime purchases and discounts.
                        </p>
                    </div>

                </div>
            </div>


            @if($airtimeTransactions->count())

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-slate-100">

                        <thead class="bg-slate-50">
                            <tr>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Reference
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Network
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Phone
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Airtime
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Discount
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Charged
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Status
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Date
                                </th>

                            </tr>
                        </thead>


                        <tbody class="divide-y divide-slate-100 bg-white">

                            @foreach($airtimeTransactions as $transaction)

                                @php
                                    $statusText = strtolower($transaction->status ?? 'pending');

                                    $statusClasses = match ($statusText) {
                                        'successful', 'success', 'completed' =>
                                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20',

                                        'failed', 'failure' =>
                                            'bg-red-50 text-red-700 ring-red-600/20',

                                        'reversed', 'rejected' =>
                                            'bg-slate-100 text-slate-700 ring-slate-600/20',

                                        default =>
                                            'bg-amber-50 text-amber-700 ring-amber-600/20',
                                    };
                                @endphp

                                <tr class="transition hover:bg-slate-50">

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <p class="text-sm font-semibold text-slate-900">
                                            {{ $transaction->reference }}
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="text-sm font-medium text-slate-700">
                                            {{ $transaction->network }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="text-sm text-slate-600">
                                            {{ $transaction->phone_number }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="text-sm font-semibold text-slate-900">
                                            ₦{{ number_format((float) $transaction->amount, 2) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <div>
                                            <p class="text-sm font-semibold text-emerald-600">
                                                ₦{{ number_format((float) $transaction->discount_amount, 2) }}
                                            </p>

                                            <p class="mt-0.5 text-xs text-slate-400">
                                                {{ number_format((float) $transaction->discount_rate, 2) }}%
                                            </p>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="text-sm font-bold text-slate-900">
                                            ₦{{ number_format((float) $transaction->charged_amount, 2) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset {{ $statusClasses }}">
                                            {{ $statusText }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <p class="text-sm text-slate-700">
                                            {{ $transaction->created_at?->format('d M Y') }}
                                        </p>

                                        <p class="mt-0.5 text-xs text-slate-400">
                                            {{ $transaction->created_at?->format('h:i A') }}
                                        </p>
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                @if($airtimeTransactions->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        {{ $airtimeTransactions->links() }}
                    </div>
                @endif

            @else

                <div class="px-5 py-12 text-center sm:px-6">

                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <i data-lucide="smartphone" class="h-6 w-6"></i>
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-slate-900">
                        No airtime transactions
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Your airtime purchases will appear here.
                    </p>

                    <a
                        href="{{ route('airtime') }}"
                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700"
                    >
                        <i data-lucide="smartphone" class="h-4 w-4"></i>
                        Buy Airtime
                    </a>

                </div>

            @endif

        </div>

    @endif


    {{-- ============================================================
         DATA TRANSACTIONS
    ============================================================= --}}
    @if($type === 'all' || $type === 'data')

        <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-100 px-5 py-5 sm:px-6">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                        <i data-lucide="wifi" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2 class="font-semibold text-slate-900">
                            Data Transactions
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Your data bundle purchase history.
                        </p>
                    </div>

                </div>

            </div>


            @if($dataTransactions->count())

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-slate-100">

                        <thead class="bg-slate-50">

                            <tr>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Reference
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Network
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Phone
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Plan
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Amount
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Commission
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Status
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Date
                                </th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-slate-100 bg-white">

                            @foreach($dataTransactions as $transaction)

                                @php
                                    $statusText = strtolower($transaction->status ?? 'pending');

                                    $statusClasses = match ($statusText) {
                                        'successful', 'success', 'completed' =>
                                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20',

                                        'failed', 'failure' =>
                                            'bg-red-50 text-red-700 ring-red-600/20',

                                        'reversed', 'rejected' =>
                                            'bg-slate-100 text-slate-700 ring-slate-600/20',

                                        default =>
                                            'bg-amber-50 text-amber-700 ring-amber-600/20',
                                    };
                                @endphp

                                <tr class="transition hover:bg-slate-50">

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <p class="text-sm font-semibold text-slate-900">
                                            {{ $transaction->reference }}
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="text-sm font-medium text-slate-700">
                                            {{ $transaction->network }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="text-sm text-slate-600">
                                            {{ $transaction->phone_number }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="text-sm font-medium text-slate-700">
                                            {{ $transaction->plan }}
                                        </div>
                                        @if(filled($transaction->plan_validity))
                                            <div class="mt-1 text-xs font-medium text-violet-600">
                                                Validity: {{ $transaction->plan_validity }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="text-sm font-bold text-slate-900">
                                            ₦{{ number_format((float) $transaction->amount, 2) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="text-sm font-semibold text-emerald-600">
                                            ₦{{ number_format((float) $transaction->commission, 2) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset {{ $statusClasses }}">
                                            {{ $statusText }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">

                                        <p class="text-sm text-slate-700">
                                            {{ $transaction->created_at?->format('d M Y') }}
                                        </p>

                                        <p class="mt-0.5 text-xs text-slate-400">
                                            {{ $transaction->created_at?->format('h:i A') }}
                                        </p>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                @if($dataTransactions->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        {{ $dataTransactions->links() }}
                    </div>
                @endif

            @else

                <div class="px-5 py-12 text-center sm:px-6">

                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <i data-lucide="wifi" class="h-6 w-6"></i>
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-slate-900">
                        No data transactions
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Your data purchases will appear here.
                    </p>

                    <a
                        href="{{ route('data') }}"
                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-700"
                    >
                        <i data-lucide="wifi" class="h-4 w-4"></i>
                        Buy Data
                    </a>

                </div>

            @endif

        </div>

    @endif


    {{-- ============================================================
         AIRTIME TO CASH TRANSACTIONS
    ============================================================= --}}
    @if($type === 'all' || $type === 'airtime-to-cash')

        <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-100 px-5 py-5 sm:px-6">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-orange-50 text-orange-600">
                        <i data-lucide="arrow-left-right" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2 class="font-semibold text-slate-900">
                            Airtime-to-Cash Transactions
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Your airtime conversion requests and their approval status.
                        </p>
                    </div>

                </div>

            </div>


            @if($airtimeToCashTransactions->count())

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-slate-100">

                        <thead class="bg-slate-50">

                            <tr>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Reference
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Network
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Phone
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Airtime
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Fee
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Cash
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Status
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Date
                                </th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-slate-100 bg-white">

                            @foreach($airtimeToCashTransactions as $transaction)

                                @php
                                    $statusText = strtolower($transaction->status ?? 'pending');

                                    $statusClasses = match ($statusText) {
                                        'successful', 'success', 'completed' =>
                                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20',

                                        'failed', 'failure', 'rejected' =>
                                            'bg-red-50 text-red-700 ring-red-600/20',

                                        'reversed' =>
                                            'bg-slate-100 text-slate-700 ring-slate-600/20',

                                        default =>
                                            'bg-amber-50 text-amber-700 ring-amber-600/20',
                                    };
                                @endphp

                                <tr class="transition hover:bg-slate-50">

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <p class="text-sm font-semibold text-slate-900">
                                            {{ $transaction->reference }}
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="text-sm font-medium text-slate-700">
                                            {{ $transaction->network }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="text-sm text-slate-600">
                                            {{ $transaction->phone_number }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="text-sm font-semibold text-slate-900">
                                            ₦{{ number_format((float) $transaction->airtime_amount, 2) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">

                                        <div>

                                            <p class="text-sm font-semibold text-red-600">
                                                ₦{{ number_format((float) $transaction->fee, 2) }}
                                            </p>

                                            <p class="mt-0.5 text-xs text-slate-400">
                                                5% fee
                                            </p>

                                        </div>

                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="text-sm font-bold text-emerald-600">
                                            ₦{{ number_format((float) $transaction->cash_amount, 2) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">

                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset {{ $statusClasses }}">
                                            {{ $statusText }}
                                        </span>

                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">

                                        <p class="text-sm text-slate-700">
                                            {{ $transaction->created_at?->format('d M Y') }}
                                        </p>

                                        <p class="mt-0.5 text-xs text-slate-400">
                                            {{ $transaction->created_at?->format('h:i A') }}
                                        </p>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                @if($airtimeToCashTransactions->hasPages())

                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        {{ $airtimeToCashTransactions->links() }}
                    </div>

                @endif

            @else

                <div class="px-5 py-12 text-center sm:px-6">

                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <i data-lucide="arrow-left-right" class="h-6 w-6"></i>
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-slate-900">
                        No Airtime-to-Cash transactions
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Your Airtime-to-Cash conversion requests will appear here.
                    </p>

                    <a
                        href="{{ route('airtime-to-cash') }}"
                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-700"
                    >
                        <i data-lucide="arrow-left-right" class="h-4 w-4"></i>
                        Convert Airtime
                    </a>

                </div>

            @endif

        </div>

    @endif


    {{-- ============================================================
         ELECTRICITY TRANSACTIONS
    ============================================================= --}}
    @if($type === 'all' || $type === 'electricity')

        <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-100 px-5 py-5 sm:px-6">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <i data-lucide="zap" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2 class="font-semibold text-slate-900">
                            Electricity Transactions
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Your electricity payment history and transaction status.
                        </p>
                    </div>

                </div>

            </div>


            @if($electricityTransactions->count())

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-slate-100">

                        <thead class="bg-slate-50">

                            <tr>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Reference
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    DISCO
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Meter Number
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Meter Type
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Amount
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Commission
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Status
                                </th>

                                <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Date
                                </th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-slate-100 bg-white">

                            @foreach($electricityTransactions as $transaction)

                                @php
                                    $statusText = strtolower($transaction->status ?? 'pending');

                                    $statusClasses = match ($statusText) {
                                        'successful', 'success', 'completed' =>
                                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20',

                                        'failed', 'failure' =>
                                            'bg-red-50 text-red-700 ring-red-600/20',

                                        'reversed', 'rejected' =>
                                            'bg-slate-100 text-slate-700 ring-slate-600/20',

                                        default =>
                                            'bg-amber-50 text-amber-700 ring-amber-600/20',
                                    };
                                @endphp

                                <tr class="transition hover:bg-slate-50">

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <p class="text-sm font-semibold text-slate-900">
                                            {{ $transaction->reference }}
                                        </p>
                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4">

                                        <span class="text-sm font-semibold text-slate-700">
                                            {{ $transaction->disco }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4">

                                        <span class="text-sm font-medium text-slate-700">
                                            {{ $transaction->meter_number }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-center">

                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold capitalize text-slate-700">
                                            {{ $transaction->meter_type }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-right">

                                        <span class="text-sm font-bold text-slate-900">
                                            ₦{{ number_format((float) $transaction->amount, 2) }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-right">

                                        <span class="text-sm font-semibold text-emerald-600">
                                            ₦{{ number_format((float) $transaction->commission, 2) }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-center">

                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset {{ $statusClasses }}">
                                            {{ $statusText }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-right">

                                        <p class="text-sm text-slate-700">
                                            {{ $transaction->created_at?->format('d M Y') }}
                                        </p>

                                        <p class="mt-0.5 text-xs text-slate-400">
                                            {{ $transaction->created_at?->format('h:i A') }}
                                        </p>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                @if($electricityTransactions->hasPages())

                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        {{ $electricityTransactions->links() }}
                    </div>

                @endif

            @else

                <div class="px-5 py-12 text-center sm:px-6">

                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <i data-lucide="zap" class="h-6 w-6"></i>
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-slate-900">
                        No electricity transactions
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Your electricity payments will appear here.
                    </p>

                    <a
                        href="{{ route('electricity') }}"
                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-600"
                    >
                        <i data-lucide="zap" class="h-4 w-4"></i>
                        Buy Electricity
                    </a>

                </div>

            @endif

        </div>

    @endif





{{-- ============================================================
     LUCIDE ICONS
============================================================= --}}
@push('scripts')
<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>
@endpush





{{-- ============================================================
     E-PIN TRANSACTIONS
     Matches the same size/style as the other transaction sections
============================================================ --}}

@if($type === 'all' || $type === 'epin')

<div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">


    {{-- Section Header --}}
    <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
        <div class="flex items-center justify-between gap-4">

            <div class="flex items-center gap-3">

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <i data-lucide="ticket" class="h-5 w-5"></i>
                </div>

                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        E-PIN Transactions
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        WAEC, NECO, JAMB and NABTEB purchases
                    </p>
                </div>

            </div>

            <a
                href="{{ route('epins') }}"
                class="hidden items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 sm:inline-flex"
            >
                <i data-lucide="plus" class="h-4 w-4"></i>
                Buy E-PIN
            </a>

        </div>
    </div>


    @if($epinTransactions->count())

        {{-- ====================================================
             DESKTOP TABLE
        ===================================================== --}}

        <div class="hidden overflow-x-auto md:block">

            <table class="min-w-full divide-y divide-slate-100">

                <thead class="bg-slate-50">

                    <tr>

                        <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Reference
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Exam
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Product
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Qty
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Amount
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Commission
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Status
                        </th>

                        <th class="whitespace-nowrap px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Date
                        </th>

                    </tr>

                </thead>


                <tbody class="divide-y divide-slate-100 bg-white">

                    @foreach($epinTransactions as $transaction)

                        @php

                            $epinStatus = strtolower($transaction->status ?? 'pending');

                            $epinStatusClasses = match ($epinStatus) {

                                'successful',
                                'success',
                                'completed'
                                    => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',

                                'failed',
                                'failure'
                                    => 'bg-red-50 text-red-700 ring-red-600/20',

                                'reversed',
                                'rejected'
                                    => 'bg-orange-50 text-orange-700 ring-orange-600/20',

                                default
                                    => 'bg-amber-50 text-amber-700 ring-amber-600/20',

                            };

                        @endphp


                        <tr class="transition hover:bg-slate-50">

                            {{-- Reference --}}
                            <td class="whitespace-nowrap px-5 py-4">

                                <p class="text-sm font-semibold text-slate-900">
                                    {{ $transaction->reference }}
                                </p>

                            </td>


                            {{-- Exam --}}
                            <td class="whitespace-nowrap px-5 py-4">

                                <span class="text-sm font-medium text-slate-700">
                                    {{ $transaction->exam_type }}
                                </span>

                            </td>


                            {{-- Product --}}
                            <td class="px-5 py-4">

                                <span class="text-sm text-slate-600">
                                    {{ $transaction->product }}
                                </span>

                            </td>


                            {{-- Quantity --}}
                            <td class="whitespace-nowrap px-5 py-4 text-center">

                                <span class="text-sm font-semibold text-slate-900">
                                    {{ $transaction->quantity }}
                                </span>

                            </td>


                            {{-- Amount --}}
                            <td class="whitespace-nowrap px-5 py-4 text-right">

                                <span class="text-sm font-bold text-slate-900">
                                    ₦{{ number_format((float) $transaction->amount, 2) }}
                                </span>

                            </td>


                            {{-- Commission --}}
                            <td class="whitespace-nowrap px-5 py-4 text-right">

                                <span class="text-sm font-semibold text-emerald-600">
                                    ₦{{ number_format((float) $transaction->commission, 2) }}
                                </span>

                            </td>


                            {{-- Status --}}
                            <td class="whitespace-nowrap px-5 py-4 text-center">

                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset {{ $epinStatusClasses }}">
                                    {{ $epinStatus }}
                                </span>

                            </td>


                            {{-- Date --}}
                            <td class="whitespace-nowrap px-5 py-4 text-right">

                                <p class="text-sm text-slate-700">
                                    {{ $transaction->created_at?->format('d M Y') }}
                                </p>

                                <p class="mt-0.5 text-xs text-slate-400">
                                    {{ $transaction->created_at?->format('h:i A') }}
                                </p>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>


        {{-- ====================================================
             MOBILE CARDS
        ===================================================== --}}

        <div class="divide-y divide-slate-100 md:hidden">

            @foreach($epinTransactions as $transaction)

                @php

                    $epinStatus = strtolower($transaction->status ?? 'pending');

                    $epinStatusClasses = match ($epinStatus) {

                        'successful',
                        'success',
                        'completed'
                            => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',

                        'failed',
                        'failure'
                            => 'bg-red-50 text-red-700 ring-red-600/20',

                        'reversed',
                        'rejected'
                            => 'bg-orange-50 text-orange-700 ring-orange-600/20',

                        default
                            => 'bg-amber-50 text-amber-700 ring-amber-600/20',

                    };

                @endphp


                <div class="p-5">

                    <div class="flex items-start justify-between gap-4">

                        <div class="min-w-0">

                            <p class="text-sm font-semibold text-slate-900">
                                {{ $transaction->exam_type }}
                            </p>

                            <p class="mt-1 truncate text-sm text-slate-500">
                                {{ $transaction->product }}
                            </p>

                        </div>


                        <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset {{ $epinStatusClasses }}">
                            {{ $epinStatus }}
                        </span>

                    </div>


                    <div class="mt-4 grid grid-cols-2 gap-4">

                        <div>

                            <p class="text-xs text-slate-400">
                                Reference
                            </p>

                            <p class="mt-1 break-all text-sm font-medium text-slate-700">
                                {{ $transaction->reference }}
                            </p>

                        </div>


                        <div>

                            <p class="text-xs text-slate-400">
                                Quantity
                            </p>

                            <p class="mt-1 text-sm font-semibold text-slate-900">
                                {{ $transaction->quantity }}
                            </p>

                        </div>


                        <div>

                            <p class="text-xs text-slate-400">
                                Amount
                            </p>

                            <p class="mt-1 text-sm font-bold text-slate-900">
                                ₦{{ number_format((float) $transaction->amount, 2) }}
                            </p>

                        </div>


                        <div>

                            <p class="text-xs text-slate-400">
                                Commission
                            </p>

                            <p class="mt-1 text-sm font-semibold text-emerald-600">
                                ₦{{ number_format((float) $transaction->commission, 2) }}
                            </p>

                        </div>

                    </div>


                    <div class="mt-4 border-t border-slate-100 pt-3">

                        <p class="text-xs text-slate-400">
                            {{ $transaction->created_at?->format('d M Y, h:i A') }}
                        </p>

                    </div>

                </div>

            @endforeach

        </div>


        {{-- Pagination --}}
        @if($epinTransactions->hasPages())

            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">

                {{ $epinTransactions->links() }}

            </div>

        @endif


    @else

        {{-- ====================================================
             EMPTY STATE
        ===================================================== --}}

        <div class="px-5 py-10 text-center sm:px-6">

            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400">

                <i data-lucide="ticket" class="h-5 w-5"></i>

            </div>


            <h3 class="mt-4 text-sm font-semibold text-slate-900">
                No E-PIN transactions
            </h3>


            <p class="mt-1 text-sm text-slate-500">
                Your E-PIN purchases will appear here.
            </p>


            <a
                href="{{ route('epins') }}"
                class="mt-4 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
            >

                <i data-lucide="ticket" class="h-4 w-4"></i>

                Buy E-PIN

            </a>

        </div>

    @endif

</div>

@endif

</div>

@endsection


