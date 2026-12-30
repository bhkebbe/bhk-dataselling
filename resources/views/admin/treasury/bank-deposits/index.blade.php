@extends('layouts.admin')

@section('title', 'Bank Deposits | BHK DataSelling')
@section('page-title', 'Bank Deposits')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div>
            <h1 class="text-2xl font-bold text-slate-900">Company Bank Deposits</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record owner-loan advances received into company bank accounts and independently verify them before posting.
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

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Record an owner-loan deposit</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Evidence is mandatory. Recording does not post a journal.
                    </p>
                </div>
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">
                    Awaiting independent verification
                </span>
            </div>

            @if(!$ownerLoanAccount)
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    Owner Loan Payable account 2140 is unavailable or incorrectly configured. Deposits cannot be recorded.
                </div>
            @elseif($activeBankAccounts->isEmpty() || $eligibleBankTransactions->isEmpty() || $eligibleOwnerTransactions->isEmpty())
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    To record a deposit, you need an active NGN company bank account, an unmatched incoming bank statement credit, and an unused pending owner-loan advance.
                </div>
            @endif

            <form method="POST"
                  action="{{ route('admin.treasury.bank-deposits.store') }}"
                  enctype="multipart/form-data"
                  class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @csrf

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Company bank account</label>
                    <select name="bank_account_id" required class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select bank account</option>
                        @foreach($activeBankAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('bank_account_id') == $account->id)>
                                {{ $account->bank_name }} — {{ $account->account_name }} ({{ $account->account_number_last4 }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Incoming bank statement credit</label>
                    <select name="bank_transaction_id" required class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select unmatched credit</option>
                        @foreach($eligibleBankTransactions as $transaction)
                            <option value="{{ $transaction->id }}" @selected(old('bank_transaction_id') == $transaction->id)>
                                {{ $transaction->bankAccount?->bank_name }}
                                • {{ $transaction->transaction_date?->format('d M Y') }}
                                • ₦{{ $transaction->amount }}
                                • {{ $transaction->external_reference ?: 'No reference' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Pending owner-loan advance</label>
                    <select name="owner_transaction_id" required class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select owner advance</option>
                        @foreach($eligibleOwnerTransactions as $ownerTransaction)
                            <option value="{{ $ownerTransaction->id }}" @selected(old('owner_transaction_id') == $ownerTransaction->id)>
                                {{ $ownerTransaction->ownerAccount?->owner_name }}
                                • {{ $ownerTransaction->reference }}
                                • ₦{{ $ownerTransaction->amount }}
                                • {{ $ownerTransaction->transaction_date?->format('d M Y') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Deposit amount (NGN)</label>
                    <input type="text"
                           name="amount"
                           inputmode="decimal"
                           value="{{ old('amount') }}"
                           placeholder="e.g. 50000.00"
                           required
                           class="w-full rounded-lg border-slate-300 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Must exactly match the owner advance. It is also checked against the bank statement.</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Deposit date</label>
                    <input type="date"
                           name="deposit_date"
                           value="{{ old('deposit_date', now()->format('Y-m-d')) }}"
                           max="{{ now()->format('Y-m-d') }}"
                           required
                           class="w-full rounded-lg border-slate-300 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Depositor name</label>
                    <input type="text"
                           name="depositor_name"
                           maxlength="150"
                           value="{{ old('depositor_name') }}"
                           class="w-full rounded-lg border-slate-300 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Bank deposit reference</label>
                    <input type="text"
                           name="bank_reference"
                           maxlength="150"
                           value="{{ old('bank_reference') }}"
                           class="w-full rounded-lg border-slate-300 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Supporting bank evidence</label>
                    <input type="file"
                           name="evidence"
                           accept=".pdf,.jpg,.jpeg,.png"
                           required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">PDF, JPG or PNG. Maximum 5 MB. Stored privately.</p>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Recording note</label>
                    <textarea name="verification_note"
                              rows="2"
                              maxlength="2000"
                              class="w-full rounded-lg border-slate-300 text-sm">{{ old('verification_note') }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <button type="submit"
                            @disabled(!$ownerLoanAccount || $activeBankAccounts->isEmpty() || $eligibleBankTransactions->isEmpty() || $eligibleOwnerTransactions->isEmpty())
                            class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Record deposit for verification
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Deposit register</h2>

                <form method="GET" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-5">
                    <select name="status" class="rounded-lg border-slate-300 text-sm">
                        <option value="">All statuses</option>
                        @foreach(['pending' => 'Pending', 'mismatch' => 'Amount mismatch', 'verified' => 'Verified'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="bank_account_id" class="rounded-lg border-slate-300 text-sm">
                        <option value="">All bank accounts</option>
                        @foreach($activeBankAccounts as $account)
                            <option value="{{ $account->id }}" @selected(request('bank_account_id') == $account->id)>
                                {{ $account->bank_name }} ({{ $account->account_number_last4 }})
                            </option>
                        @endforeach
                    </select>

                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border-slate-300 text-sm">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border-slate-300 text-sm">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Reference, depositor or owner" class="rounded-lg border-slate-300 text-sm">

                    <div class="flex gap-2 md:col-span-5">
                        <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Filter</button>
                        <a href="{{ route('admin.treasury.bank-deposits.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Clear</a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Deposit</th>
                            <th class="px-5 py-3">Owner advance</th>
                            <th class="px-5 py-3">Bank statement</th>
                            <th class="px-5 py-3">Amount</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Evidence</th>
                            <th class="px-5 py-3">Verification</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($deposits as $deposit)
                            <tr class="align-top">
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-900">#{{ $deposit->id }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $deposit->deposit_date?->format('d M Y') }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $deposit->bankAccount?->bank_name }} ({{ $deposit->bankAccount?->account_number_last4 }})</div>
                                    @if($deposit->bank_reference)
                                        <div class="mt-1 text-xs text-slate-500">Ref: {{ $deposit->bank_reference }}</div>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-800">{{ $deposit->ownerTransaction?->ownerAccount?->owner_name ?? 'Owner unavailable' }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $deposit->ownerTransaction?->reference }}</div>
                                    <div class="mt-1 text-xs text-slate-500">Recorded by {{ $deposit->ownerTransaction?->recorder?->name ?? 'Unknown' }}</div>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-800">{{ $deposit->bankTransaction?->external_reference ?: 'No reference' }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $deposit->bankTransaction?->transaction_date?->format('d M Y H:i') }}</div>
                                    <div class="mt-1 text-xs text-slate-500">Statement: ₦{{ $deposit->bankTransaction?->amount }}</div>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 font-bold text-slate-900">
                                    ₦{{ $deposit->amount }}
                                </td>

                                <td class="px-5 py-4">
                                    @if($deposit->verification_status === 'verified')
                                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">Verified</span>
                                    @elseif($deposit->verification_status === 'mismatch')
                                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">Amount mismatch</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">Pending</span>
                                    @endif

                                    @if($deposit->verification_note)
                                        <p class="mt-2 max-w-xs text-xs text-slate-500">{{ $deposit->verification_note }}</p>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <a href="{{ route('admin.treasury.bank-deposits.evidence', $deposit) }}"
                                       class="font-semibold text-indigo-700 underline">
                                        View evidence
                                    </a>
                                    <div class="mt-1 text-xs text-slate-500">Recorded by {{ $deposit->recorder?->name ?? 'Unknown' }}</div>
                                </td>

                                <td class="px-5 py-4">
                                    @if($deposit->verification_status === 'verified')
                                        <div class="text-xs font-semibold text-emerald-700">Journal #{{ $deposit->journal_entry_id }}</div>
                                        <div class="mt-1 text-xs text-slate-500">By {{ $deposit->verifier?->name ?? 'Unknown' }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $deposit->verified_at?->format('d M Y H:i') }}</div>
                                    @elseif($deposit->verification_status === 'pending' && (int) $deposit->recorded_by !== (int) auth()->id())
                                        <form method="POST"
                                              action="{{ route('admin.treasury.bank-deposits.verify', $deposit) }}"
                                              onsubmit="return confirm('Verify this owner-loan deposit and post its accounting journal?')"
                                              class="min-w-48 space-y-2">
                                            @csrf
                                            @method('PATCH')
                                            <textarea name="verification_note"
                                                      rows="2"
                                                      maxlength="2000"
                                                      placeholder="Verification note (optional)"
                                                      class="w-full rounded-lg border-slate-300 text-xs"></textarea>
                                            <button class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white">
                                                Verify and post
                                            </button>
                                        </form>
                                    @elseif($deposit->verification_status === 'pending')
                                        <span class="text-xs text-amber-700">Awaiting another administrator</span>
                                    @else
                                        <span class="text-xs text-red-700">Investigation required</span>
                                    @endif
                                </td>
                            </tr>
                            @if($deposit->verification_status === 'mismatch')
                                <tr class="bg-amber-50">
                                    <td colspan="7" class="px-5 py-5">
                                        <details class="rounded-xl border border-amber-200 bg-white p-4">
                                            <summary class="cursor-pointer font-bold text-amber-800">
                                                Investigation — {{ $deposit->investigation ? str_replace('_', ' ', $deposit->investigation->status) : 'Not opened' }}
                                            </summary>

                                            <div class="mt-4 space-y-4">
                                                @if(!$deposit->investigation)
                                                    <form method="POST"
                                                          action="{{ route('admin.treasury.bank-deposits.investigation.store', $deposit) }}"
                                                          enctype="multipart/form-data"
                                                          class="space-y-3">
                                                        @csrf
                                                        <textarea name="note" required minlength="10" maxlength="5000"
                                                                  rows="3" class="w-full rounded-lg border-slate-300"
                                                                  placeholder="Explain the discrepancy and investigation required..."></textarea>
                                                        <input type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png">
                                                        <button class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-bold text-white">
                                                            Open investigation
                                                        </button>
                                                    </form>
                                                @else
                                                    <p class="text-sm text-slate-600">
                                                        Opened by: {{ $deposit->investigation->opener?->name ?? 'Unknown' }}
                                                        | Reviewer: {{ $deposit->investigation->reviewer?->name ?? 'Not reviewed' }}
                                                    </p>

                                                    @if($deposit->investigation->status === 'open' && (int)$deposit->investigation->opened_by === (int)auth()->id())
                                                        <form method="POST"
                                                              action="{{ route('admin.treasury.bank-deposits.investigation.store', $deposit) }}"
                                                              enctype="multipart/form-data" class="space-y-3">
                                                            @csrf
                                                            <textarea name="note" required minlength="10" maxlength="5000"
                                                                      rows="3" class="w-full rounded-lg border-slate-300"
                                                                      placeholder="Add investigation findings..."></textarea>
                                                            <input type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png">
                                                            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white">
                                                                Add note and evidence
                                                            </button>
                                                        </form>

                                                        <form method="POST"
                                                              action="{{ route('admin.treasury.bank-deposit-investigations.submit', $deposit->investigation) }}"
                                                              class="space-y-2">
                                                            @csrf
                                                            @method('PATCH')
                                                            <textarea name="note" required minlength="10" maxlength="5000"
                                                                      rows="2" class="w-full rounded-lg border-slate-300"
                                                                      placeholder="Summary for independent reviewer..."></textarea>
                                                            <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-bold text-white">
                                                                Submit for independent review
                                                            </button>
                                                        </form>
                                                    @elseif($deposit->investigation->status === 'submitted_for_review' && (int)$deposit->investigation->opened_by !== (int)auth()->id())
                                                        <form method="POST"
                                                              action="{{ route('admin.treasury.bank-deposit-investigations.decision', $deposit->investigation) }}"
                                                              class="space-y-3">
                                                            @csrf
                                                            @method('PATCH')
                                                            <select name="decision" required class="w-full rounded-lg border-slate-300">
                                                                <option value="">Select decision</option>
                                                                <option value="resolved">Resolve investigation</option>
                                                                <option value="rejected">Reject investigation</option>
                                                            </select>
                                                            <textarea name="note" required minlength="10" maxlength="5000"
                                                                      rows="3" class="w-full rounded-lg border-slate-300"
                                                                      placeholder="Document your independent review decision..."></textarea>
                                                            <button class="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-bold text-white">
                                                                Record independent decision
                                                            </button>
                                                        </form>
                                                    @elseif($deposit->investigation->status === 'submitted_for_review')
                                                        <p class="text-sm text-indigo-700">Awaiting an independent administrator's decision.</p>
                                                    @else
                                                        <div class="rounded-lg bg-slate-50 p-3 text-sm">
                                                            <strong>Decision:</strong> {{ $deposit->investigation->status }}
                                                            <p>{{ $deposit->investigation->decision }}</p>
                                                        </div>
                                                    @endif

                                                    <h4 class="font-bold text-slate-800">Investigation history</h4>
                                                    <ol class="space-y-3">
                                                        @forelse($deposit->investigation->entries as $entry)
                                                            <li class="border-l-2 border-slate-300 pl-3">
                                                                <p class="text-xs font-bold uppercase text-slate-500">
                                                                    {{ str_replace('_', ' ', $entry->action) }}
                                                                </p>
                                                                <p class="text-sm">{{ $entry->note }}</p>
                                                                <p class="text-xs text-slate-500">
                                                                    {{ $entry->creator?->name ?? 'Unknown' }}
                                                                    @if($entry->created_at)
                                                                        · {{ $entry->created_at->format('d M Y H:i') }}
                                                                    @endif
                                                                </p>
                                                                @if($entry->evidence_path)
                                                                    <a class="text-xs font-semibold text-indigo-700 underline"
                                                                       href="{{ route('admin.treasury.bank-deposit-investigations.entries.evidence', [$deposit->investigation, $entry]) }}">
                                                                        View evidence
                                                                    </a>
                                                                @endif
                                                            </li>
                                                        @empty
                                                            <li class="text-sm text-slate-500">No investigation entries yet.</li>
                                                        @endforelse
                                                    </ol>
                                                @endif

                                                <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-900">
                                                    An investigation decision does not change the deposit amount, clear the mismatch, or post a journal. Financial corrections require a separate authorised workflow.
                                                </p>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endif

                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-sm text-slate-500">
                                    No bank deposits have been recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 p-5">
                {{ $deposits->links() }}
            </div>
        </section>
    </div>
</div>
@endsection
