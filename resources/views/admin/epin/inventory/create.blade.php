@extends('layouts.admin')

@section('title', 'Import E-PIN Inventory')
@section('page-title', 'Import E-PIN Inventory')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-900">Receive E-PIN Stock</h2>
            <p class="mt-1 text-sm text-gray-500">Import PINs into secure inventory.</p>
        </div>
        <a href="{{ route('admin.epin-inventory.index') }}"
           class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Batch history
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
            <p class="font-semibold">The import could not be completed.</p>
            <ul class="mt-2 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.epin-inventory.store') }}"
          enctype="multipart/form-data"
          class="space-y-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-7">
        @csrf

        <div>
            <label for="epin_product_id" class="mb-2 block text-sm font-medium text-gray-700">E-PIN Product</label>
            <select id="epin_product_id" name="epin_product_id" required
                    class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                <option value="">Select a product</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(old('epin_product_id') == $product->id)>
                        {{ $product->name }} ({{ $product->sku }})
                    </option>
                @endforeach
            </select>
            @if ($products->isEmpty())
                <p class="mt-2 text-sm text-amber-700">There are no active E-PIN products available.</p>
            @endif
        </div>

        <div>
            <label for="file" class="mb-2 block text-sm font-medium text-gray-700">PIN File</label>
            <input id="file" name="file" type="file" required accept=".csv,.txt,.xlsx"
                   class="block w-full rounded-xl border border-gray-300 p-3 text-sm text-gray-700">
            <p class="mt-2 text-xs leading-5 text-gray-500">
                Supported: CSV, TXT and XLSX. Maximum file size: 5 MB.
                Maximum rows: 20,000. CSV and XLSX files require a PIN column header.
                TXT files may contain one PIN per line.
            </p>
        </div>

        <div>
            <label for="notes" class="mb-2 block text-sm font-medium text-gray-700">Batch Notes <span class="font-normal text-gray-400">(optional)</span></label>
            <textarea id="notes" name="notes" rows="3" maxlength="2000"
                      class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                      placeholder="Supplier, delivery reference or other non-sensitive notes...">{{ old('notes') }}</textarea>
        </div>

        <div class="rounded-xl border border-sky-100 bg-sky-50 p-4 text-sm text-sky-800">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="shield-check" class="h-4 w-4"></i>
                Secure inventory handling
            </div>
            <p class="mt-2 leading-6">
                PINs are encrypted when stored. Duplicate PINs are rejected.
                PIN values are not displayed in batch history or import error reports.
            </p>
        </div>

        <div class="flex flex-wrap justify-end gap-3">
            <a href="{{ route('admin.epin-inventory.index') }}"
               class="rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancel
            </a>
            <button type="submit" @disabled($products->isEmpty())
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                <i data-lucide="upload" class="h-4 w-4"></i>
                Import PINs
            </button>
        </div>
    </form>
</div>
@endsection
