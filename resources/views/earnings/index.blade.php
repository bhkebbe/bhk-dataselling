@extends('layouts.customer')

@section('title', 'Earnings')
@section('page-title', 'Earnings')

@section('content')

<div class="mx-auto max-w-7xl">

    {{-- PAGE HEADER --}}
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900">
            My Earnings
        </h2>

        <p class="mt-1 text-sm text-gray-500">
            View your commission earnings and earning history.
        </p>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 mb-8">

        {{-- TOTAL EARNINGS --}}
        <div class="rounded-2xl bg-white border border-gray-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Total Earnings
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        ₦{{ number_format((float) $totalEarnings, 2) }}
                    </p>
                </div>

                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 text-2xl">
                    💰
                </div>
            </div>
        </div>

        {{-- TODAY'S EARNINGS --}}
        <div class="rounded-2xl bg-white border border-gray-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Today's Earnings
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        ₦{{ number_format((float) $todayEarnings, 2) }}
                    </p>
                </div>

                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-100 text-2xl">
                    📈
                </div>
            </div>
        </div>

        {{-- COMMISSION TRANSACTIONS --}}
        <div class="rounded-2xl bg-white border border-gray-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">
                        Commission Transactions
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ number_format($totalTransactions) }}
                    </p>
                </div>

                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-purple-100 text-2xl">
                    🧾
                </div>
            </div>
        </div>

    </div>

    {{-- EARNINGS HISTORY --}}
    <div class="w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

        {{-- TABLE HEADER --}}
        <div class="border-b border-gray-200 px-5 py-5 sm:px-6">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">

                <div>
                    <h3 class="text-lg font-bold text-gray-900">
                        Earnings History
                    </h3>

                    <p class="text-sm text-gray-500">
                        Your commission earnings from completed transactions.
                    </p>
                </div>

                <div class="text-sm text-gray-500">
                    {{ $earnings->total() }} records
                </div>

            </div>
        </div>

        @if($earnings->count())

            {{-- DESKTOP TABLE --}}
            <div class="hidden overflow-x-auto md:block">

                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">
                        <tr>

                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Reference
                            </th>

                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Category
                            </th>

                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Transaction
                            </th>

                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Rate
                            </th>

                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Commission
                            </th>

                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Status
                            </th>

                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Date
                            </th>

                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 bg-white">

                        @foreach($earnings as $earning)

                            <tr class="hover:bg-gray-50 transition">

                                {{-- REFERENCE --}}
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="font-semibold text-gray-900">
                                        {{ $earning->reference }}
                                    </div>
                                </td>

                                {{-- CATEGORY --}}
                                <td class="whitespace-nowrap px-6 py-4">

                                    <span class="inline-flex rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold capitalize text-indigo-700">
                                        {{ str_replace('_', ' ', $earning->category) }}
                                    </span>

                                </td>

                                {{-- TRANSACTION AMOUNT --}}
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                    ₦{{ number_format((float) $earning->transaction_amount, 2) }}
                                </td>

                                {{-- COMMISSION RATE --}}
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                    {{ number_format((float) $earning->commission_rate, 2) }}%
                                </td>

                                {{-- COMMISSION --}}
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="font-bold text-green-600">
                                        +₦{{ number_format((float) $earning->commission_amount, 2) }}
                                    </span>
                                </td>

                                {{-- STATUS --}}
                                <td class="whitespace-nowrap px-6 py-4">

                                    @if($earning->status === 'successful')

                                        <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                            Successful
                                        </span>

                                    @elseif($earning->status === 'pending')

                                        <span class="inline-flex rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-700">
                                            Pending
                                        </span>

                                    @else

                                        <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                            {{ ucfirst($earning->status) }}
                                        </span>

                                    @endif

                                </td>

                                {{-- DATE --}}
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                    {{ $earning->created_at->format('d M Y, h:i A') }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            {{-- MOBILE CARDS --}}
            <div class="space-y-4 p-4 md:hidden">

                @foreach($earnings as $earning)

                    <div class="rounded-2xl border border-gray-200 p-4">

                        <div class="flex items-start justify-between gap-3">

                            <div>
                                <p class="text-xs text-gray-500">
                                    Reference
                                </p>

                                <p class="mt-1 font-semibold text-gray-900 break-all">
                                    {{ $earning->reference }}
                                </p>
                            </div>

                            @if($earning->status === 'successful')

                                <span class="shrink-0 rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                                    Successful
                                </span>

                            @elseif($earning->status === 'pending')

                                <span class="shrink-0 rounded-full bg-yellow-100 px-2.5 py-1 text-xs font-semibold text-yellow-700">
                                    Pending
                                </span>

                            @else

                                <span class="shrink-0 rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">
                                    {{ ucfirst($earning->status) }}
                                </span>

                            @endif

                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-4">

                            <div>
                                <p class="text-xs text-gray-500">
                                    Category
                                </p>

                                <p class="mt-1 text-sm font-semibold capitalize text-gray-900">
                                    {{ str_replace('_', ' ', $earning->category) }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">
                                    Rate
                                </p>

                                <p class="mt-1 text-sm font-semibold text-gray-900">
                                    {{ number_format((float) $earning->commission_rate, 2) }}%
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">
                                    Transaction
                                </p>

                                <p class="mt-1 text-sm font-semibold text-gray-900">
                                    ₦{{ number_format((float) $earning->transaction_amount, 2) }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">
                                    Commission
                                </p>

                                <p class="mt-1 text-sm font-bold text-green-600">
                                    +₦{{ number_format((float) $earning->commission_amount, 2) }}
                                </p>
                            </div>

                        </div>

                        @if($earning->description)

                            <div class="mt-4 border-t border-gray-100 pt-3">

                                <p class="text-xs text-gray-500">
                                    Description
                                </p>

                                <p class="mt-1 text-sm text-gray-700">
                                    {{ $earning->description }}
                                </p>

                            </div>

                        @endif

                        <div class="mt-3 text-xs text-gray-400">
                            {{ $earning->created_at->format('d M Y, h:i A') }}
                        </div>

                    </div>

                @endforeach

            </div>

            {{-- PAGINATION --}}
            <div class="border-t border-gray-200 px-5 py-4 sm:px-6">
                {{ $earnings->links() }}
            </div>

        @else

            {{-- EMPTY STATE --}}
            <div class="px-6 py-16 text-center">

                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-gray-100 text-3xl">
                    📈
                </div>

                <h3 class="mt-4 text-lg font-semibold text-gray-900">
                    No earnings yet
                </h3>

                <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">
                    Your commission earnings will appear here after eligible transactions are completed.
                </p>

            </div>

        @endif

    </div>

</div>

@endsection