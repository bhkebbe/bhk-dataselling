@extends('layouts.agent')

@section('title', 'Transactions')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                Transactions
            </h1>

            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                View and manage all your service transactions.
            </p>
        </div>

        <a
            href="{{ route('agent.dashboard') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
        >
            Dashboard
        </a>
    </div>


    {{-- FLASH MESSAGES --}}
    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700 dark:border-green-900/50 dark:bg-green-900/20 dark:text-green-300">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-900/20 dark:text-red-300">
            {{ session('error') }}
        </div>
    @endif


    {{-- FILTERS --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">

        <form method="GET" action="{{ route('agent.transactions') }}">

            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">

                {{-- SEARCH --}}
                <div class="md:col-span-2">
                    <label
                        for="search"
                        class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Search
                    </label>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Reference, phone, network..."
                        class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder-gray-500"
                    >
                </div>


                {{-- SERVICE --}}
                <div>
                    <label
                        for="type"
                        class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Service
                    </label>

                    <select
                        id="type"
                        name="type"
                        class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="all" {{ $type === 'all' ? 'selected' : '' }}>
                            All Services
                        </option>

                        <option value="airtime" {{ $type === 'airtime' ? 'selected' : '' }}>
                            Airtime
                        </option>

                        <option value="data" {{ $type === 'data' ? 'selected' : '' }}>
                            Data
                        </option>

                        <option value="airtime-to-cash" {{ $type === 'airtime-to-cash' ? 'selected' : '' }}>
                            Airtime to Cash
                        </option>

                        <option value="electricity" {{ $type === 'electricity' ? 'selected' : '' }}>
                            Electricity
                        </option>

                        <option value="epin" {{ $type === 'epin' ? 'selected' : '' }}>
                            E-PIN
                        </option>
                    </select>
                </div>


                {{-- STATUS --}}
                <div>
                    <label
                        for="status"
                        class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Status
                    </label>

                    <select
                        id="status"
                        name="status"
                        class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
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
                    </select>
                </div>

            </div>


            <div class="mt-4 flex flex-wrap gap-3">

                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700"
                >
                    Filter Transactions
                </button>

                <a
                    href="{{ route('agent.transactions') }}"
                    class="inline-flex items-center justify-center rounded-xl bg-gray-100 px-5 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                >
                    Reset
                </a>

            </div>

        </form>
    </div>


    {{-- ========================================================= --}}
    {{-- AIRTIME --}}
    {{-- ========================================================= --}}
    @if($type === 'all' || $type === 'airtime')

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">

            <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800">
                <div class="flex items-center justify-between">

                    <div>
                        <h2 class="font-bold text-gray-900 dark:text-white">
                            Airtime Transactions
                        </h2>

                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Airtime purchases from your wallet.
                        </p>
                    </div>

                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">
                        {{ $airtimeTransactions->total() }}
                    </span>

                </div>
            </div>


            @if($airtimeTransactions->count())

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">

                        <thead class="bg-gray-50 dark:bg-gray-800/50">

                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Reference
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Network
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Phone
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Amount
                                </th>

                                <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Status
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Date
                                </th>
                            </tr>

                        </thead>


                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">

                            @foreach($airtimeTransactions as $transaction)

                                @php
                                    $statusClass = match ($transaction->status) {
                                        'successful' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300',
                                        'pending' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300',
                                        'failed' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300',
                                        default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                                    };
                                @endphp

                                <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-800/40">

                                    <td class="whitespace-nowrap px-5 py-4">

                                        <div class="text-sm font-semibold text-gray-900 dark:text-white">
                                            {{ $transaction->reference }}
                                        </div>

                                        @if(isset($transaction->discount_amount) && $transaction->discount_amount > 0)

                                            <div class="mt-1 text-xs text-green-600 dark:text-green-400">
                                                Discount:
                                                ₦{{ number_format((float) $transaction->discount_amount, 2) }}
                                            </div>

                                        @endif

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->network }}
                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->phone_number }}
                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-right">

                                        <span class="text-sm font-bold text-gray-900 dark:text-white">
                                            ₦{{ number_format((float) $transaction->amount, 2) }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-center">

                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                                            {{ ucfirst($transaction->status) }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-right text-xs text-gray-500 dark:text-gray-400">
                                        {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-800">
                    {{ $airtimeTransactions->links() }}
                </div>

            @else

                <div class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    No airtime transactions found.
                </div>

            @endif

        </div>

    @endif


    {{-- ========================================================= --}}
    {{-- DATA --}}
    {{-- ========================================================= --}}
    @if($type === 'all' || $type === 'data')

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">

            <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800">

                <div class="flex items-center justify-between">

                    <div>
                        <h2 class="font-bold text-gray-900 dark:text-white">
                            Data Transactions
                        </h2>

                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Data purchases from your wallet.
                        </p>
                    </div>

                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                        {{ $dataTransactions->total() }}
                    </span>

                </div>

            </div>


            @if($dataTransactions->count())

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">

                        <thead class="bg-gray-50 dark:bg-gray-800/50">

                            <tr>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Reference
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Network
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Plan
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Phone
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Amount
                                </th>

                                <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Status
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Date
                                </th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">

                            @foreach($dataTransactions as $transaction)

                                @php
                                    $statusClass = match ($transaction->status) {
                                        'successful' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300',
                                        'pending' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300',
                                        'failed' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300',
                                        default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                                    };
                                @endphp

                                <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-800/40">

                                    <td class="whitespace-nowrap px-5 py-4">

                                        <div class="text-sm font-semibold text-gray-900 dark:text-white">
                                            {{ $transaction->reference }}
                                        </div>

                                        @if((float) $transaction->commission > 0)

                                            <div class="mt-1 text-xs text-green-600 dark:text-green-400">
                                                Commission:
                                                ₦{{ number_format((float) $transaction->commission, 2) }}
                                            </div>

                                        @endif

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->network }}
                                    </td>


                                    <td class="px-5 py-4">
                                        <div class="text-sm text-gray-700 dark:text-gray-300">
                                            {{ $transaction->plan }}
                                        </div>
                                        @if(filled($transaction->plan_validity))
                                            <div class="mt-1 text-xs font-medium text-indigo-600 dark:text-indigo-400">
                                                Validity: {{ $transaction->plan_validity }}
                                            </div>
                                        @endif
                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->phone_number }}
                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-right">

                                        <span class="text-sm font-bold text-gray-900 dark:text-white">
                                            ₦{{ number_format((float) $transaction->amount, 2) }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-center">

                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                                            {{ ucfirst($transaction->status) }}
                                        </span>

                                    </td>


                                    <td class="whitespace-nowrap px-5 py-4 text-right text-xs text-gray-500 dark:text-gray-400">
                                        {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-800">
                    {{ $dataTransactions->links() }}
                </div>

            @else

                <div class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    No data transactions found.
                </div>

            @endif

        </div>

    @endif


    {{-- ========================================================= --}}
    {{-- AIRTIME TO CASH --}}
    {{-- ========================================================= --}}
    @if($type === 'all' || $type === 'airtime-to-cash')

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">

            <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800">

                <div class="flex items-center justify-between">

                    <div>
                        <h2 class="font-bold text-gray-900 dark:text-white">
                            Airtime to Cash
                        </h2>

                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Airtime conversion transactions.
                        </p>
                    </div>

                    <span class="rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-purple-700 dark:bg-purple-900/30 dark:text-purple-300">
                        {{ $airtimeToCashTransactions->total() }}
                    </span>

                </div>

            </div>


            @if($airtimeToCashTransactions->count())

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">

                        <thead class="bg-gray-50 dark:bg-gray-800/50">

                            <tr>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Reference
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Network
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Phone
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Amount
                                </th>

                                <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Status
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Date
                                </th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">

                            @foreach($airtimeToCashTransactions as $transaction)

                                @php
                                    $statusClass = match ($transaction->status) {
                                        'successful' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300',
                                        'pending' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300',
                                        'failed' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300',
                                        default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                                    };
                                @endphp

                                <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-800/40">

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="text-sm font-semibold text-gray-900 dark:text-white">
                                            {{ $transaction->reference }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->network }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->phone_number }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="text-sm font-bold text-gray-900 dark:text-white">
                                            ₦{{ number_format((float) $transaction->amount, 2) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                                            {{ ucfirst($transaction->status) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right text-xs text-gray-500 dark:text-gray-400">
                                        {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-800">
                    {{ $airtimeToCashTransactions->links() }}
                </div>

            @else

                <div class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    No airtime-to-cash transactions found.
                </div>

            @endif

        </div>

    @endif


    {{-- ========================================================= --}}
    {{-- ELECTRICITY --}}
    {{-- ========================================================= --}}
    @if($type === 'all' || $type === 'electricity')

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">

            <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800">

                <div class="flex items-center justify-between">

                    <div>
                        <h2 class="font-bold text-gray-900 dark:text-white">
                            Electricity Transactions
                        </h2>

                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Electricity bill payments.
                        </p>
                    </div>

                    <span class="rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300">
                        {{ $electricityTransactions->total() }}
                    </span>

                </div>

            </div>


            @if($electricityTransactions->count())

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">

                        <thead class="bg-gray-50 dark:bg-gray-800/50">

                            <tr>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Reference
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Disco
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Meter
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Type
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Amount
                                </th>

                                <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Status
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Date
                                </th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">

                            @foreach($electricityTransactions as $transaction)

                                @php
                                    $statusClass = match ($transaction->status) {
                                        'successful' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300',
                                        'pending' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300',
                                        'failed' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300',
                                        default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                                    };
                                @endphp

                                <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-800/40">

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="text-sm font-semibold text-gray-900 dark:text-white">
                                            {{ $transaction->reference }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->disco }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->meter_number }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->meter_type }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="text-sm font-bold text-gray-900 dark:text-white">
                                            ₦{{ number_format((float) $transaction->amount, 2) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                                            {{ ucfirst($transaction->status) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right text-xs text-gray-500 dark:text-gray-400">
                                        {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-800">
                    {{ $electricityTransactions->links() }}
                </div>

            @else

                <div class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    No electricity transactions found.
                </div>

            @endif

        </div>

    @endif


    {{-- ========================================================= --}}
    {{-- E-PIN --}}
    {{-- ========================================================= --}}
    @if($type === 'all' || $type === 'epin')

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">

            <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800">

                <div class="flex items-center justify-between">

                    <div>
                        <h2 class="font-bold text-gray-900 dark:text-white">
                            E-PIN Transactions
                        </h2>

                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Examination PIN purchases.
                        </p>
                    </div>

                    <span class="rounded-full bg-pink-50 px-3 py-1 text-xs font-semibold text-pink-700 dark:bg-pink-900/30 dark:text-pink-300">
                        {{ $epinTransactions->total() }}
                    </span>

                </div>

            </div>


            @if($epinTransactions->count())

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">

                        <thead class="bg-gray-50 dark:bg-gray-800/50">

                            <tr>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Reference
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Exam
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Product
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Amount
                                </th>

                                <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Status
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Date
                                </th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">

                            @foreach($epinTransactions as $transaction)

                                @php
                                    $statusClass = match ($transaction->status) {
                                        'successful' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300',
                                        'pending' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300',
                                        'failed' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300',
                                        default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                                    };
                                @endphp

                                <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-800/40">

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="text-sm font-semibold text-gray-900 dark:text-white">
                                            {{ $transaction->reference }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->exam_type }}
                                    </td>

                                    <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                        {{ $transaction->product }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="text-sm font-bold text-gray-900 dark:text-white">
                                            ₦{{ number_format((float) $transaction->amount, 2) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                                            {{ ucfirst($transaction->status) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right text-xs text-gray-500 dark:text-gray-400">
                                        {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-800">
                    {{ $epinTransactions->links() }}
                </div>

            @else

                <div class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    No E-PIN transactions found.
                </div>

            @endif

        </div>

    @endif

</div>
@endsection
