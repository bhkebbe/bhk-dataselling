@extends('layouts.admin')

@section('title', 'Owner Transactions | BHK DataSelling')
@section('page-title', 'Owner Transactions')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div>
            <h1 class="text-2xl font-bold text-slate-900">Owner Transactions</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record documented owner advances and track their independent bank verification.
            </p>
        </div>

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            <strong>Important:</strong> Recording an advance does not increase the bank balance
            or post a journal. Every advance remains pending until its actual bank receipt is
            matched and independently verified in the Bank Deposits module.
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

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Record Owner Advance</h2>
            <p class="mb-5 mt-1 text-sm text-slate-500">
                Only owner advances are enabled in this workflow. Supporting evidence is required.
            </p>

            @if($ownerAccounts->isEmpty())
                <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
                    No active NGN owner accounts are available. Register an owner account first.
                </p>
            @else
                <form method="POST"
                      action="{{ route('admin.treasury.owner-transactions.store') }}"
                      enctype="multipart/form-data"
                      class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @csrf

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Owner Account</label>
                        <select name="owner_account_id" required class="w-full rounded-xl border-slate-300">
                            <option value="">Select owner</option>
                            @foreach($ownerAccounts as $owner)
                                <option value="{{ $owner->id }}"
                                    @selected((string) old('owner_account_id') === (string) $owner->id)>
                                    {{ $owner->owner_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Advance Amount (NGN)</label>
                        <input type="number" name="amount" value="{{ old('amount') }}"
                               min="0.01" max="999999999999999.99" step="0.01" required
                               inputmode="decimal" class="w-full rounded-xl border-slate-300"
                               placeholder="e.g. 50000.00">
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Transaction Date</label>
                        <input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}"
                               max="{{ now()->toDateString() }}" required
                               class="w-full rounded-xl border-slate-300">
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Unique Reference</label>
                        <input name="reference" value="{{ old('reference') }}" maxlength="150" required
                               class="w-full rounded-xl border-slate-300"
                               placeholder="Owner advance reference">
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Description</label>
                        <textarea name="description" rows="2" maxlength="2000"
                                  class="w-full rounded-xl border-slate-300"
                                  placeholder="Purpose or details of the owner advance">{{ old('description') }}</textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-semibold text-slate-700">
                            Supporting Evidence (PDF, JPG or PNG; maximum 5MB)
                        </label>
                        <input type="file" name="evidence" required accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full rounded-xl border border-slate-300 p-2 text-sm">
                    </div>

                    <div class="md:col-span-2">
                        <button type="submit"
                                class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">
                            Record Pending Advance
                        </button>
                    </div>
                </form>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Owner Transaction History</h2>

                <form method="GET" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <input name="search" value="{{ request('search') }}"
                           class="rounded-xl border-slate-300 text-sm"
                           placeholder="Search owner, reference or description">

                    <select name="status" class="rounded-xl border-slate-300 text-sm">
                        <option value="">All statuses</option>
                        @foreach(['pending', 'verified', 'rejected', 'reversed'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>

                    <div class="flex gap-2">
                        <button class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-semibold text-white">
                            Filter
                        </button>
                        <a href="{{ route('admin.treasury.owner-transactions.index') }}"
                           class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Date / Reference</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Owner</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Type</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">Amount</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Evidence / Journal</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $transaction)
                        <tr>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">
                                    {{ $transaction->transaction_date?->format('d M Y') }}
                                </div>
                                <div class="mt-1 font-mono text-xs text-slate-500">
                                    {{ $transaction->reference }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-sm text-slate-700">
                                {{ $transaction->ownerAccount?->owner_name ?? 'Owner unavailable' }}
                            </td>

                            <td class="px-5 py-4 text-sm text-slate-700">
                                {{ ucwords(str_replace('_', ' ', $transaction->transaction_type)) }}
                            </td>

                            <td class="px-5 py-4 text-right font-mono text-sm font-semibold text-slate-900">
                                {{ $transaction->currency }} {{ $transaction->display_amount }}
                            </td>

                            <td class="px-5 py-4">
                                @if($transaction->status === 'verified')
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Verified</span>
                                @elseif($transaction->status === 'pending')
                                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">Pending</span>
                                @elseif($transaction->status === 'rejected')
                                    <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-700">Rejected</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                                        {{ ucfirst($transaction->status) }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-sm">
                                @if($transaction->evidence_path)
                                    <a href="{{ route('admin.treasury.owner-transactions.evidence', $transaction) }}"
                                       class="font-semibold text-indigo-700 hover:underline">
                                        View evidence
                                    </a>
                                @endif

                                @if($transaction->journalEntry)
                                    <div class="mt-1 font-mono text-xs text-slate-500">
                                        {{ $transaction->journalEntry->entry_number }}
                                    </div>
                                @elseif($transaction->status === 'pending' && $transaction->transaction_type === 'advance')
                                    <div class="mt-1 text-xs text-amber-700">
                                        Awaiting bank deposit verification
                                    </div>
                                @endif

                                @if($transaction->bankDeposit)
                                    <div class="mt-1 text-xs text-slate-500">
                                        Bank deposit #{{ $transaction->bankDeposit->id }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">
                                No owner transactions have been recorded.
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

        <div class="flex justify-end">
            <a href="{{ route('admin.treasury.bank-deposits.index') }}"
               class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                Continue to Bank Deposits
            </a>
        </div>
    </div>
</div>
@endsection
