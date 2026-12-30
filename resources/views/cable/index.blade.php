@extends('layouts.customer')

@section('title', 'Cable TV')
@section('page-title', 'Cable TV')

@section('content')

<div class="max-w-7xl mx-auto space-y-6">

    {{-- =========================================================
         PAGE HEADER
    ========================================================== --}}

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div class="flex items-center gap-3">

            {{-- Back --}}
            <a
                href="{{ route('dashboard') }}"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl
                       border border-slate-200 bg-white text-slate-600 shadow-sm
                       transition hover:bg-slate-50 hover:text-blue-600"
                title="Back to Dashboard"
            >
                <i data-lucide="arrow-left" class="h-5 w-5"></i>
            </a>

            {{-- Title --}}
            <div>

                <div class="flex items-center gap-2">

                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-purple-100 text-purple-600">
                        <i data-lucide="tv" class="h-5 w-5"></i>
                    </div>

                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">
                        Cable TV
                    </h2>

                </div>

                <p class="text-gray-500 mt-1">
                    Renew your DSTV, GOtv or Startimes subscription.
                </p>

            </div>

        </div>

    </div>


    {{-- =========================================================
         SUCCESS MESSAGE
    ========================================================== --}}

    @if(session('success'))

        <div class="rounded-2xl border border-green-200 bg-green-50 p-4 text-green-700">

            <div class="flex items-start gap-3">

                <i data-lucide="circle-check" class="h-5 w-5 mt-0.5"></i>

                <div>
                    <p class="font-semibold">
                        Success
                    </p>

                    <p class="text-sm mt-1">
                        {{ session('success') }}
                    </p>
                </div>

            </div>

        </div>

    @endif


    {{-- =========================================================
         ERROR MESSAGE
    ========================================================== --}}

    @if(session('error'))

        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-700">

            <div class="flex items-start gap-3">

                <i data-lucide="circle-alert" class="h-5 w-5 mt-0.5"></i>

                <div>
                    <p class="font-semibold">
                        Transaction Failed
                    </p>

                    <p class="text-sm mt-1">
                        {{ session('error') }}
                    </p>
                </div>

            </div>

        </div>

    @endif


    {{-- =========================================================
         CABLE TV FORM
    ========================================================== --}}

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">


        {{-- =====================================================
             FORM CARD
        ====================================================== --}}

        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200 shadow-sm">

            <div class="p-6 border-b border-slate-100">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-purple-100 text-purple-600">
                        <i data-lucide="tv-2" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h3 class="font-bold text-lg text-slate-900">
                            Cable Subscription
                        </h3>

                        <p class="text-sm text-gray-500">
                            Enter your subscription details.
                        </p>
                    </div>

                </div>

            </div>


<form action="{{ route('cable.purchase') }}" method="POST" class="space-y-5">
    @csrf

    {{-- Provider --}}
    <div>
        <label class="block text-sm font-semibold text-slate-700 mb-2">
            Cable Provider
        </label>

        <select
            name="provider"
            required
            class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:ring-blue-500"
        >
            <option value="">Select Provider</option>
            <option value="DSTV">DSTV</option>
            <option value="GOtv">GOtv</option>
            <option value="Startimes">Startimes</option>
        </select>
    </div>


    {{-- Smartcard Number --}}
    <div>
        <label class="block text-sm font-semibold text-slate-700 mb-2">
            Smartcard / IUC Number
        </label>

        <input
            type="text"
            name="smartcard_number"
            required
            minlength="6"
            maxlength="30"
            placeholder="Enter smartcard number"
            class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:ring-blue-500"
        >
    </div>


    {{-- Package --}}
    <div>
        <label class="block text-sm font-semibold text-slate-700 mb-2">
            Package
        </label>

        <select
            name="package"
            required
            class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:ring-blue-500"
        >
            <option value="">Select Package</option>
            <option value="DStv Padi">DStv Padi</option>
            <option value="DStv Yanga">DStv Yanga</option>
            <option value="DStv Confam">DStv Confam</option>
            <option value="GOtv Smallie">GOtv Smallie</option>
            <option value="GOtv Jolli">GOtv Jolli</option>
            <option value="Startimes Basic">Startimes Basic</option>
            <option value="Startimes Classic">Startimes Classic</option>
        </select>
    </div>


    {{-- Amount --}}
    <div>
        <label class="block text-sm font-semibold text-slate-700 mb-2">
            Amount
        </label>

        <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500">
                ₦
            </span>

            <input
                type="number"
                name="amount"
                required
                min="100"
                max="500000"
                step="0.01"
                placeholder="0.00"
                class="w-full rounded-xl border border-slate-300 pl-10 pr-4 py-3 focus:border-blue-500 focus:ring-blue-500"
            >
        </div>
    </div>


    {{-- Submit --}}
    <button
        type="submit"
        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
    >
        <i data-lucide="tv" class="h-5 w-5"></i>

        Subscribe Now
    </button>

</form>



        </div>


        {{-- =====================================================
             RIGHT INFORMATION CARD
        ====================================================== --}}

        <div class="space-y-6">


            {{-- Wallet Balance --}}
   <div
    x-data="{ showBalance: true }"
>
    <p
        x-show="showBalance"
        class="text-3xl font-bold"
    >
        ₦{{ number_format((float) $wallet->balance, 2) }}
    </p>

    <p
        x-show="!showBalance"
        class="text-3xl font-bold tracking-widest"
    >
        ₦••••••••
    </p>

    <button
        type="button"
        @click="showBalance = !showBalance"
    >
        <i
            :data-lucide="showBalance ? 'eye' : 'eye-off'"
            class="h-5 w-5"
        ></i>
    </button>
</div>


            {{-- Information --}}
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">

                <div class="flex items-center gap-3 mb-5">

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-purple-100 text-purple-600">
                        <i data-lucide="info" class="h-5 w-5"></i>
                    </div>

                    <h3 class="font-bold text-slate-900">
                        How it works
                    </h3>

                </div>


                <div class="space-y-4">

                    <div class="flex gap-3">

                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-purple-100 text-sm font-bold text-purple-600">
                            1
                        </span>

                        <p class="text-sm text-gray-600">
                            Select your cable TV provider.
                        </p>

                    </div>


                    <div class="flex gap-3">

                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-purple-100 text-sm font-bold text-purple-600">
                            2
                        </span>

                        <p class="text-sm text-gray-600">
                            Enter your Smart Card or IUC number.
                        </p>

                    </div>


                    <div class="flex gap-3">

                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-purple-100 text-sm font-bold text-purple-600">
                            3
                        </span>

                        <p class="text-sm text-gray-600">
                            Select your subscription package.
                        </p>

                    </div>


                    <div class="flex gap-3">

                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-purple-100 text-sm font-bold text-purple-600">
                            4
                        </span>

                        <p class="text-sm text-gray-600">
                            Confirm and pay from your wallet.
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection