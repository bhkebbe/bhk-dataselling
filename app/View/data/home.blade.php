@extends('layouts.customer')

@section('title', 'Buy Data')
@section('page-title', 'Buy Data')

@section('content')

<div class="max-w-6xl mx-auto space-y-6">

    {{-- Header --}}
    <div>

        <div class="flex items-center gap-3">

            <div class="w-12 h-12 rounded-2xl bg-green-100
                        flex items-center justify-center text-2xl">
                📶
            </div>

            <div>

                <h1 class="text-2xl sm:text-3xl font-bold">
                    Buy Data
                </h1>

                <p class="text-gray-500 mt-1">
                    Purchase affordable data bundles instantly.
                </p>

            </div>

        </div>

    </div>


    {{-- Main Card --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">


        {{-- Purchase Form --}}
        <div class="lg:col-span-2">

            <div class="bg-white rounded-2xl border
                        shadow-sm p-5 sm:p-7">

                <div class="mb-6">

                    <h2 class="text-xl font-bold">
                        Data Purchase
                    </h2>

                    <p class="text-sm text-gray-500 mt-1">
                        Enter the details below to continue.
                    </p>

                </div>


                {{-- Network --}}
                <div class="mb-6">

                    <label class="block text-sm font-semibold mb-2">
                        Select Network
                    </label>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">

                        {{-- MTN --}}
                        <button
                            type="button"
                            class="network-btn border rounded-xl p-4
                                   hover:border-yellow-500
                                   hover:bg-yellow-50 transition"
                            data-network="MTN"
                        >

                            <div class="text-2xl">
                                📱
                            </div>

                            <p class="font-semibold mt-2">
                                MTN
                            </p>

                        </button>


                        {{-- Airtel --}}
                        <button
                            type="button"
                            class="network-btn border rounded-xl p-4
                                   hover:border-red-500
                                   hover:bg-red-50 transition"
                            data-network="Airtel"
                        >

                            <div class="text-2xl">
                                📱
                            </div>

                            <p class="font-semibold mt-2">
                                Airtel
                            </p>

                        </button>


                        {{-- Glo --}}
                        <button
                            type="button"
                            class="network-btn border rounded-xl p-4
                                   hover:border-green-500
                                   hover:bg-green-50 transition"
                            data-network="Glo"
                        >

                            <div class="text-2xl">
                                📱
                            </div>

                            <p class="font-semibold mt-2">
                                Glo
                            </p>

                        </button>


                        {{-- 9mobile --}}
                        <button
                            type="button"
                            class="network-btn border rounded-xl p-4
                                   hover:border-green-600
                                   hover:bg-green-50 transition"
                            data-network="9mobile"
                        >

                            <div class="text-2xl">
                                📱
                            </div>

                            <p class="font-semibold mt-2">
                                9mobile
                            </p>

                        </button>

                    </div>

                </div>


                {{-- Phone Number --}}
                <div class="mb-6">

                    <label
                        for="phone"
                        class="block text-sm font-semibold mb-2"
                    >
                        Phone Number
                    </label>

                    <input
                        type="tel"
                        id="phone"
                        placeholder="08012345678"
                        maxlength="11"
                        class="w-full border rounded-xl px-4 py-3
                               focus:ring-2 focus:ring-indigo-500
                               focus:border-indigo-500 outline-none"
                    >

                    <p class="text-xs text-gray-500 mt-2">
                        Enter the phone number that will receive the data.
                    </p>

                </div>


                {{-- Data Plan --}}
                <div class="mb-6">

                    <label
                        for="plan"
                        class="block text-sm font-semibold mb-2"
                    >
                        Data Plan
                    </label>

                    <select
                        id="plan"
                        class="w-full border rounded-xl px-4 py-3
                               focus:ring-2 focus:ring-indigo-500
                               focus:border-indigo-500 outline-none"
                    >

                        <option value="">
                            Select a data plan
                        </option>

                        <option value="500">
                            500MB — ₦500
                        </option>

                        <option value="1000">
                            1GB — ₦1,000
                        </option>

                        <option value="1500">
                            2GB — ₦1,500
                        </option>

                        <option value="2500">
                            5GB — ₦2,500
                        </option>

                        <option value="5000">
                            10GB — ₦5,000
                        </option>

                    </select>

                </div>


                {{-- Network Display --}}
                <div
                    id="selectedNetwork"
                    class="hidden bg-indigo-50 border
                           border-indigo-100 rounded-xl p-4 mb-6"
                >

                    <div class="flex justify-between">

                        <span class="text-sm text-gray-600">
                            Network
                        </span>

                        <span
                            id="networkName"
                            class="font-semibold text-indigo-600"
                        >
                        </span>

                    </div>

                </div>


                {{-- Purchase Button --}}
                <button
                    type="button"
                    id="purchaseBtn"
                    class="w-full bg-indigo-600
                           hover:bg-indigo-700
                           text-white font-semibold
                           py-3.5 rounded-xl
                           transition"
                >
                    Continue
                </button>

            </div>

        </div>


        {{-- Sidebar --}}
        <div class="space-y-5">


            {{-- Wallet --}}
            <div class="bg-white border rounded-2xl
                        shadow-sm p-5">

                <p class="text-sm text-gray-500">
                    Wallet Balance
                </p>

                <h3 class="text-2xl font-bold mt-2">
                    ₦0.00
                </h3>

                <a
                    href="{{ route('wallet.fund') }}"
                    class="block text-center mt-4
                           bg-indigo-600 text-white
                           py-3 rounded-xl font-semibold
                           hover:bg-indigo-700 transition"
                >
                    Fund Wallet
                </a>

            </div>


            {{-- Information --}}
            <div class="bg-indigo-50 border
                        border-indigo-100
                        rounded-2xl p-5">

                <div class="flex gap-3">

                    <div class="text-xl">
                        💡
                    </div>

                    <div>

                        <h3 class="font-bold">
                            Important
                        </h3>

                        <ul class="text-sm text-gray-600
                                   mt-3 space-y-2">

                            <li>
                                • Make sure the phone number is correct.
                            </li>

                            <li>
                                • Data purchases are processed instantly.
                            </li>

                            <li>
                                • Ensure you have enough wallet balance.
                            </li>

                        </ul>

                    </div>

                </div>

            </div>


            {{-- Support --}}
            <div class="bg-white border rounded-2xl
                        p-5">

                <h3 class="font-bold">
                    Need Help?
                </h3>

                <p class="text-sm text-gray-500 mt-2">
                    Contact our support team if you have any problems.
                </p>

                <a
                    href="{{ route('contact') }}"
                    class="inline-block mt-4
                           text-indigo-600 font-semibold"
                >
                    Contact Support →
                </a>

            </div>

        </div>

    </div>

</div>


{{-- JavaScript --}}
<script>

document.addEventListener('DOMContentLoaded', function () {

    const networkButtons =
        document.querySelectorAll('.network-btn');

    const selectedNetwork =
        document.getElementById('selectedNetwork');

    const networkName =
        document.getElementById('networkName');

    networkButtons.forEach(button => {

        button.addEventListener('click', function () {

            networkButtons.forEach(btn => {

                btn.classList.remove(
                    'border-indigo-600',
                    'bg-indigo-50'
                );

            });

            this.classList.add(
                'border-indigo-600',
                'bg-indigo-50'
            );

            const network =
                this.dataset.network;

            networkName.textContent =
                network;

            selectedNetwork.classList.remove(
                'hidden'
            );

        });

    });


    document
        .getElementById('purchaseBtn')
        .addEventListener('click', function () {

            const phone =
                document.getElementById('phone').value;

            const plan =
                document.getElementById('plan').value;

            if (!phone) {

                alert(
                    'Please enter a phone number.'
                );

                return;
            }

            if (phone.length !== 11) {

                alert(
                    'Please enter a valid 11-digit phone number.'
                );

                return;
            }

            if (!plan) {

                alert(
                    'Please select a data plan.'
                );

                return;
            }

            alert(
                'Data purchase review will be implemented next.'
            );

        });

});

</script>

@endsection