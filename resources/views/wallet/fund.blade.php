@extends('layouts.app')

@section('title', 'Fund Wallet | BHK DataSelling')

@section('content')

<section class="min-h-screen bg-slate-50 py-12">

    <div class="mx-auto max-w-xl px-4 sm:px-6">

        <div class="text-center">

            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-lg">

                <i
                    data-lucide="wallet"
                    class="h-7 w-7"
                ></i>

            </div>

            <h1 class="mt-6 text-3xl font-black text-slate-900">
                Fund Your Wallet
            </h1>

            <p class="mt-3 text-sm text-slate-500">
                Add money to your wallet and use it to purchase services.
            </p>

        </div>


        {{-- Current balance --}}

        <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-5">

            <div class="flex items-center justify-between">

                <span class="text-sm text-slate-500">
                    Current Balance
                </span>

                <span class="text-xl font-black text-slate-900">
                    ₦{{ number_format((float) $wallet->balance, 2) }}
                </span>

            </div>

        </div>


        {{-- Errors --}}

        @if($errors->any())

            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4">

                <div class="flex gap-3">

                    <i
                        data-lucide="alert-circle"
                        class="h-5 w-5 text-red-600"
                    ></i>

                    <div class="space-y-1">

                        @foreach($errors->all() as $error)

                            <p class="text-sm text-red-700">
                                {{ $error }}
                            </p>

                        @endforeach

                    </div>

                </div>

            </div>

        @endif


        {{-- Funding form --}}

        <div class="mt-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

            <form
                action="{{ route('wallet.fund.initialize') }}"
                method="POST"
                class="space-y-6"
            >

                @csrf


                <div>

                    <label
                        for="amount"
                        class="mb-2 block text-sm font-bold text-slate-700"
                    >
                        Amount
                    </label>


                    <div class="relative">

                        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-500">
                            ₦
                        </span>

                        <input
                            type="number"
                            id="amount"
                            name="amount"
                            min="100"
                            max="1000000"
                            step="100"
                            placeholder="10,000"
                            required
                            class="w-full rounded-xl border border-slate-200 py-4 pl-10 pr-4 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        >

                    </div>

                    <p class="mt-2 text-xs text-slate-500">
                        Minimum ₦100.
                    </p>

                </div>


                <div class="rounded-xl bg-blue-50 p-4">

                    <div class="flex gap-3">

                        <i
                            data-lucide="shield-check"
                            class="h-5 w-5 flex-shrink-0 text-blue-600"
                        ></i>

                        <div>

                            <p class="text-sm font-bold text-blue-900">
                                Secure Payment
                            </p>

                            <p class="mt-1 text-xs leading-5 text-blue-700">
                                You will be redirected to the secure payment
                                page to complete your wallet funding.
                            </p>

                        </div>

                    </div>

                </div>


                <button
                    type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-4 font-bold text-white transition hover:bg-blue-700"
                >

                    <i
                        data-lucide="credit-card"
                        class="h-5 w-5"
                    ></i>

                    Continue to Payment

                </button>

            </form>

        </div>


        <div class="mt-6 text-center">

            <a
                href="{{ route('wallet') }}"
                class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-blue-600"
            >

                <i
                    data-lucide="arrow-left"
                    class="h-4 w-4"
                ></i>

                Back to Wallet

            </a>

        </div>

    </div>

</section>

@endsection