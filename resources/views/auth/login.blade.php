<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('components.brand-meta')

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Login | {{ config('app.name', 'BHK DataSelling') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>


<body class="min-h-screen bg-slate-50">

    <div class="flex min-h-screen items-center justify-center px-4 py-10">

        <div class="w-full max-w-md">


            {{-- Logo --}}

            <div class="mb-8 text-center">

            </div>


            {{-- Login Card --}}

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8">

                @if (session('status'))

                    <div class="mb-5 rounded-xl bg-green-50 p-4 text-sm font-medium text-green-700">
                        {{ session('status') }}
                    </div>

                @endif


                <form
                    id="customerLoginForm"
                    method="POST"
                    action="{{ route('login') }}"
                    class="space-y-5"
                >

                    @csrf


                    {{-- Logo --}}

                    <a
                        href="{{ route('home') }}"
                        class="block"
                        data-loading-link
                    >

                        <img
                            src="{{ asset('images/sslogo.jpeg') }}"
                            alt="{{ config('app.name', 'BHK DataSelling') }}"
                            class="mx-auto h-16 w-auto rounded-full object-contain"
                        >

                    </a>


                    <h1 class="mt-5 text-1xl font-black text-slate-900">
                        Login to continue to your account.
                    </h1>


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
                            autofocus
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


                    {{-- Password --}}

                    <div>

                        <div class="mb-2 flex items-center justify-between">

                            <label
                                for="password"
                                class="text-sm font-bold text-slate-700"
                            >
                                Password
                            </label>

                            <a
                                href="{{ route('password.request') }}"
                                class="text-xs font-bold text-blue-600 hover:text-blue-700"
                                data-loading-link
                            >
                                <span data-link-text>
                                    Forgot password?
                                </span>

                                <span
                                    data-link-spinner
                                    class="hidden items-center gap-1"
                                >
                                    <svg
                                        class="h-3.5 w-3.5 animate-spin"
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle
                                            class="opacity-25"
                                            cx="12"
                                            cy="12"
                                            r="10"
                                            stroke="currentColor"
                                            stroke-width="4"
                                        ></circle>

                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                                        ></path>
                                    </svg>

                                    Loading...
                                </span>
                            </a>

                        </div>


                        <div class="relative">

                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3.5 pr-12 text-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                            >


                            {{-- Password visibility toggle --}}

                            <button
                                type="button"
                                onclick="togglePassword('password', 'passwordEye', this)"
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


                    {{-- Remember me --}}

                    <div class="flex items-center gap-2">

                        <input
                            id="remember"
                            name="remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        >

                        <label
                            for="remember"
                            class="text-sm text-slate-600"
                        >
                            Remember me
                        </label>

                    </div>


                    {{-- Login button --}}

                    <button
                        id="loginButton"
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-4 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-70"
                    >

                        {{-- Spinner --}}

                        <svg
                            id="loginSpinner"
                            class="hidden h-5 w-5 animate-spin"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >

                            <circle
                                class="opacity-25"
                                cx="12"
                                cy="12"
                                r="10"
                                stroke="currentColor"
                                stroke-width="4"
                            ></circle>

                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                            ></path>

                        </svg>


                        <span id="loginButtonText">
                            Login
                        </span>

                    </button>

                </form>


                {{-- Divider --}}

                <div class="my-6 flex items-center gap-4">

                    <div class="h-px flex-1 bg-slate-200"></div>

                    <span class="text-xs font-medium text-slate-400">
                        OR
                    </span>

                    <div class="h-px flex-1 bg-slate-200"></div>

                </div>


                {{-- Continue with Google --}}

                <a
                    id="googleLoginButton"
                    href="{{ route('google.redirect', ['portal' => 'customer']) }}"
                    class="flex w-full items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-5 py-3.5 text-sm font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:shadow"
                >

                    {{-- Google Icon --}}

                    <svg
                        class="h-5 w-5"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >

                        <path
                            fill="#4285F4"
                            d="M21.35 12.27c0-.79-.07-1.55-.2-2.27H12v4.3h5.23a4.47 4.47 0 01-1.94 2.94v2.78h3.14c1.84-1.69 2.92-4.18 2.92-7.75z"
                        />

                        <path
                            fill="#34A853"
                            d="M12 21.75c2.63 0 4.84-.87 6.45-2.36l-3.14-2.43c-.87.58-1.99.92-3.31.92-2.54 0-4.69-1.72-5.46-4.03H3.3v2.51A9.75 9.75 0 0012 21.75z"
                        />

                        <path
                            fill="#FBBC05"
                            d="M6.54 13.85A5.86 5.86 0 016.24 12c0-.64.11-1.25.3-1.85V7.64H3.3A9.75 9.75 0 002.25 12c0 1.57.38 3.06 1.05 4.36l3.24-2.51z"
                        />

                        <path
                            fill="#EA4335"
                            d="M12 6.12c1.43 0 2.71.49 3.72 1.45l2.79-2.79C16.83 3.21 14.63 2.25 12 2.25A9.75 9.75 0 003.3 7.64l3.24 2.51C7.31 7.84 9.46 6.12 12 6.12z"
                        />

                    </svg>


                    <span id="googleLoginText">
                        Continue with Google
                    </span>


                    {{-- Google Spinner --}}

                    <svg
                        id="googleLoginSpinner"
                        class="hidden h-5 w-5 animate-spin"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >

                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4"
                        ></circle>

                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                        ></path>

                    </svg>

                </a>


                {{-- Register --}}

                <div class="mt-7 border-t border-slate-100 pt-6 text-center">

                    <p class="text-sm text-slate-500">

                        Don't have an account?

                        <a
                            href="{{ route('register') }}"
                            class="font-bold text-blue-600 hover:text-blue-700"
                            data-loading-link
                        >

                            <span data-link-text>
                                Create Account
                            </span>

                            <span
                                data-link-spinner
                                class="hidden items-center gap-1"
                            >

                                <svg
                                    class="h-3.5 w-3.5 animate-spin"
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >

                                    <circle
                                        class="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="10"
                                        stroke="currentColor"
                                        stroke-width="4"
                                    ></circle>

                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                                    ></path>

                                </svg>

                                Loading...

                            </span>

                        </a>

                    </p>

                </div>

            </div>


            {{-- Back to website --}}

            <div class="mt-6 text-center">

                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500 hover:text-blue-600"
                    data-loading-link
                >

                    <span data-link-text>
                        ← Back to website
                    </span>

                    <span
                        data-link-spinner
                        class="hidden items-center gap-1"
                    >

                        <svg
                            class="h-4 w-4 animate-spin"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                        >

                            <circle
                                class="opacity-25"
                                cx="12"
                                cy="12"
                                r="10"
                                stroke="currentColor"
                                stroke-width="4"
                            ></circle>

                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                            ></path>

                        </svg>

                        Loading...

                    </span>

                </a>

            </div>

        </div>

    </div>


    {{-- Login / Navigation Loading --}}

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            /*
            |--------------------------------------------------------------------------
            | Customer login spinner
            |--------------------------------------------------------------------------
            */

            const loginForm = document.getElementById('customerLoginForm');
            const loginButton = document.getElementById('loginButton');
            const loginSpinner = document.getElementById('loginSpinner');
            const loginButtonText = document.getElementById('loginButtonText');

            if (loginForm && loginButton) {

                loginForm.addEventListener('submit', function () {

                    /*
                    |--------------------------------------------------------------------------
                    | Prevent double submission
                    |--------------------------------------------------------------------------
                    */

                    if (loginButton.disabled) {
                        return;
                    }

                    loginButton.disabled = true;

                    loginSpinner.classList.remove('hidden');

                    loginButtonText.textContent = 'Logging in...';

                });

            }


            /*
            |--------------------------------------------------------------------------
            | Google login spinner
            |--------------------------------------------------------------------------
            */

            const googleLoginButton =
                document.getElementById('googleLoginButton');

            const googleLoginSpinner =
                document.getElementById('googleLoginSpinner');

            const googleLoginText =
                document.getElementById('googleLoginText');

            if (googleLoginButton) {

                googleLoginButton.addEventListener('click', function (event) {

                    if (googleLoginButton.dataset.loading === 'true') {

                        event.preventDefault();

                        return;

                    }

                    googleLoginButton.dataset.loading = 'true';

                    googleLoginButton.classList.add(
                        'pointer-events-none',
                        'opacity-70'
                    );

                    googleLoginSpinner.classList.remove('hidden');

                    googleLoginText.textContent = 'Connecting...';

                });

            }


            /*
            |--------------------------------------------------------------------------
            | Navigation link loading
            |--------------------------------------------------------------------------
            */

            document
                .querySelectorAll('[data-loading-link]')
                .forEach(function (link) {

                    link.addEventListener('click', function (event) {

                        /*
                        |--------------------------------------------------------------------------
                        | Ignore already-loading links
                        |--------------------------------------------------------------------------
                        */

                        if (link.dataset.loading === 'true') {

                            event.preventDefault();

                            return;

                        }

                        link.dataset.loading = 'true';

                        link.classList.add(
                            'pointer-events-none',
                            'opacity-70'
                        );

                        const text =
                            link.querySelector('[data-link-text]');

                        const spinner =
                            link.querySelector('[data-link-spinner]');

                        if (text) {
                            text.classList.add('hidden');
                        }

                        if (spinner) {
                            spinner.classList.remove('hidden');
                            spinner.classList.add('inline-flex');
                        }

                    });

                });

        });


        /*
        |--------------------------------------------------------------------------
        | Password visibility
        |--------------------------------------------------------------------------
        */

        function togglePassword(inputId, iconId, button) {

            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);

            if (input.type === 'password') {

                input.type = 'text';

                button.setAttribute(
                    'aria-label',
                    'Hide password'
                );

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
                        d="M6.228 6.228L3 3m3.228 3.228l3.65 3.65m0 0l4.243 4.243M21 21l-3.228-3.228"
                    />
                `;

            } else {

                input.type = 'password';

                button.setAttribute(
                    'aria-label',
                    'Show password'
                );

                icon.innerHTML = `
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
                `;

            }

        }

    </script>

</body>

</html>