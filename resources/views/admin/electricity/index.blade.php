@extends('layouts.admin')

@section('title', 'Electricity Transactions')
@section('page-title', 'Electricity Transactions')

@section('content')

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

{{-- Header --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">
            Electricity Transactions
        </h1>
        <p class="text-sm text-gray-500 mt-1">
            Manage customer electricity purchases and approvals.
        </p>
    </div>

    <a href="{{ route('admin.dashboard') }}"
       class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-gray-900 text-white text-sm font-medium hover:bg-gray-800">
        ← Back to Dashboard
    </a>
</div>

{{-- Flash Messages --}}
@if(session('success'))
    <div class="mb-6 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
        {{ session('error') }}
    </div>
@endif

{{-- Filters --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-6">
    <form method="GET" action="{{ route('admin.electricity.index') }}"
          class="grid grid-cols-1 md:grid-cols-4 gap-4">

        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Search
            </label>

            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Reference, meter number, DISCO, customer name or email"
                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
            >
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Status
            </label>

            <select
                name="status"
                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>
                    All
                </option>

                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>
                    Pending
                </option>

                <option value="successful" {{ $status === 'successful' ? 'selected' : '' }}>
                    Successful
                </option>

                <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>
                    Failed
                </option>

                <option value="reversed" {{ $status === 'reversed' ? 'selected' : '' }}>
                    Reversed
                </option>
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button
                type="submit"
                class="flex-1 px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700"
            >
                Filter
            </button>

            <a
                href="{{ route('admin.electricity.index') }}"
                class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium hover:bg-gray-50"
            >
                Reset
            </a>
        </div>
    </form>
</div>

{{-- Desktop Table --}}
<div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">

            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                        Customer
                    </th>

                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                        Reference
                    </th>

                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                        DISCO
                    </th>

                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                        Meter
                    </th>

                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                        Type
                    </th>

                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                        Amount
                    </th>

                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                        Status
                    </th>

                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                        Action
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200">

                @forelse($transactions as $transaction)

                    <tr class="hover:bg-gray-50">

                        {{-- Customer --}}
                        <td class="px-6 py-4">
                            <div class="text-sm font-medium text-gray-900">
                                {{ $transaction->user?->name ?? 'Unknown User' }}
                            </div>

                            <div class="text-xs text-gray-500">
                                {{ $transaction->user?->email ?? '—' }}
                            </div>
                        </td>

                        {{-- Reference --}}
                        <td class="px-6 py-4">
                            <div class="text-sm font-mono text-gray-700">
                                {{ $transaction->reference }}
                            </div>

                            <div class="text-xs text-gray-400">
                                {{ $transaction->created_at?->format('d M Y, h:i A') }}
                            </div>
                        </td>

                        {{-- DISCO --}}
                        <td class="px-6 py-4">
                            <span class="text-sm font-semibold text-gray-800">
                                {{ $transaction->disco }}
                            </span>
                        </td>

                        {{-- Meter --}}
                        <td class="px-6 py-4">
                            <span class="text-sm text-gray-700">
                                {{ $transaction->meter_number }}
                            </span>
                        </td>

                        {{-- Meter Type --}}
                        <td class="px-6 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium
                                {{ $transaction->meter_type === 'prepaid'
                                    ? 'bg-blue-100 text-blue-700'
                                    : 'bg-purple-100 text-purple-700' }}">
                                {{ ucfirst($transaction->meter_type) }}
                            </span>
                        </td>

                        {{-- Amount --}}
                        <td class="px-6 py-4">
                            <span class="text-sm font-bold text-gray-900">
                                ₦{{ number_format((float) $transaction->amount, 2) }}
                            </span>
                        </td>

                        {{-- Status --}}
                        <td class="px-6 py-4">
                            @if($transaction->status === 'pending')
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">
                                    Pending
                                </span>
                            @elseif($transaction->status === 'successful')
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                    Successful
                                </span>
                            @elseif($transaction->status === 'reversed')
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                    Reversed
                                </span>
                            @else
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                    Failed
                                </span>
                            @endif
                        </td>

                        {{-- Actions --}}
                        <td class="px-6 py-4 text-right">

                            @if($transaction->status === 'pending')

                                <div class="flex justify-end gap-2">

                                    <form
                                        method="POST"
                                        action="{{ route('admin.electricity.approve', $transaction) }}"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="px-3 py-1.5 rounded-lg bg-green-600 text-white text-xs font-semibold hover:bg-green-700"
                                        >
                                            Approve
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.electricity.reject', $transaction) }}"
                                        onsubmit="return confirm('Reject this electricity transaction? The customer wallet will be refunded.');"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700"
                                        >
                                            Reject
                                        </button>
                                    </form>

                                </div>

                            @else

                                <span class="text-xs text-gray-400">
                                    No action
                                </span>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="text-gray-400 text-4xl mb-3">
                                ⚡
                            </div>

                            <p class="text-sm font-medium text-gray-700">
                                No electricity transactions found.
                            </p>

                            <p class="text-xs text-gray-500 mt-1">
                                Try changing your search or status filter.
                            </p>
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>
    </div>
</div>

{{-- Mobile Cards --}}
<div class="md:hidden space-y-4">

    @forelse($transactions as $transaction)

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">

            <div class="flex items-start justify-between gap-3 mb-4">

                <div>
                    <div class="font-semibold text-gray-900">
                        {{ $transaction->user?->name ?? 'Unknown User' }}
                    </div>

                    <div class="text-xs text-gray-500 mt-1">
                        {{ $transaction->user?->email ?? '—' }}
                    </div>
                </div>

                @if($transaction->status === 'pending')
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">
                        Pending
                    </span>
                @elseif($transaction->status === 'successful')
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                        Successful
                    </span>
                @elseif($transaction->status === 'reversed')
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                        Reversed
                    </span>
                @else
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                        Failed
                    </span>
                @endif

            </div>

            <div class="grid grid-cols-2 gap-3 text-sm">

                <div>
                    <div class="text-xs text-gray-400">
                        Reference
                    </div>
                    <div class="font-mono text-gray-700 break-all">
                        {{ $transaction->reference }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-400">
                        Date
                    </div>
                    <div class="text-gray-700">
                        {{ $transaction->created_at?->format('d M Y, h:i A') }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-400">
                        DISCO
                    </div>
                    <div class="font-semibold text-gray-800">
                        {{ $transaction->disco }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-400">
                        Meter Type
                    </div>
                    <div class="text-gray-700">
                        {{ ucfirst($transaction->meter_type) }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-400">
                        Meter Number
                    </div>
                    <div class="text-gray-700">
                        {{ $transaction->meter_number }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-400">
                        Amount
                    </div>
                    <div class="font-bold text-gray-900">
                        ₦{{ number_format((float) $transaction->amount, 2) }}
                    </div>
                </div>

            </div>

            @if($transaction->status === 'pending')

                <div class="flex gap-2 mt-4 pt-4 border-t border-gray-100">

                    <form
                        method="POST"
                        action="{{ route('admin.electricity.approve', $transaction) }}"
                        class="flex-1"
                    >
                        @csrf
                        @method('PATCH')

                        <button
                            type="submit"
                            class="w-full px-3 py-2 rounded-lg bg-green-600 text-white text-sm font-semibold hover:bg-green-700"
                        >
                            Approve
                        </button>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('admin.electricity.reject', $transaction) }}"
                        class="flex-1"
                        onsubmit="return confirm('Reject this electricity transaction? The customer wallet will be refunded.');"
                    >
                        @csrf
                        @method('PATCH')

                        <button
                            type="submit"
                            class="w-full px-3 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold hover:bg-red-700"
                        >
                            Reject
                        </button>
                    </form>

                </div>

            @endif

        </div>

    @empty

        <div class="bg-white rounded-xl border border-gray-200 p-8 text-center">
            <div class="text-gray-400 text-4xl mb-3">
                ⚡
            </div>

            <p class="text-sm font-medium text-gray-700">
                No electricity transactions found.
            </p>
        </div>

    @endforelse

</div>

{{-- Pagination --}}
@if($transactions->hasPages())
    <div class="mt-6">
        {{ $transactions->links() }}
    </div>
@endif

</div>
@endsection
