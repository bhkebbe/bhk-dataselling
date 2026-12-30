@extends('layouts.admin')

@section('title', 'Voucher Plan Catalogue | BHK DataSelling')
@section('page-title', 'Voucher Plan Catalogue')
@section('description', 'Manage reusable network, bundle and validity definitions.')

@section('content')
<div class="min-h-screen bg-slate-50">
    <main class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-white">
                    <i data-lucide="book-open" class="h-6 w-6"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Voucher Plan Catalogue</h1>
                    <p class="mt-1 text-sm text-slate-500">Define each network bundle once, then map it to one or more suppliers.</p>
                </div>
            </div>
            <a href="{{ route('admin.data-vouchers.products.index') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <i data-lucide="package" class="h-4 w-4"></i> Voucher Products
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">
                <p class="text-sm font-semibold">Please correct the following:</p>
                <ul class="mt-2 list-disc space-y-1 pl-6 text-sm">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Catalogue definitions</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($plans->total()) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Active on this page</p>
                <p class="mt-2 text-3xl font-bold text-emerald-700">{{ number_format($plans->getCollection()->where('is_active', true)->count()) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Supplier mappings on this page</p>
                <p class="mt-2 text-3xl font-bold text-indigo-700">{{ number_format($plans->getCollection()->sum('supplier_codes_count')) }}</p>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5">
                <h2 class="text-lg font-bold text-slate-900">Add catalogue plan</h2>
                <p class="mt-1 text-sm text-slate-500">Create a unique network, bundle name and validity combination. Supplier codes are managed separately.</p>
            </div>
            <form method="POST" action="{{ route('admin.data-vouchers.plans.store') }}" class="space-y-5 p-5 sm:p-6">
                @csrf
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="network" class="mb-2 block text-sm font-semibold text-slate-700">Network *</label>
                        <select id="network" name="network" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                            <option value="">Select network</option>
                            @foreach(['MTN', 'Glo', 'Airtel', '9mobile'] as $network)
                                <option value="{{ $network }}" @selected(old('network') === $network)>{{ $network }}</option>
                            @endforeach
                        </select>
                        @error('network')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="plan_name" class="mb-2 block text-sm font-semibold text-slate-700">Voucher plan name *</label>
                        <input id="plan_name" name="plan_name" value="{{ old('plan_name') }}" required maxlength="150"
                               placeholder="e.g. 110MB, 1GB, 3GB"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        @error('plan_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="validity" class="mb-2 block text-sm font-semibold text-slate-700">Validity *</label>
                        <input id="validity" name="validity" value="{{ old('validity') }}" required maxlength="100"
                               placeholder="e.g. 1 Day, 7 Days, 30 Days"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        @error('validity')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="description" class="mb-2 block text-sm font-semibold text-slate-700">Description</label>
                        <textarea id="description" name="description" rows="2" maxlength="2000"
                                  placeholder="Optional details about this bundle"
                                  class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">{{ old('description') }}</textarea>
                        @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                        <i data-lucide="plus" class="h-4 w-4"></i> Add catalogue plan
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5">
                <h2 class="text-lg font-bold text-slate-900">Catalogue directory</h2>
                <p class="mt-1 text-sm text-slate-500">Plans already linked to products or suppliers cannot have their identity changed. Deactivation preserves existing records.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Plan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Network</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-slate-500">Products</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-slate-500">Supplier codes</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-slate-500">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($plans as $plan)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $plan->plan_name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Validity: {{ $plan->validity }}</p>
                                    @if($plan->description)
                                        <p class="mt-1 max-w-sm text-xs text-slate-500">{{ $plan->description }}</p>
                                    @endif
                                    @if($plan->creator)
                                        <p class="mt-1 text-xs text-slate-400">Added by {{ $plan->creator->name }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm font-semibold text-slate-700">{{ $plan->network }}</td>
                                <td class="px-5 py-4 text-center text-sm font-semibold text-slate-700">{{ number_format($plan->products_count) }}</td>
                                <td class="px-5 py-4 text-center text-sm font-semibold text-slate-700">{{ number_format($plan->supplier_codes_count) }}</td>
                                <td class="px-5 py-4 text-center">
                                    @if($plan->is_active)
                                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Active</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <details class="text-left">
                                            <summary class="cursor-pointer list-none rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</summary>
                                            <div class="mt-2 w-[min(90vw,28rem)] rounded-xl border border-slate-200 bg-white p-4 text-left shadow-lg">
                                                <form method="POST" action="{{ route('admin.data-vouchers.plans.update', $plan) }}" class="space-y-3">
                                                    @csrf
                                                    @method('PUT')
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Network</label>
                                                        <select name="network" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                                            @foreach(['MTN', 'Glo', 'Airtel', '9mobile'] as $network)
                                                                <option value="{{ $network }}" @selected($plan->network === $network)>{{ $network }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Plan name</label>
                                                        <input name="plan_name" value="{{ $plan->plan_name }}" required maxlength="150" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Validity</label>
                                                        <input name="validity" value="{{ $plan->validity }}" required maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Description</label>
                                                        <textarea name="description" rows="2" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $plan->description }}</textarea>
                                                    </div>
                                                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save changes</button>
                                                </form>
                                            </div>
                                        </details>
                                        <form method="POST" action="{{ route('admin.data-vouchers.plans.toggle', $plan) }}"
                                              onsubmit="return confirm('Are you sure you want to {{ $plan->is_active ? 'deactivate' : 'activate' }} this catalogue plan?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border px-3 py-2 text-xs font-semibold {{ $plan->is_active ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $plan->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <i data-lucide="book-open" class="mx-auto h-8 w-8 text-slate-400"></i>
                                    <p class="mt-3 font-semibold text-slate-800">No catalogue plans yet</p>
                                    <p class="mt-1 text-sm text-slate-500">Add your first network bundle definition above.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($plans->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $plans->links() }}</div>
            @endif
        </section>
    </main>
</div>
@endsection
