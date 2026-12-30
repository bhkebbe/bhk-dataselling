@extends('layouts.admin')

@section('title', 'Supplier Purchase History')
@section('page-title', 'Supplier Purchase History')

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

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Stock purchase transactions</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Monitor supplier orders, delivery quantities and purchasing costs.
                </p>
            </div>
            <a href="{{ route('admin.epin-suppliers.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Supplier management
            </a>
        </div>

        <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-3 py-3">Reference</th>
                        <th class="px-3 py-3">Supplier</th>
                        <th class="px-3 py-3">BHK product</th>
                        <th class="px-3 py-3">Quantity</th>
                        <th class="px-3 py-3 text-right">Total cost</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Date</th>
                        <th class="px-3 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($purchases as $purchase)
                        @php
                            $statusColors = [
                                'successful' => 'bg-green-100 text-green-700',
                                'failed' => 'bg-red-100 text-red-700',
                                'reversed' => 'bg-gray-100 text-gray-700',
                                'unknown' => 'bg-orange-100 text-orange-700',
                                'processing' => 'bg-blue-100 text-blue-700',
                                'pending' => 'bg-yellow-100 text-yellow-700',
                                'partially_received' => 'bg-orange-100 text-orange-700',
                            ];
                        @endphp
                        <tr>
                            <td class="px-3 py-3 font-medium text-gray-900">
                                {{ $purchase->reference }}
                            </td>
                            <td class="px-3 py-3 text-gray-700">
                                {{ $purchase->provider->name ?? 'Unavailable' }}
                            </td>
                            <td class="px-3 py-3 text-gray-700">
                                {{ $purchase->product->name ?? 'Unavailable' }}
                            </td>
                            <td class="px-3 py-3 text-gray-700">
                                {{ $purchase->quantity_received }} / {{ $purchase->quantity_requested }}
                            </td>
                            <td class="px-3 py-3 text-right font-semibold text-gray-900">
                                {{ $purchase->currency }}
                                {{ number_format((float) $purchase->total_cost, 2) }}
                            </td>
                            <td class="px-3 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                    {{ $statusColors[$purchase->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ ucwords(str_replace('_', ' ', $purchase->status)) }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-gray-600">
                                {{ $purchase->created_at?->format('d M Y, h:i A') ?? '—' }}
                            </td>
                            <td class="px-3 py-3">
                                <a href="{{ route('admin.epin-suppliers.purchases.show', $purchase) }}"
                                   class="font-semibold text-indigo-600 hover:text-indigo-800">
                                    View details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-10 text-center text-gray-500">
                                No supplier purchases have been recorded.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $purchases->links() }}
        </div>
    </div>
</div>
@endsection
