@extends('layouts.admin')

@section('title', 'E-PIN Supplier Management')
@section('page-title', 'E-PIN Supplier Management')

@section('content')
<div class="space-y-6">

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
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Supplier connections</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Manage supplier availability and retrieve their current E-PIN catalogues.
                </p>
            </div>
            <a href="{{ route('admin.epin-suppliers.purchases.index') }}"
               class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Purchase history
            </a>
        </div>

        <div class="mt-5 grid gap-4 md:grid-cols-2">
            @forelse($providers as $provider)
                <div class="rounded-xl border border-gray-200 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $provider->name }}</h3>
                            <p class="mt-1 text-xs text-gray-500">
                                {{ strtoupper($provider->code) }}
                            </p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold
                            {{ $provider->is_enabled ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ $provider->is_enabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <p class="text-gray-500">Health</p>
                            <p class="font-medium text-gray-800">{{ ucfirst($provider->health_status ?? 'Unknown') }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Mappings</p>
                            <p class="font-medium text-gray-800">{{ $provider->epin_supplier_mappings_count }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Supplier purchases</p>
                            <p class="font-medium text-gray-800">{{ $provider->epin_supplier_purchases_count }}</p>
                        </div>
                    </div>

                    <form method="POST"
                          action="{{ route('admin.epin-suppliers.catalogue', $provider) }}"
                          class="mt-4">
                        @csrf
                        <button type="submit"
                                class="w-full rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                            Refresh supplier catalogue
                        </button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-gray-500">No supported supplier providers were found.</p>
            @endforelse
        </div>
    </div>

    @if(is_array($catalogue))
        <div class="rounded-2xl border border-indigo-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Retrieved supplier catalogue</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Select an item below to prepare a product mapping.
                    </p>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                    {{ count($catalogue) }} items
                </span>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th class="px-3 py-3">Supplier product</th>
                            <th class="px-3 py-3">Product code</th>
                            <th class="px-3 py-3">Service code</th>
                            <th class="px-3 py-3">Variation code</th>
                            <th class="px-3 py-3 text-right">Supplier cost</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($catalogue as $item)
                            @if(is_array($item))
                                <tr>
                                    <td class="px-3 py-3 font-medium text-gray-800">
                                        {{ $item['supplier_product_name'] ?? 'Unnamed product' }}
                                    </td>
                                    <td class="px-3 py-3 text-gray-600">
                                        {{ $item['supplier_product_code'] ?? '—' }}
                                    </td>
                                    <td class="px-3 py-3 text-gray-600">
                                        {{ $item['supplier_service_code'] ?? '—' }}
                                    </td>
                                    <td class="px-3 py-3 text-gray-600">
                                        {{ $item['supplier_variation_code'] ?? '—' }}
                                    </td>
                                    <td class="px-3 py-3 text-right font-semibold text-gray-900">
                                        {{ $item['currency'] ?? 'NGN' }}
                                        {{ number_format((float) ($item['unit_cost'] ?? 0), 2) }}
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900">Create supplier mapping</h2>
        <p class="mt-1 text-sm text-gray-500">
            Connect one supplier product to its matching BHK E-PIN product.
            New mappings are inactive until reviewed and activated.
        </p>

        <form method="POST" action="{{ route('admin.epin-suppliers.mappings.store') }}"
              class="mt-5 grid gap-4 md:grid-cols-2">
            @csrf

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Supplier</label>
                <select name="provider_id" required
                        class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Select supplier</option>
                    @foreach($providers as $provider)
                        <option value="{{ $provider->id }}" @selected(old('provider_id') == $provider->id)>
                            {{ $provider->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">BHK E-PIN product</label>
                <select name="epin_product_id" required
                        class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Select BHK product</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected(old('epin_product_id') == $product->id)>
                            {{ $product->name }} ({{ $product->sku }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Supplier product code</label>
                <input name="supplier_product_code" value="{{ old('supplier_product_code') }}"
                       maxlength="100" required
                       class="w-full rounded-lg border-gray-300 text-sm"
                       placeholder="Supplier product or variation code">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Supplier service code</label>
                <input name="supplier_service_code" value="{{ old('supplier_service_code') }}"
                       maxlength="100"
                       class="w-full rounded-lg border-gray-300 text-sm"
                       placeholder="Required for VTpass">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Supplier variation code</label>
                <input name="supplier_variation_code" value="{{ old('supplier_variation_code') }}"
                       maxlength="100"
                       class="w-full rounded-lg border-gray-300 text-sm"
                       placeholder="Required for VTpass">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Supplier product name</label>
                <input name="supplier_product_name" value="{{ old('supplier_product_name') }}"
                       maxlength="150" required
                       class="w-full rounded-lg border-gray-300 text-sm"
                       placeholder="Exact supplier catalogue name">
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Save inactive mapping
                </button>
            </div>
        </form>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900">Existing supplier mappings</h2>
        <p class="mt-1 text-sm text-gray-500">
            Review supplier identifiers, update mappings and control purchasing availability.
        </p>

        <div class="mt-5 space-y-5">
            @forelse($mappings as $mapping)
                <div class="rounded-xl border border-gray-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="font-semibold text-gray-900">
                                {{ $mapping->product->name ?? 'Product unavailable' }}
                            </h3>
                            <p class="text-xs text-gray-500">
                                {{ $mapping->provider->name ?? 'Supplier unavailable' }}
                            </p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold
                            {{ $mapping->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ $mapping->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <form method="POST"
                          action="{{ route('admin.epin-suppliers.mappings.update', $mapping) }}"
                          class="mt-4 grid gap-3 md:grid-cols-2">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Product code</label>
                            <input name="supplier_product_code"
                                   value="{{ $mapping->supplier_product_code }}"
                                   maxlength="100" required
                                   class="w-full rounded-lg border-gray-300 text-sm">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Product name</label>
                            <input name="supplier_product_name"
                                   value="{{ $mapping->supplier_product_name }}"
                                   maxlength="150" required
                                   class="w-full rounded-lg border-gray-300 text-sm">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Service code</label>
                            <input name="supplier_service_code"
                                   value="{{ $mapping->supplier_service_code }}"
                                   maxlength="100"
                                   class="w-full rounded-lg border-gray-300 text-sm">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Variation code</label>
                            <input name="supplier_variation_code"
                                   value="{{ $mapping->supplier_variation_code }}"
                                   maxlength="100"
                                   class="w-full rounded-lg border-gray-300 text-sm">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Last supplier cost</label>
                            <p class="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700">
                                {{ $mapping->currency }} {{ $mapping->last_unit_cost !== null ? number_format((float) $mapping->last_unit_cost, 2) : 'Not checked' }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Last successful price check</label>
                            <p class="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700">
                                {{ $mapping->last_price_checked_at
                                    ? $mapping->last_price_checked_at->timezone('Africa/Lagos')->format('d M Y, h:i A')
                                    : 'Never checked' }}
                            </p>
                        </div>

                        @php
                            $sellingPrice = (float) ($mapping->product?->unit_price ?? 0);
                            $supplierCost = $mapping->last_unit_cost !== null
                                ? (float) $mapping->last_unit_cost
                                : null;
                            $hasVerifiedPrice = $supplierCost !== null && $supplierCost > 0;
                            $grossMargin = $hasVerifiedPrice
                                ? $sellingPrice - $supplierCost
                                : null;
                            $marginPercentage = $hasVerifiedPrice && $sellingPrice > 0
                                ? ($grossMargin / $sellingPrice) * 100
                                : null;
                            $priceIsStale = !$mapping->last_price_checked_at
                                || $mapping->last_price_checked_at->lt(now()->subHours(24));
                        @endphp

                        <div class="md:col-span-2 rounded-xl border border-gray-200 bg-white p-4">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-sm font-semibold text-gray-800">
                                    Supplier pricing comparison
                                </h4>
                                @if(!$hasVerifiedPrice)
                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                        Price not verified
                                    </span>
                                @elseif($priceIsStale)
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                        Price check is stale
                                    </span>
                                @else
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">
                                        Price recently verified
                                    </span>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div class="rounded-lg bg-gray-50 p-3">
                                    <p class="text-xs text-gray-500">BHK selling price</p>
                                    <p class="mt-1 text-lg font-bold text-gray-900">
                                        NGN {{ number_format($sellingPrice, 2) }}
                                    </p>
                                </div>

                                <div class="rounded-lg bg-gray-50 p-3">
                                    <p class="text-xs text-gray-500">Verified supplier cost</p>
                                    <p class="mt-1 text-lg font-bold text-gray-900">
                                        {{ $hasVerifiedPrice ? 'NGN ' . number_format($supplierCost, 2) : 'Not available' }}
                                    </p>
                                </div>

                                <div class="rounded-lg bg-gray-50 p-3">
                                    <p class="text-xs text-gray-500">Gross margin per PIN</p>
                                    <p class="mt-1 text-lg font-bold {{ $hasVerifiedPrice && $grossMargin < 0 ? 'text-red-700' : 'text-green-700' }}">
                                        {{ $hasVerifiedPrice ? 'NGN ' . number_format($grossMargin, 2) : 'Not available' }}
                                    </p>
                                    @if($hasVerifiedPrice && $marginPercentage !== null)
                                        <p class="mt-1 text-xs text-gray-500">
                                            {{ number_format($marginPercentage, 2) }}% of selling price
                                        </p>
                                    @endif
                                </div>
                            </div>

                            @if($hasVerifiedPrice && $grossMargin < 0)
                                <p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                                    Warning: Supplier cost exceeds the BHK selling price by
                                    NGN {{ number_format(abs($grossMargin), 2) }} per PIN.
                                    Do not activate based on this pricing.
                                </p>
                            @elseif($hasVerifiedPrice && $grossMargin == 0)
                                <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                                    Warning: There is no gross margin at the current selling price.
                                </p>
                            @elseif($hasVerifiedPrice)
                                <p class="mt-3 rounded-lg bg-blue-50 p-3 text-sm text-blue-800">
                                    Positive gross margin before payment charges and operating costs.
                                    This is not net profit.
                                </p>
                            @else
                                <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                                    Run a successful supplier price check before evaluating this mapping.
                                </p>
                            @endif

                            @if($priceIsStale)
                                <p class="mt-2 text-xs text-amber-700">
                                    Verify the supplier price again. Price checks older than 24 hours
                                    are treated as stale.
                                </p>
                            @endif
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Mapping status</label>
                            <select name="is_active" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="0" @selected(!$mapping->is_active)>Inactive</option>
                                <option value="1" @selected($mapping->is_active)>Active</option>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <button type="submit"
                                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                Update mapping
                            </button>
                        </div>
                    </form>

                    <form method="POST"
                          action="{{ route('admin.epin-suppliers.mappings.check-price', $mapping) }}"
                          class="mt-3">
                        @csrf
                        <button type="submit"
                                class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                            Check supplier price
                        </button>
                    </form>

                    @if($mapping->is_active)
                        <div class="mt-4 border-t border-gray-100 pt-4">
                            <form method="POST"
                                  action="{{ route('admin.epin-suppliers.purchase', $mapping) }}"
                                  class="flex flex-wrap items-end gap-3">
                                @csrf

                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">
                                        Quantity
                                    </label>
                                    <input type="number" name="quantity" min="1"
                                           max="{{ strtolower($mapping->provider->code ?? '') === 'vtpass' ? 20 : 100 }}"
                                           value="1" required
                                           class="w-28 rounded-lg border-gray-300 text-sm">
                                </div>

                                <label class="flex items-start gap-2 text-xs text-gray-600">
                                    <input type="checkbox" name="confirmed" value="1" required
                                           class="mt-0.5 rounded border-gray-300">
                                    <span>
                                        I confirm this supplier stock purchase.
                                        I understand unresolved transactions must be reconciled,
                                        not purchased again.
                                    </span>
                                </label>

                                <button type="submit"
                                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                    Confirm stock purchase
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500">
                    No supplier mappings have been created yet.
                </p>
            @endforelse
        </div>

        <div class="mt-5">
            {{ $mappings->links() }}
        </div>
    </div>
</div>
@endsection
