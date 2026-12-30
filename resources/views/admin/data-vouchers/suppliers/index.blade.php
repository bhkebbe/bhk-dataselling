@extends('layouts.admin')

@section('title', 'Voucher Suppliers | BHK DataSelling')
@section('page-title', 'Voucher Suppliers')
@section('description', 'Manage suppliers of genuine data voucher PIN inventory.')

@section('content')
<div class="min-h-screen bg-slate-50">
    <main class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-sm">
                    <i data-lucide="truck" class="h-6 w-6"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Voucher Suppliers</h1>
                    <p class="mt-1 text-sm text-slate-500">Manage genuine data voucher PIN suppliers.</p>
                </div>
            </div>
            <a href="{{ route('admin.data-vouchers.index') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i> Voucher Inventory
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">
                <p class="text-sm font-semibold">Please correct the following:</p>
                <ul class="mt-2 list-disc space-y-1 pl-6 text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Total suppliers</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($suppliers->total()) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Active suppliers on this page</p>
                <p class="mt-2 text-3xl font-bold text-emerald-700">{{ number_format($suppliers->getCollection()->where('is_active', true)->count()) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Batches on this page</p>
                <p class="mt-2 text-3xl font-bold text-indigo-700">{{ number_format($suppliers->getCollection()->sum('batches_count')) }}</p>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5">
                <h2 class="text-lg font-bold text-slate-900">Register a supplier</h2>
                <p class="mt-1 text-sm text-slate-500">Enter the supplier's official details.</p>
            </div>

            <form method="POST" action="{{ route('admin.data-vouchers.suppliers.store') }}" class="space-y-5 p-5 sm:p-6">
                @csrf

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">Supplier name *</label>
                        <input id="name" name="name" value="{{ old('name') }}" required maxlength="150"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="code" class="mb-2 block text-sm font-semibold text-slate-700">Unique supplier code *</label>
                        <input id="code" name="code" value="{{ old('code') }}" required maxlength="60"
                               pattern="[A-Za-z0-9_-]+" placeholder="e.g. ABC-DIGITAL"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm uppercase outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        @error('code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="contact_person" class="mb-2 block text-sm font-semibold text-slate-700">Contact person</label>
                        <input id="contact_person" name="contact_person" value="{{ old('contact_person') }}" maxlength="150"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    </div>

                    <div>
                        <label for="phone" class="mb-2 block text-sm font-semibold text-slate-700">Phone number</label>
                        <input id="phone" name="phone" value="{{ old('phone') }}" maxlength="30"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    </div>

                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="150"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    </div>

                    <div>
                        <label for="address" class="mb-2 block text-sm font-semibold text-slate-700">Address</label>
                        <input id="address" name="address" value="{{ old('address') }}" maxlength="1000"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    </div>

                    <div class="md:col-span-2">
                        <label for="notes" class="mb-2 block text-sm font-semibold text-slate-700">Internal notes</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="2000"
                                  class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                        <i data-lucide="plus" class="h-4 w-4"></i> Add supplier
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5">
                <h2 class="text-lg font-bold text-slate-900">Supplier directory</h2>
                <p class="mt-1 text-sm text-slate-500">Inactive suppliers remain visible for historical records.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Supplier</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Contact</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-slate-500">Batches</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-slate-500">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse($suppliers as $supplier)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $supplier->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Code: {{ $supplier->code }}</p>
                                    @if($supplier->creator)
                                        <p class="mt-1 text-xs text-slate-400">Added by {{ $supplier->creator->name }}</p>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-sm text-slate-600">
                                    @if($supplier->contact_person)<p>{{ $supplier->contact_person }}</p>@endif
                                    @if($supplier->phone)<p class="mt-1">{{ $supplier->phone }}</p>@endif
                                    @if($supplier->email)<p class="mt-1">{{ $supplier->email }}</p>@endif
                                    @if(!$supplier->contact_person && !$supplier->phone && !$supplier->email)
                                        <span class="text-slate-400">No contact details</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-center text-sm font-semibold text-slate-700">
                                    {{ number_format($supplier->batches_count) }}
                                </td>

                                <td class="px-5 py-4 text-center">
                                    @if($supplier->is_active)
                                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Active</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Inactive</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('admin.data-vouchers.suppliers.plans.index', $supplier) }}"
                                           class="rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">
                                            Manage plan codes
                                        </a>
                                        <details class="text-left">
                                            <summary class="cursor-pointer list-none rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                Edit details
                                            </summary>

                                            <div class="mt-2 w-[min(90vw,28rem)] rounded-xl border border-slate-200 bg-white p-4 text-left shadow-lg">
                                                <form method="POST" action="{{ route('admin.data-vouchers.suppliers.update', $supplier) }}" class="space-y-3">
                                                    @csrf
                                                    @method('PUT')

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Supplier name</label>
                                                        <input name="name" value="{{ $supplier->name }}" required maxlength="150" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Supplier code</label>
                                                        <input name="code" value="{{ $supplier->code }}" required maxlength="60" pattern="[A-Za-z0-9_-]+" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Contact person</label>
                                                        <input name="contact_person" value="{{ $supplier->contact_person }}" maxlength="150" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Phone</label>
                                                        <input name="phone" value="{{ $supplier->phone }}" maxlength="30" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Email</label>
                                                        <input name="email" type="email" value="{{ $supplier->email }}" maxlength="150" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Address</label>
                                                        <input name="address" value="{{ $supplier->address }}" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Internal notes</label>
                                                        <textarea name="notes" rows="2" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $supplier->notes }}</textarea>
                                                    </div>

                                                    <button class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                                                        Save changes
                                                    </button>
                                                </form>
                                            </div>
                                        </details>

                                        <form method="POST" action="{{ route('admin.data-vouchers.suppliers.toggle', $supplier) }}"
                                              onsubmit="return confirm('Are you sure you want to {{ $supplier->is_active ? 'deactivate' : 'activate' }} this supplier?');">
                                            @csrf
                                            @method('PATCH')
                                            <button class="rounded-lg border px-3 py-2 text-xs font-semibold {{ $supplier->is_active ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $supplier->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center">
                                    <i data-lucide="truck" class="mx-auto h-8 w-8 text-slate-300"></i>
                                    <p class="mt-3 font-semibold text-slate-700">No suppliers registered</p>
                                    <p class="mt-1 text-sm text-slate-500">Add your first supplier using the form above.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($suppliers->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $suppliers->links() }}
                </div>
            @endif
        </section>
    </main>
</div>
@endsection
