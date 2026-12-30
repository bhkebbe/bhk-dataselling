@extends('layouts.admin')

@section('title', 'Supplier Plan Codes | BHK DataSelling')
@section('page-title', 'Supplier Plan Codes')
@section('description', 'Map this supplier’s actual network plan codes to BHK DataSelling voucher catalogue plans.')

@section('content')
<div class="min-h-screen bg-slate-50">
    <main class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.data-vouchers.suppliers.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                    <i data-lucide="arrow-left" class="inline h-4 w-4"></i> Back to suppliers
                </a>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">{{ $supplier->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">Supplier code: {{ $supplier->code }} · Manage the supplier’s actual plan codes.</p>
            </div>
            <a href="{{ route('admin.data-vouchers.plans.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                View plan catalogue
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">
                <p class="text-sm font-semibold">Please correct the following:</p>
                <ul class="mt-2 list-disc space-y-1 pl-6 text-sm">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        @if(!$supplier->is_active)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                This supplier is inactive. Activate it before adding new plan mappings. Existing mappings remain available for historical records.
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5">
                <h2 class="text-lg font-bold text-slate-900">Add supplier plan code</h2>
                <p class="mt-1 text-sm text-slate-500">Choose the matching BHK DataSelling catalogue plan and enter the exact code supplied by this provider.</p>
            </div>
            <form method="POST" action="{{ route('admin.data-vouchers.suppliers.plans.store', $supplier) }}" class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                @csrf
                <div class="md:col-span-2">
                    <label for="plan_id" class="mb-2 block text-sm font-semibold text-slate-700">BHK DataSelling catalogue plan *</label>
                    <select id="plan_id" name="plan_id" required {{ !$supplier->is_active ? 'disabled' : '' }} class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        <option value="">Select network and bundle</option>
                        @foreach($availablePlans as $plan)
                            <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>
                                {{ $plan->network }} — {{ $plan->plan_name }} — {{ $plan->validity }}
                            </option>
                        @endforeach
                    </select>
                    @if($availablePlans->isEmpty())
                        <p class="mt-2 text-xs text-amber-700">There are no active catalogue plans. Create plans in the catalogue first.</p>
                    @endif
                </div>
                <div>
                    <label for="supplier_code" class="mb-2 block text-sm font-semibold text-slate-700">Supplier plan/network code *</label>
                    <input id="supplier_code" name="supplier_code" value="{{ old('supplier_code') }}" required maxlength="80" {{ !$supplier->is_active ? 'disabled' : '' }} placeholder="Exact code from supplier documentation" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="notes" class="mb-2 block text-sm font-semibold text-slate-700">Internal notes</label>
                    <input id="notes" name="notes" value="{{ old('notes') }}" maxlength="2000" {{ !$supplier->is_active ? 'disabled' : '' }} placeholder="Optional supplier-specific details" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </div>
                <div class="flex justify-end md:col-span-2">
                    <button type="submit" {{ !$supplier->is_active || $availablePlans->isEmpty() ? 'disabled' : '' }} class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Add supplier mapping
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5">
                <h2 class="text-lg font-bold text-slate-900">Mapped plans</h2>
                <p class="mt-1 text-sm text-slate-500">Only active mappings should be used when importing or selecting stock from this supplier.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">BHK DataSelling plan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Supplier code</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-slate-500">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($supplier->planCodes as $mapping)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $mapping->plan?->network }} — {{ $mapping->plan?->plan_name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Validity: {{ $mapping->plan?->validity ?? '—' }}</p>
                                    @if($mapping->notes)<p class="mt-1 text-xs text-slate-500">{{ $mapping->notes }}</p>@endif
                                </td>
                                <td class="px-5 py-4 text-sm font-semibold text-slate-700">{{ $mapping->supplier_code }}</td>
                                <td class="px-5 py-4 text-center">
                                    @if($mapping->is_active)
                                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Active</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <details class="text-left">
                                            <summary class="cursor-pointer rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</summary>
                                            <div class="mt-2 w-[min(90vw,26rem)] rounded-xl border border-slate-200 bg-white p-4 text-left shadow-lg">
                                                <form method="POST" action="{{ route('admin.data-vouchers.suppliers.plans.update', [$supplier, $mapping]) }}" class="space-y-3">
                                                    @csrf
                                                    @method('PUT')
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Supplier code</label>
                                                        <input name="supplier_code" value="{{ $mapping->supplier_code }}" required maxlength="80" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Internal notes</label>
                                                        <textarea name="notes" rows="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $mapping->notes }}</textarea>
                                                    </div>
                                                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save changes</button>
                                                </form>
                                            </div>
                                        </details>
                                        <form method="POST" action="{{ route('admin.data-vouchers.suppliers.plans.toggle', [$supplier, $mapping]) }}" onsubmit="return confirm('Change this supplier plan mapping status?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border px-3 py-2 text-xs font-semibold {{ $mapping->is_active ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $mapping->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-12 text-center">
                                    <p class="font-semibold text-slate-700">No plan codes mapped yet</p>
                                    <p class="mt-1 text-sm text-slate-500">Add the first supplier-specific plan code above.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
@endsection
