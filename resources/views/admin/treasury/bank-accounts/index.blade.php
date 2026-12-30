@extends('layouts.admin')

@section('title', 'Company Bank Accounts | BHK DataSelling')
@section('page-title', 'Company Bank Accounts')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div>
            <h1 class="text-2xl font-bold text-slate-900">Company Bank Accounts</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage company bank accounts and their individual General Ledger accounts.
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

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Register Bank Account</h2>
            <p class="mb-5 mt-1 text-sm text-slate-500">
                Account numbers are encrypted before storage. Only the last four digits are displayed.
            </p>

            <form method="POST" action="{{ route('admin.treasury.bank-accounts.store') }}"
                  class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @csrf

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Bank Name</label>
                    <input name="bank_name" value="{{ old('bank_name') }}" required maxlength="150"
                           class="w-full rounded-xl border-slate-300" placeholder="e.g. First Bank">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Account Name</label>
                    <input name="account_name" value="{{ old('account_name') }}" required maxlength="150"
                           class="w-full rounded-xl border-slate-300" placeholder="Company account name">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Account Number</label>
                    <input name="account_number" value="{{ old('account_number') }}" required
                           inputmode="numeric" autocomplete="off" maxlength="10" minlength="10"
                           pattern="[0-9]{10}" class="w-full rounded-xl border-slate-300"
                           placeholder="10-digit account number">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Account Type</label>
                    <select name="account_type" class="w-full rounded-xl border-slate-300">
                        <option value="">Select account type</option>
                        <option value="current">Current</option>
                        <option value="savings">Savings</option>
                        <option value="corporate">Corporate</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Notes</label>
                    <textarea name="notes" rows="2" maxlength="2000"
                              class="w-full rounded-xl border-slate-300"
                              placeholder="Optional internal notes">{{ old('notes') }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_primary" value="1"
                               class="rounded border-slate-300">
                        Set as primary NGN bank account
                    </label>
                </div>

                <div class="md:col-span-2">
                    <button type="submit"
                            class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">
                        Register Bank Account
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Registered Bank Accounts</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Account history is retained. Accounts cannot be deleted through this interface.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Bank / Account</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Account Number</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Ledger</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Transactions</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                    @forelse($accounts as $account)
                        <tr>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">{{ $account->bank_name }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $account->account_name }}</div>
                                @if($account->is_primary)
                                    <span class="mt-2 inline-flex rounded-full bg-indigo-50 px-2 py-1 text-xs font-bold text-indigo-700">
                                        Primary account
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 font-mono text-sm text-slate-700">
                                ****{{ $account->account_number_last4 }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-mono text-sm font-bold text-slate-800">
                                    {{ $account->chartOfAccount?->account_code ?? 'Unmapped' }}
                                </div>
                                <div class="text-xs text-slate-500">
                                    {{ $account->chartOfAccount?->account_name }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-sm text-slate-700">
                                {{ number_format($account->transactions_count) }}
                            </td>

                            <td class="px-5 py-4">
                                @if($account->is_active)
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Active</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">Inactive</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right">
                                <details class="inline-block text-left">
                                    <summary class="cursor-pointer rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700">
                                        Manage
                                    </summary>

                                    <div class="mt-3 w-72 rounded-xl border border-slate-200 bg-white p-4 shadow-lg">
                                        <form method="POST"
                                              action="{{ route('admin.treasury.bank-accounts.update', $account) }}"
                                              class="space-y-3">
                                            @csrf
                                            @method('PUT')

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Bank Name</label>
                                                <input name="bank_name" value="{{ $account->bank_name }}" required
                                                       maxlength="150" class="w-full rounded-lg border-slate-300 text-sm">
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Account Name</label>
                                                <input name="account_name" value="{{ $account->account_name }}" required
                                                       maxlength="150" class="w-full rounded-lg border-slate-300 text-sm">
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">
                                                    Replace Account Number (optional)
                                                </label>
                                                <input name="account_number" type="password" inputmode="numeric"
                                                       autocomplete="new-password" maxlength="10" minlength="10"
                                                       pattern="[0-9]{10}"
                                                       class="w-full rounded-lg border-slate-300 text-sm"
                                                       placeholder="Leave blank to retain">
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Account Type</label>
                                                <input name="account_type" value="{{ $account->account_type }}"
                                                       maxlength="30" class="w-full rounded-lg border-slate-300 text-sm">
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Notes</label>
                                                <textarea name="notes" rows="2" maxlength="2000"
                                                          class="w-full rounded-lg border-slate-300 text-sm">{{ $account->notes }}</textarea>
                                            </div>

                                            <button class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm font-bold text-white">
                                                Save Changes
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('admin.treasury.bank-accounts.toggle', $account) }}"
                                              class="mt-3"
                                              onsubmit="return confirm('Change this bank account status?')">
                                            @csrf
                                            @method('PATCH')
                                            <button class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700">
                                                {{ $account->is_active ? 'Deactivate Account' : 'Activate Account' }}
                                            </button>
                                        </form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">
                                No company bank accounts have been registered.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 p-5">
                {{ $accounts->links() }}
            </div>
        </section>
    </div>
</div>
@endsection
