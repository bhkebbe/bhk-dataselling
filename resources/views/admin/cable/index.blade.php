
@extends('layouts.admin')

@section('title', 'Cable TV Transactions| BHK DataSelling')
@section('page-title', 'Cable TV Transactions')
@section('content')
<div class="min-h-screen bg-slate-50 py-8">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- ============================================================
            HEADER
        ============================================================ --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">

            <div>
                <h1 class="text-2xl font-bold text-slate-900">
                    Cable TV Transactions
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Review, approve, or reject customer Cable TV purchases.
                </p>
            </div>

            <a
                href="{{ route('admin.dashboard') }}"
                class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
            >
                ← Back to Admin Dashboard
            </a>

        </div>


        {{-- ============================================================
            FLASH MESSAGES
        ============================================================ --}}
        @if(session('success'))

            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>

        @endif


        @if(session('error'))

            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>

        @endif


        {{-- ============================================================
            FILTERS
        ============================================================ --}}
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 mb-6">

            <form
                method="GET"
                action="{{ route('admin.cable.index') }}"
                class="grid grid-cols-1 md:grid-cols-4 gap-4"
            >

                {{-- Search --}}
                <div class="md:col-span-2">

                    <label
                        for="search"
                        class="block text-sm font-medium text-slate-700 mb-1.5"
                    >
                        Search
                    </label>

                    <input
                        type="text"
                        name="search"
                        id="search"
                        value="{{ $search ?? '' }}"
                        placeholder="Reference, smartcard, provider, name or email"
                        class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    >

                </div>


                {{-- Status --}}
                <div>

                    <label
                        for="status"
                        class="block text-sm font-medium text-slate-700 mb-1.5"
                    >
                        Status
                    </label>

                    <select
                        name="status"
                        id="status"
                        class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    >

                        <option
                            value="all"
                            {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}
                        >
                            All Statuses
                        </option>

                        <option
                            value="pending"
                            {{ ($status ?? '') === 'pending' ? 'selected' : '' }}
                        >
                            Pending
                        </option>

                        <option
                            value="successful"
                            {{ ($status ?? '') === 'successful' ? 'selected' : '' }}
                        >
                            Successful
                        </option>

                        <option
                            value="failed"
                            {{ ($status ?? '') === 'failed' ? 'selected' : '' }}
                        >
                            Failed
                        </option>

                        <option
                            value="reversed"
                            {{ ($status ?? '') === 'reversed' ? 'selected' : '' }}
                        >
                            Reversed
                        </option>

                    </select>

                </div>


                {{-- Buttons --}}
                <div class="flex items-end gap-2">

                    <button
                        type="submit"
                        class="flex-1 inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition"
                    >
                        Filter
                    </button>

                    <a
                        href="{{ route('admin.cable.index') }}"
                        class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold hover:bg-slate-200 transition"
                    >
                        Reset
                    </a>

                </div>

            </form>

        </div>


        {{-- ============================================================
            DESKTOP TABLE
        ============================================================ --}}
        <div class="hidden lg:block bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">

            <div class="overflow-x-auto">

                <table class="w-full text-sm">

                    <thead class="bg-slate-50 border-b border-slate-200">

                        <tr>

                            <th class="px-5 py-4 text-left font-semibold text-slate-600">
                                Customer
                            </th>

                            <th class="px-5 py-4 text-left font-semibold text-slate-600">
                                Reference
                            </th>

                            <th class="px-5 py-4 text-left font-semibold text-slate-600">
                                Provider
                            </th>

                            <th class="px-5 py-4 text-left font-semibold text-slate-600">
                                Smartcard
                            </th>

                            <th class="px-5 py-4 text-left font-semibold text-slate-600">
                                Package
                            </th>

                            <th class="px-5 py-4 text-left font-semibold text-slate-600">
                                Amount
                            </th>

                            <th class="px-5 py-4 text-left font-semibold text-slate-600">
                                Status
                            </th>

                            <th class="px-5 py-4 text-right font-semibold text-slate-600">
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody class="divide-y divide-slate-100">

                        @forelse($transactions as $transaction)

                            <tr class="hover:bg-slate-50 transition">

                                {{-- Customer --}}
                                <td class="px-5 py-4">

                                    <div class="font-semibold text-slate-900">
                                        {{ $transaction->user?->name ?? 'Unknown User' }}
                                    </div>

                                    <div class="text-xs text-slate-500 mt-0.5">
                                        {{ $transaction->user?->email ?? '—' }}
                                    </div>

                                </td>


                                {{-- Reference --}}
                                <td class="px-5 py-4">

                                    <div class="font-mono text-xs font-semibold text-slate-800">
                                        {{ $transaction->reference }}
                                    </div>

                                    <div class="text-xs text-slate-400 mt-1">
                                        {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                    </div>

                                </td>


                                {{-- Provider --}}
                                <td class="px-5 py-4">

                                    <span class="font-medium text-slate-800">
                                        {{ $transaction->provider }}
                                    </span>

                                </td>


                                {{-- Smartcard --}}
                                <td class="px-5 py-4">

                                    <span class="font-mono text-sm text-slate-700">
                                        {{ $transaction->smartcard_number }}
                                    </span>

                                </td>


                                {{-- Package --}}
                                <td class="px-5 py-4">

                                    <span class="text-slate-700">
                                        {{ $transaction->package }}
                                    </span>

                                </td>


                                {{-- Amount --}}
                                <td class="px-5 py-4">

                                    <span class="font-semibold text-slate-900">
                                        ₦{{ number_format((float) $transaction->amount, 2) }}
                                    </span>

                                </td>


                                {{-- Status --}}
                                <td class="px-5 py-4">

                                    @if($transaction->status === 'pending')

                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                                            Pending
                                        </span>

                                    @elseif($transaction->status === 'successful')

                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                            Successful
                                        </span>

                                    @elseif($transaction->status === 'failed')

                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                            Failed
                                        </span>

                                    @elseif($transaction->status === 'reversed')

                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-slate-700">
                                            Reversed
                                        </span>

                                    @else

                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                            {{ ucfirst($transaction->status) }}
                                        </span>

                                    @endif

                                </td>


                                {{-- Actions --}}
                                <td class="px-5 py-4">

                                    @if($transaction->status === 'pending')

                                        <div class="flex justify-end items-center gap-2">

                                            {{-- Approve --}}
                                            <form
                                                method="POST"
                                                action="{{ route('admin.cable.approve', $transaction) }}"
                                                onsubmit="return confirm('Are you sure you want to approve this Cable TV transaction?')"
                                            >

                                                @csrf
                                                @method('PATCH')

                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition"
                                                >
                                                    Approve
                                                </button>

                                            </form>


                                            {{-- Reject --}}
                                            <form
                                                method="POST"
                                                action="{{ route('admin.cable.reject', $transaction) }}"
                                                onsubmit="return confirm('Are you sure you want to reject this Cable TV transaction? The customer wallet should be refunded.')"
                                            >

                                                @csrf
                                                @method('PATCH')

                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center px-3 py-2 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700 transition"
                                                >
                                                    Reject
                                                </button>

                                            </form>

                                        </div>

                                    @else

                                        <div class="text-right text-xs text-slate-400">
                                            No action
                                        </div>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="8"
                                    class="px-5 py-12 text-center"
                                >

                                    <div class="text-slate-400 text-sm">
                                        No Cable TV transactions found.
                                    </div>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>


        {{-- ============================================================
            MOBILE / TABLET CARDS
        ============================================================ --}}
        <div class="lg:hidden space-y-4">

            @forelse($transactions as $transaction)

                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5">

                    {{-- Card Header --}}
                    <div class="flex items-start justify-between gap-4">

                        <div>

                            <div class="font-semibold text-slate-900">
                                {{ $transaction->user?->name ?? 'Unknown User' }}
                            </div>

                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ $transaction->user?->email ?? '—' }}
                            </div>

                        </div>


                        {{-- Status --}}
                        <div>

                            @if($transaction->status === 'pending')

                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                                    Pending
                                </span>

                            @elseif($transaction->status === 'successful')

                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                    Successful
                                </span>

                            @elseif($transaction->status === 'failed')

                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                    Failed
                                </span>

                            @elseif($transaction->status === 'reversed')

                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-slate-700">
                                    Reversed
                                </span>

                            @else

                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                    {{ ucfirst($transaction->status) }}
                                </span>

                            @endif

                        </div>

                    </div>


                    {{-- Details --}}
                    <div class="mt-5 space-y-3 text-sm">

                        <div class="flex justify-between gap-4">

                            <span class="text-slate-500">
                                Reference
                            </span>

                            <span class="font-mono text-xs font-semibold text-slate-800 text-right">
                                {{ $transaction->reference }}
                            </span>

                        </div>


                        <div class="flex justify-between gap-4">

                            <span class="text-slate-500">
                                Provider
                            </span>

                            <span class="font-medium text-slate-800">
                                {{ $transaction->provider }}
                            </span>

                        </div>


                        <div class="flex justify-between gap-4">

                            <span class="text-slate-500">
                                Smartcard
                            </span>

                            <span class="font-mono text-xs text-slate-800">
                                {{ $transaction->smartcard_number }}
                            </span>

                        </div>


                        <div class="flex justify-between gap-4">

                            <span class="text-slate-500">
                                Package
                            </span>

                            <span class="text-right text-slate-800">
                                {{ $transaction->package }}
                            </span>

                        </div>


                        <div class="flex justify-between gap-4">

                            <span class="text-slate-500">
                                Amount
                            </span>

                            <span class="font-bold text-slate-900">
                                ₦{{ number_format((float) $transaction->amount, 2) }}
                            </span>

                        </div>


                        <div class="flex justify-between gap-4">

                            <span class="text-slate-500">
                                Date
                            </span>

                            <span class="text-xs text-slate-600 text-right">
                                {{ $transaction->created_at?->format('d M Y, h:i A') }}
                            </span>

                        </div>

                    </div>


                    {{-- Actions --}}
                    @if($transaction->status === 'pending')

                        <div class="mt-5 pt-4 border-t border-slate-100 grid grid-cols-2 gap-3">

                            {{-- Approve --}}
                            <form
                                method="POST"
                                action="{{ route('admin.cable.approve', $transaction) }}"
                                onsubmit="return confirm('Are you sure you want to approve this Cable TV transaction?')"
                            >

                                @csrf
                                @method('PATCH')

                                <button
                                    type="submit"
                                    class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition"
                                >
                                    Approve
                                </button>

                            </form>


                            {{-- Reject --}}
                            <form
                                method="POST"
                                action="{{ route('admin.cable.reject', $transaction) }}"
                                onsubmit="return confirm('Are you sure you want to reject this Cable TV transaction? The customer wallet should be refunded.')"
                            >

                                @csrf
                                @method('PATCH')

                                <button
                                    type="submit"
                                    class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-red-600 text-white text-sm font-semibold hover:bg-red-700 transition"
                                >
                                    Reject
                                </button>

                            </form>

                        </div>

                    @endif

                </div>

            @empty

                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-10 text-center">

                    <p class="text-sm text-slate-400">
                        No Cable TV transactions found.
                    </p>

                </div>

            @endforelse

        </div>


        {{-- ============================================================
            PAGINATION
        ============================================================ --}}
        @if($transactions->hasPages())

            <div class="mt-6">

                {{ $transactions->links() }}

            </div>

        @endif

    </div>

</div>

@endsection
