@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-900">Dashboard</a>
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                <span>E-PIN Products</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">E-PIN Products</h1>
            <p class="mt-1 text-sm text-slate-500">Manage examination products, catalogue prices and PIN availability.</p>
        </div>
        <a href="{{ route('admin.epin-products.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Add E-PIN Product
        </a>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
            <div class="flex items-center gap-2"><i data-lucide="circle-check" class="h-5 w-5"></i><span>{{ session('success') }}</span></div>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <div class="flex items-center gap-2"><i data-lucide="circle-alert" class="h-5 w-5"></i><span>{{ session('error') }}</span></div>
        </div>
    @endif

    @php
        $totalProducts = $products->total();
        $activeProducts = $products->getCollection()->where('is_active', true)->count();
        $inactiveProducts = $products->getCollection()->where('is_active', false)->count();
    @endphp

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total products</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $totalProducts }}</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-5">
            <p class="text-sm text-emerald-700">Active products on this page</p>
            <p class="mt-2 text-2xl font-bold text-emerald-900">{{ $activeProducts }}</p>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5">
            <p class="text-sm text-amber-700">Inactive products on this page</p>
            <p class="mt-2 text-2xl font-bold text-amber-900">{{ $inactiveProducts }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Product catalogue</h2>
            <p class="mt-1 text-xs text-slate-500">Product classification, price, stock and status.</p>
        </div>

        @if ($products->count())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Product</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Examination</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Product type</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">SKU</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Price</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Available stock</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($products as $product)
                            <tr class="transition hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $product->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Product #{{ $product->id }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $product->examType?->name ?? $product->exam_type ?? 'Unclassified' }}
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $product->productType?->name ?? 'Legacy / Unclassified' }}
                                </td>
                                <td class="px-5 py-4">
                                    <code class="rounded bg-slate-100 px-2 py-1 text-xs text-slate-700">{{ $product->sku }}</code>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900">
                                    ₦{{ number_format((float) $product->unit_price, 2) }}
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ number_format((int) ($product->available_stock ?? 0)) }}
                                </td>
                                <td class="px-5 py-4">
                                    @if ($product->is_active)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Active</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.epin-products.edit', $product) }}"
                                            title="Edit product"
                                            class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </a>

                                        @if (!$product->is_active)
                                            <form method="POST" action="{{ route('admin.epin-products.activate', $product) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="Activate product"
                                                    onclick="return confirm('Activate this product?')"
                                                    class="rounded-lg border border-emerald-200 p-2 text-emerald-700 hover:bg-emerald-50">
                                                    <i data-lucide="check" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.epin-products.deactivate', $product) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="Deactivate product"
                                                    onclick="return confirm('Deactivate this product?')"
                                                    class="rounded-lg border border-amber-200 p-2 text-amber-700 hover:bg-amber-50">
                                                    <i data-lucide="power" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $products->links() }}</div>
            @endif
        @else
            <div class="px-6 py-16 text-center">
                <i data-lucide="package-open" class="mx-auto h-10 w-10 text-slate-400"></i>
                <h3 class="mt-4 font-semibold text-slate-900">No E-PIN products found</h3>
                <p class="mt-2 text-sm text-slate-500">Create an examination product to begin configuring the catalogue.</p>
                <a href="{{ route('admin.epin-products.create') }}"
                    class="mt-5 inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Add E-PIN Product
                </a>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof lucide !== 'undefined') lucide.createIcons();
});
</script>
@endpush
