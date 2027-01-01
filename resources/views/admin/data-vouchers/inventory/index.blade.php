@extends('layouts.admin')

@section('title', 'Voucher Stock | BHK DataSelling')
@section('page-title', 'Voucher Stock')
@section('description', 'Browse individual data vouchers and monitor stock status.')

@section('content')
<div class="min-h-screen bg-slate-50">
    <main class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Individual Voucher Stock</h1>
                <p class="mt-1 text-sm text-slate-500">Review imported vouchers without exposing confidential PINs or serial numbers.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.data-vouchers.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    Voucher Dashboard
                </a>
            </div>
        </div>

        <section class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-5">
            @foreach([
                ['label' => 'Total Vouchers', 'value' => $inventorySummary['total'], 'icon' => 'layers'],
                ['label' => 'Available', 'value' => $inventorySummary['available'], 'icon' => 'package-check'],
                ['label' => 'Reserved', 'value' => $inventorySummary['reserved'], 'icon' => 'clock-3'],
                ['label' => 'Sold', 'value' => $inventorySummary['sold'], 'icon' => 'shopping-bag'],
                ['label' => 'Redeemed', 'value' => $inventorySummary['redeemed'], 'icon' => 'check-circle'],
                ['label' => 'Voided', 'value' => $inventorySummary['void'], 'icon' => 'ban'],
            ] as $card)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
                        <i data-lucide="{{ $card['icon'] }}" class="h-5 w-5 text-slate-400"></i>
                    </div>
                    <p class="mt-3 text-2xl font-bold text-slate-900">{{ number_format($card['value']) }}</p>
                </div>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-lg font-bold text-slate-900">Voucher Records</h2>
                <p class="mt-1 text-sm text-slate-500">Search by batch, supplier, network or plan. PINs and serial numbers are never displayed here.</p>
            </div>

            <form method="GET" action="{{ route('admin.data-vouchers.inventory.index') }}"
                  class="grid grid-cols-1 gap-3 border-b border-slate-200 bg-slate-50 p-5 md:grid-cols-4">
                <input type="search" name="search" value="{{ $search }}"
                       maxlength="150" placeholder="Search batch, supplier or plan..."
                       class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">

                <select name="product_id"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    <option value="">All voucher plans</option>
                    @foreach($products as $product)
                                <option value="{{ $product->id }}"
                                        data-supplier-ids="{{ $product->batches->pluck('supplier_id')->unique()->implode(',') }}"
                                        @selected(old('product_id') == $product->id)>
                                    {{ $product->network }} — {{ $product->plan_name }}{{ $product->validity ? ' — '.$product->validity : '' }}
                                </option>
                    @endforeach
                </select>

                <select name="status"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    <option value="">All stock statuses</option>
                    <option value="in_stock" @selected($status === 'in_stock')>Available</option>
                    <option value="reserved" @selected($status === 'reserved')>Reserved</option>
                    <option value="sold" @selected($status === 'sold')>Sold</option>
                    <option value="redeemed" @selected($status === 'redeemed')>Redeemed</option>
                    <option value="void" @selected($status === 'void')>Voided</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Filter
                    </button>
                    <a href="{{ route('admin.data-vouchers.inventory.index') }}"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                </div>
            </form>

            <form method="POST" action="{{ route('admin.data-vouchers.print.store') }}"
                  class="space-y-4 border-b border-slate-200 bg-indigo-50/60 p-5">
                @csrf
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Print Data Voucher Cards</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Choose supplier, network bundle and quantity. Matching PINs are selected automatically.
                        Each A4 sheet holds up to 40 cards.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-6">
                    <div>
                        <label for="print_supplier" class="mb-1 block text-xs font-semibold text-slate-700">Provider / Supplier</label>
                        <select id="print_supplier" name="supplier_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            <option value="">Choose supplier</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="print_network" class="mb-1 block text-xs font-semibold text-slate-700">Network</label>
                        <select id="print_network" name="network" required disabled class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm disabled:bg-slate-100">
                            <option value="">Choose supplier first</option>
                        </select>
                        @error('network') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="print_product" class="mb-1 block text-xs font-semibold text-slate-700">Voucher Plan</label>
                        <select id="print_product" name="product_id" required disabled class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm disabled:bg-slate-100">
                            <option value="">Choose network first</option>
                            @foreach($printOptions as $option)
                                <option value="{{ $option->product_id }}"
                                        data-supplier-id="{{ $option->supplier_id }}"
                                        data-network="{{ $option->network }}">
                                    {{ $option->plan_name }}{{ $option->validity ? ' — '.$option->validity : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('product_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="print_quantity" class="mb-1 block text-xs font-semibold text-slate-700">Number of cards</label>
                        <input id="print_quantity" type="number" name="quantity" min="1" value="{{ old('quantity', 40) }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                        @error('quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="print_type" class="mb-1 block text-xs font-semibold text-slate-700">Print action</label>
                        <select id="print_type" name="print_type" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            <option value="initial" @selected(old('print_type', 'initial') === 'initial')>Initial print</option>
                            <option value="reprint" @selected(old('print_type') === 'reprint')>Reprint previously printed cards</option>
                        </select>
                    </div>

                    <div>
                        <label for="print_reason" class="mb-1 block text-xs font-semibold text-slate-700">Reprint reason</label>
                        <input id="print_reason" type="text" name="reason" maxlength="1000" value="{{ old('reason') }}" placeholder="Required for reprints" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                        @error('reason') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-600">Printing does not deduct stock. Selling prices appear on internal vouchers only when enabled in the print template.</p>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        Generate print job
                    </button>
                </div>
            </form>

            {{-- Internal BHK DataSelling voucher generation --}}
            <form method="POST" action="{{ route('admin.data-vouchers.internal.generate') }}"
                  class="space-y-4 border-b border-slate-200 bg-emerald-50/50 p-5">
                @csrf
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Generate Internal BHK DataSelling Vouchers</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Create original BHK DataSelling redemption PINs for a selected network plan.
                        This does not call a data provider or use provider wallet funds.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div class="md:col-span-2">
                        <label for="internal_generate_product" class="mb-1 block text-xs font-semibold text-slate-700">Network and data plan</label>
                        <select id="internal_generate_product" name="product_id" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            <option value="">Choose an active plan</option>
                            @foreach($internalProducts as $product)
                                <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>
                                    {{ $product->network }} — {{ $product->plan_name }}{{ $product->validity ? ' — '.$product->validity : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('product_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="internal_generate_quantity" class="mb-1 block text-xs font-semibold text-slate-700">Quantity to generate</label>
                        <input id="internal_generate_quantity" type="number" name="quantity" min="1" max="1000"
                               value="{{ old('quantity', 50) }}" required
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                        @error('quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-slate-500">Minimum 1; maximum 1,000 per batch.</p>
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-600">Generated PINs are stored securely and linked to the selected plan.</p>
                    <button type="submit"
                            onclick="return confirm('Generate the requested internal voucher PINs?');"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                        <i data-lucide="key-round" class="h-4 w-4"></i>
                        Generate voucher stock
                    </button>
                </div>
            </form>

            {{-- Internal BHK DataSelling voucher printing --}}
            <form method="POST" action="{{ route('admin.data-vouchers.internal.print') }}"
                  class="space-y-4 bg-amber-50/50 p-5">
                @csrf
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Print Internal BHK DataSelling Vouchers</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Print vouchers from an internally generated batch. Select the exact batch and quantity.
                        Supplier stock and supplier printing remain separate.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
                    <div>
                        <label for="internal_print_network" class="mb-1 block text-xs font-semibold text-slate-700">Network</label>
                        <select id="internal_print_network" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            <option value="">Choose network</option>
                        </select>
                    </div>

                    <div>
                        <label for="internal_print_plan_select" class="mb-1 block text-xs font-semibold text-slate-700">Data plan</label>
                        <select id="internal_print_plan_select" required disabled
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            <option value="">Choose network first</option>
                        </select>
                        <input id="internal_print_product" type="hidden" name="product_id" value="">
                        @error('product_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="xl:col-span-2">
                        <label for="internal_print_batch" class="mb-1 block text-xs font-semibold text-slate-700">Internal batch</label>
                        <select id="internal_print_batch" name="batch_id" required disabled
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            <option value="">Choose data plan first</option>
                            @foreach($internalPrintOptions as $option)
                                <option value="{{ $option->batch_id }}"
                                        data-product-id="{{ $option->product_id }}"
                                        data-network="{{ $option->network }}"
                                        data-plan-name="{{ $option->plan_name }}"
                                        data-validity="{{ $option->validity }}"
                                        @selected(old('batch_id') == $option->batch_id)>
                                    {{ $option->batch_reference }} — {{ $option->network }} {{ $option->plan_name }}{{ $option->validity ? ' — '.$option->validity : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('batch_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="internal_print_quantity" class="mb-1 block text-xs font-semibold text-slate-700">Number of cards</label>
                        <input id="internal_print_quantity" type="number" name="quantity" min="1" max="1000"
                               value="{{ old('quantity', 40) }}" required
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                        @error('quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="internal_print_type" class="mb-1 block text-xs font-semibold text-slate-700">Print action</label>
                        <select id="internal_print_type" name="print_type" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            <option value="initial" @selected(old('print_type', 'initial') === 'initial')>Initial print</option>
                            <option value="reprint" @selected(old('print_type') === 'reprint')>Reprint</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div>
                        <label for="internal_print_selling_price" class="mb-1 block text-xs font-semibold text-slate-700">Selling price per card (₦)</label>
                        <input id="internal_print_selling_price" type="number" name="selling_price"
                               min="0.01" max="999999999999.99" step="0.01"
                               value="{{ old('selling_price') }}" required
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                        @error('selling_price') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="internal_print_reason" class="mb-1 block text-xs font-semibold text-slate-700">Reprint reason</label>
                        <input id="internal_print_reason" type="text" name="reason" maxlength="1000"
                               value="{{ old('reason') }}" placeholder="Required for reprints"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                        @error('reason') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-end justify-end">
                        <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 md:w-auto">
                            <i data-lucide="printer" class="h-4 w-4"></i>
                            Generate internal print job
                        </button>
                    </div>
                </div>
            </form>
        </section>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const supplier = document.getElementById('print_supplier');
    const network = document.getElementById('print_network');
    const product = document.getElementById('print_product');
    const printType = document.getElementById('print_type');
    const reason = document.getElementById('print_reason');

    if (!supplier || !network || !product || !printType || !reason) return;

    const allProductOptions = Array.from(product.querySelectorAll('option[data-supplier-id]'));
    const oldNetwork = @json((string) old('network', ''));
    const oldProduct = @json((string) old('product_id', ''));

    function resetSelect(select, placeholder) {
        select.replaceChildren(new Option(placeholder, ''));
    }

    function updateProducts(selectedProduct = '') {
        const supplierId = supplier.value;
        const selectedNetwork = network.value;

        resetSelect(product, selectedNetwork ? 'Choose voucher plan' : 'Choose network first');

        const matching = allProductOptions.filter(option =>
            option.dataset.supplierId === supplierId &&
            option.dataset.network === selectedNetwork
        );

        matching.forEach(original => {
            const option = new Option(original.textContent.trim(), original.value);
            option.selected = original.value === selectedProduct;
            product.add(option);
        });

        product.disabled = !supplierId || !selectedNetwork || matching.length === 0;
    }

    function updateNetworks(selectedNetwork = '') {
        const supplierId = supplier.value;

        resetSelect(network, supplierId ? 'Choose network' : 'Choose supplier first');

        const networks = [...new Set(
            allProductOptions
                .filter(option => option.dataset.supplierId === supplierId)
                .map(option => option.dataset.network)
        )].sort();

        networks.forEach(value => {
            const option = new Option(value, value);
            option.selected = value === selectedNetwork;
            network.add(option);
        });

        network.disabled = !supplierId || networks.length === 0;
        updateProducts(selectedNetwork === oldNetwork ? oldProduct : '');
    }

    function updateReasonRequirement() {
        const reprint = printType.value === 'reprint';
        reason.required = reprint;
        reason.placeholder = reprint
            ? 'Required: explain why these cards are being reprinted'
            : 'Only required for reprints';
    }

    supplier.addEventListener('change', function () {
        updateNetworks('');
    });

    network.addEventListener('change', function () {
        updateProducts('');
    });

    printType.addEventListener('change', updateReasonRequirement);

    updateNetworks(oldNetwork);
    updateReasonRequirement();

    const internalBatch = document.getElementById('internal_print_batch');
    const internalProduct = document.getElementById('internal_print_product');
    const internalPlan = document.getElementById('internal_print_plan');
    const internalPrintType = document.getElementById('internal_print_type');
    const internalPrintReason = document.getElementById('internal_print_reason');
    const internalSellingPrice = document.getElementById('internal_print_selling_price');

    const internalNetwork = document.getElementById('internal_print_network');
    const internalPlanSelect = document.getElementById('internal_print_plan_select');

    if (internalBatch && internalProduct && internalNetwork && internalPlanSelect) {
        const allInternalBatchOptions = Array.from(internalBatch.querySelectorAll('option[data-product-id]'));
        const oldInternalBatch = @json((string) old('batch_id', ''));
        const oldInternalProduct = @json((string) old('product_id', ''));

        [...new Set(
            allInternalBatchOptions.map(option => option.dataset.network).filter(Boolean)
        )].sort().forEach(value => {
            internalNetwork.add(new Option(value, value));
        });

        function resetInternalSelect(select, placeholder) {
            select.replaceChildren(new Option(placeholder, ''));
        }

        function updateInternalBatches(selectedBatch = '') {
            const productId = internalPlanSelect.value;
            resetInternalSelect(internalBatch, productId ? 'Choose internal batch' : 'Choose data plan first');

            const matching = allInternalBatchOptions.filter(option =>
                option.dataset.productId === productId &&
                option.dataset.network === internalNetwork.value
            );

            matching.forEach(original => {
                const option = new Option(original.textContent.trim(), original.value);
                option.dataset.productId = original.dataset.productId;
                option.selected = original.value === selectedBatch;
                internalBatch.add(option);
            });

            internalBatch.disabled = !productId || matching.length === 0;
            updateInternalBatch();
        }

        function updateInternalBatch() {
            const selected = internalBatch.options[internalBatch.selectedIndex];
            internalProduct.value = selected?.dataset.productId || '';
        }

        function updateInternalPlans(selectedProduct = '') {
            const selectedNetwork = internalNetwork.value;
            resetInternalSelect(internalPlanSelect, selectedNetwork ? 'Choose data plan' : 'Choose network first');

            const matching = new Map();

            allInternalBatchOptions
                .filter(option => option.dataset.network === selectedNetwork)
                .forEach(option => {
                    if (!matching.has(option.dataset.productId)) {
                        matching.set(option.dataset.productId, option);
                    }
                });

            matching.forEach((option, productId) => {
                const validity = option.dataset.validity ? ' — ' + option.dataset.validity : '';
                const plan = new Option(option.dataset.planName + validity, productId);
                internalPlanSelect.add(plan);
            });

            internalPlanSelect.disabled = !selectedNetwork || matching.size === 0;

            if (selectedProduct && matching.has(selectedProduct)) {
                internalPlanSelect.value = selectedProduct;
            }

            updateInternalBatches('');
        }

        internalNetwork.addEventListener('change', function () {
            updateInternalPlans('');
        });

        internalPlanSelect.addEventListener('change', function () {
            updateInternalBatches('');
        });

        internalBatch.addEventListener('change', updateInternalBatch);

        const previousBatch = allInternalBatchOptions.find(option =>
            option.value === oldInternalBatch
        );

        const initialNetwork = previousBatch?.dataset.network || '';
        const initialProduct = previousBatch?.dataset.productId || oldInternalProduct;

        if (initialNetwork) {
            internalNetwork.value = initialNetwork;
            updateInternalPlans(initialProduct);
            updateInternalBatches(oldInternalBatch);
        } else {
            updateInternalPlans('');
        }
    }

    if (internalPrintType && internalPrintReason) {
        function updateInternalReasonRequirement() {
            const reprint = internalPrintType.value === 'reprint';
            internalPrintReason.required = reprint;
            internalPrintReason.placeholder = reprint
                ? 'Required: explain why these cards are being reprinted'
                : 'Only required for reprints';
        }

        internalPrintType.addEventListener('change', updateInternalReasonRequirement);
        updateInternalReasonRequirement();

        if (internalSellingPrice) {
            function updateInternalSellingPriceRequirement() {
                const reprint = internalPrintType.value === 'reprint';
                internalSellingPrice.required = !reprint;
                internalSellingPrice.disabled = reprint;
            }

            internalPrintType.addEventListener('change', updateInternalSellingPriceRequirement);
            updateInternalSellingPriceRequirement();
        }
    }
});
</script>

@endsection
