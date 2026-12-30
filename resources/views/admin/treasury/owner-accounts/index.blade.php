@extends('layouts.admin')

@section('title', 'Owner Accounts | BHK DataSelling')
@section('page-title', 'Owner Accounts')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

        <div>
            <h1 class="text-2xl font-bold text-slate-900">Owner Accounts</h1>
            <p class="mt-1 text-sm text-slate-500">
                Register and manage owners whose advances, repayments and other transactions
                will be recorded separately in the Treasury ledger.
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
            <h2 class="text-lg font-bold text-slate-900">Register Owner</h2>
            <p class="mb-5 mt-1 text-sm text-slate-500">
                This creates an owner record only. It does not record a loan or change any account balance.
            </p>

            <form method="POST"
                  action="{{ route('admin.treasury.owner-accounts.store') }}"
                  class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @csrf

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Owner Name</label>
                    <input name="owner_name" value="{{ old('owner_name') }}" required maxlength="150"
                           class="w-full rounded-xl border-slate-300"
                           placeholder="Full name or registered owner name">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}" maxlength="150"
                           class="w-full rounded-xl border-slate-300"
                           placeholder="Optional email address">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Phone Number</label>
                    <input name="phone" value="{{ old('phone') }}" maxlength="30"
                           class="w-full rounded-xl border-slate-300"
                           placeholder="Optional phone number">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Currency</label>
                    <input value="NGN — Nigerian Naira" disabled
                           class="w-full rounded-xl border-slate-200 bg-slate-100 text-slate-600">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Internal Notes</label>
                    <textarea name="notes" rows="3" maxlength="2000"
                              class="w-full rounded-xl border-slate-300"
                              placeholder="Optional internal notes">{{ old('notes') }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <button type="submit"
                            class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">
                        Register Owner
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Registered Owners</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Owner records are retained for audit history and cannot be deleted here.
                </p>

                <form method="GET" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <input name="search" value="{{ request('search') }}"
                           class="rounded-xl border-slate-300 text-sm"
                           placeholder="Search name, email or phone">

                    <select name="status" class="rounded-xl border-slate-300 text-sm">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>

                    <div class="flex gap-2">
                        <button class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-semibold text-white">
                            Filter
                        </button>
                        <a href="{{ route('admin.treasury.owner-accounts.index') }}"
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
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Owner</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Contact</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Currency</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Transactions</th>
                            <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                    @forelse($accounts as $account)
                        <tr>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">{{ $account->owner_name }}</div>
                                <div class="mt-1 text-xs text-slate-500">
                                    Owner #{{ $account->id }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-sm text-slate-700">
                                <div>{{ $account->email ?: 'No email supplied' }}</div>
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $account->phone ?: 'No phone supplied' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-sm font-semibold text-slate-700">
                                {{ $account->currency }}
                            </td>

                            <td class="px-5 py-4 text-sm text-slate-700">
                                {{ number_format($account->transactions_count) }}
                            </td>

                            <td class="px-5 py-4">
                                @if($account->status === 'active')
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right">
                                <details class="inline-block text-left">
                                    <summary class="cursor-pointer rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700">
                                        Manage
                                    </summary>

                                    <div class="mt-3 w-72 rounded-xl border border-slate-200 bg-white p-4 shadow-lg">
                                        <form method="POST"
                                              action="{{ route('admin.treasury.owner-accounts.update', $account) }}"
                                              class="space-y-3">
                                            @csrf
                                            @method('PUT')

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Owner Name</label>
                                                <input name="owner_name" value="{{ $account->owner_name }}"
                                                       required maxlength="150"
                                                       class="w-full rounded-lg border-slate-300 text-sm">
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Email</label>
                                                <input type="email" name="email" value="{{ $account->email }}"
                                                       maxlength="150"
                                                       class="w-full rounded-lg border-slate-300 text-sm">
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Phone</label>
                                                <input name="phone" value="{{ $account->phone }}"
                                                       maxlength="30"
                                                       class="w-full rounded-lg border-slate-300 text-sm">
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
                                              action="{{ route('admin.treasury.owner-accounts.toggle', $account) }}"
                                              class="mt-3"
                                              onsubmit="return confirm('Change this owner account status?')">
                                            @csrf
                                            @method('PATCH')
                                            <button class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700">
                                                {{ $account->status === 'active' ? 'Deactivate Owner' : 'Activate Owner' }}
                                            </button>
                                        </form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">
                                No owner accounts have been registered.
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
