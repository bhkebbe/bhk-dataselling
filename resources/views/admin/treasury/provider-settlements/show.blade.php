@extends('layouts.admin')

@section('title', 'Settlement Batch #' . $batch->id . ' | BHK DataSelling')
@section('page-title', 'Settlement Batch Details')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <a href="{{ route('admin.treasury.provider-settlements.index') }}"
                   class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                    ← Provider Settlements
                </a>
                <h1 class="mt-2 text-2xl font-bold text-slate-900">
                    Settlement Batch #{{ $batch->id }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">{{ $batch->original_filename }}</p>
            </div>

            <a href="{{ route('admin.treasury.provider-settlements.evidence', $batch) }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <i data-lucide="download" class="mr-2 h-4 w-4"></i>
                Download Original CSV
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <strong>Evidence only:</strong> These rows represent the provider's payout statement.
            They are not confirmed bank credits. No accounting journals or wallet balances were
            changed by this import.
        </section>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase text-slate-500">Provider</p>
                <p class="mt-2 text-lg font-bold uppercase text-slate-900">{{ $batch->provider }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase text-slate-500">Payout rows</p>
                <p class="mt-2 text-lg font-bold text-slate-900">{{ number_format($batch->row_count) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase text-slate-500">Gross amount</p>
                <p class="mt-2 text-lg font-bold text-slate-900">
                    {{ $batch->currency }} {{ number_format((float) $batch->gross_total, 2) }}
                </p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase text-slate-500">Fees / Net amount</p>
                <p class="mt-2 font-bold text-slate-900">
                    Fees: {{ $batch->currency }} {{ number_format((float) $batch->fees_total, 2) }}
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    Net: {{ $batch->currency }} {{ number_format((float) $batch->net_total, 2) }}
                </p>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-bold text-slate-900">Batch Information</h2>
            <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-slate-500">Period</dt>
                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $batch->period_start?->format('d M Y') ?? '—' }}
                        – {{ $batch->period_end?->format('d M Y') ?? '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500">Imported at</dt>
                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $batch->imported_at?->format('d M Y, H:i:s') ?? '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500">Import status</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ ucfirst($batch->status) }}</dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-slate-500">SHA-256 file fingerprint</dt>
                    <dd class="mt-1 break-all font-mono text-xs text-slate-700">{{ $batch->file_sha256 }}</dd>
                </div>
            </dl>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Payout Records</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ number_format($settlements->total()) }} record(s).
                    Provider status and reconciliation status are shown separately.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Recipient</th>
                            <th class="px-4 py-3">Gross</th>
                            <th class="px-4 py-3">Fee</th>
                            <th class="px-4 py-3">Payable</th>
                            <th class="px-4 py-3">Deducted</th>
                            <th class="px-4 py-3">Added</th>
                            <th class="px-4 py-3">Settled</th>
                            <th class="px-4 py-3">Provider status</th>
                            <th class="px-4 py-3">Reconciliation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($settlements as $settlement)
                            <tr class="hover:bg-slate-50">
                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ $settlement->payout_date?->format('d M Y H:i') ?? '—' }}
                                </td>
                                <td class="px-4 py-3">{{ $settlement->recipient ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    {{ $settlement->currency }} {{ number_format((float) $settlement->gross_amount, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    {{ number_format((float) $settlement->transaction_fee, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    {{ number_format((float) $settlement->payable_amount, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    {{ number_format((float) $settlement->deducted_amount, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    {{ number_format((float) $settlement->added_amount, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">
                                    {{ number_format((float) $settlement->settled_amount, 2) }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ $settlement->provider_status ?: 'Unknown' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                        {{ ucfirst($settlement->reconciliation_status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-10 text-center text-slate-500">
                                    No payout records found in this batch.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-5">{{ $settlements->links() }}</div>
        </section>
    </div>
</div>
@endsection
