@extends('layouts.admin')

@section('title', 'Data Reconciliation | BHK DataSelling')
@section('page-title', 'Data Reconciliation')
@section('description', 'Review pending SME API data transactions safely.')

@section('content')
<div class="min-h-screen bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                Data Reconciliation
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Review provider responses without resubmitting purchases.
            </p>
        </div>

        <a href="{{ route('admin.dashboard') }}"
           class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Back to Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Pending</p>
            <p class="mt-2 text-3xl font-bold text-amber-600">
                {{ number_format($pendingCount) }}
            </p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Successful</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600">
                {{ number_format($successfulCount) }}
            </p>
        </div>

        <div class="rounded-2xl border border-red-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Failed</p>
            <p class="mt-2 text-3xl font-bold text-red-600">
                {{ number_format($failedCount) }}
            </p>
        </div>
    </div>

    <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4">
        <div class="font-semibold text-amber-900">
            Safe reconciliation mode
        </div>
        <p class="mt-1 text-sm text-amber-800">
            Checking status does not submit another purchase, change wallet
            balances, or issue refunds. Transactions remain pending until
            the provider's final response is verified.
        </p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="GET"
              action="{{ route('admin.data-reconciliation.index') }}"
              class="grid grid-cols-1 gap-3 border-b border-slate-100 p-5 sm:grid-cols-3">

            <div class="sm:col-span-2">
                <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Search transactions
                </label>
                <input id="search"
                       type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Reference, phone number or network"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Transaction status
                </label>
                <select id="status"
                        name="status"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none">
                    <option value="pending" @selected($status === 'pending')>Pending</option>
                    <option value="successful" @selected($status === 'successful')>Successful</option>
                    <option value="failed" @selected($status === 'failed')>Failed</option>
                    <option value="reversed" @selected($status === 'reversed')>Reversed</option>
                    <option value="all" @selected($status === 'all')>All statuses</option>
                </select>
            </div>

            <div class="flex gap-2 sm:col-span-3">
                <button type="submit"
                        class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">
                    Apply filters
                </button>

                <a href="{{ route('admin.data-reconciliation.index') }}"
                   class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Transaction</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Customer</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Network / Plan</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Amount</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-slate-500">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $transaction)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-mono text-xs font-semibold text-slate-900">
                                    {{ $transaction->reference }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="text-sm font-medium text-slate-900">
                                    {{ $transaction->user?->name ?? 'Unknown user' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $transaction->phone_number }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold text-slate-900">
                                    {{ $transaction->network }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $transaction->plan }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-right text-sm font-semibold text-slate-900">
                                ₦{{ number_format((float) $transaction->amount, 2) }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                @php
                                    $statusClasses = [
                                        'pending' => 'bg-amber-100 text-amber-800',
                                        'successful' => 'bg-emerald-100 text-emerald-800',
                                        'failed' => 'bg-red-100 text-red-800',
                                        'reversed' => 'bg-slate-200 text-slate-700',
                                    ];

                                    $badgeClass = $statusClasses[$transaction->status]
                                        ?? 'bg-slate-100 text-slate-700';
                                @endphp

                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $badgeClass }}">
                                    {{ ucfirst($transaction->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right">
                                @if($transaction->status === 'pending')
                                    <form method="POST"
                                          action="{{ route('admin.data-reconciliation.check-status', $transaction) }}"
                                          onsubmit="return confirm('Check provider status using the existing reference? No new purchase will be submitted.');">
                                        @csrf

                                        <button type="submit"
                                                class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                                            Check status
                                        </button>
                                    </form>

                                    <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-left text-xs text-amber-800">
    Manual approval and refunds are temporarily disabled for SMEAPI transactions.
    The transaction remains pending until independently verifiable provider delivery
    or non-delivery evidence is available.
</p>
@else
                                    <span class="text-xs text-slate-400">No action</span>
                                @endif

                                @if($transaction->provider_reference)
                                    <p class="mt-2 text-xs text-slate-500">
                                        Provider ref: {{ $transaction->provider_reference }}
                                    </p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="font-semibold text-slate-800">No transactions found</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    Try another status or search term.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
