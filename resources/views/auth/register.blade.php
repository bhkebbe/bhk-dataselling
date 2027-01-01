<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('components.brand-meta')

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Create Account | {{ config('app.name', 'BHK DataSelling') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>


<body class="min-h-screen bg-slate-50">

    <div class="flex min-h-screen items-center justify-center px-4 py-10">

        <div class="w-full max-w-md">

            {{-- Register Card --}}

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8">

                <form
                    id="customerRegisterForm"
                    method="POST"
                    action="{{ route('register') }}"
                    class="space-y-5"
                >

                    @csrf


                    {{-- Logo --}}

                    <div class="mb-2 text-center">

                        <a href="{{ route('home') }}">

                            <img
                                src="{{ asset('images/bhklogo.jpg') }}"
                                alt="{{ config('app.name', 'BHK DataSelling') }}"
                                class="mx-auto h-16 w-auto rounded-full object-contain"
                            >

                        </a>

                        <h1 class="mt-5 mb-5 text-xl font-black text-slate-900">
                            Register to start using our services.
                        </h1>

                    </div>


                    {{-- Name --}}

                    <div>

                        <label
                            for="name"
                            class="mb-2 block text-sm font-bold text-slate-700"
                        >
                            Full Name
                        </label>

                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            required
                            autofocus
                            autocomplete="name"
                            placeholder="Enter your full name"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3.5 text-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        >

                        @error('name')

                            <p class="mt-2 text-xs text-red-600">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    {{-- Email --}}

                    <div>

                        <label
                            for="email"
                            class="mb-2 block text-sm font-bold text-slate-700"
                        >
                            Email Address
                        </label>

                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="username"
                            placeholder="you@example.com"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3.5 text-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        >

                        @error('email')

                            <p class="mt-2 text-xs text-red-600">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    {{-- Phone Number --}}

                    <div class="input-group">

                        <label
                            for="register_phone"
                            class="mb-2 block text-sm font-bold text-slate-700"
                        >
                            Phone Number
                        </label>

                        <div class="relative">

                            <i
                                data-lucide="phone"
                                class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                            ></i>

                            <input
                                type="tel"
                                id="register_phone"
                                name="phone"
                                value="{{ old('phone') }}"
                                placeholder="08012345678"
                                autocomplete="tel"
                                inputmode="numeric"
                                maxlength="11"
                                required
                                class="w-full rounded-xl border border-slate-200 px-4 py-3.5 pl-12 text-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                            >

                        </div>

                        @error('phone')

                            <p class="mt-2 text-xs text-red-600">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    {{-- Referral Code --}}

                    <div>

                        <label
                            for="referral_code"
                            class="mb-2 block text-sm font-bold text-slate-700"
                        >
                            Referral Code

                            <span class="font-normal text-slate-400">
                                (Optional)
                            </span>
                        </label>

                        <input
                            id="referral_code"
                            name="referral_code"
                            type="text"
                            value="{{ old('referral_code', request('ref')) }}"
                            autocomplete="off"
                            placeholder="Enter referral code if you have one"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3.5 text-sm uppercase outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        >

                        @error('referral_code')

                            <p class="mt-2 text-xs text-red-600">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    {{-- Password --}}

                    <div>

                        <label
                            for="password"
                            class="mb-2 block text-sm font-bold text-slate-700"
                        >
                            Password
                        </label>

                        <div class="relative">

                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="new-password"
                                placeholder="Create a strong password"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3.5 pr-12 text-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                            >

                            <button
                                type="button"
                                onclick="togglePassword('password', 'passwordEye')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                aria-label="Show password"
                            >

                                <svg
                                    id="passwordEye"
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.8"
                                    stroke="currentColor"
                                    class="h-5 w-5"
                                >

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M2.036 12.322a1.012 1.012 0 010-.644C3.423 7.51 7.36 4.5 12 4.5c4.64 0 8.577 3.01 9.964 7.178.07.21.07.434 0 .644C20.577 16.49 16.64 19.5 12 19.5c-4.64 0-8.577-3.01-9.964-7.178z"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                    />

                                </svg>

                            </button>

                        </div>

                        @error('password')

                            <p class="mt-2 text-xs text-red-600">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    {{-- Confirm Password --}}

                    <div>

                        <label
                            for="password_confirmation"
                            class="mb-2 block text-sm font-bold text-slate-700"
                        >
                            Confirm Password
                        </label>

                        <div class="relative">

                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                required
                                autocomplete="new-password"
                                placeholder="Repeat your password"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3.5 pr-12 text-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                            >

                            <button
                                type="button"
                                onclick="togglePassword('password_confirmation', 'confirmPasswordEye')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                aria-label="Show password"
                            >

                                <svg
                                    id="confirmPasswordEye"
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.8"
                                    stroke="currentColor"
                                    class="h-5 w-5"
                                >

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M2.036 12.322a1.012 1.012 0 010-.644C3.423 7.51 7.36 4.5 12 4.5c4.64 0 8.577 3.01 9.964 7.178.07.21.07.434 0 .644C20.577 16.49 16.64 19.5 12 19.5c-4.64 0-8.577 3.01-9.964-7.178z"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                    />

                                </svg>

                            </button>

                        </div>

                    </div>


                    {{-- Register button --}}

                    <button
                        id="customerRegisterButton"
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-4 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-70"
                    >

                        {{-- Normal icon --}}

                        <span
                            id="customerRegisterIcon"
                            class="flex items-center justify-center"
                        >
                            <i
                                data-lucide="user-plus"
                                class="h-5 w-5"
                            ></i>
                        </span>


                        {{-- Spinner --}}

                        <span
                            id="customerRegisterSpinner"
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
                                    d="M21 12a9 9 0 0 1-9 9v-3a6 6 0 0 0 6-6h3Z"
                                ></path>

                            </svg>

                        </span>


                        <span id="customerRegisterText">
                            Create Account
                        </span>

                    </button>

                </form>


                {{-- Continue with Google --}}

                <div class="mt-6">

                    <div class="relative mb-5">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-slate-200"></div>
                        </div>
                        <div class="relative flex justify-center">
                            <span class="bg-white px-4 text-xs font-semibold uppercase tracking-wider text-slate-400">
                                Or continue with
                            </span>
                        </div>
                    </div>

                    <a
                        id="googleRegisterButton"
                        href="{{ route('google.redirect', ['portal' => 'customer']) }}"
                        class="flex w-full items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-5 py-3.5 text-sm font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:shadow"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 48 48" aria-hidden="true">
                            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 3.01 13.22l7.98 6.19C12.88 13.72 18.01 9.5 24 9.5z"/>
                            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.76 7.18l7.73 6C44.42 37.96 46.98 31.88 46.98 24.55z"/>
                            <path fill="#FBBC05" d="M10.99 28.59A14.4 14.4 0 0 1 10.2 24c0-1.59.27-3.12.76-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.87.93 7.52 2.58 10.78l8.41-6.19z"/>
                            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.91-5.8l-7.73-6c-2.15 1.45-4.89 2.3-8.18 2.3-5.99 0-11.12-4.22-13.01-9.91l-8.41 6.19C6.51 42.62 14.62 48 24 48z"/>
                        </svg>

                        Continue with Google
                    </a>

                </div>


                {{-- Login --}}

                <div class="mt-7 border-t border-slate-100 pt-6 text-center">

                    <p class="text-sm text-slate-500">

                        Already have an account?

                        <a
                            href="{{ route('login') }}"
                            class="font-bold text-blue-600 hover:text-blue-700"
                        >
                            Login
                        </a>

                    </p>

                </div>

            </div>


            {{-- Back to website --}}

            <div class="mt-6 text-center">

                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-blue-600"
                >

                    <i
                        data-lucide="arrow-left"
                        class="h-4 w-4"
                    ></i>

                    Back to website

                </a>

            </div>

        </div>

    </div>


    {{-- Password Toggle --}}

    <script>

        function togglePassword(inputId, iconId) {

            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);

            if (!input || !icon) {
                return;
            }

            if (input.type === 'password') {

                input.type = 'text';

                icon.innerHTML = `
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c1.61 0 3.14-.362 4.5-1.007"
                    />

                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M6.228 6.228A10.451 10.451 0 0112 4.5c4.756 0 8.774 3.162 10.066 7.5a10.523 10.523 0 01-4.132 5.411"
                    />

                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M6.228 6.228L3 3m3.228 3.228l3.65 3.65m0 0a3 3 0 104.243 4.243m-4.243-4.243l4.243 4.243m0 0L21 21"
                    />
                `;

            } else {

                input.type = 'password';

                icon.innerHTML = `
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M2.036 12.322a1.012 1.012 0 010-.644C3.423 7.51 7.36 4.5 12 4.5c4.64 0 8.577 3.01 9.964 7.178.07.21.07.434 0 .644C20.577 16.49 16.64 19.5 12 19.5c-4.64 0-8.577 3.01-9.964-7.178z"
                    />

                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                    />
                `;

            }

        }



<div class="forgot-password-wrapper">
    <a href="{{ route('agent.password.request') }}" class="forgot-link">
        Forgot password?
    </a>
</div>

        /*
        |--------------------------------------------------------------------------
        | Registration Loading State
        |--------------------------------------------------------------------------
        */

        document.addEventListener('DOMContentLoaded', function () {

            const form = document.getElementById('customerRegisterForm');
            const button = document.getElementById('customerRegisterButton');
            const icon = document.getElementById('customerRegisterIcon');
            const spinner = document.getElementById('customerRegisterSpinner');
            const text = document.getElementById('customerRegisterText');

            if (!form) {
                return;
            }

            form.addEventListener('submit', function (event) {

                /*
                 * Prevent duplicate submissions.
                 */

                if (form.dataset.submitting === 'true') {
                    event.preventDefault();
                    return;
                }

                /*
                 * Let browser/server validation happen normally.
                 * Once submit is triggered, show loading state.
                 */

                form.dataset.submitting = 'true';

                if (button) {
                    button.disabled = true;
                }

                if (icon) {
                    icon.classList.add('hidden');
                }

                if (spinner) {
                    spinner.classList.remove('hidden');
                    spinner.classList.add('inline-flex');
                }

                if (text) {
                    text.textContent = 'Creating account...';
                }

            });

        });

    </script>

</body>

</html>