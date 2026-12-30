@extends('layouts.admin')

@section('title', 'Supplier Purchase Details')
@section('page-title', 'Supplier Purchase Details')

@section('content')
<div class="space-y-6">

    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    @php
        $unresolvedStatuses = ['pending', 'processing', 'unknown', 'partially_received'];

        $statusColors = [
            'successful' => 'bg-green-100 text-green-700',
            'failed' => 'bg-red-100 text-red-700',
            'reversed' => 'bg-gray-100 text-gray-700',
            'unknown' => 'bg-orange-100 text-orange-700',
            'processing' => 'bg-blue-100 text-blue-700',
            'pending' => 'bg-yellow-100 text-yellow-700',
            'partially_received' => 'bg-orange-100 text-orange-700',
        ];

        $safeMetadata = is_array($purchase->provider_response)
            ? $purchase->provider_response
            : [];
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.epin-suppliers.purchases.index') }}"
           class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
            &larr; Back to purchase history
        </a>

        <span class="rounded-full px-3 py-1 text-xs font-semibold
            {{ $statusColors[$purchase->status] ?? 'bg-gray-100 text-gray-700' }}">
            {{ ucwords(str_replace('_', ' ', $purchase->status)) }}
        </span>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900">Transaction overview</h2>

        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <p class="text-xs text-gray-500">Purchase reference</p>
                <p class="mt-1 break-all font-semibold text-gray-900">{{ $purchase->reference }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Supplier</p>
                <p class="mt-1 font-medium text-gray-900">{{ $purchase->provider->name ?? 'Unavailable' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">BHK product</p>
                <p class="mt-1 font-medium text-gray-900">{{ $purchase->product->name ?? 'Unavailable' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Supplier request ID</p>
                <p class="mt-1 break-all font-mono text-sm text-gray-800">{{ $purchase->request_id }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Provider reference</p>
                <p class="mt-1 break-all font-mono text-sm text-gray-800">{{ $purchase->provider_reference ?: 'Not available' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Requested by</p>
                <p class="mt-1 font-medium text-gray-900">{{ $purchase->requester->name ?? 'Unavailable' }}</p>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900">Quantity and cost</h2>

        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-xs text-gray-500">Quantity requested</p>
                <p class="mt-1 text-xl font-semibold text-gray-900">{{ $purchase->quantity_requested }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Quantity received</p>
                <p class="mt-1 text-xl font-semibold text-gray-900">{{ $purchase->quantity_received }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Supplier unit cost</p>
                <p class="mt-1 text-xl font-semibold text-gray-900">
                    {{ $purchase->currency }} {{ number_format((float) $purchase->unit_cost, 2) }}
                </p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Total supplier cost</p>
                <p class="mt-1 text-xl font-semibold text-gray-900">
                    {{ $purchase->currency }} {{ number_format((float) $purchase->total_cost, 2) }}
                </p>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900">Transaction timeline</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <p class="text-xs text-gray-500">Created</p>
                <p class="mt-1 text-sm text-gray-800">{{ $purchase->created_at?->format('d M Y, h:i:s A') ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Confirmed</p>
                <p class="mt-1 text-sm text-gray-800">{{ $purchase->confirmed_at?->format('d M Y, h:i:s A') ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Completed</p>
                <p class="mt-1 text-sm text-gray-800">{{ $purchase->completed_at?->format('d M Y, h:i:s A') ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Reconciliation attempts</p>
                <p class="mt-1 text-sm text-gray-800">{{ $purchase->reconciliation_attempts }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Last reconciled</p>
                <p class="mt-1 text-sm text-gray-800">{{ $purchase->last_reconciled_at?->format('d M Y, h:i:s A') ?? '—' }}</p>
            </div>
        </div>
    </div>

    @if($purchase->failure_reason)
        <div class="rounded-xl border border-orange-200 bg-orange-50 p-4">
            <h3 class="font-semibold text-orange-900">Transaction note</h3>
            <p class="mt-1 text-sm text-orange-800">{{ $purchase->failure_reason }}</p>
        </div>
    @endif

    @if(!empty($safeMetadata['provider_status']) || !empty($safeMetadata['http_status']))
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-gray-900">Safe provider metadata</h2>
            <p class="mt-1 text-xs text-gray-500">
                Only approved status metadata is displayed. Raw provider responses and PIN data are never shown here.
            </p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @if(isset($safeMetadata['provider_status']))
                    <div>
                        <p class="text-xs text-gray-500">Provider status</p>
                        <p class="mt-1 text-sm font-medium text-gray-800">
                            {{ $safeMetadata['provider_status'] }}
                        </p>
                    </div>
                @endif

                @if(isset($safeMetadata['http_status']))
                    <div>
                        <p class="text-xs text-gray-500">HTTP status</p>
                        <p class="mt-1 text-sm font-medium text-gray-800">
                            {{ $safeMetadata['http_status'] }}
                        </p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if($purchase->inventoryBatch)
        <div class="rounded-xl border border-green-200 bg-green-50 p-4">
            <h3 class="font-semibold text-green-900">Inventory batch created</h3>
            <p class="mt-1 text-sm text-green-800">
                Verified supplier stock was imported into inventory.
            </p>
            <a href="{{ route('admin.epin-inventory.show', $purchase->inventoryBatch) }}"
               class="mt-3 inline-block text-sm font-semibold text-green-800 underline">
                View inventory batch
            </a>
        </div>
    @endif

    @if(in_array($purchase->status, $unresolvedStatuses, true))
        <div class="rounded-xl border border-orange-200 bg-orange-50 p-5">
            <h2 class="font-semibold text-orange-900">Transaction requires reconciliation</h2>
            <p class="mt-2 text-sm text-orange-800">
                Check the existing supplier request before taking further action.
                Do not create another purchase for this stock request.
            </p>

            <form method="POST"
                  action="{{ route('admin.epin-suppliers.purchases.reconcile', $purchase) }}"
                  class="mt-4">
                @csrf
                <button type="submit"
                        class="rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">
                    Reconcile existing transaction
                </button>
            </form>
        </div>
    @endif

</div>
@endsection
