@extends('layouts.admin')

@section('title', 'E-PIN Inventory Batches')
@section('page-title', 'E-PIN Inventory Batches')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-900">Stock Import History</h2>
            <p class="mt-1 text-sm text-gray-500">Review received stock batches and import results.</p>
        </div>
        <a href="{{ route('admin.epin-inventory.create') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
            <i data-lucide="upload" class="h-4 w-4"></i> Import PINs
        </a>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Batch Reference</th>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Received</th>
                        <th class="px-4 py-3">Imported</th>
                        <th class="px-4 py-3">Rejected</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($batches as $batch)
                        @php
                            $statusClass = match ($batch->status) {
                                'completed' => 'bg-emerald-50 text-emerald-700',
                                'partial' => 'bg-amber-50 text-amber-700',
                                'failed' => 'bg-rose-50 text-rose-700',
                                default => 'bg-gray-100 text-gray-700',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 font-medium">
                                <a class="text-indigo-600 hover:text-indigo-800"
                                   href="{{ route('admin.epin-inventory.show', $batch) }}">{{ $batch->batch_reference }}</a>
                            </td>
                            <td class="px-4 py-3 text-gray-700">{{ $batch->product?->name ?? 'Deleted product' }}</td>
                            <td class="px-4 py-3">{{ number_format($batch->quantity_received) }}</td>
                            <td class="px-4 py-3 text-emerald-700">{{ number_format($batch->quantity_imported) }}</td>
                            <td class="px-4 py-3 text-rose-700">{{ number_format($batch->quantity_rejected) }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClass }}">{{ ucfirst($batch->status) }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $batch->created_at?->format('d M Y, h:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-gray-500">No inventory batches have been imported yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-100 p-4">{{ $batches->links() }}</div>
    </div>
</div>
@endsection
