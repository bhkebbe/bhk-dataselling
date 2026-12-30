@extends('layouts.admin')

@section('title', 'E-PIN Transactions')
@section('page-title', 'E-PIN Transactions')

@section('content')

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

{{-- Header --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">
            E-PIN Transactions
        </h1>

        <p class="text-sm text-gray-500 mt-1">
            Manage customer E-PIN purchase requests, approvals and refunds.
        </p>
    </div>

<div class="flex items-center gap-3">

    {{-- Dashboard --}}
    <a href="{{ route('admin.dashboard') }}"
       class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg
              bg-gray-100 text-gray-700 text-sm font-medium
              hover:bg-gray-200 transition">

        {{-- Dashboard Icon --}}
        <svg xmlns="http://www.w3.org/2000/svg"
             class="w-4 h-4"
             fill="none"
             viewBox="0 0 24 24"
             stroke="currentColor"
             stroke-width="2">
            <path stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V10" />
        </svg>

        Dashboard
    </a>


    {{-- EPIN Management --}}
    <a href="{{ route('admin.epin-products.index') }}"
       class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg
              bg-gray-900 text-white text-sm font-medium
              hover:bg-gray-800 transition">

        {{-- Management / Settings Icon --}}
        <svg xmlns="http://www.w3.org/2000/svg"
             class="w-4 h-4"
             fill="none"
             viewBox="0 0 24 24"
             stroke="currentColor"
             stroke-width="2">
            <path stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M10.5 6h9.75M10.5 12h9.75M10.5 18h9.75M3.75 6h.01M3.75 12h.01M3.75 18h.01" />
        </svg>

        EPIN Management
    </a>

</div>
</div>

{{-- Flash Messages --}}
@if(session('success'))
    <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ session('error') }}
    </div>
@endif

{{-- Validation Errors --}}
@if($errors->any())
    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3">
        <ul class="list-disc list-inside text-sm text-red-700">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Filters --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">

    <form method="GET"
          action="{{ route('admin.epin.index') }}"
          class="grid grid-cols-1 md:grid-cols-3 gap-4">

        {{-- Search --}}
        <div>
            <label for="search"
                   class="block text-sm font-medium text-gray-700 mb-1">
                Search
            </label>

            <input
                type="text"
                name="search"
                id="search"
                value="{{ $search ?? '' }}"
                placeholder="Reference, customer, email, product..."
                class="w-full rounded-lg border-gray-300
                       focus:border-indigo-500 focus:ring-indigo-500"
            >
        </div>

        {{-- Status --}}
        <div>
            <label for="status"
                   class="block text-sm font-medium text-gray-700 mb-1">
                Status
            </label>

            <select
                name="status"
                id="status"
                class="w-full rounded-lg border-gray-300
                       focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="all"
                    {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}>
                    All Statuses
                </option>

                <option value="pending"
                    {{ ($status ?? '') === 'pending' ? 'selected' : '' }}>
                    Pending
                </option>

                <option value="successful"
                    {{ ($status ?? '') === 'successful' ? 'selected' : '' }}>
                    Successful
                </option>

                <option value="failed"
                    {{ ($status ?? '') === 'failed' ? 'selected' : '' }}>
                    Failed
                </option>

                <option value="reversed"
                    {{ ($status ?? '') === 'reversed' ? 'selected' : '' }}>
                    Reversed
                </option>
            </select>
        </div>

        {{-- Buttons --}}
        <div class="flex items-end gap-2">

            <button
                type="submit"
                class="flex-1 inline-flex items-center justify-center
                       px-4 py-2.5 rounded-lg bg-indigo-600
                       text-white text-sm font-semibold
                       hover:bg-indigo-700 transition"
            >
                Search
            </button>

            <a href="{{ route('admin.epin.index') }}"
               class="inline-flex items-center justify-center
                      px-4 py-2.5 rounded-lg bg-gray-100
                      text-gray-700 text-sm font-medium
                      hover:bg-gray-200 transition">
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
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Customer
                    </th>

                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Reference
                    </th>

                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Examination
                    </th>

                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Product
                    </th>

                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Qty
                    </th>

                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Amount
                    </th>

                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Commission
                    </th>

                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Status
                    </th>

                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Date
                    </th>

                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Action
                    </th>
                </tr>
            </thead>

            <tbody class="bg-white divide-y divide-gray-200">

                @forelse($transactions as $transaction)

                    <tr class="hover:bg-gray-50">

                        {{-- Customer --}}
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">
                                {{ $transaction->user?->name ?? 'Unknown User' }}
                            </div>

                            <div class="text-xs text-gray-500">
                                {{ $transaction->user?->email ?? 'No email' }}
                            </div>
                        </td>

                        {{-- Reference --}}
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="text-sm font-mono text-gray-700">
                                {{ $transaction->reference }}
                            </span>
                        </td>

                        {{-- Exam --}}
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="text-sm font-semibold text-gray-900">
                                {{ $transaction->exam_type }}
                            </span>
                        </td>

                        {{-- Product --}}
                        <td class="px-4 py-4">
                            <div class="text-sm text-gray-900 max-w-xs">
                                {{ $transaction->product }}
                            </div>
                        </td>

                        {{-- Quantity --}}
                        <td class="px-4 py-4 text-right whitespace-nowrap">
                            {{ number_format((int) $transaction->quantity) }}
                        </td>

                        {{-- Amount --}}
                        <td class="px-4 py-4 text-right whitespace-nowrap">
                            <span class="text-sm font-semibold text-gray-900">
                                ₦{{ number_format((float) $transaction->amount, 2) }}
                            </span>
                        </td>

                        {{-- Commission --}}
                        <td class="px-4 py-4 text-right whitespace-nowrap">
                            <span class="text-sm text-green-600 font-medium">
                                ₦{{ number_format((float) $transaction->commission, 2) }}
                            </span>
                        </td>

                        {{-- Status --}}
                        <td class="px-4 py-4 text-center whitespace-nowrap">

                            @php
                                $statusClasses = match ($transaction->status) {
                                    'successful' => 'bg-green-100 text-green-700',
                                    'pending' => 'bg-yellow-100 text-yellow-700',
                                    'failed' => 'bg-red-100 text-red-700',
                                    'reversed' => 'bg-gray-100 text-gray-700',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp

                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusClasses }}">
                                {{ ucfirst($transaction->status) }}
                            </span>

                        </td>

                        {{-- Date --}}
                        <td class="px-4 py-4 text-center whitespace-nowrap">
                            <div class="text-sm text-gray-700">
                                {{ $transaction->created_at->format('d M Y') }}
                            </div>

                            <div class="text-xs text-gray-400">
                                {{ $transaction->created_at->format('h:i A') }}
                            </div>
                        </td>

                        {{-- Actions --}}
                        <td class="px-4 py-4 text-center whitespace-nowrap">

                            @if($transaction->status === 'pending')

                                <div class="flex items-center justify-center gap-2">

                                    {{-- Approve --}}
                                    <form method="POST"
                                          action="{{ route('admin.epin.approve', $transaction) }}"
                                          onsubmit="return confirm('Approve this E-PIN transaction? The customer will receive commission.');">
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="inline-flex items-center px-3 py-1.5
                                                   rounded-lg bg-green-600 text-white
                                                   text-xs font-semibold
                                                   hover:bg-green-700 transition"
                                        >
                                            Approve
                                        </button>
                                    </form>

                                    {{-- Reject --}}
                                    <form method="POST"
                                          action="{{ route('admin.epin.reject', $transaction) }}"
                                          onsubmit="return confirm('Reject this E-PIN transaction? The full amount will be refunded to the customer wallet.');">
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="inline-flex items-center px-3 py-1.5
                                                   rounded-lg bg-red-600 text-white
                                                   text-xs font-semibold
                                                   hover:bg-red-700 transition"
                                        >
                                            Reject
                                        </button>
                                    </form>

                                </div>

                            @else

                                <span class="text-xs text-gray-400">
                                    Processed
                                </span>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="10" class="px-6 py-12 text-center">

                            <div class="text-gray-400 mb-2">
                                <svg class="w-10 h-10 mx-auto"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">
                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="1.5"
                                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a2 2 0 011.414.586l4.414 4.414A2 2 0 0119 9v10a2 2 0 01-2 2z"/>
                                </svg>
                            </div>

                            <p class="text-sm font-medium text-gray-600">
                                No E-PIN transactions found.
                            </p>

                            <p class="text-xs text-gray-400 mt-1">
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

            {{-- Top --}}
            <div class="flex items-start justify-between gap-3">

                <div>
                    <p class="font-semibold text-gray-900">
                        {{ $transaction->exam_type }}
                    </p>

                    <p class="text-xs text-gray-500 mt-1">
                        {{ $transaction->product }}
                    </p>
                </div>

                @php
                    $statusClasses = match ($transaction->status) {
                        'successful' => 'bg-green-100 text-green-700',
                        'pending' => 'bg-yellow-100 text-yellow-700',
                        'failed' => 'bg-red-100 text-red-700',
                        'reversed' => 'bg-gray-100 text-gray-700',
                        default => 'bg-gray-100 text-gray-700',
                    };
                @endphp

                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusClasses }}">
                    {{ ucfirst($transaction->status) }}
                </span>

            </div>

            {{-- Customer --}}
            <div class="mt-4">
                <p class="text-xs text-gray-500">
                    Customer
                </p>

                <p class="text-sm font-medium text-gray-900">
                    {{ $transaction->user?->name ?? 'Unknown User' }}
                </p>

                <p class="text-xs text-gray-500">
                    {{ $transaction->user?->email ?? 'No email' }}
                </p>
            </div>

            {{-- Details --}}
            <div class="grid grid-cols-2 gap-4 mt-4">

                <div>
                    <p class="text-xs text-gray-500">
                        Reference
                    </p>

                    <p class="text-xs font-mono text-gray-700 break-all">
                        {{ $transaction->reference }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">
                        Quantity
                    </p>

                    <p class="text-sm font-semibold text-gray-900">
                        {{ number_format((int) $transaction->quantity) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">
                        Total Amount
                    </p>

                    <p class="text-sm font-semibold text-gray-900">
                        ₦{{ number_format((float) $transaction->amount, 2) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">
                        Commission
                    </p>

                    <p class="text-sm font-semibold text-green-600">
                        ₦{{ number_format((float) $transaction->commission, 2) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">
                        Date
                    </p>

                    <p class="text-sm text-gray-700">
                        {{ $transaction->created_at->format('d M Y') }}
                    </p>
                </div>

            </div>

            {{-- Actions --}}
            @if($transaction->status === 'pending')

                <div class="grid grid-cols-2 gap-2 mt-5">

                    <form method="POST"
                          action="{{ route('admin.epin.approve', $transaction) }}"
                          onsubmit="return confirm('Approve this E-PIN transaction? The customer will receive commission.');">
                        @csrf
                        @method('PATCH')

                        <button
                            type="submit"
                            class="w-full px-3 py-2 rounded-lg
                                   bg-green-600 text-white text-sm
                                   font-semibold hover:bg-green-700 transition"
                        >
                            Approve
                        </button>
                    </form>

                    <form method="POST"
                          action="{{ route('admin.epin.reject', $transaction) }}"
                          onsubmit="return confirm('Reject this E-PIN transaction? The full amount will be refunded to the customer wallet.');">
                        @csrf
                        @method('PATCH')

                        <button
                            type="submit"
                            class="w-full px-3 py-2 rounded-lg
                                   bg-red-600 text-white text-sm
                                   font-semibold hover:bg-red-700 transition"
                        >
                            Reject
                        </button>
                    </form>

                </div>

            @endif

        </div>

    @empty

        <div class="bg-white rounded-xl border border-gray-200 p-8 text-center">
            <p class="text-sm font-medium text-gray-600">
                No E-PIN transactions found.
            </p>

            <p class="text-xs text-gray-400 mt-1">
                Try changing your search or status filter.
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
