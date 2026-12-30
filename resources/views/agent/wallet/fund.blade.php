@extends('layouts.agent')

@section('title', 'Fund Wallet | BHK DataSelling')

@section('content')

<section class="min-h-screen bg-slate-50 py-12">

    <div class="mx-auto max-w-xl px-4 sm:px-6">

        {{-- Header --}}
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
                Add money securely using your preferred payment method.
            </p>

        </div>


        {{-- Current Balance --}}
        <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

            <div class="flex items-center justify-between gap-4">

                <span class="text-sm font-medium text-slate-500">
                    Current Balance
                </span>

                <span
                    id="wallet-balance"
                    class="text-xl font-black text-slate-900"
                >
                    ₦{{ number_format((float) $wallet->balance, 2) }}
                </span>

            </div>

        </div>


        {{-- Payment Message --}}
        <div
            id="payment-message"
            class="mt-6 hidden rounded-xl p-4"
        ></div>


        {{-- Funding Form --}}
        <div class="mt-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

            <form
                id="wallet-funding-form"
                action="{{ route('agent.wallet.fund.initialize') }}"
                method="POST"
                class="space-y-6"
            >

                @csrf


                {{-- Amount --}}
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
                            value="{{ old('amount') }}"
                            placeholder="10,000"
                            required
                            inputmode="decimal"
                            class="w-full rounded-xl border border-slate-200 py-4 pl-10 pr-4 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        >

                    </div>

                    <p class="mt-2 text-xs text-slate-500">
                        Minimum ₦100. Maximum ₦1,000,000.
                    </p>

                </div>


                {{-- Quick Amounts --}}
                <div>

                    <p class="mb-2 text-xs font-semibold text-slate-500">
                        Quick amount
                    </p>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">

                        <button
                            type="button"
                            onclick="setFundAmount(1000)"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:border-blue-500 hover:bg-blue-50 hover:text-blue-600"
                        >
                            ₦1,000
                        </button>

                        <button
                            type="button"
                            onclick="setFundAmount(2000)"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:border-blue-500 hover:bg-blue-50 hover:text-blue-600"
                        >
                            ₦2,000
                        </button>

                        <button
                            type="button"
                            onclick="setFundAmount(5000)"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:border-blue-500 hover:bg-blue-50 hover:text-blue-600"
                        >
                            ₦5,000
                        </button>

                        <button
                            type="button"
                            onclick="setFundAmount(10000)"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:border-blue-500 hover:bg-blue-50 hover:text-blue-600"
                        >
                            ₦10,000
                        </button>

                    </div>

                </div>


                {{-- Payment Methods --}}
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">

                    <p class="text-sm font-black text-slate-900">
                        Payment methods
                    </p>

                    <div class="mt-4 grid grid-cols-2 gap-3">

                        <div class="rounded-xl border border-slate-200 bg-white p-4">

                            <i
                                data-lucide="credit-card"
                                class="h-5 w-5 text-blue-600"
                            ></i>

                            <p class="mt-2 text-sm font-bold text-slate-800">
                                Card
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Visa, Mastercard, Verve
                            </p>

                        </div>


                        <div class="rounded-xl border border-slate-200 bg-white p-4">

                            <i
                                data-lucide="landmark"
                                class="h-5 w-5 text-blue-600"
                            ></i>

                            <p class="mt-2 text-sm font-bold text-slate-800">
                                Bank
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Available channels
                            </p>

                        </div>


                        <div class="rounded-xl border border-slate-200 bg-white p-4">

                            <i
                                data-lucide="smartphone"
                                class="h-5 w-5 text-blue-600"
                            ></i>

                            <p class="mt-2 text-sm font-bold text-slate-800">
                                USSD
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Pay with your bank
                            </p>

                        </div>


                        <div class="rounded-xl border border-slate-200 bg-white p-4">

                            <i
                                data-lucide="arrow-right-left"
                                class="h-5 w-5 text-blue-600"
                            ></i>

                            <p class="mt-2 text-sm font-bold text-slate-800">
                                Transfer
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Where enabled
                            </p>

                        </div>

                    </div>

                </div>


                {{-- Secure Payment --}}
                <div class="rounded-xl bg-blue-50 p-4">

                    <div class="flex gap-3">

                        <i
                            data-lucide="shield-check"
                            class="h-5 w-5 shrink-0 text-blue-600"
                        ></i>

                        <div>

                            <p class="text-sm font-bold text-blue-900">
                                Secure Payment
                            </p>

                            <p class="mt-1 text-xs leading-5 text-blue-700">
                                Payment is securely handled by Paystack.
                                Your card details are not stored by this application.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- Submit --}}
                <button
                    id="fund-wallet-button"
                    type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-4 font-bold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                >

                    <i
                        data-lucide="credit-card"
                        class="h-5 w-5"
                    ></i>

                    <span id="fund-wallet-button-text">
                        Continue to Payment
                    </span>

                </button>

            </form>

        </div>


        {{-- Back --}}
        <div class="mt-6 text-center">

            <a
                href="{{ route('agent.wallet') }}"
                class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-blue-600"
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


@push('scripts')

<script src="https://js.paystack.co/v2/inline.js"></script>

<script>

document.addEventListener('DOMContentLoaded', function () {

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }


    const form =
        document.getElementById('wallet-funding-form');

    const amountInput =
        document.getElementById('amount');

    const button =
        document.getElementById('fund-wallet-button');

    const buttonText =
        document.getElementById('fund-wallet-button-text');

    const messageBox =
        document.getElementById('payment-message');

    const balanceElement =
        document.getElementById('wallet-balance');


    function showMessage(message, type = 'error') {

        messageBox.textContent = message;

        messageBox.classList.remove(
            'hidden',
            'border',
            'bg-red-50',
            'text-red-700',
            'border-red-200',
            'bg-green-50',
            'text-green-700',
            'border-green-200',
            'bg-yellow-50',
            'text-yellow-700',
            'border-yellow-200'
        );

        messageBox.classList.add('border');


        if (type === 'success') {

            messageBox.classList.add(
                'bg-green-50',
                'text-green-700',
                'border-green-200'
            );

        } else if (type === 'warning') {

            messageBox.classList.add(
                'bg-yellow-50',
                'text-yellow-700',
                'border-yellow-200'
            );

        } else {

            messageBox.classList.add(
                'bg-red-50',
                'text-red-700',
                'border-red-200'
            );
        }
    }


    function hideMessage() {

        messageBox.classList.add('hidden');

    }


    function setLoading(loading) {

        button.disabled = loading;

        buttonText.textContent =
            loading
                ? 'Preparing secure payment...'
                : 'Continue to Payment';

    }


    async function verifyFunding(reference) {

        const response = await fetch(
            "{{ route('agent.wallet.fund.verify') }}",
            {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN':
                        document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute('content')
                },

                body: JSON.stringify({
                    reference: reference
                })
            }
        );


        const data = await response.json();


        if (!response.ok || !data.success) {

            throw new Error(
                data.message ||
                'Payment verification failed.'
            );

        }


        return data;

    }


    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        hideMessage();


        const amount =
            parseFloat(amountInput.value);


        if (
            !Number.isFinite(amount) ||
            amount < 100 ||
            amount > 1000000
        ) {

            showMessage(
                'Please enter an amount between ₦100 and ₦1,000,000.'
            );

            return;
        }


        setLoading(true);


        try {

            /*
             * Step 1:
             * Ask Laravel to initialize the Paystack transaction.
             */
            const response = await fetch(
                "{{ route('agent.wallet.fund.initialize') }}",
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN':
                            document
                                .querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                    },

                    body: JSON.stringify({
                        amount: amount
                    })
                }
            );


            const data = await response.json();


            if (!response.ok || !data.success) {

                throw new Error(
                    data.message ||
                    'Unable to initialize payment.'
                );

            }


            const accessCode =
                data.data.access_code;


            if (!accessCode) {

                throw new Error(
                    'Paystack did not provide a payment access code.'
                );

            }


            /*
             * Step 2:
             * Open Paystack checkout inside the current application.
             *
             * No browser redirect.
             */
            const paystack =
                new PaystackPop();


            await paystack.resumeTransaction(
                accessCode
            );


            /*
             * Paystack V2 handles completion through
             * its transaction callbacks/events.
             *
             * The verification listener below handles
             * the returned transaction reference.
             */
        } catch (error) {

            console.error(
                'Wallet funding error:',
                error
            );

            showMessage(
                error.message ||
                'Unable to start payment.'
            );

            setLoading(false);
        }

    });


    /*
     * Paystack V2 transaction completion.
     *
     * The actual verification must happen on Laravel.
     */
    window.verifyWalletPayment = async function (reference) {

        try {

            showMessage(
                'Payment received. Confirming your payment securely...',
                'warning'
            );


            const result =
                await verifyFunding(reference);


            if (
                result.status === 'successful'
            ) {

                if (
                    result.data &&
                    result.data.balance !== null &&
                    result.data.balance !== undefined
                ) {

                    balanceElement.textContent =
                        '₦' +
                        Number(
                            result.data.balance
                        ).toLocaleString(
                            'en-NG',
                            {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }
                        );

                }


                showMessage(
                    result.message,
                    'success'
                );

                // Redirect only after the server confirms successful funding.
                window.setTimeout(() => {
                    window.location.assign(@json(route('agent.dashboard')));
                }, 1500);

            } else {

                showMessage(
                    result.message,
                    'warning'
                );

            }

        } catch (error) {

            console.error(
                'Payment verification error:',
                error
            );

            showMessage(
                error.message ||
                'We could not confirm the payment yet.'
            );

        } finally {

            setLoading(false);

        }

    };


    window.setFundAmount = function (amount) {

        amountInput.value = amount;

        amountInput.dispatchEvent(
            new Event('input')
        );

        amountInput.focus();

    };


    if (typeof lucide !== 'undefined') {

        lucide.createIcons();

    }

});

</script>

@endpush

@endsection