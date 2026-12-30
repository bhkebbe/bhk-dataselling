@extends('layouts.admin')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <div class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-900">Dashboard</a>
            <i data-lucide="chevron-right" class="h-4 w-4"></i>
            <a href="{{ route('admin.epin-products.index') }}" class="hover:text-slate-900">E-PIN Products</a>
            <i data-lucide="chevron-right" class="h-4 w-4"></i>
            <span>Edit Product</span>
        </div>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Edit E-PIN Product</h1>
        <p class="mt-1 text-sm text-slate-500">Update catalogue classification, selling price and availability.</p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Please correct the following errors:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
            <h2 class="font-semibold text-slate-900">Product #{{ $product->id }}</h2>
            <p class="mt-1 text-sm text-slate-500">SKU: {{ $product->sku }}</p>
        </div>

        <form method="POST" action="{{ route('admin.epin-products.update', $product) }}">
            @csrf
            @method('PUT')

            <div class="grid gap-6 p-6 md:grid-cols-2">
                <div>
                    <label for="epin_exam_type_id" class="mb-2 block text-sm font-semibold text-slate-700">Examination type</label>
                    <select id="epin_exam_type_id" name="epin_exam_type_id" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Select examination</option>
                        @foreach ($examTypes as $examType)
                            <option value="{{ $examType->id }}"
                                data-name="{{ $examType->name }}"
                                @selected((string) old('epin_exam_type_id', $product->epin_exam_type_id) === (string) $examType->id)>
                                {{ $examType->name }}{{ $examType->is_active ? '' : ' (Inactive)' }}
                            </option>
                        @endforeach
                    </select>
                    @error('epin_exam_type_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="epin_product_type_id" class="mb-2 block text-sm font-semibold text-slate-700">Product type</label>
                    <select id="epin_product_type_id" name="epin_product_type_id" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Select product type</option>
                        @foreach ($productTypes as $productType)
                            <option value="{{ $productType->id }}"
                                data-name="{{ $productType->name }}"
                                @selected((string) old('epin_product_type_id', $product->epin_product_type_id) === (string) $productType->id)>
                                {{ $productType->name }}{{ $productType->is_active ? '' : ' (Inactive)' }}
                            </option>
                        @endforeach
                    </select>
                    @error('epin_product_type_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-lg border border-blue-100 bg-blue-50 p-4 md:col-span-2">
                    <p class="text-sm font-semibold text-blue-900">Generated product name</p>
                    <p id="product-name-preview" class="mt-1 text-sm text-blue-800"></p>
                    <p class="mt-2 text-xs text-blue-700">The SKU is system-generated and is not manually editable.</p>
                </div>

                <div>
                    <label for="unit_price" class="mb-2 block text-sm font-semibold text-slate-700">Selling price (₦)</label>
                    <input id="unit_price" name="unit_price" type="number" min="1" max="500000" step="0.01"
                        value="{{ old('unit_price', $product->unit_price) }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('unit_price')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <label class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" name="is_active" value="1"
                            @checked(old('is_active', $product->is_active))
                            class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>
                            <span class="block text-sm font-semibold text-slate-800">Active product</span>
                            <span class="mt-1 block text-xs text-slate-500">Allow this product to be offered for purchases.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.epin-products.index') }}"
                    class="inline-flex justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                    Cancel
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const exam = document.getElementById('epin_exam_type_id');
    const type = document.getElementById('epin_product_type_id');
    const preview = document.getElementById('product-name-preview');

    function updatePreview() {
        const examName = exam?.selectedOptions[0]?.dataset.name;
        const typeName = type?.selectedOptions[0]?.dataset.name;
        preview.textContent = examName && typeName
            ? `${examName} ${typeName}`
            : 'Select an examination and product type.';
    }

    exam?.addEventListener('change', updatePreview);
    type?.addEventListener('change', updatePreview);
    updatePreview();

    if (typeof lucide !== 'undefined') lucide.createIcons();
});
</script>
@endpush
