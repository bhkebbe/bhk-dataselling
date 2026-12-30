@extends('layouts.admin')

@section('title', 'E-PIN Import Batch')
@section('page-title', 'E-PIN Import Batch')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-900">{{ $batch->batch_reference }}</h2>
            <p class="mt-1 text-sm text-gray-500">{{ $batch->product?->name ?? 'E-PIN Product' }} · {{ $batch->created_at?->format('d M Y, h:i A') }}</p>
        </div>
        <a href="{{ route('admin.epin-inventory.index') }}"
           class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Back to batches</a>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        @foreach ([
            ['Received', $batch->quantity_received, 'package'],
            ['Imported', $batch->quantity_imported, 'check-circle'],
            ['Rejected', $batch->quantity_rejected, 'alert-circle'],
        ] as [$label, $value, $icon])
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between text-sm text-gray-500">
                    {{ $label }} <i data-lucide="{{ $icon }}" class="h-5 w-5"></i>
                </div>
                <p class="mt-3 text-3xl font-bold text-gray-900">{{ number_format($value) }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <h3 class="font-semibold text-gray-900">Batch Information</h3>
        <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div><dt class="text-gray-500">Source file</dt><dd class="mt-1 font-medium text-gray-800">{{ $batch->original_filename ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Format</dt><dd class="mt-1 font-medium uppercase text-gray-800">{{ $batch->source_format ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Imported by</dt><dd class="mt-1 font-medium text-gray-800">{{ $batch->creator?->name ?? 'Unknown' }}</dd></div>
            <div><dt class="text-gray-500">Status</dt><dd class="mt-1 font-medium text-gray-800">{{ ucfirst($batch->status) }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-gray-500">Notes</dt><dd class="mt-1 text-gray-800">{{ $batch->notes ?: 'No notes provided.' }}</dd></div>
        </dl>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 p-5">
            <h3 class="font-semibold text-gray-900">Rejected Rows</h3>
            <p class="mt-1 text-sm text-gray-500">Only row numbers and safe error messages are shown. PIN values are never displayed.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-4 py-3">Row</th><th class="px-4 py-3">Error</th><th class="px-4 py-3">Explanation</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($errors as $error)
                        <tr>
                            <td class="px-4 py-3">{{ $error->row_number }}</td>
                            <td class="px-4 py-3 font-medium text-gray-700">{{ $error->error_code }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $error->message }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-10 text-center text-gray-500">No rejected rows in this batch.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-100 p-4">{{ $errors->links() }}</div>
    </div>
</div>
@endsection
