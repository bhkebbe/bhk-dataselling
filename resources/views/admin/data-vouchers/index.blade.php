@extends('layouts.admin')

@section('title', 'Data Voucher Printing | BHK DataSelling')
@section('page-title', 'Data Voucher Printing')
@section('description', 'Manage genuine data voucher stock, supplier batches and printed voucher inventory.')

@section('content')
<div class="min-h-screen bg-slate-50">
    <main class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        {{-- Page heading --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-sm">
                    <i data-lucide="ticket" class="h-6 w-6"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Data Voucher Inventory</h1>
                    <p class="mt-1 text-sm text-slate-500">Import and manage genuine supplier-issued data voucher PINs.</p>
                </div>
            </div>

            <a href="{{ route('admin.data-vouchers.inventory.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                <i data-lucide="package-search" class="h-4 w-4"></i>
                Individual Voucher Stock
            </a>
            <a href="{{ route('admin.data-vouchers.suppliers.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                <i data-lucide="truck" class="h-4 w-4"></i>
                Suppliers
            </a>
            <a href="{{ route('admin.data-vouchers.products.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                <i data-lucide="package" class="h-4 w-4"></i>
                Voucher Plans
            </a>
            <a href="{{ route('admin.data-vouchers.print-templates.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                <i data-lucide="layout-template" class="h-4 w-4"></i>
                Print Templates
            </a>
            <a href="{{ route('admin.dashboard') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Admin Dashboard
            </a>
        </div>

        {{-- Flash messages --}}
        @if(session('success'))
            <div class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
                <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
                <p class="text-sm font-medium">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">
                <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
                <p class="text-sm font-medium">{{ session('error') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">
                <div class="flex items-center gap-2 text-sm font-semibold">
                    <i data-lucide="alert-circle" class="h-5 w-5"></i>
                    Please review the following:
                </div>
                <ul class="mt-2 list-disc space-y-1 pl-7 text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Inventory summary --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @php
                $summaryCards = [
                    ['label' => 'Total Vouchers', 'value' => $inventoryCount, 'icon' => 'layers', 'style' => 'bg-slate-100 text-slate-700'],
                    ['label' => 'Available Stock', 'value' => $availableCount, 'icon' => 'package-check', 'style' => 'bg-emerald-100 text-emerald-700'],
                    ['label' => 'Reserved Stock', 'value' => $reservedCount, 'icon' => 'clock-3', 'style' => 'bg-amber-100 text-amber-700'],
                    ['label' => 'Sold Vouchers', 'value' => $soldCount, 'icon' => 'shopping-bag', 'style' => 'bg-indigo-100 text-indigo-700'],
                    ['label' => 'Redeemed Vouchers', 'value' => $redeemedCount, 'icon' => 'check-circle', 'style' => 'bg-emerald-100 text-emerald-700'],
                ];
            @endphp

            @foreach($summaryCards as $card)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $card['style'] }}">
                            <i data-lucide="{{ $card['icon'] }}" class="h-5 w-5"></i>
                        </span>
                    </div>
                    <p class="mt-4 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($card['value']) }}</p>
                </div>
            @endforeach
        </section>

        {{-- Operational summary --}}
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Stock Batches</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($batchCount) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Active Suppliers</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($supplierCount) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Active Voucher Plans</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($productCount) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Pending Sales</p>
                <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($pendingSalesCount) }}</p>
            </div>
        </section>

        {{-- Import genuine voucher stock --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Import Voucher Stock</h2>
                        <p class="mt-1 text-sm text-slate-500">Add genuine PINs received from your voucher supplier.</p>
                    </div>
                    <a href="{{ route('admin.data-vouchers.import-template') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100">
                        <i data-lucide="download" class="h-4 w-4"></i>
                        Download CSV Template
                    </a>
                </div>
            </div>

            <div class="p-5 sm:p-6">
                @if($suppliers->isEmpty() || $importOptions->isEmpty())
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                        <div class="flex items-start gap-3">
                            <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-700"></i>
                            <div>
                                <h3 class="font-semibold text-amber-900">Supplier and voucher plans required</h3>
                                <p class="mt-1 text-sm leading-6 text-amber-800">
                                    Before importing stock, an administrator must configure at least one active supplier and one active voucher plan.
                                    Supplier and voucher plan management are available in the administration menu.
                                </p>
                                <p class="mt-2 text-xs text-amber-800">
                                    No voucher stock can be imported until these records are configured.
                                </p>
                            </div>
                        </div>
                    </div>
                @else
                    <form action="{{ route('admin.data-vouchers.import.store') }}"
                          method="POST"
                          enctype="multipart/form-data"
                          class="space-y-5">
                        @csrf

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label for="supplier_id" class="mb-2 block text-sm font-semibold text-slate-700">Voucher Supplier <span class="text-red-500">*</span></label>
                                <select id="supplier_id" name="supplier_id" required
                                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                                    <option value="">Select supplier</option>
                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>
                                            {{ $supplier->name }} ({{ $supplier->code }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('supplier_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="voucher_network" class="mb-2 block text-sm font-semibold text-slate-700">Network <span class="text-red-500">*</span></label>
                                <select id="voucher_network" name="network" required disabled
                                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:bg-slate-100">
                                    <option value="">Select supplier first</option>
                                </select>
                                @error('network') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="product_id" class="mb-2 block text-sm font-semibold text-slate-700">Voucher Plan <span class="text-red-500">*</span></label>
                                <select id="product_id" name="product_id" required disabled
                                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:bg-slate-100">
                                    <option value="">Select network first</option>
                                    @foreach($importOptions as $option)
                                        <option value="{{ $option->product_id }}"
                                                data-supplier-id="{{ $option->supplier_id }}"
                                                data-network="{{ $option->network }}">
                                            {{ $option->network }} — {{ $option->plan_name }}@if($option->validity) ({{ $option->validity }})@endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('product_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                <p id="voucher-plan-help" class="mt-1 text-xs text-slate-500">Choose a supplier and network to see its available voucher plans.</p>
                            </div>

                            <div>
                                <label for="unit_cost" class="mb-2 block text-sm font-semibold text-slate-700">Supplier Cost per PIN (₦) <span class="text-red-500">*</span></label>
                                <input id="unit_cost" name="unit_cost" type="number" min="0" step="0.01"
                                       value="{{ old('unit_cost') }}" required placeholder="e.g. 800.00"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                                @error('unit_cost') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                <p class="mt-1 text-xs text-slate-500">This is the acquisition cost used for inventory accounting.</p>
                            </div>

                            <div>
                                <label for="supplier_batch_reference" class="mb-2 block text-sm font-semibold text-slate-700">Supplier Batch Reference</label>
                                <input id="supplier_batch_reference" name="supplier_batch_reference" type="text"
                                       value="{{ old('supplier_batch_reference') }}" maxlength="255"
                                       placeholder="Optional supplier reference"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                                @error('supplier_batch_reference') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label for="file" class="mb-2 block text-sm font-semibold text-slate-700">Voucher PIN File <span class="text-red-500">*</span></label>
                                <input id="file" name="file" type="file" required accept=".csv,.txt,.xlsx"
                                       class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                                @error('file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                <p class="mt-1 text-xs text-slate-500">Accepted formats: CSV, TXT and XLSX. Maximum file size: 5 MB.</p>
                            </div>

                            <div class="md:col-span-2">
                                <label for="notes" class="mb-2 block text-sm font-semibold text-slate-700">Batch Notes</label>
                                <textarea id="notes" name="notes" rows="3" maxlength="2000"
                                          placeholder="Optional notes about this supplier delivery..."
                                          class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">{{ old('notes') }}</textarea>
                                @error('notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div class="flex items-start gap-3">
                                <i data-lucide="shield-check" class="mt-0.5 h-5 w-5 shrink-0 text-indigo-600"></i>
                                <div class="text-sm text-slate-600">
                                    <p class="font-semibold text-slate-800">Secure inventory handling</p>
                                    <p class="mt-1 leading-6">PINs are stored encrypted and protected against duplicate imports. Importing stock does not print vouchers, sell vouchers, or deduct customer wallet funds.</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button type="reset"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                Clear Form
                            </button>
                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                <i data-lucide="upload-cloud" class="h-4 w-4"></i>
                                Import Voucher Stock
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </section>

        {{-- Batch history --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Stock Import History</h2>
                        <p class="mt-1 text-sm text-slate-500">Review supplier deliveries and imported voucher quantities.</p>
                    </div>

                    <form method="GET" action="{{ route('admin.data-vouchers.index') }}"
                          class="flex flex-col gap-2 sm:flex-row">
                        <input type="search" name="search" value="{{ $search }}"
                               placeholder="Search batch, supplier or plan..."
                               class="min-w-0 rounded-xl border border-slate-300 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 sm:w-72">
                        <select name="status"
                                class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                            <option value="">All statuses</option>
                            <option value="received" @selected($status === 'received')>Received</option>
                        </select>
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">
                            <i data-lucide="search" class="h-4 w-4"></i>
                            Search
                        </button>
                        @if($search !== '' || $status)
                            <a href="{{ route('admin.data-vouchers.index') }}"
                               class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                                Reset
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            @if($batches->isEmpty())
                <div class="px-6 py-14 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <i data-lucide="package-open" class="h-7 w-7"></i>
                    </div>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">No stock batches found</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        @if($search !== '' || $status)
                            Try changing your search or filter.
                        @else
                            Imported supplier voucher batches will appear here.
                        @endif
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Batch</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Supplier / Plan</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Received</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Imported</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Rejected</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Date</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($batches as $batch)
                                <tr class="transition hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <p class="text-sm font-semibold text-slate-900">{{ $batch->batch_reference }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ strtoupper($batch->source_format) }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="text-sm font-medium text-slate-800">{{ $batch->supplier?->name ?? 'Supplier unavailable' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $batch->product?->network ?? '—' }} · {{ $batch->product?->plan_name ?? 'Plan unavailable' }}
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right text-sm tabular-nums text-slate-700">{{ number_format($batch->quantity_received) }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold tabular-nums text-emerald-700">{{ number_format($batch->quantity_imported) }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right text-sm tabular-nums text-red-600">{{ number_format($batch->quantity_rejected) }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $batch->received_at?->format('d M Y, h:i A') ?? $batch->created_at?->format('d M Y, h:i A') }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <a href="{{ route('admin.data-vouchers.batches.show', $batch) }}"
                                           class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-indigo-600 transition hover:bg-indigo-50 hover:text-indigo-800">
                                            View batch
                                            <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                    {{ $batches->links() }}
                </div>
            @endif
        </section>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-start gap-3">
                <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-slate-500"></i>
                <div>
                    <h3 class="text-sm font-semibold text-slate-800">Important distinction</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">
                        This inventory is exclusively for genuine data voucher PINs received from suppliers. It is separate from ordinary data bundle purchases and does not represent telecom redemption status. Printing a voucher will not mark it as sold or reduce available stock.
                    </p>
                </div>
            </div>
        </div>

    </main>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const supplierSelect = document.getElementById('supplier_id');
    const networkSelect = document.getElementById('voucher_network');
    const productSelect = document.getElementById('product_id');
    const help = document.getElementById('voucher-plan-help');

    if (!supplierSelect || !networkSelect || !productSelect) return;

    const allProductOptions = Array.from(productSelect.querySelectorAll('option[data-supplier-id]'));
    const oldSupplier = @json((string) old('supplier_id', ''));
    const oldNetwork = @json((string) old('network', ''));
    const oldProduct = @json((string) old('product_id', ''));

    function resetSelect(select, placeholder) {
        select.innerHTML = '';
        const option = document.createElement('option');
        option.value = '';
        option.textContent = placeholder;
        select.appendChild(option);
    }

    function updateNetworks(selectedNetwork = '') {
        const supplierId = supplierSelect.value;
        resetSelect(networkSelect, supplierId ? 'Select network' : 'Select supplier first');

        const networks = [...new Set(
            allProductOptions
                .filter(option => option.dataset.supplierId === supplierId)
                .map(option => option.dataset.network)
        )].sort();

        networks.forEach(network => {
            const option = document.createElement('option');
            option.value = network;
            option.textContent = network;
            option.selected = network === selectedNetwork;
            networkSelect.appendChild(option);
        });

        networkSelect.disabled = !supplierId || networks.length === 0;

        if (supplierId && networks.length === 0) {
            help.textContent = 'This supplier has no active voucher plan mappings with active products.';
        } else {
            help.textContent = 'Choose a network to see its mapped voucher plans.';
        }

        updateProducts(oldProduct);
    }

    function updateProducts(selectedProduct = '') {
        const supplierId = supplierSelect.value;
        const network = networkSelect.value;

        resetSelect(productSelect, network ? 'Select voucher plan' : 'Select network first');

        const matching = allProductOptions.filter(option =>
            option.dataset.supplierId === supplierId &&
            option.dataset.network === network
        );

        matching.forEach(original => {
            const option = original.cloneNode(true);
            option.selected = option.value === selectedProduct;
            productSelect.appendChild(option);
        });

        productSelect.disabled = !supplierId || !network || matching.length === 0;

        if (supplierId && network && matching.length === 0) {
            help.textContent = 'No active voucher products are mapped to this supplier and network.';
        } else if (matching.length > 0) {
            help.textContent = 'Only voucher plans mapped to the selected supplier are available.';
        }
    }

    supplierSelect.addEventListener('change', function () {
        updateNetworks('');
    });

    networkSelect.addEventListener('change', function () {
        updateProducts('');
    });

    if (oldSupplier) {
        supplierSelect.value = oldSupplier;
        updateNetworks(oldNetwork);
    } else {
        updateNetworks('');
    }
});
</script>
@endpush

@endsection
