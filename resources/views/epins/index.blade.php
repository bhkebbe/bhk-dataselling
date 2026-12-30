@extends('layouts.customer')
@section('title', 'Buy E-PIN | BHK DataSelling')

@section('page-title', 'Electronic Pin')
@section('content')

<div class="min-h-screen bg-slate-50 py-8">

    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">

        {{-- Back Button --}}

        <div class="mb-6 flex flex-wrap items-center gap-3">

            <a
                href="{{ route('dashboard') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Dashboard
            </a>

            <a
                href="{{ route('epins.history') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 shadow-sm transition hover:bg-blue-100"
            >
                <i data-lucide="history" class="h-4 w-4"></i>
                Purchase History
            </a>

        </div>


        {{-- Page Header --}}

        <div class="mb-8">

            <p class="mb-2 text-sm font-semibold text-blue-600">
                EDUCATIONAL EPIN
            </p>

            <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                Buy Examination EPIN
            </h1>

            <p class="mt-2 max-w-2xl text-slate-500">
                Purchase WAEC, NECO, JAMB and NABTEB examination PINs
                directly from your wallet.
            </p>

        </div>


        {{-- Wallet Balance --}}

        <div class="mb-8 overflow-hidden rounded-3xl bg-gradient-to-r from-blue-600 to-indigo-700 p-6 text-white shadow-lg">

            <div class="flex items-center justify-between">

                <div>

                    <p class="text-sm text-white/70">
                        Available Wallet Balance
                    </p>

                    <h2 class="mt-2 text-3xl font-bold">

                        ₦{{ number_format((float) $wallet->balance, 2) }}

                    </h2>

                </div>

                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10">

                    <i data-lucide="wallet" class="h-6 w-6"></i>

                </div>

            </div>

        </div>


        {{-- Messages --}}

        @if(session('success'))

            <div class="mb-6 rounded-2xl border border-green-200 bg-green-50 p-4 text-sm font-medium text-green-700">

                {{ session('success') }}

            </div>

        @endif


        @if(session('error'))

            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700">

                {{ session('error') }}

            </div>

        @endif


        {{-- Validation Errors --}}

        @if($errors->any())

            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4">

                <ul class="space-y-1 text-sm text-red-700">

                    @foreach($errors->all() as $error)

                        <li>
                            {{ $error }}
                        </li>

                    @endforeach

                </ul>

            </div>

        @endif


        {{-- Purchase Form --}}

        <form
            method="POST"
            action="{{ route('epins.purchase') }}"
            x-data="{
                amount: 0,
                quantity: 1,

                get total() {
                    return this.amount * this.quantity;
                }
            }"
        >

            @csrf


            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">


                {{-- EPIN Form --}}

                <div class="lg:col-span-2">

                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">

                        <div class="mb-6">

                            <h2 class="text-xl font-bold text-slate-900">
                                EPIN Details
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Select the examination PIN you want to purchase.
                            </p>

                        </div>
                        {{-- Examination --}}

                        <div class="mb-5">
                            <label for="epin_product_id" class="mb-2 block text-sm font-semibold text-slate-700">
                                Examination PIN Product
                            </label>

                            <select
                                id="epin_product_id"
                                name="epin_product_id"
                                x-ref="productSelect"
                                @change="amount = Number($event.target.selectedOptions[0]?.dataset.price || 0)"
                                x-init="$nextTick(() => { amount = Number($refs.productSelect.selectedOptions[0]?.dataset.price || 0) })"
                                required
                                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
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

                            @if($products->isEmpty())
                                <p class="mt-2 text-sm text-amber-600">
                                    No examination PIN products are currently available.
                                </p>
                            @endif
                        </div>

                        <div class="mb-5">
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Price per PIN
                            </label>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700">
                                ₦<span x-text="Number(amount || 0).toLocaleString('en-NG', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span>
                                <span class="ml-2 text-xs font-normal text-slate-500">Catalogue price</span>
                            </div>
                        </div>

                        {{-- Quantity --}}




                            {{-- Quantity --}}

                            <div>

                                <label class="mb-2 block text-sm font-semibold text-slate-700">
                                    Quantity
                                </label>

                                <input
                                    type="number"
                                    name="quantity"
                                    min="1"
                                    max="20"
                                    required
                                    x-model.number="quantity"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                >

                            </div>

                        </div>


                        {{-- Purchase Button --}}

                        <button
                            type="submit"
                            class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                        >

                            <i data-lucide="shopping-cart" class="h-5 w-5"></i>

                            Buy EPIN

                        </button>

                    </div>

                </div>


                {{-- Summary Card --}}

                <div>

                    <div class="sticky top-24 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">

                        <div class="mb-6 flex items-center gap-3">

                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                                <i data-lucide="receipt" class="h-5 w-5"></i>

                            </div>

                            <div>

                                <h3 class="font-bold text-slate-900">
                                    Order Summary
                                </h3>

                                <p class="text-xs text-slate-500">
                                    Purchase details
                                </p>

                            </div>

                        </div>


                        <div class="space-y-4 text-sm">


                            <div class="flex justify-between gap-4">

                                <span class="text-slate-500">
                                    Price
                                </span>

                                <span class="font-semibold text-slate-900">

                                    ₦<span x-text="Number(amount || 0).toLocaleString('en-NG', {
                                        minimumFractionDigits: 2
                                    })"></span>

                                </span>

                            </div>


                            <div class="flex justify-between gap-4">

                                <span class="text-slate-500">
                                    Quantity
                                </span>

                                <span
                                    class="font-semibold text-slate-900"
                                    x-text="quantity"
                                ></span>

                            </div>


                            <div class="border-t border-slate-100 pt-4">

                                <div class="flex justify-between gap-4">

                                    <span class="font-semibold text-slate-700">
                                        Total
                                    </span>

                                    <span class="text-xl font-bold text-blue-600">

                                        ₦<span x-text="Number(total || 0).toLocaleString('en-NG', {
                                            minimumFractionDigits: 2
                                        })"></span>

                                    </span>

                                </div>

                            </div>


                            <div class="rounded-xl bg-slate-50 p-4">

                                <div class="flex items-start gap-3">

                                    <i
                                        data-lucide="shield-check"
                                        class="mt-0.5 h-5 w-5 shrink-0 text-green-600"
                                    ></i>

                                    <p class="text-xs leading-5 text-slate-500">
                                        Payment will be deducted from your existing wallet balance.
                                    </p>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </form>

    </div>

</div>

@endsection