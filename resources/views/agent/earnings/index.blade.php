@extends('layouts.agent')

@section('title', 'Earnings')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                Earnings
            </h1>

            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Track your commissions and earnings from successful transactions.
            </p>
        </div>

        <a
            href="{{ route('agent.dashboard') }}"
            class="inline-flex items-center justify-center rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
        >
            Dashboard
        </a>

    </div>


    {{-- SUCCESS MESSAGE --}}
    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700 dark:border-green-900/50 dark:bg-green-900/20 dark:text-green-300">
            {{ session('success') }}
        </div>
    @endif


    {{-- ERROR MESSAGE --}}
    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-900/20 dark:text-red-300">
            {{ session('error') }}
        </div>
    @endif


    {{-- ========================================================= --}}
    {{-- EARNINGS SUMMARY --}}
    {{-- ========================================================= --}}

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

        {{-- TOTAL EARNINGS --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">

            <div class="flex items-center justify-between">

                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Total Earnings
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                        ₦{{ number_format((float) $totalEarnings, 2) }}
                    </p>
                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400">
                    ₦
                </div>

            </div>

            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                All successful commissions
            </p>

        </div>


        {{-- TODAY --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">

            <div class="flex items-center justify-between">

                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Today's Earnings
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                        ₦{{ number_format((float) $todayEarnings, 2) }}
                    </p>
                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                    ₦
                </div>

            </div>

            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                Successful commissions today
            </p>

        </div>


        {{-- TRANSACTIONS --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">

            <div class="flex items-center justify-between">

                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Successful Transactions
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                        {{ number_format($totalTransactions) }}
                    </p>
                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400">
                    ✓
                </div>

            </div>

            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                Transactions that generated earnings
            </p>

        </div>

    </div>


    {{-- ========================================================= --}}
    {{-- EARNINGS HISTORY --}}
    {{-- ========================================================= --}}

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">

        <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800">

            <div class="flex items-center justify-between">

                <div>
                    <h2 class="font-bold text-gray-900 dark:text-white">
                        Earnings History
                    </h2>

                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Your commission earnings from successful transactions.
                    </p>
                </div>

                <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-300">
                    {{ $earnings->total() }}
                </span>

            </div>

        </div>


        @if($earnings->count())

            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">

                    <thead class="bg-gray-50 dark:bg-gray-800/50">

                        <tr>

                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Reference
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Category
                            </th>

                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Transaction
                            </th>

                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Rate
                            </th>

                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Commission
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

                        @foreach($earnings as $earning)

                            @php
                                $statusClass = match ($earning->status) {
                                    'successful' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300',
                                    'pending' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300',
                                    'failed' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300',
                                    default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                                };
                            @endphp

                            <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-800/40">

                                {{-- REFERENCE --}}
                                <td class="whitespace-nowrap px-5 py-4">

                                    <div class="text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ $earning->reference }}
                                    </div>

                                    @if($earning->description)
                                        <div class="mt-1 max-w-xs truncate text-xs text-gray-500 dark:text-gray-400">
                                            {{ $earning->description }}
                                        </div>
                                    @endif

                                </td>


                                {{-- CATEGORY --}}
                                <td class="whitespace-nowrap px-5 py-4">

                                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold capitalize text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">
                                        {{ $earning->category }}
                                    </span>

                                </td>


                                {{-- TRANSACTION AMOUNT --}}
                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm text-gray-700 dark:text-gray-300">

                                    ₦{{ number_format((float) $earning->transaction_amount, 2) }}

                                </td>


                                {{-- COMMISSION RATE --}}
                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm text-gray-700 dark:text-gray-300">

                                    {{ number_format((float) $earning->commission_rate, 2) }}%

                                </td>


                                {{-- COMMISSION --}}
                                <td class="whitespace-nowrap px-5 py-4 text-right">

                                    <span class="text-sm font-bold text-green-600 dark:text-green-400">
                                        +₦{{ number_format((float) $earning->commission_amount, 2) }}
                                    </span>

                                </td>


                                {{-- STATUS --}}
                                <td class="whitespace-nowrap px-5 py-4 text-center">

                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                                        {{ ucfirst($earning->status) }}
                                    </span>

                                </td>


                                {{-- DATE --}}
                                <td class="whitespace-nowrap px-5 py-4 text-right text-xs text-gray-500 dark:text-gray-400">

                                    {{ $earning->created_at?->format('d M Y, h:i A') }}

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


            {{-- PAGINATION --}}
            <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-800">

                {{ $earnings->links() }}

            </div>

        @else

            <div class="px-5 py-12 text-center">

                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    ₦
                </div>

                <h3 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">
                    No earnings yet
                </h3>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Your successful commissions will appear here.
                </p>

            </div>

        @endif

    </div>

</div>
@endsection
