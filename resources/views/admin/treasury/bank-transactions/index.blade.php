@extends('layouts.admin')

@section('title', 'Bank Statement Transactions | BHK DataSelling')
@section('page-title', 'Bank Statement Transactions')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div>
            <h1 class="text-2xl font-bold text-slate-900">Bank Statement Transactions</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record actual bank statement entries and reconcile incoming provider transfers.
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
                    <strong>Recording is not accounting approval.</strong>
                    Entries remain unmatched. This form does not post journals or change wallet balances.
                    Airtime-to-Cash settlement requires a separate match and independent verification.
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Record Bank Statement Entry</h2>
            <p class="mb-5 mt-1 text-sm text-slate-500">
                Enter the details exactly as they appear on the bank statement.
            </p>

            <form method="POST" action="{{ route('admin.treasury.bank-transactions.store') }}"
                  class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @csrf

                <div class="lg:col-span-2">
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Company Bank Account</label>
                    <select name="bank_account_id" required class="w-full rounded-xl border-slate-300">
                        <option value="">Select bank account</option>
                        @foreach($activeAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('bank_account_id') == $account->id)>
                                {{ $account->bank_name }} — {{ $account->account_name }}
                                (****{{ $account->account_number_last4 }})
                            </option>
                        @endforeach
                    </select>
                    @if($activeAccounts->isEmpty())
                        <p class="mt-1 text-xs text-red-600">Register and activate an NGN bank account first.</p>
                    @endif
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Transaction Direction</label>
                    <select name="transaction_type" required class="w-full rounded-xl border-slate-300">
                        <option value="credit" @selected(old('transaction_type', 'credit') === 'credit')>Credit — Money In</option>
                        <option value="debit" @selected(old('transaction_type') === 'debit')>Debit — Money Out</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Amount (₦)</label>
                    <input type="number" name="amount" required min="0.01" step="0.01"
                           value="{{ old('amount') }}" class="w-full rounded-xl border-slate-300"
                           placeholder="0.00">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Transaction Date and Time</label>
                    <input type="datetime-local" name="transaction_date" required
                           max="{{ now()->format('Y-m-d\TH:i') }}"
                           value="{{ old('transaction_date') }}"
                           class="w-full rounded-xl border-slate-300">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Bank Reference</label>
                    <input name="external_reference" maxlength="150"
                           value="{{ old('external_reference') }}"
                           class="w-full rounded-xl border-slate-300"
                           placeholder="Statement transaction reference">
                    <p class="mt-1 text-xs text-slate-500">Optional, but recommended for duplicate protection.</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Statement Balance (₦)</label>
                    <input type="number" name="statement_balance" min="0" step="0.01"
                           value="{{ old('statement_balance') }}"
                           class="w-full rounded-xl border-slate-300" placeholder="Optional">
                </div>

                <div class="md:col-span-2 lg:col-span-3">
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Bank Statement Description</label>
                    <textarea name="description" rows="2" maxlength="500"
                              class="w-full rounded-xl border-slate-300"
                              placeholder="Description exactly as shown on the statement">{{ old('description') }}</textarea>
                </div>

                <div class="md:col-span-2 lg:col-span-3">
                    <button type="submit" @disabled($activeAccounts->isEmpty())
                            class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Record Bank Transaction
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-lg font-bold text-slate-900">Find Bank Transactions</h2>
            <form method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <select name="bank_account_id" class="rounded-xl border-slate-300">
                    <option value="">All bank accounts</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}" @selected(request('bank_account_id') == $account->id)>
                            {{ $account->bank_name }} — ****{{ $account->account_number_last4 }}
                        </option>
                    @endforeach
                </select>

                <select name="transaction_type" class="rounded-xl border-slate-300">
                    <option value="">All directions</option>
                    <option value="credit" @selected(request('transaction_type') === 'credit')>Credits</option>
                    <option value="debit" @selected(request('transaction_type') === 'debit')>Debits</option>
                </select>

                <select name="reconciliation_status" class="rounded-xl border-slate-300">
                    <option value="">All reconciliation statuses</option>
                    <option value="unmatched" @selected(request('reconciliation_status') === 'unmatched')>Unmatched</option>
                    <option value="matched" @selected(request('reconciliation_status') === 'matched')>Matched</option>
                </select>

                <input name="search" value="{{ request('search') }}"
                       class="rounded-xl border-slate-300" placeholder="Reference or description">

                <input type="date" name="date_from" value="{{ request('date_from') }}"
                       class="rounded-xl border-slate-300" aria-label="Date from">

                <input type="date" name="date_to" value="{{ request('date_to') }}"
                       class="rounded-xl border-slate-300" aria-label="Date to">

                <div class="flex gap-2 lg:col-span-2">
                    <button class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white">Apply Filters</button>
                    <a href="{{ route('admin.treasury.bank-transactions.index') }}"
                       class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">
                        Clear
                    </a>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Bank Statement History</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ number_format($transactions->total()) }} transaction(s) found.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Date / Reference</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Bank Account</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Description</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">Amount</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Direction</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Reconciliation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $transaction)
                        <tr>
                            <td class="px-5 py-4 text-sm">
                                <div class="font-semibold text-slate-900">
                                    {{ $transaction->transaction_date?->format('d M Y, H:i') }}
                                </div>
                                <div class="mt-1 font-mono text-xs text-slate-500">
                                    {{ $transaction->external_reference ?: 'No reference' }}
                                </div>
                            </td>
                            <td class="px-5 py-4 text-sm">
                                <div class="font-semibold text-slate-800">{{ $transaction->bankAccount?->bank_name }}</div>
                                <div class="text-xs text-slate-500">
                                    ****{{ $transaction->bankAccount?->account_number_last4 }}
                                </div>
                            </td>
                            <td class="max-w-xs px-5 py-4 text-sm text-slate-600">
                                {{ $transaction->description ?: '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right font-mono text-sm font-bold text-slate-900">
                                ₦{{ number_format((float) $transaction->amount, 2) }}
                            </td>
                            <td class="px-5 py-4">
                                @if($transaction->transaction_type === 'credit')
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Credit</span>
                                @else
                                    <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700">Debit</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if($transaction->reconciliation_status === 'matched')
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Matched</span>
                                    @if($transaction->matchedJournalEntry)
                                        <div class="mt-1 font-mono text-xs text-slate-500">
                                            {{ $transaction->matchedJournalEntry->entry_number }}
                                        </div>
                                    @endif
                                @else
                                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">Unmatched</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">
                                No bank statement transactions found.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 p-5">
                {{ $transactions->links() }}
            </div>
        </section>
    </div>
</div>
@endsection
