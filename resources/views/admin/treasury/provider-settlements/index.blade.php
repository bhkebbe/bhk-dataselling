@extends('layouts.admin')

@section('title', 'Provider Settlements | BHK DataSelling')
@section('page-title', 'Provider Settlements')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div>
            <h1 class="text-2xl font-bold text-slate-900">Provider Settlements</h1>
            <p class="mt-1 text-sm text-slate-500">
                Import and review payout statements from payment providers.
            </p>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="shield-alert" class="mt-0.5 h-5 w-5 shrink-0 text-amber-700"></i>
                <div class="text-sm text-amber-900">
                    <strong>Importing is not settlement confirmation.</strong>
                    Imported payouts remain unmatched. This process does not verify bank receipt,
                    create bank transactions, post journals, or change customer and agent wallets.
                    A provider's Paid or Success status alone is not proof of bank credit.
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Import Paystack CSV</h2>
            <p class="mb-5 mt-1 text-sm text-slate-500">
                Upload the original Paystack payout statement. Maximum file size: 5 MB.
            </p>

            <form method="POST"
                  action="{{ route('admin.treasury.provider-settlements.store') }}"
                  enctype="multipart/form-data"
                  class="space-y-4">
                @csrf

                <div>
                    <label for="settlement-file" class="mb-1 block text-sm font-semibold text-slate-700">
                        Paystack payout CSV
                    </label>
                    <input id="settlement-file"
                           type="file"
                           name="file"
                           accept=".csv,text/csv"
                           required
                           class="block w-full rounded-xl border border-slate-300 bg-white p-3 text-sm">
                    <p class="mt-1 text-xs text-slate-500">
                        Exact duplicate files are rejected. Invalid rows reject the entire import.
                    </p>
                </div>

                <button type="submit"
                        class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">
                    Import Paystack Statement
                </button>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-lg font-bold text-slate-900">Find Imported Batches</h2>

            <form method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <input name="provider"
                       value="{{ request('provider') }}"
                       maxlength="50"
                       class="rounded-xl border-slate-300"
                       placeholder="Provider (e.g. paystack)">

                <input name="status"
                       value="{{ request('status') }}"
                       maxlength="30"
                       class="rounded-xl border-slate-300"
                       placeholder="Batch status">

                <input type="date" name="date_from"
                       value="{{ request('date_from') }}"
                       class="rounded-xl border-slate-300"
                       aria-label="Period from">

                <input type="date" name="date_to"
                       value="{{ request('date_to') }}"
                       class="rounded-xl border-slate-300"
                       aria-label="Period to">

                <div class="flex gap-2 sm:col-span-2 lg:col-span-4">
                    <button class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white">
                        Apply Filters
                    </button>
                    <a href="{{ route('admin.treasury.provider-settlements.index') }}"
                       class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">
                        Clear
                    </a>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Imported Settlement Batches</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ number_format($batches->total()) }} batch(es) found.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Batch</th>
                            <th class="px-5 py-3">Provider</th>
                            <th class="px-5 py-3">Period</th>
                            <th class="px-5 py-3 text-right">Rows</th>
                            <th class="px-5 py-3 text-right">Gross</th>
                            <th class="px-5 py-3 text-right">Fees</th>
                            <th class="px-5 py-3 text-right">Net</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($batches as $batch)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4 font-semibold text-slate-900">
                                    #{{ $batch->id }}
                                    <div class="max-w-xs truncate text-xs font-normal text-slate-500">
                                        {{ $batch->original_filename }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 uppercase">{{ $batch->provider }}</td>
                                <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                    {{ $batch->period_start?->format('d M Y') ?? '—' }}
                                    –
                                    {{ $batch->period_end?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums">
                                    {{ number_format($batch->settlements_count) }}
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums">
                                    ₦{{ number_format((float) $batch->gross_total, 2) }}
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums">
                                    ₦{{ number_format((float) $batch->fees_total, 2) }}
                                </td>
                                <td class="px-5 py-4 text-right font-semibold tabular-nums">
                                    ₦{{ number_format((float) $batch->net_total, 2) }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                                        {{ ucfirst($batch->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('admin.treasury.provider-settlements.show', $batch) }}"
                                       class="font-semibold text-indigo-600 hover:text-indigo-800">
                                        View batch
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-10 text-center text-slate-500">
                                    No provider settlement batches have been imported.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-5">{{ $batches->links() }}</div>
        </section>
    </div>
</div>
@endsection
