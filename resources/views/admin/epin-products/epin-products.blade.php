@extends('layouts.admin')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div>

        <div class="flex items-center gap-2 text-sm text-slate-500">

            <a
                href="{{ route('admin.dashboard') }}"
                class="transition hover:text-slate-900"
            >
                Dashboard
            </a>

            <i data-lucide="chevron-right" class="h-4 w-4"></i>

            <a
                href="{{ route('admin.epin-products.index') }}"
                class="transition hover:text-slate-900"
            >
                EPIN Products
            </a>

            <i data-lucide="chevron-right" class="h-4 w-4"></i>

            <span>Create</span>

        </div>

        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
            Add EPIN Product
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Create a new examination PIN product for the catalogue.
        </p>

    </div>


    {{-- Validation Errors --}}
    @if ($errors->any())

        <div class="rounded-xl border border-red-200 bg-red-50 p-4">

            <div class="flex items-start gap-3">

                <i
                    data-lucide="circle-alert"
                    class="mt-0.5 h-5 w-5 shrink-0 text-red-600"
                ></i>

                <div>

                    <h2 class="text-sm font-semibold text-red-800">
                        Please correct the following errors:
                    </h2>

                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-700">

                        @foreach ($errors->all() as $error)

                            <li>{{ $error }}</li>

                        @endforeach

                    </ul>

                </div>

            </div>

        </div>

    @endif


    {{-- Create Product Form --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-6 py-5">

            <div class="flex items-center gap-3">

                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100">

                    <i
                        data-lucide="package-plus"
                        class="h-5 w-5 text-slate-700"
                    ></i>

                </div>

                <div>

                    <h2 class="text-base font-semibold text-slate-900">
                        Product Information
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Enter the details that identify and price this EPIN product.
                    </p>

                </div>

            </div>

        </div>


        <form
            method="POST"
            action="{{ route('admin.epin-products.store') }}"
        >

            @csrf

            <div class="space-y-6 p-6">

                {{-- Exam Type --}}
                <div>

                    <label
                        for="exam_type"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Exam Type
                    </label>

                    <select
                        id="exam_type"
                        name="exam_type"
                        required
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                    >

                        <option value="">
                            Select examination type
                        </option>

                        <option
                            value="WAEC"
                            {{ old('exam_type') === 'WAEC' ? 'selected' : '' }}
                        >
                            WAEC
                        </option>

                        <option
                            value="NECO"
                            {{ old('exam_type') === 'NECO' ? 'selected' : '' }}
                        >
                            NECO
                        </option>

                        <option
                            value="JAMB"
                            {{ old('exam_type') === 'JAMB' ? 'selected' : '' }}
                        >
                            JAMB
                        </option>

                        <option
                            value="NABTEB"
                            {{ old('exam_type') === 'NABTEB' ? 'selected' : '' }}
                        >
                            NABTEB
                        </option>

                    </select>

                    @error('exam_type')

                        <p class="mt-1.5 text-xs font-medium text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- Product Name --}}
                <div>

                    <label
                        for="name"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Product Name
                    </label>

                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        maxlength="150"
                        required
                        placeholder="e.g. JAMB UTME PIN"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                    >

                    <p class="mt-1.5 text-xs text-slate-500">
                        Use a clear name that customers can understand.
                    </p>

                    @error('name')

                        <p class="mt-1.5 text-xs font-medium text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- SKU --}}
                <div>

                    <label
                        for="sku"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        SKU
                    </label>

                    <input
                        id="sku"
                        type="text"
                        name="sku"
                        value="{{ old('sku') }}"
                        maxlength="100"
                        required
                        placeholder="e.g. JAMB-UTME-2026"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm uppercase text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                    >

                    <p class="mt-1.5 text-xs text-slate-500">
                        SKU must be unique for each product.
                    </p>

                    @error('sku')

                        <p class="mt-1.5 text-xs font-medium text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- Unit Price --}}
                <div>

                    <label
                        for="unit_price"
                        class="mb-2 block text-sm font-semibold text-slate-700"
                    >
                        Unit Price
                    </label>

                    <div class="relative">

                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">

                            <span class="text-sm font-semibold text-slate-500">
                                ₦
                            </span>

                        </div>

                        <input
                            id="unit_price"
                            type="number"
                            name="unit_price"
                            value="{{ old('unit_price') }}"
                            min="0"
                            step="0.01"
                            required
                            placeholder="0.00"
                            class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-8 pr-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                        >

                    </div>

                    <p class="mt-1.5 text-xs text-slate-500">
                        Enter the selling price for one PIN.
                    </p>

                    @error('unit_price')

                        <p class="mt-1.5 text-xs font-medium text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- Active Status --}}
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">

                    <div class="flex items-start gap-3">

                        <div class="flex h-5 items-center">

                            <input
                                id="is_active"
                                type="checkbox"
                                name="is_active"
                                value="1"
                                {{ old('is_active', true) ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-300"
                            >

                        </div>

                        <div>

                            <label
                                for="is_active"
                                class="text-sm font-semibold text-slate-800"
                            >
                                Make product active
                            </label>

                            <p class="mt-1 text-xs leading-5 text-slate-500">
                                Active products can be made available for EPIN purchases.
                            </p>

                        </div>

                    </div>

                </div>

            </div>


            {{-- Form Actions --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-end">

                <a
                    href="{{ route('admin.epin-products.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                >

                    <i data-lucide="x" class="h-4 w-4"></i>

                    Cancel

                </a>


                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800"
                >

                    <i data-lucide="save" class="h-4 w-4"></i>

                    Create Product

                </button>

            </div>

        </form>

    </div>

</div>


@push('scripts')

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

@endpush

@endsection