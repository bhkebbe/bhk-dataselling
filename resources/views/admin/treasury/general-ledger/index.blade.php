@extends('layouts.admin')

@section('title', 'General Ledger')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

        {{-- GENERAL LEDGER HEADER START --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-sm text-slate-500">
                    <span>Treasury</span>
                    <i data-lucide="chevron-right" class="h-4 w-4"></i>
                    <span>Accounting</span>
                </div>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                    General Ledger
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Read-only view of posted accounting entries across company accounts.
                </p>
            </div>

            <div class="inline-flex items-center gap-2 self-start rounded-full border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">
                <i data-lucide="shield-check" class="h-4 w-4"></i>
                Read-only accounting records
            </div>
        </div>
        {{-- GENERAL LEDGER HEADER END --}}

        {{-- ACCOUNTING EXPLANATION START --}}
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
            <div class="flex gap-3">
                <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-amber-700"></i>
                <div class="text-sm text-amber-900">
                    <p class="font-semibold">Wallet transactions are not automatically bank deposits.</p>
                    <p class="mt-1 leading-6">
                        Customer wallet deductions are recorded against Customer Wallet Liability
                        (2100). OPAY (111001) changes only when an actual bank-related accounting
                        entry is posted. Successful service delivery is recorded separately from
                        the original wallet deduction.
                    </p>
                </div>
            </div>
        </div>
        {{-- ACCOUNTING EXPLANATION END --}}

        {{-- FINANCIAL CONTROL SUMMARY START --}}
        @php
            $netDifference = $ledgerTotals['debits'] - $ledgerTotals['credits'];
        @endphp

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Financial Overview</h2>
                <p class="text-sm text-slate-500">Posted ledger totals and outstanding accounting items.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <div class="rounded-2xl border border-blue-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Total Debits</p>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-blue-700">
                        ₦{{ number_format($ledgerTotals['debits'], 2) }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">Posted journal lines</p>
                </div>

                <div class="rounded-2xl border border-indigo-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Total Credits</p>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-indigo-700">
                        ₦{{ number_format($ledgerTotals['credits'], 2) }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">Posted journal lines</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Net Difference</p>
                    <p class="mt-3 text-2xl font-bold tabular-nums {{ abs($netDifference) < 0.005 ? 'text-emerald-700' : 'text-rose-700' }}">
                        ₦{{ number_format($netDifference, 2) }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">Debits less credits</p>
                </div>

                <div class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Pending Fulfilment</p>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-amber-700">
                        ₦{{ number_format($pendingFulfilment, 2) }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">
                        {{ number_format($pendingFulfilmentCount) }} pending service transactions
                    </p>
                </div>

                <div class="rounded-2xl border border-orange-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Draft Journals</p>
                    <p class="mt-3 text-2xl font-bold tabular-nums text-orange-700">
                        {{ number_format($draftJournalCount) }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500">Not yet posted</p>
                </div>
            </div>
        </section>
        {{-- FINANCIAL CONTROL SUMMARY END --}}

        {{-- LEDGER FILTERS START --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="font-bold text-slate-900">Journal Movements</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Only posted journal lines are displayed. Posted reversal entries are included.
                </p>
            </div>

            <form method="GET" action="{{ route('admin.treasury.general-ledger.index') }}"
                  class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
                <div class="xl:col-span-2">
                    <label for="account_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Ledger account
                    </label>
                    <select id="account_id" name="account_id"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        <option value="">All accounts</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}"
                                @selected((string) request('account_id') === (string) $account->id)>
                                {{ $account->account_code }} — {{ $account->account_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="date_from" class="mb-1.5 block text-sm font-medium text-slate-700">
                        From date
                    </label>
                    <input type="date" id="date_from" name="date_from"
                           value="{{ request('date_from') }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </div>

                <div>
                    <label for="date_to" class="mb-1.5 block text-sm font-medium text-slate-700">
                        To date
                    </label>
                    <input type="date" id="date_to" name="date_to"
                           value="{{ request('date_to') }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </div>

                <div>
                    <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Search journals
                    </label>
                    <input type="search" id="search" name="search"
                           value="{{ request('search') }}"
                           placeholder="Entry, reference..."
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </div>

                <div class="flex flex-wrap items-end gap-2 md:col-span-2 xl:col-span-5">
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        Apply filters
                    </button>
                    <a href="{{ route('admin.treasury.general-ledger.index') }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Clear filters
                    </a>
                </div>
            </form>
        </section>
        {{-- LEDGER FILTERS END --}}

        {{-- JOURNAL TABLE START --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-bold text-slate-900">Posted Ledger Entries</h2>
                    <p class="text-sm text-slate-500">
                        Showing {{ $lines->firstItem() ?? 0 }}–{{ $lines->lastItem() ?? 0 }}
                        of {{ $lines->total() }} journal lines
                    </p>
                </div>
                <span class="inline-flex items-center gap-2 text-xs font-medium text-emerald-700">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    Posted entries only
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="whitespace-nowrap px-5 py-3">Date</th>
                            <th class="whitespace-nowrap px-5 py-3">Journal / Reference</th>
                            <th class="min-w-56 px-5 py-3">Account</th>
                            <th class="min-w-56 px-5 py-3">Description</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right">Debit</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right">Credit</th>
                            <th class="whitespace-nowrap px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($lines as $line)
                            <tr class="transition hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ $line->journalEntry->transaction_date?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">
                                        {{ $line->journalEntry->entry_number }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $line->journalEntry->reference }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $line->journalEntry->event_type }}
                                    </p>
                                    @if($line->journalEntry->reversal_of_id)
                                        <span class="mt-2 inline-flex rounded-full bg-rose-50 px-2 py-1 text-xs font-semibold text-rose-700">
                                            Reversal of #{{ $line->journalEntry->reversal_of_id }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800">
                                        {{ $line->account?->account_code ?? '—' }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $line->account?->account_name ?? 'Unknown account' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-slate-600">
                                    {{ $line->description ?: $line->journalEntry->description }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-medium tabular-nums text-slate-800">
                                    {{ (float) $line->debit > 0 ? '₦' . number_format((float) $line->debit, 2) : '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-medium tabular-nums text-slate-800">
                                    {{ (float) $line->credit > 0 ? '₦' . number_format((float) $line->credit, 2) : '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                        Posted
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                        <i data-lucide="book-open" class="h-6 w-6 text-slate-400"></i>
                                    </div>
                                    <p class="mt-3 font-semibold text-slate-800">No posted journal movements found</p>
                                    <p class="mt-1 text-sm text-slate-500">
                                        Try changing your account, date range or search filters.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($lines->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $lines->links() }}
                </div>
            @endif
        </section>
        {{-- JOURNAL TABLE END --}}

        {{-- ACCOUNT SUMMARY START --}}
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Chart of Accounts Summary</h2>
                    <p class="text-sm text-slate-500">
                        Totals include posted journal entries within the selected date range.
                    </p>
                </div>
                <span class="rounded-lg bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm ring-1 ring-slate-200">
                    {{ $accountSummaries->count() }} active accounts
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse($accountSummaries as $account)
                    <div class="rounded-2xl border {{ (string) $account->account_code === '111001' ? 'border-indigo-300 ring-1 ring-indigo-100' : 'border-slate-200' }} bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    {{ $account->account_code }}
                                </p>
                                <h3 class="mt-1 truncate font-semibold text-slate-900">
                                    {{ $account->account_name }}
                                </h3>
                            </div>
                            @if((string) $account->account_code === '111001')
                                <span class="shrink-0 rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                                    OPAY
                                </span>
                            @else
                                <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">
                                    {{ ucfirst($account->account_type) }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-xs text-slate-500">Total debit</p>
                                <p class="mt-1 text-sm font-semibold tabular-nums text-slate-800">
                                    ₦{{ number_format($account->total_debits, 2) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Total credit</p>
                                <p class="mt-1 text-sm font-semibold tabular-nums text-slate-800">
                                    ₦{{ number_format($account->total_credits, 2) }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 border-t border-slate-100 pt-3">
                            <p class="text-xs text-slate-500">
                                {{ ucfirst($account->normal_balance) }}-normal balance
                            </p>
                            <p class="mt-1 text-lg font-bold tabular-nums text-slate-900">
                                ₦{{ number_format(abs($account->ledger_balance), 2) }}
                                @if($account->ledger_balance < 0)
                                    <span class="text-xs font-medium text-rose-600">(opposite balance)</span>
                                @endif
                            </p>
                        </div>

                        <a href="{{ route('admin.treasury.general-ledger.index', array_merge(request()->query(), ['account_id' => $account->id])) }}"
                           class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                            View account movements
                            <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
                        </a>
                    </div>
                @empty
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500">
                        No active chart-of-account accounts were found.
                    </div>
                @endforelse
            </div>
        </section>
        {{-- ACCOUNT SUMMARY END --}}

        <p class="text-xs leading-5 text-slate-500">
            General Ledger is a read-only accounting report. It does not post journals,
            alter wallet balances, reconcile bank statements, or initiate payments.
        </p>
    </div>
</div>
@endsection
