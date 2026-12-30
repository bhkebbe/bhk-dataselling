<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('components.brand-meta')
    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <title>Reset Password | BHK DataSelling</title>

    <meta
        name="description"
        content="Create a new BHK DataSelling account password."
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>


<body class="min-h-screen bg-slate-50 text-slate-900">

<div class="min-h-screen lg:grid lg:grid-cols-2">


    {{-- ============================================================
         LEFT PANEL
    ============================================================= --}}

    <div
        class="relative hidden overflow-hidden
               bg-slate-950 lg:flex lg:flex-col
               lg:justify-between"
    >

        <div
            class="absolute -left-32 -top-32 h-96 w-96
                   rounded-full bg-indigo-500/10 blur-3xl"
        ></div>

        <div
            class="absolute -bottom-32 -right-32 h-96 w-96
                   rounded-full bg-blue-500/10 blur-3xl"
        ></div>


        {{-- Logo --}}
        <div class="relative z-10 p-10">

            <a
                href="{{ url('/') }}"
                class="inline-flex items-center gap-3"
            >

                <div
                    class="flex h-12 w-12 items-center
                           justify-center overflow-hidden
                           rounded-xl bg-white"
                >

                    <img
                        src="{{ asset('images/sslogo.jpeg') }}"
                        alt="BHK DataSelling"
                        class="h-full w-full object-cover"
                    >

                </div>

                <div>

                    <p
                        class="text-lg font-black
                               tracking-tight text-white"
                    >
                        BHK DataSelling
                    </p>

                    <p
                        class="text-[10px] font-bold
                               uppercase tracking-[0.18em]
                               text-slate-400"
                    >
                        Secure Account Recovery
                    </p>

                </div>

            </a>

        </div>


        {{-- Message --}}
        <div class="relative z-10 px-10 pb-20">

            <div class="max-w-md">

                <div
                    class="mb-5 flex h-14 w-14 items-center
                           justify-center rounded-2xl
                           bg-white/10 text-indigo-300"
                >
                    <i
                        data-lucide="shield-check"
                        class="h-7 w-7"
                    ></i>
                </div>

                <h1
                    class="text-4xl font-black leading-tight
                           tracking-tight text-white"
                >
                    Create a new,
                    secure password.
                </h1>

                <p
                    class="mt-5 text-base leading-7
                           text-slate-400"
                >
                    Choose a strong password that you haven't
                    used before to keep your account protected.
                </p>

            </div>

        </div>


        <div
            class="relative z-10 border-t
                   border-white/10 px-10 py-5"
        >

            <p class="text-xs text-slate-500">
                &copy; {{ date('Y') }} BHK DataSellingD. All rights reserved.
            </p>

        </div>

    </div>


    {{-- ============================================================
         FORM PANEL
    ============================================================= --}}

    <div
        class="flex min-h-screen flex-col
               justify-center px-5 py-10
               sm:px-8 lg:px-16"
    >

        <div class="mx-auto w-full max-w-md">


            {{-- Mobile Logo --}}
            <div class="mb-10 lg:hidden">

                <a
                    href="{{ url('/') }}"
                    class="inline-flex items-center gap-3"
                >

                    <div
                        class="flex h-11 w-11 items-center
                               justify-center overflow-hidden
                               rounded-xl bg-slate-900"
                    >

                        <img
                            src="{{ asset('images/sslogo.jpeg') }}"
                            alt="BHK DataSelling"
                            class="h-full w-full object-cover"
                        >

                    </div>

                    <div>

                        <p
                            class="text-base font-black
                                   tracking-tight text-slate-900"
                        >
                            BHK DataSelling
                        </p>

                        <p
                            class="text-[9px] font-bold
                                   uppercase tracking-[0.15em]
                                   text-slate-400"
                        >
                            Secure Account Recovery
                        </p>

                    </div>

                </a>

            </div>


            {{-- Heading --}}
            <div class="mb-8">

                <div
                    class="mb-5 flex h-12 w-12 items-center
                           justify-center rounded-xl
                           bg-indigo-50 text-indigo-600"
                >
                    <i
                        data-lucide="key-round"
                        class="h-6 w-6"
                    ></i>
                </div>

                <h2
                    class="text-2xl font-black tracking-tight
                           text-slate-900 sm:text-3xl"
                >
                    Create new password
                </h2>

                <p
                    class="mt-2 text-sm leading-6
                           text-slate-500"
                >
                    Enter your new password below. Make sure
                    it is strong and easy for you to remember.
                </p>

            </div>


            {{-- Errors --}}
            @if($errors->any())

                <div
                    class="mb-6 flex items-start gap-3
                           rounded-2xl border border-red-200
                           bg-red-50 p-4"
                >

                    <div
                        class="flex h-9 w-9 shrink-0
                               items-center justify-center
                               rounded-lg bg-white
                               text-red-600 shadow-sm"
                    >
                        <i
                            data-lucide="circle-alert"
                            class="h-5 w-5"
                        ></i>
                    </div>

                    <div>

                        <p
                            class="text-sm font-bold
                                   text-red-800"
                        >
                            Password reset failed
                        </p>

                        <ul
                            class="mt-1 space-y-1 text-xs
                                   leading-5 text-red-700"
                        >

                            @foreach($errors->all() as $error)

                                <li>
                                    {{ $error }}
                                </li>

                            @endforeach

                        </ul>

                    </div>

                </div>

            @endif


            {{-- ====================================================
                 RESET FORM
            ===================================================== --}}

            <form
                id="resetPasswordForm"
                method="POST"
                action="{{ route('password.store') }}"
                class="space-y-5"
            >

                @csrf


                {{-- Token --}}
                <input
                    type="hidden"
                    name="token"
                    value="{{ $request->route('token') }}"
                >


                {{-- Email --}}
                <div>

                    <label
                        for="email"
                        class="mb-2 block text-sm
                               font-bold text-slate-700"
                    >
                        Email address
                    </label>

                    <div class="relative">

                        <span
                            class="pointer-events-none absolute
                                   inset-y-0 left-0 flex
                                   items-center pl-4
                                   text-slate-400"
                        >
                            <i
                                data-lucide="mail"
                                class="h-5 w-5"
                            ></i>
                        </span>

                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', $request->email) }}"
                            required
                            autocomplete="email"
                            placeholder="Enter your email address"
                            class="block w-full rounded-xl
                                   border border-slate-200
                                   bg-white py-3.5 pl-12 pr-4
                                   text-sm text-slate-900
                                   outline-none transition
                                   placeholder:text-slate-400
                                   focus:border-indigo-500
                                   focus:ring-4
                                   focus:ring-indigo-500/10"
                        >

                    </div>

                </div>


                {{-- Password --}}
                <div>

                    <label
                        for="password"
                        class="mb-2 block text-sm
                               font-bold text-slate-700"
                    >
                        New password
                    </label>

                    <div class="relative">

                        <span
                            class="pointer-events-none absolute
                                   inset-y-0 left-0 flex
                                   items-center pl-4
                                   text-slate-400"
                        >
                            <i
                                data-lucide="lock-keyhole"
                                class="h-5 w-5"
                            ></i>
                        </span>

                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            placeholder="Enter your new password"
                            class="block w-full rounded-xl
                                   border border-slate-200
                                   bg-white py-3.5 pl-12 pr-12
                                   text-sm text-slate-900
                                   outline-none transition
                                   placeholder:text-slate-400
                                   focus:border-indigo-500
                                   focus:ring-4
                                   focus:ring-indigo-500/10"
                        >

                        <button
                            type="button"
                            data-password-toggle="password"
                            aria-label="Show password"
                            class="absolute inset-y-0 right-0
                                   flex items-center px-4
                                   text-slate-400
                                   hover:text-slate-700"
                        >
                            <i
                                data-lucide="eye"
                                class="h-5 w-5"
                            ></i>
                        </button>

                    </div>

                </div>


                {{-- Confirm Password --}}
                <div>

                    <label
                        for="password_confirmation"
                        class="mb-2 block text-sm
                               font-bold text-slate-700"
                    >
                        Confirm new password
                    </label>

                    <div class="relative">

                        <span
                            class="pointer-events-none absolute
                                   inset-y-0 left-0 flex
                                   items-center pl-4
                                   text-slate-400"
                        >
                            <i
                                data-lucide="lock"
                                class="h-5 w-5"
                            ></i>
                        </span>

                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            placeholder="Confirm your new password"
                            class="block w-full rounded-xl
                                   border border-slate-200
                                   bg-white py-3.5 pl-12 pr-12
                                   text-sm text-slate-900
                                   outline-none transition
                                   placeholder:text-slate-400
                                   focus:border-indigo-500
                                   focus:ring-4
                                   focus:ring-indigo-500/10"
                        >

                        <button
                            type="button"
                            data-password-toggle="password_confirmation"
                            aria-label="Show password"
                            class="absolute inset-y-0 right-0
                                   flex items-center px-4
                                   text-slate-400
                                   hover:text-slate-700"
                        >
                            <i
                                data-lucide="eye"
                                class="h-5 w-5"
                            ></i>
                        </button>

                    </div>

                </div>


                {{-- Password Requirements --}}
                <div
                    class="rounded-xl border border-slate-100
                           bg-slate-50 p-4"
                >

                    <div class="flex items-start gap-3">

                        <i
                            data-lucide="info"
                            class="mt-0.5 h-4 w-4
                                   shrink-0 text-slate-400"
                        ></i>

                        <p
                            class="text-xs leading-5
                                   text-slate-500"
                        >
                            Your password must satisfy the
                            security requirements configured
                            for your account.
                        </p>

                    </div>

                </div>


                {{-- Submit --}}
                <button
                    id="resetPasswordButton"
                    type="submit"
                    class="flex w-full items-center
                           justify-center gap-2 rounded-xl
                           bg-slate-900 px-5 py-3.5
                           text-sm font-bold text-white
                           shadow-sm transition
                           hover:bg-slate-800
                           active:scale-[0.99]
                           disabled:cursor-not-allowed
                           disabled:opacity-70"
                >

                    <span id="resetPasswordIcon">
                        <i
                            data-lucide="shield-check"
                            class="h-4.5 w-4.5"
                        ></i>
                    </span>

                    <span
                        id="resetPasswordSpinner"
                        class="hidden"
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

                    <span id="resetPasswordText">
                        Reset Password
                    </span>

                </button>

            </form>


            {{-- Login --}}
            <div class="mt-8 text-center">

                <a
                    href="{{ route('login') }}"
                    class="inline-flex items-center gap-2
                           text-sm font-bold text-indigo-600
                           transition hover:text-indigo-700"
                >

                    <i
                        data-lucide="arrow-left"
                        class="h-4 w-4"
                    ></i>

                    Back to login

                </a>

            </div>

        </div>

    </div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    /*
    |--------------------------------------------------------------------------
    | Password Visibility
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll(
        '[data-password-toggle]'
    ).forEach(function (button) {

        button.addEventListener(
            'click',
            function () {

                const inputId =
                    button.getAttribute(
                        'data-password-toggle'
                    );

                const input =
                    document.getElementById(
                        inputId
                    );

                if (!input) {
                    return;
                }

                const icon =
                    button.querySelector(
                        '[data-lucide]'
                    );

                if (input.type === 'password') {

                    input.type = 'text';

                    button.setAttribute(
                        'aria-label',
                        'Hide password'
                    );

                    if (icon) {
                        icon.setAttribute(
                            'data-lucide',
                            'eye-off'
                        );
                    }

                } else {

                    input.type = 'password';

                    button.setAttribute(
                        'aria-label',
                        'Show password'
                    );

                    if (icon) {
                        icon.setAttribute(
                            'data-lucide',
                            'eye'
                        );
                    }

                }

                if (
                    window.lucide &&
                    typeof window.lucide.createIcons ===
                        'function'
                ) {
                    window.lucide.createIcons();
                }

            }
        );

    });


    /*
    |--------------------------------------------------------------------------
    | Reset Form Loading
    |--------------------------------------------------------------------------
    */

    const form =
        document.getElementById(
            'resetPasswordForm'
        );

    const button =
        document.getElementById(
            'resetPasswordButton'
        );

    const icon =
        document.getElementById(
            'resetPasswordIcon'
        );

    const spinner =
        document.getElementById(
            'resetPasswordSpinner'
        );

    const text =
        document.getElementById(
            'resetPasswordText'
        );


    if (form) {

        form.addEventListener(
            'submit',
            function () {

                if (
                    form.dataset.submitting ===
                    'true'
                ) {
                    return;
                }

                form.dataset.submitting =
                    'true';

                if (button) {
                    button.disabled = true;
                }

                if (icon) {
                    icon.classList.add(
                        'hidden'
                    );
                }

                if (spinner) {
                    spinner.classList.remove(
                        'hidden'
                    );

                    spinner.classList.add(
                        'inline-flex'
                    );
                }

                if (text) {
                    text.textContent =
                        'Resetting password...';
                }

            }
        );

    }

});
</script>

</body>
</html>