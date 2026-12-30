@extends('layouts.admin')

@section('title', 'Voucher Plans | BHK DataSelling')
@section('page-title', 'Data Voucher Plans')
@section('description', 'Manage printable data voucher products and their selling prices.')

@section('content')
<div class="min-h-screen bg-slate-50">
    <main class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-sm">
                    <i data-lucide="package" class="h-6 w-6"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Data Voucher Plans</h1>
                    <p class="mt-1 text-sm text-slate-500">Configure the products used for genuine printed data vouchers.</p>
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
                <p class="text-sm text-slate-500">Total voucher plans</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($products->total()) }}</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Active plans on this page</p>
                <p class="mt-2 text-3xl font-bold text-emerald-700">{{ number_format($products->getCollection()->where('is_active', true)->count()) }}</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Vouchers across plans on this page</p>
                <p class="mt-2 text-3xl font-bold text-indigo-700">{{ number_format($products->getCollection()->sum('vouchers_count')) }}</p>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5">
                <h2 class="text-lg font-bold text-slate-900">Register a voucher plan</h2>
                <p class="mt-1 text-sm text-slate-500">Set the network, plan details and customer selling price. This price is independent of ordinary data bundle pricing.</p>
            </div>

            <form method="POST" action="{{ route('admin.data-vouchers.products.store') }}" class="space-y-5 p-5 sm:p-6">
                @csrf

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="plan_id" class="mb-2 block text-sm font-semibold text-slate-700">Voucher catalogue plan *</label>
                        <select id="plan_id" name="plan_id" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                            <option value="">Select network and bundle</option>
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>
                                    {{ $plan->network }} — {{ $plan->plan_name }} ({{ $plan->validity ?: 'Validity not specified' }})
                                </option>
                            @endforeach
                        </select>
                        @error('plan_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        @if($plans->isEmpty())
                            <p class="mt-2 text-sm text-amber-700">
                                No active catalogue plans are available.
                                <a href="{{ route('admin.data-vouchers.plans.index') }}" class="font-semibold underline">Create a catalogue plan first</a>.
                            </p>
                        @else
                            <p class="mt-1 text-xs text-slate-400">Network, bundle name and validity are taken directly from the selected catalogue plan.</p>
                        @endif
                    </div>

                    <div>
                        <label for="selling_price" class="mb-2 block text-sm font-semibold text-slate-700">Customer selling price (₦) *</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-500">₦</span>
                            <input id="selling_price" name="selling_price" type="number" min="0" max="9999999999999.99"
                                   step="0.01" value="{{ old('selling_price') }}" required
                                   placeholder="1000.00"
                                   class="w-full rounded-xl border border-slate-300 py-3 pl-9 pr-4 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        </div>
                        @error('selling_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        <p class="mt-1 text-xs text-slate-400">Physical voucher acquisition cost is recorded when stock is imported. AccessVTU cost is configured separately below for WhatsApp fulfilment.</p>
                    </div>

                    <div>
                        <label for="accessvtu_variation_id" class="mb-2 block text-sm font-semibold text-slate-700">AccessVTU variation ID</label>
                        <input id="accessvtu_variation_id" name="accessvtu_variation_id"
                               type="number" min="1" step="1"
                               value="{{ old('accessvtu_variation_id') }}"
                               placeholder="e.g. 112"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        @error('accessvtu_variation_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="accessvtu_provider_cost" class="mb-2 block text-sm font-semibold text-slate-700">Expected AccessVTU provider cost (₦)</label>
                        <input id="accessvtu_provider_cost" name="accessvtu_provider_cost"
                               type="number" min="0" max="9999999999999.99" step="0.01"
                               value="{{ old('accessvtu_provider_cost') }}"
                               placeholder="e.g. 399.00"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        @error('accessvtu_provider_cost')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="md:col-span-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                        Optional for physical voucher products. Supply both fields together when this product is configured for AccessVTU WhatsApp redemption. The provider cost is an expected cost and must be verified before fulfilment.
                    </div>

                    <div class="md:col-span-2">
                        <label for="description" class="mb-2 block text-sm font-semibold text-slate-700">Description</label>
                        <textarea id="description" name="description" rows="3" maxlength="2000"
                                  placeholder="Optional product details"
                                  class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">{{ old('description') }}</textarea>
                        @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                        <i data-lucide="plus" class="h-4 w-4"></i> Add voucher plan
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5">
                <h2 class="text-lg font-bold text-slate-900">Voucher plan directory</h2>
                <p class="mt-1 text-sm text-slate-500">Manage selling prices and availability. Deactivating a plan does not remove its existing batches, vouchers or sales.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Voucher plan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Network</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Selling price</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-slate-500">Batches</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-slate-500">Vouchers</th>
                            <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-slate-500">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse($products as $product)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $product->plan_name }}</p>
                                    @if($product->validity)
                                        <p class="mt-1 text-xs text-slate-500">Validity: {{ $product->validity }}</p>
                                    @endif
                                    @if($product->network_code)
                                        <p class="mt-1 text-xs text-slate-400">Code: {{ $product->network_code }}</p>
                                    @endif
                                    @if($product->accessvtu_variation_id !== null)
                                        <p class="mt-1 text-xs font-medium text-indigo-700">
                                            AccessVTU variation: {{ $product->accessvtu_variation_id }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Expected provider cost: ₦{{ number_format((float) $product->accessvtu_provider_cost, 2) }}
                                        </p>
                                    @endif
                                    @if($product->creator)
                                        <p class="mt-1 text-xs text-slate-400">Added by {{ $product->creator->name }}</p>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-sm font-medium text-slate-700">
                                    {{ $product->network }}
                                </td>

                                <td class="px-5 py-4 text-right text-sm font-bold text-slate-900">
                                    ₦{{ number_format((float) $product->selling_price, 2) }}
                                </td>

                                <td class="px-5 py-4 text-center text-sm font-semibold text-slate-700">
                                    {{ number_format($product->batches_count) }}
                                </td>

                                <td class="px-5 py-4 text-center text-sm font-semibold text-slate-700">
                                    {{ number_format($product->vouchers_count) }}
                                </td>

                                <td class="px-5 py-4 text-center">
                                    @if($product->is_active)
                                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Active</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Inactive</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <details class="text-left">
                                            <summary class="cursor-pointer list-none rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                Edit plan
                                            </summary>

                                            <div class="mt-2 w-[min(90vw,30rem)] rounded-xl border border-slate-200 bg-white p-4 text-left shadow-lg">
                                                <form method="POST" action="{{ route('admin.data-vouchers.products.update', $product) }}" class="space-y-3">
                                                    @csrf
                                                    @method('PUT')

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Voucher catalogue plan</label>
                                                        <select name="plan_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                                            @foreach($plans as $plan)
                                                                <option value="{{ $plan->id }}" @selected((int) $product->plan_id === (int) $plan->id)>
                                                                    {{ $plan->network }} — {{ $plan->plan_name }} ({{ $plan->validity ?: 'Validity not specified' }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        @if($product->batches_count > 0 || $product->vouchers_count > 0)
                                                            <p class="mt-1 text-xs text-amber-700">Products with existing stock or sales history cannot be moved to another catalogue plan.</p>
                                                        @endif
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Selling price (₦)</label>
                                                        <input name="selling_price" type="number" min="0" max="9999999999999.99" step="0.01" value="{{ $product->selling_price }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">AccessVTU variation ID</label>
                                                        <input name="accessvtu_variation_id" type="number" min="1" step="1"
                                                               value="{{ $product->accessvtu_variation_id }}"
                                                               placeholder="e.g. 112"
                                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                        @error('accessvtu_variation_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Expected AccessVTU provider cost (₦)</label>
                                                        <input name="accessvtu_provider_cost" type="number" min="0" max="9999999999999.99" step="0.01"
                                                               value="{{ $product->accessvtu_provider_cost }}"
                                                               placeholder="e.g. 399.00"
                                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                        @error('accessvtu_provider_cost')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                                    </div>

                                                    <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                                                        Leave both fields empty for physical-only products. AccessVTU mappings must be configured as a pair.
                                                    </p>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-600">Description</label>
                                                        <textarea name="description" rows="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $product->description }}</textarea>
                                                    </div>

                                                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                                                        Save changes
                                                    </button>
                                                </form>
                                            </div>
                                        </details>

                                        <form method="POST" action="{{ route('admin.data-vouchers.products.toggle', $product) }}"
                                              onsubmit="return confirm('Are you sure you want to {{ $product->is_active ? 'deactivate' : 'activate' }} this voucher plan? Existing stock and sales will be preserved.');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border px-3 py-2 text-xs font-semibold {{ $product->is_active ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $product->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="package-open" class="h-6 w-6"></i>
                                    </div>
                                    <p class="mt-3 font-semibold text-slate-800">No voucher plans found</p>
                                    <p class="mt-1 text-sm text-slate-500">Register your first voucher plan using the form above.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($products->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $products->links() }}
                </div>
            @endif
        </section>

    </main>
</div>



@endsection
