@extends('layouts.admin')

@section('title', 'Owner Capital Contributions | BHK DataSelling')
@section('page-title', 'Owner Capital Contributions')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div>
            <h1 class="text-2xl font-bold text-slate-900">Owner Capital Contributions</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record non-repayable owner contributions into company bank accounts or directly into the AccessVTU provider wallet.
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
            <div class="mb-5">
                <h2 class="text-lg font-bold text-slate-900">Record an owner capital contribution</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Contributions are non-repayable equity. Recording does not post a journal; independent verification is required.
                </p>
            </div>

            @if($ownerAccounts->isEmpty())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    No active NGN owner account is available. Create or activate an owner account before recording a contribution.
                </div>
            @elseif(!$accessVtuProvider && $bankAccounts->isEmpty())
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    No eligible destination is currently available. An active NGN bank account or enabled AccessVTU provider is required.
                </div>
            @endif

            <form method="POST"
                  action="{{ route('admin.treasury.owner-capital-contributions.store') }}"
                  enctype="multipart/form-data"
                  class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Owner account</label>
                        <select name="owner_account_id" required class="w-full rounded-lg border-slate-300 text-sm">
                            <option value="">Select owner</option>
                            @foreach($ownerAccounts as $owner)
                                <option value="{{ $owner->id }}" @selected(old('owner_account_id') == $owner->id)>
                                    {{ $owner->owner_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Contribution destination</label>
                        <select name="destination_type" id="destination_type" required class="w-full rounded-lg border-slate-300 text-sm">
                            <option value="">Select destination</option>
                            <option value="bank" @selected(old('destination_type') === 'bank')>Company bank account</option>
                            <option value="provider" @selected(old('destination_type') === 'provider') @disabled(!$accessVtuProvider)>AccessVTU provider wallet</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Contribution amount (NGN)</label>
                        <input type="text"
                               name="amount"
                               inputmode="decimal"
                               value="{{ old('amount') }}"
                               placeholder="e.g. 50000.00"
                               required
                               class="w-full rounded-lg border-slate-300 text-sm">
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Contribution date</label>
                        <input type="date"
                               name="contribution_date"
                               value="{{ old('contribution_date', now()->format('Y-m-d')) }}"
                               max="{{ now()->format('Y-m-d') }}"
                               required
                               class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                </div>

                <div id="bank_fields" class="hidden space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div>
                        <h3 class="font-bold text-slate-800">Company bank contribution</h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Select the actual incoming NGN bank statement credit. It must be unmatched and unused by another treasury transaction.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-semibold text-slate-700">Company bank account</label>
                            <select name="bank_account_id" id="bank_account_id" class="w-full rounded-lg border-slate-300 text-sm">
                                <option value="">Select bank account</option>
                                @foreach($bankAccounts as $account)
                                    <option value="{{ $account->id }}" @selected(old('bank_account_id') == $account->id)>
                                        {{ $account->bank_name }} — {{ $account->account_name }}
                                        ({{ $account->account_number_last4 }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-semibold text-slate-700">Incoming bank statement credit</label>
                            <select name="bank_transaction_id" id="bank_transaction_id" class="w-full rounded-lg border-slate-300 text-sm">
                                <option value="">Select unmatched credit</option>
                                @foreach($eligibleBankTransactions as $transaction)
                                    <option value="{{ $transaction->id }}" @selected(old('bank_transaction_id') == $transaction->id)>
                                        {{ $transaction->bankAccount?->bank_name }}
                                        • {{ $transaction->transaction_date?->format('d M Y H:i') }}
                                        • ₦{{ $transaction->amount }}
                                        • {{ $transaction->external_reference ?: 'No reference' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if($eligibleBankTransactions->isEmpty())
                        <p class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                            No eligible unmatched incoming bank credits are currently available.
                        </p>
                    @endif
                </div>

                <div id="provider_fields" class="hidden space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div>
                        <h3 class="font-bold text-slate-800">AccessVTU provider wallet contribution</h3>
                        <p class="mt-1 text-xs text-slate-500">
                            A provider receipt with a unique transaction reference is mandatory. Before and after API balance snapshots are supporting evidence, not proof of the deposit by themselves.
                        </p>
                    </div>

                    @if(!$accessVtuProvider)
                        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            AccessVTU is not currently enabled or configured. Provider contributions cannot be recorded.
                        </div>
                    @else
                        <input type="hidden" name="api_provider_id" value="{{ $accessVtuProvider->id }}">

                        <div>
                            <label class="mb-1 block text-sm font-semibold text-slate-700">Provider transaction reference</label>
                            <input type="text"
                                   name="provider_transaction_reference"
                                   maxlength="150"
                                   value="{{ old('provider_transaction_reference') }}"
                                   placeholder="Exact reference from AccessVTU receipt"
                                   class="w-full rounded-lg border-slate-300 text-sm">
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-semibold text-slate-700">Before-contribution API snapshot</label>
                                <select name="provider_balance_before_snapshot_id" class="w-full rounded-lg border-slate-300 text-sm">
                                    <option value="">Select earlier snapshot</option>
                                    @foreach($providerSnapshots as $snapshot)
                                        <option value="{{ $snapshot->id }}" @selected(old('provider_balance_before_snapshot_id') == $snapshot->id)>
                                            #{{ $snapshot->id }}
                                            • {{ $snapshot->recorded_at?->format('d M Y H:i') }}
                                            • Main wallet ₦{{ $snapshot->wallet_balance }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-semibold text-slate-700">After-contribution API snapshot</label>
                                <select name="provider_balance_after_snapshot_id" class="w-full rounded-lg border-slate-300 text-sm">
                                    <option value="">Select later snapshot</option>
                                    @foreach($providerSnapshots as $snapshot)
                                        <option value="{{ $snapshot->id }}" @selected(old('provider_balance_after_snapshot_id') == $snapshot->id)>
                                            #{{ $snapshot->id }}
                                            • {{ $snapshot->recorded_at?->format('d M Y H:i') }}
                                            • Main wallet ₦{{ $snapshot->wallet_balance }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @if($providerSnapshots->count() < 2)
                            <p class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                                Fewer than two eligible verified API snapshots are available. Capture the required snapshots before recording a provider contribution.
                            </p>
                        @endif
                    @endif

                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                        Independent verification must confirm the provider receipt, unique reference, currency, contribution date, and all intervening provider wallet activity. A balance increase alone must never be treated as proof of an owner contribution.
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Description / recording note</label>
                    <textarea name="description"
                              rows="2"
                              maxlength="1000"
                              placeholder="Optional explanation of this capital contribution"
                              class="w-full rounded-lg border-slate-300 text-sm">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Supporting evidence</label>
                    <input type="file"
                           name="evidence"
                           accept=".pdf,.jpg,.jpeg,.png"
                           required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">
                        PDF, JPG or PNG. Maximum 5 MB. Evidence is stored privately and its SHA-256 hash is recorded.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit"
                            @disabled($ownerAccounts->isEmpty())
                            class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Record contribution for verification
                    </button>
                    <span class="text-xs text-slate-500">
                        No journal is posted until independent verification succeeds.
                    </span>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Contribution register</h2>

                <form method="GET" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-4">
                    <select name="status" class="rounded-lg border-slate-300 text-sm">
                        <option value="">All statuses</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending verification</option>
                        <option value="verified" @selected(request('status') === 'verified')>Verified and posted</option>
                    </select>

                    <select name="destination_type" class="rounded-lg border-slate-300 text-sm">
                        <option value="">All destinations</option>
                        <option value="bank" @selected(request('destination_type') === 'bank')>Company bank</option>
                        <option value="provider" @selected(request('destination_type') === 'provider')>AccessVTU provider</option>
                    </select>

                    <input type="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Reference, owner or transaction"
                           class="rounded-lg border-slate-300 text-sm">

                    <div class="flex gap-2">
                        <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Filter</button>
                        <a href="{{ route('admin.treasury.owner-capital-contributions.index') }}"
                           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">
                            Clear
                        </a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Contribution</th>
                            <th class="px-5 py-3">Owner</th>
                            <th class="px-5 py-3">Destination</th>
                            <th class="px-5 py-3">Amount</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Evidence</th>
                            <th class="px-5 py-3">Verification / Journal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($contributions as $contribution)
                            <tr class="align-top">
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-900">{{ $contribution->reference }}</div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        {{ $contribution->contribution_date?->format('d M Y H:i') }}
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        Recorded by {{ $contribution->recorder?->name ?? 'Unknown' }}
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-800">
                                        {{ $contribution->ownerAccount?->owner_name ?? 'Owner unavailable' }}
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    @if($contribution->destination_type === 'bank')
                                        <div class="font-semibold text-slate-800">Company bank</div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ $contribution->bankAccount?->bank_name }}
                                            ({{ $contribution->bankAccount?->account_number_last4 }})
                                        </div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            Statement ref:
                                            {{ $contribution->bankTransaction?->external_reference ?: 'No reference' }}
                                        </div>
                                    @else
                                        <div class="font-semibold text-slate-800">AccessVTU provider wallet</div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ $contribution->provider_transaction_reference }}
                                        </div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            Provider: AccessVTU
                                        </div>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 font-bold text-slate-900">
                                    ₦{{ number_format((float) $contribution->amount, 2) }}
                                </td>

                                <td class="px-5 py-4">
                                    @if($contribution->status === 'verified')
                                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">
                                            Verified
                                        </span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">
                                            Pending
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <a href="{{ route('admin.treasury.owner-capital-contributions.evidence', $contribution) }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="font-semibold text-indigo-600 hover:text-indigo-800">
                                        View evidence
                                    </a>
                                </td>

                                <td class="px-5 py-4">
                                    @if($contribution->status === 'verified')
                                        <div class="text-xs font-semibold text-emerald-700">
                                            Verified by {{ $contribution->verifier?->name ?? 'Unknown' }}
                                        </div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ $contribution->verified_at?->format('d M Y H:i') }}
                                        </div>
                                        <div class="mt-2 text-xs font-semibold text-slate-800">
                                            Journal #{{ $contribution->journal_entry_id }}
                                        </div>
                                    @else
                                        <div class="mb-2 text-xs text-amber-700">
                                            Independent verification required
                                        </div>

                                        <form method="POST"
                                              action="{{ route('admin.treasury.owner-capital-contributions.verify', $contribution) }}"
                                              class="min-w-64 space-y-2">
                                            @csrf
                                            @method('PATCH')

                                            <textarea name="verification_note"
                                                      rows="3"
                                                      maxlength="2000"
                                                      placeholder="{{ $contribution->destination_type === 'provider' ? 'Confirm receipt reference and reconciliation of all intervening provider wallet activity.' : 'Explain how the bank statement credit and supporting evidence were independently verified.' }}" @if($contribution->destination_type === 'provider') required @endif
                                                      class="w-full rounded-lg border-slate-300 text-xs"></textarea>

                                            <button type="submit"
                                                    onclick="return confirm('Confirm that you independently verified this contribution and its evidence? This will post the accounting journal.')"
                                                    class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                                                Verify and post journal
                                            </button>
                                        </form>
                                    @endif

                                    @if($contribution->verification_note)
                                        <p class="mt-2 max-w-xs whitespace-pre-line text-xs text-slate-500">
                                            {{ $contribution->verification_note }}
                                        </p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">
                                    No owner capital contributions have been recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($contributions->hasPages())
                <div class="border-t border-slate-200 p-5">
                    {{ $contributions->links() }}
                </div>
            @endif
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const destination = document.getElementById('destination_type');
    const bankFields = document.getElementById('bank_fields');
    const providerFields = document.getElementById('provider_fields');

    function updateDestinationFields() {
        const value = destination.value;

        const showBank = value === 'bank';
        const showProvider = value === 'provider';

        bankFields.classList.toggle('hidden', !showBank);
        providerFields.classList.toggle('hidden', !showProvider);

        bankFields.querySelectorAll('input, select, textarea').forEach(function (field) {
            field.disabled = !showBank;
        });

        providerFields.querySelectorAll('input, select, textarea').forEach(function (field) {
            field.disabled = !showProvider;
        });
    }

    destination.addEventListener('change', updateDestinationFields);
    updateDestinationFields();
});
</script>
@endsection
