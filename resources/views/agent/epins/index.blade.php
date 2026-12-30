@extends('layouts.agent')

@section('title', 'ePINs')
@section('page-title', 'ePINs')

@section('content')

<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">

    {{-- =========================================================
        PAGE HEADER
    ========================================================== --}}
    <div class="mb-8">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div class="flex items-center gap-3">

                <div
                    class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600"
                >
                    <i
                        data-lucide="key-round"
                        class="h-6 w-6"
                    ></i>
                </div>

                <div>

                    <h1 class="text-2xl font-black text-slate-900 sm:text-3xl">
                        ePINs
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Purchase examination ePIN products using your agent wallet.
                    </p>

                </div>

            </div>


            <div class="flex flex-wrap items-center gap-3">

                <a
                    href="{{ route('agent.wallet') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                >
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                    Wallet
                </a>

                <a
                    href="{{ route('agent.epins.history') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm font-bold text-indigo-700 shadow-sm transition hover:bg-indigo-100"
                >
                    <i data-lucide="history" class="h-4 w-4"></i>
                    Purchase History
                </a>

            </div>

        </div>

    </div>


    {{-- =========================================================
        SUCCESS
    ========================================================== --}}
    @if(session('success'))

        <div
            class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4"
        >

            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600"
            >
                <i
                    data-lucide="circle-check"
                    class="h-5 w-5"
                ></i>
            </div>

            <div>

                <p class="font-bold text-emerald-800">
                    ePIN Purchase Submitted
                </p>

                <p class="mt-1 text-sm leading-6 text-emerald-700">
                    {{ session('success') }}
                </p>

            </div>

        </div>

    @endif


    {{-- =========================================================
        ERROR
    ========================================================== --}}
    @if(session('error'))

        <div
            class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4"
        >

            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600"
            >
                <i
                    data-lucide="circle-alert"
                    class="h-5 w-5"
                ></i>
            </div>

            <div>

                <p class="font-bold text-red-800">
                    ePIN Purchase Failed
                </p>

                <p class="mt-1 text-sm leading-6 text-red-700">
                    {{ session('error') }}
                </p>

            </div>

        </div>

    @endif


    {{-- =========================================================
        VALIDATION ERRORS
    ========================================================== --}}
    @if($errors->any())

        <div
            class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-5"
        >

            <div class="flex items-start gap-3">

                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600"
                >
                    <i
                        data-lucide="alert-circle"
                        class="h-5 w-5"
                    ></i>
                </div>

                <div>

                    <p class="font-bold text-red-800">
                        Please correct the following:
                    </p>

                    <ul class="mt-2 space-y-1 text-sm text-red-700">

                        @foreach($errors->all() as $error)

                            <li class="flex items-start gap-2">

                                <span
                                    class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-red-500"
                                ></span>

                                <span>
                                    {{ $error }}
                                </span>

                            </li>

                        @endforeach

                    </ul>

                </div>

            </div>

        </div>

    @endif


    {{-- =========================================================
        MAIN GRID
    ========================================================== --}}
    <div class="grid gap-6 lg:grid-cols-3">


        {{-- =====================================================
            PURCHASE FORM
        ====================================================== --}}
        <div class="lg:col-span-2">

            <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">

                {{-- Header --}}
                <div class="border-b border-slate-100 p-6 sm:p-7">

                    <div class="flex items-center gap-3">

                        <div
                            class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"
                        >
                            <i
                                data-lucide="graduation-cap"
                                class="h-5 w-5"
                            ></i>
                        </div>

                        <div>

                            <h2 class="text-lg font-black text-slate-900">
                                Examination ePIN
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Select the examination and enter the product details.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- Form --}}
                <form
                    method="POST"
                    action="{{ route('agent.epins.purchase') }}"
                    class="p-6 sm:p-7"
                >

                    @csrf
                    {{-- EXAMINATION PIN PRODUCT --}}
                    <div>
                        <label for="epin_product_id" class="block text-sm font-bold text-slate-700">
                            Examination PIN Product
                        </label>

                        <div class="relative mt-2">
                            <select
                                id="epin_product_id"
                                name="epin_product_id"
                                required
                                class="w-full appearance-none rounded-xl border border-slate-300 bg-white px-4 py-3.5 pr-11 text-sm font-semibold text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >
                                <option value="">Select an available product</option>
                                @foreach($products as $product)
                                    <option
                                        value="{{ $product->id }}"
                                        data-price="{{ $product->unit_price }}"
                                        @selected((string) old('epin_product_id') === (string) $product->id)
                                    >
                                        {{ $product->exam_type }} — {{ $product->name }}
                                        (₦{{ number_format((float) $product->unit_price, 2) }})
                                    </option>
                                @endforeach
                            </select>

                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            Select a product from the administrator's catalogue. The catalogue price is used.
                        </p>
                    </div>

                    <div class="mt-6">
                        <label class="block text-sm font-bold text-slate-700">
                            Unit Price
                        </label>
                        <div class="mt-2 rounded-xl border border-slate-300 bg-slate-50 px-4 py-3.5 text-sm font-semibold text-slate-800">
                            ₦<span id="epinUnitPriceDisplay">0.00</span>
                            <span class="ml-2 text-xs font-normal text-slate-500">Catalogue price</span>
                        </div>
                    </div>

                    {{-- QUANTITY --}}



                    {{-- =================================================
                        QUANTITY
                    ================================================== --}}
                    <div class="mt-6">

                        <label
                            for="quantity"
                            class="block text-sm font-bold text-slate-700"
                        >
                            Quantity
                        </label>

                        <div class="relative mt-2">

                            <span
                                class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                            >
                                <i
                                    data-lucide="layers-3"
                                    class="h-5 w-5"
                                ></i>
                            </span>

                            <input
                                id="quantity"
                                name="quantity"
                                type="number"
                                min="1"
                                max="20"
                                step="1"
                                value="{{ old('quantity', 1) }}"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white py-3.5 pl-12 pr-4 text-sm font-semibold text-slate-800 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >

                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            You can purchase between 1 and 20 ePINs.
                        </p>

                    </div>


                    {{-- =================================================
                        TOTAL PREVIEW
                    ================================================== --}}
                    <div
                        class="mt-6 rounded-2xl border border-indigo-100 bg-indigo-50 p-5"
                    >

                        <div class="flex items-center justify-between gap-4">

                            <div>

                                <p class="text-xs font-bold uppercase tracking-wider text-indigo-500">
                                    Estimated Total
                                </p>

                                <p
                                    id="totalAmountDisplay"
                                    class="mt-1 text-2xl font-black text-indigo-700"
                                >
                                    ₦0.00
                                </p>

                            </div>

                            <div
                                class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm"
                            >
                                <i
                                    data-lucide="calculator"
                                    class="h-5 w-5"
                                ></i>
                            </div>

                        </div>

                    </div>


                    {{-- =================================================
                        SUBMIT
                    ================================================== --}}
                    <div class="mt-8">

                        <button
                            type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-4 text-sm font-black text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100"
                        >

                            <i
                                data-lucide="shopping-cart"
                                class="h-5 w-5"
                            ></i>

                            Purchase ePINs

                        </button>

                    </div>

                </form>

            </div>

        </div>


        {{-- =====================================================
            SIDEBAR
        ====================================================== --}}
        <div class="space-y-6">


            {{-- =================================================
                WALLET
            ================================================== --}}
            <div
                class="overflow-hidden rounded-3xl bg-slate-900 p-6 text-white shadow-sm"
            >

                <div class="flex items-center justify-between">

                    <div>

                        <p class="text-xs font-bold uppercase tracking-widest text-slate-400">
                            Agent Wallet
                        </p>

                        <p class="mt-2 text-2xl font-black">
                            ₦{{ number_format((float) $wallet->balance, 2) }}
                        </p>

                    </div>

                    <div
                        class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10"
                    >
                        <i
                            data-lucide="wallet"
                            class="h-5 w-5"
                        ></i>
                    </div>

                </div>


                <div class="mt-5">

                    @if($wallet->status === 'active')

                        <div class="flex items-center gap-2 text-xs font-semibold text-emerald-300">

                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>

                            Wallet active

                        </div>

                    @else

                        <div class="flex items-center gap-2 text-xs font-semibold text-red-300">

                            <span class="h-2 w-2 rounded-full bg-red-400"></span>

                            Wallet inactive

                        </div>

                    @endif

                </div>


                <a
                    href="{{ route('agent.wallet') }}"
                    class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/15"
                >

                    <i
                        data-lucide="wallet"
                        class="h-4 w-4"
                    ></i>

                    Manage Wallet

                </a>

            </div>


            {{-- =================================================
                EXAMINATION TYPES
            ================================================== --}}
            <div
                class="rounded-3xl border border-slate-200 bg-white shadow-sm"
            >

                <div class="border-b border-slate-100 p-6">

                    <div class="flex items-center gap-3">

                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"
                        >
                            <i
                                data-lucide="graduation-cap"
                                class="h-5 w-5"
                            ></i>
                        </div>

                        <div>

                            <h3 class="font-black text-slate-900">
                                Supported Exams
                            </h3>

                            <p class="mt-1 text-xs text-slate-500">
                                Available ePIN categories
                            </p>

                        </div>

                    </div>

                </div>


                <div class="space-y-3 p-6">

                    @foreach([
                        ['name' => 'WAEC', 'icon' => 'book-open'],
                        ['name' => 'NECO', 'icon' => 'book-marked'],
                        ['name' => 'JAMB', 'icon' => 'graduation-cap'],
                        ['name' => 'NABTEB', 'icon' => 'award'],
                    ] as $exam)

                        <div
                            class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-4"
                        >

                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700"
                            >

                                <i
                                    data-lucide="{{ $exam['icon'] }}"
                                    class="h-5 w-5"
                                ></i>

                            </div>

                            <div>

                                <p class="text-sm font-bold text-slate-800">
                                    {{ $exam['name'] }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    ePIN available
                                </p>

                            </div>

                        </div>

                    @endforeach

                </div>

            </div>


            {{-- =================================================
                IMPORTANT INFORMATION
            ================================================== --}}
            <div
                class="rounded-3xl border border-amber-200 bg-amber-50 p-6"
            >

                <div class="flex items-start gap-3">

                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700"
                    >
                        <i
                            data-lucide="triangle-alert"
                            class="h-5 w-5"
                        ></i>
                    </div>

                    <div>

                        <h3 class="font-black text-amber-900">
                            Before Purchase
                        </h3>

                        <ul class="mt-3 space-y-2 text-xs leading-5 text-amber-800">

                            <li>
                                • Confirm the examination type.
                            </li>

                            <li>
                                • Confirm the product and unit price.
                            </li>

                            <li>
                                • Confirm the quantity.
                            </li>

                            <li>
                                • Make sure your wallet has enough balance.
                            </li>

                        </ul>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


{{-- =========================================================
    JAVASCRIPT
========================================================== --}}
<script>
    function updateEpinTotal() {
        const productSelect = document.getElementById('epin_product_id');
        const quantityInput = document.getElementById('quantity');
        const totalDisplay = document.getElementById('totalAmountDisplay');
        const unitPriceDisplay = document.getElementById('epinUnitPriceDisplay');

        if (!productSelect || !quantityInput || !totalDisplay || !unitPriceDisplay) {
            return;
        }

        const selectedOption = productSelect.selectedOptions[0];
        const amount = Number(selectedOption?.dataset.price || 0);
        const quantity = Math.min(20, Math.max(1, parseInt(quantityInput.value, 10) || 1));

        unitPriceDisplay.textContent = amount.toLocaleString('en-NG', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        totalDisplay.textContent = '₦' + (amount * quantity).toLocaleString('en-NG', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const productSelect = document.getElementById('epin_product_id');
        const quantityInput = document.getElementById('quantity');

        productSelect?.addEventListener('change', updateEpinTotal);
        quantityInput?.addEventListener('input', updateEpinTotal);

        updateEpinTotal();

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

@endsection