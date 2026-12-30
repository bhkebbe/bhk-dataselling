<!DOCTYPE html>
<html lang="en">

<head>
    @include('components.brand-meta')

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Verify Email | BHK DataSelling</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>


<body class="min-h-screen bg-slate-50">

    <div class="min-h-screen flex items-center justify-center px-4 py-10">

        <div class="w-full max-w-md">


            <!-- Logo / Brand -->

            <div class="mb-8 text-center">

                <a href="{{ route('home') }}">

                    <img
                        src="{{ asset('images/sslogo.jpeg') }}"
                        alt="{{ config('app.name', 'BHK DataSelling') }}"
                        class="mx-auto mb-4 h-16 w-auto rounded-full object-contain"
                    >

                </a>


                

                <h1 class="text-2xl font-bold text-slate-900">
                    Verify Your Email
                </h1>


                <p class="mt-2 text-sm text-slate-600">
                    We've sent a 6-digit verification code to
                </p>


                <p class="mt-1 break-all font-semibold text-slate-900">
                    {{ $pendingRegistration->email }}
                </p>

            </div>


            <!-- Verification Card -->

            <div
                class="rounded-2xl bg-white p-6 shadow-xl ring-1 ring-slate-200 sm:p-8"
            >


            <!-- Email Icon -->

                <div
                    class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg"
                >

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="h-7 w-7"
                    >
                        <rect
                            width="20"
                            height="16"
                            x="2"
                            y="4"
                            rx="2"
                        ></rect>

                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                    </svg>

                </div>

                <!-- Success Message -->

                @if (session('success'))

                    <div
                        class="mb-5 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
                    >

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="mt-0.5 h-5 w-5 shrink-0"
                        >
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>

                        <span>
                            {{ session('success') }}
                        </span>

                    </div>

                @endif


                <!-- General Error -->

                @if (session('error'))

                    <div
                        class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                    >

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="mt-0.5 h-5 w-5 shrink-0"
                        >
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" x2="12" y1="8" y2="12"></line>
                            <line x1="12" x2="12.01" y1="16" y2="16"></line>
                        </svg>

                        <span>
                            {{ session('error') }}
                        </span>

                    </div>

                @endif


                <!-- OTP Errors -->

                @error('otp')

                    <div
                        class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                    >

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="mt-0.5 h-5 w-5 shrink-0"
                        >
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" x2="12" y1="8" y2="12"></line>
                            <line x1="12" x2="12.01" y1="16" y2="16"></line>
                        </svg>

                        <span>
                            {{ $message }}
                        </span>

                    </div>

                @enderror


                <!-- Verify OTP Form -->

                <form
                    id="verifyOtpForm"
                    method="POST"
                    action="{{ route('registration.otp.verify') }}"
                >

                    @csrf


                    <div>

                        <label
                            for="otp"
                            class="mb-2 block text-sm font-medium text-slate-700"
                        >
                            Verification Code
                        </label>


                        <input
                            type="text"
                            id="otp"
                            name="otp"
                            value="{{ old('otp') }}"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="6"
                            pattern="[0-9]{6}"
                            required
                            autofocus
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-4 text-center text-2xl font-bold tracking-[0.5em] text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            placeholder="000000"
                        >

                    </div>


                    <!-- Verify Button -->

                    <button
                        id="verifyOtpButton"
                        type="submit"
                        class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200 disabled:cursor-not-allowed disabled:opacity-70"
                    >

                        <!-- Verify Icon -->

                        <span
                            id="verifyOtpIcon"
                            class="flex items-center justify-center"
                        >

                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="h-5 w-5"
                            >
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <path d="m9 12 2 2 4-4"></path>
                            </svg>

                        </span>


                        <!-- Verify Spinner -->

                        <span
                            id="verifyOtpSpinner"
                            class="hidden items-center justify-center"
                            aria-hidden="true"
                        >

                            <svg
                                class="h-5 w-5 animate-spin"
                                viewBox="0 0 24 24"
                                fill="none"
                            >

                                <circle
                                    class="opacity-25"
                                    cx="12"
                                    cy="12"
                                    r="9"
                                    stroke="currentColor"
                                    stroke-width="3"
                                ></circle>

                                <path
                                    class="opacity-90"
                                    fill="currentColor"
                                    d="M21 12a9 9 0 0 1-9 9v-3a6 6 0 0 1-6-6h3Z"
                                ></path>

                            </svg>

                        </span>


                        <span id="verifyOtpText">
                            Verify Email
                        </span>

                    </button>

                </form>


                <!-- Resend -->

                <div class="mt-6 border-t border-slate-200 pt-6 text-center">

                    <p class="text-sm text-slate-500">
                        Didn't receive the code?
                    </p>


                    <form
                        method="POST"
                        action="{{ route('registration.otp.resend') }}"
                        class="mt-2"
                        id="resend-form"
                    >

                        @csrf


                        <button
                            type="submit"
                            id="resend-button"
                            class="inline-flex items-center justify-center gap-2 font-semibold text-indigo-600 transition hover:text-indigo-700 disabled:cursor-not-allowed disabled:text-slate-400"
                        >

                            <!-- Resend Icon -->

                            <span
                                id="resendIcon"
                                class="flex items-center justify-center"
                            >

                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    class="h-4 w-4"
                                >
                                    <path d="M3 12a9 9 0 0 1 15-6.7L21 8"></path>
                                    <path d="M21 3v5h-5"></path>
                                    <path d="M21 12a9 9 0 0 1-15 6.7L3 16"></path>
                                    <path d="M3 21v-5h5"></path>
                                </svg>

                            </span>


                            <!-- Resend Spinner -->

                            <span
                                id="resendSpinner"
                                class="hidden items-center justify-center"
                                aria-hidden="true"
                            >

                                <svg
                                    class="h-4 w-4 animate-spin"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >

                                    <circle
                                        class="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="9"
                                        stroke="currentColor"
                                        stroke-width="3"
                                    ></circle>

                                    <path
                                        class="opacity-90"
                                        fill="currentColor"
                                        d="M21 12a9 9 0 0 1-9 9v-3a6 6 0 0 1-6-6h3Z"
                                    ></path>

                                </svg>

                            </span>


                            <span id="resendText">
                                Resend verification code
                            </span>

                        </button>

                    </form>


                    <p
                        id="resend-countdown"
                        class="mt-2 hidden text-xs text-slate-500"
                    ></p>

                </div>


                <!-- Registration Information -->

                <div class="mt-6 rounded-xl bg-slate-50 px-4 py-3">

                    <p class="text-center text-xs leading-5 text-slate-500">

                        Your verification code is valid for

                        <span class="font-semibold text-slate-700">
                            10 minutes
                        </span>.

                        You have a maximum of 5 verification attempts.

                    </p>

                </div>

            </div>


            <!-- Footer -->

            <p class="mt-6 text-center text-xs text-slate-500">
                © {{ date('Y') }} BHK DataSelling. All rights reserved.
            </p>

        </div>

    </div>


    <script>

        /*
        |--------------------------------------------------------------------------
        | OTP Input
        |--------------------------------------------------------------------------
        */

        const otpInput = document.getElementById('otp');

        if (otpInput) {

            otpInput.addEventListener('input', function () {

                this.value = this.value
                    .replace(/\D/g, '')
                    .slice(0, 6);

            });

        }


        /*
        |--------------------------------------------------------------------------
        | Verify OTP Loading State
        |--------------------------------------------------------------------------
        */

        const verifyOtpForm = document.getElementById('verifyOtpForm');
        const verifyOtpButton = document.getElementById('verifyOtpButton');
        const verifyOtpIcon = document.getElementById('verifyOtpIcon');
        const verifyOtpSpinner = document.getElementById('verifyOtpSpinner');
        const verifyOtpText = document.getElementById('verifyOtpText');


        if (verifyOtpForm) {

            verifyOtpForm.addEventListener('submit', function (event) {

                if (verifyOtpForm.dataset.submitting === 'true') {

                    event.preventDefault();

                    return;

                }


                verifyOtpForm.dataset.submitting = 'true';


                if (verifyOtpButton) {
                    verifyOtpButton.disabled = true;
                }


                if (verifyOtpIcon) {
                    verifyOtpIcon.classList.add('hidden');
                }


                if (verifyOtpSpinner) {

                    verifyOtpSpinner.classList.remove('hidden');
                    verifyOtpSpinner.classList.add('inline-flex');

                }


                if (verifyOtpText) {
                    verifyOtpText.textContent = 'Verifying...';
                }

            });

        }


        /*
        |--------------------------------------------------------------------------
        | Resend OTP Loading State
        |--------------------------------------------------------------------------
        */

        const resendForm = document.getElementById('resend-form');
        const resendButton = document.getElementById('resend-button');
        const resendIcon = document.getElementById('resendIcon');
        const resendSpinner = document.getElementById('resendSpinner');
        const resendText = document.getElementById('resendText');
        const countdown = document.getElementById('resend-countdown');


        let seconds = 60;


        function startResendCountdown() {

            if (!resendButton || !countdown) {
                return;
            }


            resendButton.disabled = true;

            countdown.classList.remove('hidden');

            countdown.textContent =
                `You can request another code in ${seconds} seconds.`;


            const timer = setInterval(() => {

                seconds--;


                countdown.textContent =
                    `You can request another code in ${seconds} seconds.`;


                if (seconds <= 0) {

                    clearInterval(timer);

                    resendButton.disabled = false;

                    countdown.classList.add('hidden');

                    seconds = 60;

                }

            }, 1000);

        }


        if (resendForm) {

            resendForm.addEventListener('submit', function (event) {

                if (resendForm.dataset.submitting === 'true') {

                    event.preventDefault();

                    return;

                }


                resendForm.dataset.submitting = 'true';


                if (resendButton) {
                    resendButton.disabled = true;
                }


                if (resendIcon) {
                    resendIcon.classList.add('hidden');
                }


                if (resendSpinner) {

                    resendSpinner.classList.remove('hidden');
                    resendSpinner.classList.add('inline-flex');

                }


                if (resendText) {
                    resendText.textContent = 'Resending...';
                }

            });

        }


        /*
        |--------------------------------------------------------------------------
        | Start cooldown after page load
        |--------------------------------------------------------------------------
        */

        @if (
            $pendingRegistration->otp_sent_at &&
            $pendingRegistration->otp_sent_at->gt(now()->subSeconds(60))
        )

            startResendCountdown();

        @endif

    </script>

</body>

</html>