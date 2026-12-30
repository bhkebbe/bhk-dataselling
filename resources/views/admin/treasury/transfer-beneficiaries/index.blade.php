@extends('layouts.admin')

@section('title', 'Transfer Beneficiaries')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Transfer Beneficiaries</h1>
            <p class="text-sm text-gray-500 mt-1">
                Manage approved recipients for company treasury transfers.
            </p>
        </div>
        <span class="text-xs px-3 py-2 rounded-lg bg-blue-50 text-blue-700">
            <i data-lucide="shield-check" class="inline h-4 w-4 mr-1"></i>
            Treasury administration
        </span>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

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

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6">
        <div class="flex items-center gap-3 mb-5">
            <div class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i data-lucide="user-plus" class="h-5 w-5"></i>
            </div>
            <div>
                <h2 class="font-semibold text-gray-900">Add beneficiary</h2>
                <p class="text-xs text-gray-500">Register a bank account or wallet recipient.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.treasury.transfer-beneficiaries.store') }}"
              class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Recipient type</label>
                    <select name="recipient_type" id="recipient_type"
                            class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            required>
                        <option value="bank" @selected(old('recipient_type', 'bank') === 'bank')>Bank account</option>
                        <option value="wallet" @selected(old('recipient_type') === 'wallet')>Wallet</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Beneficiary name</label>
                    <input type="text" name="beneficiary_name" value="{{ old('beneficiary_name') }}"
                           maxlength="150" required
                           class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                           placeholder="Recipient's full name">
                </div>
            </div>

            <div id="bank_fields" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Bank name</label>
                    <input type="text" name="institution_name" value="{{ old('institution_name') }}"
                           maxlength="150"
                           class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                           placeholder="e.g. Access Bank">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Account number</label>
                    <input type="password" name="account_number" inputmode="numeric"
                           autocomplete="new-password" maxlength="10"
                           class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                           placeholder="10-digit account number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Bank code <span class="text-gray-400">(optional)</span></label>
                    <input type="text" name="bank_code" value="{{ old('bank_code') }}"
                           maxlength="30"
                           class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                           placeholder="Bank/provider code">
                </div>
            </div>

            <div id="wallet_fields" class="hidden grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Wallet provider</label>
                    <input type="text" name="wallet_provider" value="{{ old('wallet_provider') }}"
                           maxlength="100"
                           class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                           placeholder="e.g. OPay">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Wallet identifier</label>
                    <input type="password" name="wallet_identifier" value=""
                           autocomplete="new-password"
                           class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                           placeholder="Phone number or wallet ID">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Internal notes <span class="text-gray-400">(optional)</span></label>
                <textarea name="notes" rows="2" maxlength="2000"
                          class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                          placeholder="Additional recipient information">{{ old('notes') }}</textarea>
            </div>

            <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-800">
                <div class="font-semibold mb-1">
                    <i data-lucide="alert-circle" class="inline h-4 w-4 mr-1"></i>
                    Verification notice
                </div>
                New beneficiaries are registered as pending. The Verify action records an
                administrator's internal confirmation; it does not perform bank name enquiry
                or independently validate an account with a payment provider.
            </div>

            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700 transition">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Save beneficiary
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-semibold text-gray-900">Registered beneficiaries</h2>
                <p class="text-xs text-gray-500 mt-1">Sensitive account identifiers are masked.</p>
            </div>
            <span class="text-xs text-gray-500">{{ $beneficiaries->total() }} recipient(s)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Beneficiary</th>
                        <th class="px-5 py-3">Recipient details</th>
                        <th class="px-5 py-3">Verification</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Transfers</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($beneficiaries as $beneficiary)
                        <tr class="text-sm">
                            <td class="px-5 py-4">
                                <div class="font-semibold text-gray-900">{{ $beneficiary->beneficiary_name }}</div>
                                <div class="text-xs text-gray-500 mt-1">
                                    {{ ucfirst($beneficiary->recipient_type) }}
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if($beneficiary->recipient_type === 'bank')
                                    <div class="text-gray-800">{{ $beneficiary->institution_name }}</div>
                                    <div class="text-xs text-gray-500 mt-1">
                                        Account ending {{ $beneficiary->account_number_last4 ?: '----' }}
                                    </div>
                                @else
                                    <div class="text-gray-800">{{ $beneficiary->wallet_provider }}</div>
                                    <div class="text-xs text-gray-500 mt-1">
                                        Identifier ending {{ $beneficiary->wallet_identifier_last4 ?: '----' }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if($beneficiary->verification_status === 'verified')
                                    <span class="inline-flex rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">Verified</span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">Pending</span>
                                @endif
                                @if($beneficiary->verified_at)
                                    <div class="text-xs text-gray-400 mt-1">{{ $beneficiary->verified_at->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if($beneficiary->is_active)
                                    <span class="text-green-700 text-xs font-medium">Active</span>
                                @else
                                    <span class="text-gray-500 text-xs font-medium">Inactive</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-gray-700">
                                {{ $beneficiary->outbound_transfers_count }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end items-center gap-2">
                                    @if($beneficiary->is_active && $beneficiary->verification_status !== 'verified')
                                        <form method="POST"
                                              action="{{ route('admin.treasury.transfer-beneficiaries.verify', $beneficiary) }}"
                                              onsubmit="return confirm('Confirm that you have internally checked this beneficiary? This does not perform bank/provider verification.')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="rounded-lg bg-green-50 text-green-700 px-3 py-2 text-xs font-semibold hover:bg-green-100">
                                                Verify
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST"
                                          action="{{ route('admin.treasury.transfer-beneficiaries.toggle', $beneficiary) }}"
                                          onsubmit="return confirm('Change this beneficiary active status?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg bg-gray-100 text-gray-700 px-3 py-2 text-xs font-semibold hover:bg-gray-200">
                                            {{ $beneficiary->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <i data-lucide="users" class="h-8 w-8 text-gray-300 mx-auto mb-3"></i>
                                <p class="font-medium text-gray-700">No beneficiaries registered</p>
                                <p class="text-xs text-gray-500 mt-1">Add a bank account or wallet recipient above.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($beneficiaries->hasPages())
            <div class="p-5 border-t border-gray-100">
                {{ $beneficiaries->links() }}
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const type = document.getElementById('recipient_type');
    const bank = document.getElementById('bank_fields');
    const wallet = document.getElementById('wallet_fields');

    function updateRecipientFields() {
        const isBank = type.value === 'bank';
        bank.classList.toggle('hidden', !isBank);
        wallet.classList.toggle('hidden', isBank);

        bank.querySelectorAll('input').forEach(input => {
            input.disabled = !isBank;
        });

        wallet.querySelectorAll('input').forEach(input => {
            input.disabled = isBank;
        });
    }

    type.addEventListener('change', updateRecipientFields);
    updateRecipientFields();
});
</script>
@endsection
