@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Print Job History</h1>
            <p class="mt-1 text-sm text-gray-500">
                Review previous voucher print jobs and reopen eligible generated jobs.
            </p>
        </div>
        <a href="{{ route('admin.data-vouchers.inventory.index') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            <i data-lucide="warehouse" class="h-4 w-4"></i>
            Voucher Stock &amp; Printing
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.data-vouchers.print-jobs.index') }}"
              class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <div>
                <label for="search" class="mb-1 block text-sm font-medium text-gray-700">Search</label>
                <input id="search" name="search" type="search" value="{{ $search }}"
                       placeholder="Reference, reason or administrator"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label for="print_type" class="mb-1 block text-sm font-medium text-gray-700">Print type</label>
                <select id="print_type" name="print_type"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All print types</option>
                    <option value="initial" @selected($printType === 'initial')>Initial print</option>
                    <option value="reprint" @selected($printType === 'reprint')>Reprint</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Search
                </button>
                <a href="{{ route('admin.data-vouchers.print-jobs.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Clear
                </a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-4 py-3">
            <h2 class="font-semibold text-gray-900">Previous print jobs</h2>
            <span class="text-sm text-gray-500">{{ $jobs->total() }} job(s)</span>
        </div>

        @if($jobs->isEmpty())
            <div class="px-6 py-12 text-center">
                <i data-lucide="printer" class="mx-auto mb-3 h-9 w-9 text-gray-400"></i>
                <p class="font-medium text-gray-700">No print jobs found</p>
                <p class="mt-1 text-sm text-gray-500">Generated voucher print jobs will appear here.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Reference / Date</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Network / Plan</th>
                            <th class="px-4 py-3">Batch</th>
                            <th class="px-4 py-3">Quantity</th>
                            <th class="px-4 py-3">Administrator</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($jobs as $job)
                            @php
                                $metadata = $job->metadata ?? [];
                                $network = data_get($metadata, 'network');
                                $planName = data_get($metadata, 'plan_name');
                                $batchReference = data_get($metadata, 'batch_reference');
                                $quantity = data_get($metadata, 'voucher_count', $job->items_count);
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $job->reference }}</div>
                                    <div class="mt-1 text-xs text-gray-500">
                                        {{ optional($job->generated_at)->format('d M Y, h:i A') ?? 'Date unavailable' }}
                                    </div>
                                    @if($job->print_type === 'reprint' && $job->reason)
                                        <div class="mt-1 max-w-xs text-xs text-gray-500">
                                            Reason: {{ $job->reason }}
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ $job->print_type === 'reprint' ? 'Reprint' : 'Initial print' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-800">{{ $network ?: '—' }}</div>
                                    <div class="text-xs text-gray-500">{{ $planName ?: '—' }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                    {{ $batchReference ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-gray-800">
                                    {{ number_format((int) $quantity) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                    {{ $job->generator->name ?? 'Administrator' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                        {{ $job->status === 'generated' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                        {{ ucfirst(str_replace('_', ' ', $job->status)) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    @if($job->status === 'generated')
                                        <a href="{{ route('admin.data-vouchers.print.show', $job) }}"
                                           class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                                            <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                                            Open / Reprint
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400">Unavailable</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-gray-200 px-4 py-3">
                {{ $jobs->links() }}
            </div>
        @endif
    </div>

    <p class="text-xs text-gray-500">
        This history page does not display voucher PINs or serial numbers. Only eligible generated
        print jobs can be opened using the existing protected print page.
    </p>
</div>
@endsection
