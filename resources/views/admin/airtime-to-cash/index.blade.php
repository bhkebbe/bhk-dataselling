@extends('layouts.admin')

@section('title', 'Airtime to Cash| BHK DataSelling')
@section('page-title', 'Convert Airtime to Cash')
@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Header --}}
        <div class="mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">
                        Airtime-to-Cash Requests
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Review, approve, or reject customer Airtime-to-Cash requests.
                    </p>
                </div>

                <a
                    href="{{ route('admin.dashboard') }}"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition"
                >
                    ← Back to Admin Dashboard
                </a>
            </div>
        </div>

        {{-- Validation Errors --}}
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-4 text-sm text-red-700" role="alert">
                <p class="font-bold mb-2">Please correct the following errors:</p>
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Flash Messages --}}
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

        {{-- Filters --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 mb-6">
            <form
                method="GET"
                action="{{ route('admin.airtime-to-cash.index') }}"
                class="grid grid-cols-1 md:grid-cols-4 gap-4"
            >

                {{-- Search --}}
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Search
                    </label>

                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Reference, phone, network, name or email"
                        class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>

                {{-- Status --}}
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Status
                    </label>

                    <select
                        name="status"
                        class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>
                            All Statuses
                        </option>

                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>
                            Pending
                        </option>

                        <option value="successful" {{ $status === 'successful' ? 'selected' : '' }}>
                            Successful
                        </option>

                        <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>
                            Failed / Rejected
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
                        href="{{ route('admin.airtime-to-cash.index') }}"
                        class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition"
                    >
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Requests Table --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                                Customer
                            </th>

                            <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                                Reference
                            </th>

                            <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                                Airtime
                            </th>

                            <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                                Fee
                            </th>

                            <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                                Cash Amount
                            </th>

                            <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                                Status
                            </th>

                            <th class="px-5 py-4 text-right text-xs font-bold uppercase tracking-wider text-slate-500">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">

                        @forelse($transactions as $transaction)

                            <tr class="hover:bg-slate-50 transition">

                                {{-- Customer --}}
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">
                                        {{ $transaction->user?->name ?? 'Unknown User' }}
                                    </div>

                                    <div class="text-xs text-slate-500 mt-1">
                                        {{ $transaction->user?->email ?? 'No email' }}
                                    </div>

                                    <div class="text-xs text-slate-500 mt-1">
                                        {{ $transaction->network }}
                                        •
                                        {{ $transaction->phone_number }}
                                    </div>
                                </td>

                                {{-- Reference --}}
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-mono text-xs font-semibold text-slate-700">
                                        {{ $transaction->reference }}
                                    </div>

                                    <div class="text-xs text-slate-400 mt-1">
                                        {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                    </div>

                                    <div class="text-xs text-slate-500 mt-2">
                                        Provider reference:
                                        <span class="font-mono break-all">{{ $transaction->provider_reference ?: 'Not supplied' }}</span>
                                    </div>

                                    @if($transaction->resolution_note)
                                        <div class="text-xs text-amber-700 mt-2 whitespace-normal max-w-xs">
                                            {{ $transaction->resolution_note }}
                                        </div>
                                    @endif
                                    @foreach(($transaction->status_history ?? []) as $historyIndex => $history)
                                        @if(is_array($history) && !empty($history['evidence_path']))
                                            <a href="{{ route('admin.airtime-to-cash.evidence', ['transaction' => $transaction->id, 'historyIndex' => $historyIndex]) }}"
                                               class="inline-flex mt-2 text-xs font-semibold text-blue-700 underline">
                                                View administrator evidence
                                            </a>
                                        @endif
                                    @endforeach

                                </td>

                                {{-- Airtime --}}
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="font-semibold text-slate-900">
                                        ₦{{ number_format((float) $transaction->airtime_amount, 2) }}
                                    </span>
                                </td>

                                {{-- Fee --}}
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="text-slate-700">
                                        ₦{{ number_format((float) $transaction->fee, 2) }}
                                    </span>

                                    <div class="text-xs text-slate-400 mt-1">
                                        5% fee
                                    </div>
                                </td>

                                {{-- Cash --}}
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="font-bold text-emerald-600">
                                        ₦{{ number_format((float) $transaction->cash_amount, 2) }}
                                    </span>
                                </td>

                                {{-- Status --}}
                                <td class="px-5 py-4 whitespace-nowrap">

                                    @if($transaction->status === 'pending')

                                        <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">
                                            Pending
                                        </span>

                                    @elseif($transaction->status === 'successful')

                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">
                                            Successful
                                        </span>

                                    @else

                                        <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                                            Rejected
                                        </span>

                                    @endif

                                </td>

                                {{-- Action --}}
                                <td class="px-5 py-4 whitespace-nowrap text-right">

                                    @if($transaction->status === 'pending')

                                        <div class="flex justify-end items-center gap-2">

                                            {{-- Approve --}}
                                            <form enctype="multipart/form-data"
                                                method="POST"
                                                action="{{ route('admin.airtime-to-cash.approve', $transaction) }}"
                                                onsubmit="return confirm('Only approve after independently verifying that the provider received the airtime. This will credit ₦{{ number_format((float) $transaction->cash_amount, 2) }} to the customer wallet. Continue?');"
                                            >
                                                @csrf
                                                @method('PATCH')


                                                <div class="mt-3 mb-3 space-y-2 text-left">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-600 mb-1">
                                                            Provider receipt / verification reference
                                                        </label>
                                                        <input
                                                            type="text"
                                                            name="verification_reference"
                                                            value="{{ old('verification_reference') }}"
                                                            maxlength="120"
                                                            required
                                                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                                                            placeholder="Enter provider receipt or reference"
                                                        >
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-600 mb-1">
                                                            Verification notes
                                                        </label>
                                                        <textarea
                                                            name="verification_notes"
                                                            rows="2"
                                                            maxlength="2000"
                                                            required
                                                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                                                            placeholder="Explain how you verified the airtime was received"
                                                        >{{ old('verification_notes') }}</textarea>
                                                    </div>
                                                </div>
                                                <div class="mt-2">
    <label class="block text-xs font-semibold text-slate-600 mb-1">
        Provider receipt or proof of receipt
    </label>
    <input type="file" name="verification_evidence"
        accept=".jpg,.jpeg,.png,.pdf" required
        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
    <p class="mt-1 text-xs text-slate-500">
        Required: JPG, JPEG, PNG or PDF. Maximum 5 MB.
    </p>
</div>
<button
                                                    type="submit"
                                                    class="inline-flex items-center px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition"
                                                >
                                                    Approve
                                                </button>
                                            </form>

                                            {{-- Reject --}}
                                            <form enctype="multipart/form-data"
                                                method="POST"
                                                action="{{ route('admin.airtime-to-cash.reject', $transaction) }}"
                                                onsubmit="return confirm('Reject this Airtime-to-Cash request?');">
                                                @csrf
                                                @method('PATCH')


                                                <div class="mt-3 mb-3 text-left">
                                                    <label class="block text-xs font-semibold text-slate-600 mb-1">
                                                        Reason for rejection
                                                    </label>
                                                    <textarea
                                                        name="rejection_reason"
                                                        rows="2"
                                                        minlength="5"
                                                        maxlength="2000"
                                                        required
                                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                                                        placeholder="Explain why this request is being rejected"
                                                    >{{ old('rejection_reason') }}</textarea>
                                                </div>
                                                <div class="mt-2">
    <label class="block text-xs font-semibold text-slate-600 mb-1">
        Provider failure evidence or investigation record
    </label>
    <input type="file" name="verification_evidence"
        accept=".jpg,.jpeg,.png,.pdf" required
        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
    <p class="mt-1 text-xs text-slate-500">
        Required: JPG, JPEG, PNG or PDF. Maximum 5 MB.
    </p>
</div>
<button
                                                    type="submit"
                                                    class="inline-flex items-center px-3 py-2 rounded-lg bg-red-600 text-white text-xs font-bold hover:bg-red-700 transition"
                                                >
                                                    Reject
                                                </button>
                                            </form>

                                        </div>

                                    @else

                                        <span class="text-xs text-slate-400">
                                            No action
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <div class="text-slate-400 text-4xl mb-3">
                                        💳
                                    </div>

                                    <h3 class="text-lg font-bold text-slate-700">
                                        No Airtime-to-Cash requests found
                                    </h3>

                                    <p class="text-sm text-slate-500 mt-1">
                                        There are no requests matching your current filters.
                                    </p>
                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>
            </div>

            {{-- Mobile / Tablet Cards --}}
            <div class="lg:hidden divide-y divide-slate-200">

                @forelse($transactions as $transaction)

                    <div class="p-5">

                        <div class="flex items-start justify-between gap-4">

                            <div>
                                <div class="font-bold text-slate-900">
                                    {{ $transaction->user?->name ?? 'Unknown User' }}
                                </div>

                                <div class="text-xs text-slate-500 mt-1">
                                    {{ $transaction->network }}
                                    •
                                    {{ $transaction->phone_number }}
                                </div>
                            </div>

                            @if($transaction->status === 'pending')

                                <span class="shrink-0 inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">
                                    Pending
                                </span>

                            @elseif($transaction->status === 'successful')

                                <span class="shrink-0 inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">
                                    Successful
                                </span>

                            @else

                                <span class="shrink-0 inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">
                                    Rejected
                                </span>

                            @endif

                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-4">

                            <div>
                                <div class="text-xs text-slate-400">
                                    Reference
                                </div>

                                <div class="font-mono text-xs font-semibold text-slate-700 mt-1 break-all">
                                    {{ $transaction->reference }}
                                </div>

                                <div class="text-xs text-slate-500 mt-2">
                                    Provider reference:
                                    <span class="font-mono break-all">{{ $transaction->provider_reference ?: 'Not supplied' }}</span>
                                </div>

                                @if($transaction->resolution_note)
                                    <div class="text-xs text-amber-700 mt-2">
                                        {{ $transaction->resolution_note }}
                                    </div>
                                @endif
                                    @foreach(($transaction->status_history ?? []) as $historyIndex => $history)
                                        @if(is_array($history) && !empty($history['evidence_path']))
                                            <a href="{{ route('admin.airtime-to-cash.evidence', ['transaction' => $transaction->id, 'historyIndex' => $historyIndex]) }}"
                                               class="inline-flex mt-2 text-xs font-semibold text-blue-700 underline">
                                                View administrator evidence
                                            </a>
                                        @endif
                                    @endforeach

                            </div>

                            <div>
                                <div class="text-xs text-slate-400">
                                    Date
                                </div>

                                <div class="text-xs font-semibold text-slate-700 mt-1">
                                    {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                </div>
                            </div>

                            <div>
                                <div class="text-xs text-slate-400">
                                    Airtime Amount
                                </div>

                                <div class="font-bold text-slate-900 mt-1">
                                    ₦{{ number_format((float) $transaction->airtime_amount, 2) }}
                                </div>
                            </div>

                            <div>
                                <div class="text-xs text-slate-400">
                                    Fee
                                </div>

                                <div class="font-semibold text-slate-700 mt-1">
                                    ₦{{ number_format((float) $transaction->fee, 2) }}
                                </div>
                            </div>

                            <div class="col-span-2">
                                <div class="text-xs text-slate-400">
                                    Customer Receives
                                </div>

                                <div class="text-xl font-bold text-emerald-600 mt-1">
                                    ₦{{ number_format((float) $transaction->cash_amount, 2) }}
                                </div>
                            </div>

                        </div>

                        @if($transaction->status === 'pending')

                            <div class="mt-5 grid grid-cols-2 gap-3">

                                {{-- Approve --}}
                                <form enctype="multipart/form-data"
                                    method="POST"
                                    action="{{ route('admin.airtime-to-cash.approve', $transaction) }}"
                                    onsubmit="return confirm('Only approve after independently verifying that the provider received the airtime. This will credit ₦{{ number_format((float) $transaction->cash_amount, 2) }} to the customer wallet. Continue?');"
                                >
                                    @csrf
                                    @method('PATCH')


                                    <div class="mt-3 mb-3 space-y-2 text-left">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">
                                                Provider receipt / verification reference
                                            </label>
                                            <input
                                                type="text"
                                                name="verification_reference"
                                                value="{{ old('verification_reference') }}"
                                                maxlength="120"
                                                required
                                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                                                placeholder="Enter provider receipt or reference"
                                            >
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">
                                                Verification notes
                                            </label>
                                            <textarea
                                                name="verification_notes"
                                                rows="2"
                                                maxlength="2000"
                                                required
                                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                                                placeholder="Explain how you verified the airtime was received"
                                            >{{ old('verification_notes') }}</textarea>
                                        </div>
                                    </div>
                                    <div class="mt-2">
    <label class="block text-xs font-semibold text-slate-600 mb-1">
        Provider receipt or proof of receipt
    </label>
    <input type="file" name="verification_evidence"
        accept=".jpg,.jpeg,.png,.pdf" required
        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
    <p class="mt-1 text-xs text-slate-500">
        Required: JPG, JPEG, PNG or PDF. Maximum 5 MB.
    </p>
</div>
<button
                                        type="submit"
                                        class="w-full px-4 py-3 rounded-xl bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700 transition"
                                    >
                                        ✓ Approve
                                    </button>
                                </form>

                                {{-- Reject --}}
                                <form enctype="multipart/form-data"
                                    method="POST"
                                    action="{{ route('admin.airtime-to-cash.reject', $transaction) }}"
                                    onsubmit="return confirm('Reject this Airtime-to-Cash request?');">
                                    @csrf
                                    @method('PATCH')


                                    <div class="mt-3 mb-3 text-left">
                                        <label class="block text-xs font-semibold text-slate-600 mb-1">
                                            Reason for rejection
                                        </label>
                                        <textarea
                                            name="rejection_reason"
                                            rows="2"
                                            minlength="5"
                                            maxlength="2000"
                                            required
                                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                                            placeholder="Explain why this request is being rejected"
                                        >{{ old('rejection_reason') }}</textarea>
                                    </div>
                                    <div class="mt-2">
    <label class="block text-xs font-semibold text-slate-600 mb-1">
        Provider failure evidence or investigation record
    </label>
    <input type="file" name="verification_evidence"
        accept=".jpg,.jpeg,.png,.pdf" required
        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
    <p class="mt-1 text-xs text-slate-500">
        Required: JPG, JPEG, PNG or PDF. Maximum 5 MB.
    </p>
</div>
<button
                                        type="submit"
                                        class="w-full px-4 py-3 rounded-xl bg-red-600 text-white text-sm font-bold hover:bg-red-700 transition"
                                    >
                                        ✕ Reject
                                    </button>
                                </form>

                            </div>

                        @endif

                    </div>

                @empty

                    <div class="px-6 py-16 text-center">
                        <div class="text-slate-400 text-4xl mb-3">
                            💳
                        </div>

                        <h3 class="text-lg font-bold text-slate-700">
                            No Airtime-to-Cash requests found
                        </h3>

                        <p class="text-sm text-slate-500 mt-1">
                            There are no requests matching your current filters.
                        </p>
                    </div>

                @endforelse

            </div>

            {{-- Pagination --}}
            @if($transactions->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $transactions->links() }}
                </div>
            @endif

        </div>

    </div>
</div>
@endsection
