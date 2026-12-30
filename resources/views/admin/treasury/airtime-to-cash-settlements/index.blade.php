@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Airtime-to-Cash Settlements</h1>
        <p class="mt-1 text-sm text-gray-600">
            Match each successful conversion to its individual incoming company-bank transfer.
            Exact matches require independent verification before accounting is posted.
        </p>
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-800">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-2 list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900">Record incoming provider transfer</h2>
        <p class="mt-1 text-sm text-gray-500">
            Upload the bank statement evidence. The uploaded file is stored privately and is
            available only through this protected admin page.
        </p>

        <form method="POST"
              action="{{ route('admin.treasury.airtime-to-cash-settlements.store') }}"
              enctype="multipart/form-data"
              class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-2">
            @csrf

            <div>
                <label for="airtime_to_cash_transaction_id" class="mb-1 block text-sm font-medium text-gray-700">
                    Successful Airtime-to-Cash conversion
                </label>
                <select id="airtime_to_cash_transaction_id"
                        name="airtime_to_cash_transaction_id"
                        required
                        class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Select conversion</option>
                    @foreach($eligibleTransactions as $transaction)
                        <option value="{{ $transaction->id }}" @selected(old('airtime_to_cash_transaction_id') == $transaction->id)>
                            {{ $transaction->reference }}
                            — {{ $transaction->user?->name ?? 'Unknown customer' }}
                            — ₦{{ number_format((float) $transaction->cash_amount, 2) }}
                        </option>
                    @endforeach
                </select>
                @if($eligibleTransactions->isEmpty())
                    <p class="mt-1 text-xs text-amber-700">No eligible unregistered successful conversions were found.</p>
                @endif
            </div>

            <div>
                <label for="bank_transaction_id" class="mb-1 block text-sm font-medium text-gray-700">
                    Incoming bank statement credit
                </label>
                <select id="bank_transaction_id"
                        name="bank_transaction_id"
                        required
                        class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Select bank credit</option>
                    @foreach($eligibleBankTransactions as $bankTransaction)
                        <option value="{{ $bankTransaction->id }}" @selected(old('bank_transaction_id') == $bankTransaction->id)>
                            {{ $bankTransaction->bankAccount?->bank_name ?? 'Bank' }}
                            — {{ $bankTransaction->external_reference ?: 'No reference' }}
                            — ₦{{ number_format((float) $bankTransaction->amount, 2) }}
                            — {{ optional($bankTransaction->transaction_date)->format('d M Y H:i') }}
                        </option>
                    @endforeach
                </select>
                @if($eligibleBankTransactions->isEmpty())
                    <p class="mt-1 text-xs text-amber-700">No unmatched incoming NGN bank credits were found.</p>
                @endif
            </div>

            <div class="lg:col-span-2">
                <label for="evidence" class="mb-1 block text-sm font-medium text-gray-700">
                    Bank transfer evidence (required)
                </label>
                <input id="evidence"
                       type="file"
                       name="evidence"
                       accept=".pdf,.jpg,.jpeg,.png"
                       required
                       class="block w-full rounded-lg border border-gray-300 p-2 text-sm">
                <p class="mt-1 text-xs text-gray-500">PDF, JPG or PNG. Maximum size: 5 MB.</p>
            </div>

            <div class="lg:col-span-2">
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Record bank transfer for verification
                </button>
            </div>
        </form>
    </section>

    <section class="rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 p-5">
            <h2 class="text-lg font-semibold text-gray-900">Settlement records</h2>
            <p class="mt-1 text-sm text-gray-500">
                Mismatched amounts cannot be posted. The recording administrator cannot verify their own entry.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Reference / Conversion</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Expected</th>
                        <th class="px-4 py-3">Bank received</th>
                        <th class="px-4 py-3">Bank account</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Recorded / Verified</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($settlements as $settlement)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="font-medium text-gray-900">{{ $settlement->settlement_reference }}</div>
                                <div class="text-xs text-gray-500">
                                    {{ $settlement->airtimeToCashTransaction?->reference }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                {{ $settlement->airtimeToCashTransaction?->user?->name ?? 'Unknown' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                ₦{{ number_format((float) $settlement->expected_amount, 2) }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                ₦{{ number_format((float) $settlement->received_amount, 2) }}
                            </td>
                            <td class="px-4 py-3">
                                {{ $settlement->bankTransaction?->bankAccount?->bank_name ?? '—' }}
                                <div class="text-xs text-gray-500">
                                    {{ $settlement->bankTransaction?->external_reference }}
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @php
                                    $statusClasses = [
                                        'pending' => 'bg-amber-100 text-amber-800',
                                        'mismatch' => 'bg-red-100 text-red-800',
                                        'verified' => 'bg-green-100 text-green-800',
                                        'rejected' => 'bg-gray-100 text-gray-700',
                                    ];
                                @endphp
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses[$settlement->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ ucfirst($settlement->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                <div>By: {{ $settlement->recorder?->name ?? '—' }}</div>
                                <div>Verified: {{ $settlement->verifier?->name ?? '—' }}</div>
                            </td>
                            <td class="min-w-48 space-y-2 px-4 py-3">
                                <a href="{{ route('admin.treasury.airtime-to-cash-settlements.evidence', $settlement) }}"
                                   class="inline-block text-sm font-medium text-indigo-600 hover:underline">
                                    View bank evidence
                                </a>

                                @if($settlement->status === 'pending')
                                    <form method="POST"
                                          action="{{ route('admin.treasury.airtime-to-cash-settlements.verify', $settlement) }}"
                                          class="space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <textarea name="verification_note"
                                                  rows="2"
                                                  maxlength="2000"
                                                  placeholder="Verification note (optional)"
                                                  class="w-full rounded-lg border-gray-300 text-xs"></textarea>
                                        <button type="submit"
                                                onclick="return confirm('Verify this exact bank settlement and post its accounting journal?');"
                                                class="rounded-lg bg-green-600 px-3 py-2 text-xs font-semibold text-white hover:bg-green-700">
                                            Verify and post
                                        </button>
                                    </form>
                                @elseif($settlement->status === 'mismatch')
                                    <p class="text-xs text-red-700">Amount mismatch — investigation required. Posting is disabled.</p>
                                @elseif($settlement->status === 'verified')
                                    <div class="text-xs text-green-700">
                                        Journal: {{ $settlement->journalEntry?->entry_number ?? 'Posted' }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-gray-500">
                                No Airtime-to-Cash bank settlements have been recorded.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-gray-200 p-4">
            {{ $settlements->links() }}
        </div>
    </section>
</div>
@endsection
