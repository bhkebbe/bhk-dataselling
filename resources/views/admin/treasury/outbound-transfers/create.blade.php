@extends('layouts.admin')

@section('title', 'Create Outbound Transfer')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.treasury.outbound-transfers.index') }}"
           class="h-10 w-10 rounded-xl border border-gray-200 flex items-center justify-center text-gray-600 hover:bg-gray-50">
            <i data-lucide="arrow-left" class="h-5 w-5"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Create outbound transfer</h1>
            <p class="text-sm text-gray-500 mt-1">Prepare a company payment for approval.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold mb-2">Please correct the following:</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
        <div class="flex gap-3">
            <i data-lucide="shield-check" class="h-5 w-5 shrink-0"></i>
            <div>
                <p class="font-semibold">Draft only — no money will be moved</p>
                <p class="mt-1">
                    This form records the intended payment. You will separately submit it for approval.
                    No bank API or Paystack transfer is called by this form.
                </p>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.treasury.outbound-transfers.store') }}"
          class="space-y-6">
        @csrf

        <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-sm space-y-5">
            <div>
                <h2 class="font-semibold text-gray-900">Payment details</h2>
                <p class="text-sm text-gray-500 mt-1">Choose the company's source account and verified recipient.</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Source company bank account</label>
                <select name="source_bank_account_id" required
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select source account</option>
                    @foreach($bankAccounts as $account)
                        <option value="{{ $account->id }}" @selected((string) old('source_bank_account_id') === (string) $account->id)>
                            {{ $account->bank_name }} — {{ $account->account_name }}
                            @if($account->account_number_last4)
                                (•••• {{ $account->account_number_last4 }})
                            @endif
                            {{ $account->is_primary ? ' · Primary' : '' }}
                        </option>
                    @endforeach
                </select>
                @if($bankAccounts->isEmpty())
                    <p class="mt-2 text-sm text-red-600">
                        No active NGN company bank accounts are available. Configure one before creating a transfer.
                    </p>
                @endif
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Verified beneficiary</label>
                <select name="beneficiary_id" required
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select recipient</option>
                    @foreach($beneficiaries as $beneficiary)
                        <option value="{{ $beneficiary->id }}" @selected((string) old('beneficiary_id') === (string) $beneficiary->id)>
                            {{ $beneficiary->beneficiary_name }} —
                            {{ $beneficiary->institution_name ?? $beneficiary->wallet_provider ?? ucfirst($beneficiary->recipient_type) }}
                            @if($beneficiary->account_number_last4)
                                (•••• {{ $beneficiary->account_number_last4 }})
                            @elseif($beneficiary->wallet_identifier_last4)
                                (•••• {{ $beneficiary->wallet_identifier_last4 }})
                            @endif
                        </option>
                    @endforeach
                </select>
                @if($beneficiaries->isEmpty())
                    <p class="mt-2 text-sm text-amber-700">
                        No active verified NGN beneficiaries are available.
                        <a class="font-semibold underline" href="{{ route('admin.treasury.transfer-beneficiaries.index') }}">
                            Manage beneficiaries
                        </a>
                    </p>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Amount (NGN)</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">₦</span>
                        <input type="number" name="amount" min="0.01" step="0.01"
                               value="{{ old('amount') }}" required
                               class="w-full rounded-xl border-gray-300 pl-8 focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="0.00">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Estimated bank fee (NGN)</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">₦</span>
                        <input type="number" name="fee_amount" min="0" step="0.01"
                               value="{{ old('fee_amount', '0.00') }}"
                               class="w-full rounded-xl border-gray-300 pl-8 focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="0.00">
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Enter the fee expected to be charged for this payment.</p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Purpose category</label>
                <input type="text" name="purpose_category" maxlength="60"
                       value="{{ old('purpose_category') }}" required
                       class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                       placeholder="e.g. supplier_payment, bank_transfer, wallet_funding">
                <p class="mt-1 text-xs text-gray-500">Use a clear category that describes the business purpose.</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description / narration</label>
                <textarea name="description" rows="3" maxlength="5000" required
                          class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                          placeholder="Explain why the company is making this payment">{{ old('description') }}</textarea>
            </div>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-sm space-y-4">
            <div>
                <h2 class="font-semibold text-gray-900">Accounting classification</h2>
                <p class="text-sm text-gray-500 mt-1">
                    Select the ledger account that represents the purpose of this payment.
                </p>
            </div>

            <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900">
                This choice affects the journal when the transfer is verified.
                For example, an operating expense, supplier payable, provider wallet asset,
                or another bank account must be classified according to the actual transaction.
                Do not select an expense account for a transaction that is not an expense.
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Counterpart chart account</label>
                <select name="counterpart_chart_account_id" required
                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select accounting counterpart</option>
                    @foreach($chartAccounts as $account)
                        <option value="{{ $account->id }}" @selected((string) old('counterpart_chart_account_id') === (string) $account->id)>
                            {{ $account->account_code }} — {{ $account->account_name }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">
                    Only active posting-level accounts are listed. The system also validates the selection when saving.
                </p>
            </div>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-sm">
            <h2 class="font-semibold text-gray-900">Execution method</h2>
            <div class="mt-3 flex items-start gap-3 rounded-xl border border-indigo-200 bg-indigo-50 p-4">
                <i data-lucide="building-2" class="h-5 w-5 text-indigo-600 shrink-0"></i>
                <div>
                    <p class="font-semibold text-sm text-indigo-900">Manual bank or wallet payment</p>
                    <p class="text-sm text-indigo-800 mt-1">
                        The actual payment will be made outside BHK through the company's financial institution.
                        Payment reference and private evidence will be recorded afterward.
                    </p>
                </div>
            </div>
            <input type="hidden" name="execution_method" value="manual">
        </section>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <a href="{{ route('admin.treasury.outbound-transfers.index') }}"
               class="rounded-xl border border-gray-300 px-5 py-3 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancel
            </a>
            <button type="submit"
                    @disabled($bankAccounts->isEmpty() || $beneficiaries->isEmpty() || $chartAccounts->isEmpty())
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed">
                <i data-lucide="save" class="h-4 w-4"></i>
                Save transfer draft
            </button>
        </div>
    </form>
</div>
@endsection
