<!DOCTYPE html>
<html lang="en">
<head>
    @include('components.brand-meta')
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Agent Registration | {{ config('app.name') }}</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    
  <style>
    @keyframes floatCard {
        0%, 100% {
            transform: translateY(0px);
        }
        50% {
            transform: translateY(-8px);
        }
    }

    @keyframes floatCardReverse {
        0%, 100% {
            transform: translateY(-4px);
        }
        50% {
            transform: translateY(5px);
        }
    }

    @keyframes pulseSoft {
        0%, 100% {
            opacity: .55;
            transform: scale(1);
        }
        50% {
            opacity: .9;
            transform: scale(1.05);
        }
    }

    @keyframes slideUp {
        0% {
            opacity: 0;
            transform: translateY(18px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes shimmer {
        0% {
            transform: translateX(-120%);
        }
        100% {
            transform: translateX(120%);
        }
    }

    @keyframes signal {
        0%, 100% {
            opacity: .35;
        }
        50% {
            opacity: 1;
        }
    }

    .seller-float {
        animation: floatCard 5s ease-in-out infinite;
    }

    .seller-float-reverse {
        animation: floatCardReverse 4.5s ease-in-out infinite;
    }

    .seller-pulse {
        animation: pulseSoft 4s ease-in-out infinite;
    }

    .seller-slide {
        animation: slideUp .8s ease-out both;
    }

    .seller-shimmer {
        position: relative;
        overflow: hidden;
    }

    .seller-shimmer::after {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 40%;
        height: 100%;
        background: linear-gradient(
            90deg,
            transparent,
            rgba(255,255,255,.12),
            transparent
        );
        transform: translateX(-120%);
        animation: shimmer 4s ease-in-out infinite;
    }

    .seller-signal {
        animation: signal 2s ease-in-out infinite;
    }

    .login-scrollbar::-webkit-scrollbar {
        width: 4px;
    }

    .login-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }

    .login-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 999px;
    }

    @media (prefers-reduced-motion: reduce) {
        .seller-float,
        .seller-float-reverse,
        .seller-pulse,
        .seller-slide,
        .seller-shimmer::after,
        .seller-signal {
            animation: none !important;
        }
    }
</style>

</head>

<body class="min-h-screen bg-gray-50">


<div class="min-h-screen bg-slate-100 p-0 sm:p-3 lg:p-4">

    <div class="mx-auto flex min-h-screen max-w-[1450px] items-center sm:min-h-[calc(100vh-24px)]">

        <div class="grid w-full overflow-hidden bg-white shadow-2xl shadow-slate-300/30
                    sm:rounded-[28px] lg:grid-cols-[.88fr_1.12fr]">

            {{-- =========================================================
                 LEFT SIDE — LOGIN
            ========================================================== --}}
            <section class="relative flex min-h-screen flex-col justify-center
                            px-5 py-7 sm:min-h-[calc(100vh-24px)]
                            sm:px-8 sm:py-8 lg:px-12 xl:px-16">

                {{-- Mobile / small screen background decoration --}}
                <div class="pointer-events-none absolute right-0 top-0 h-40 w-40
                            rounded-full bg-blue-50 blur-3xl lg:hidden"></div>


<div class="relative mx-auto w-full max-w-[500px]">

    {{-- Brand --}}
    <div class="mb-5 flex items-center justify-between">

        <a href="{{ url('/') }}"
           class="group inline-flex items-center gap-6">

            {{-- Logo --}}
            <div class="flex h-12 w-12 shrink-0 items-center justify-center
                        overflow-hidden rounded-xl bg-white shadow-md
                        ring-1 ring-slate-200 transition duration-200
                        group-hover:scale-105">

                <img
                    src="{{ asset('images/sslogo.jpeg') }}"
                    alt="BHK DataSelling Logo"
                    class="h-full w-full object-cover"
                >

            </div>

            {{-- Brand Text --}}
            <div class="flex flex-col">

                <div class="text-base font-extrabold tracking-tight
                            text-slate-900">
                    BHK DataSelling  
                </div>

                <div class="mt-0.5 text-[10px] font-medium uppercase
                            tracking-[.18em] text-slate-400">
                    Digital Services
                </div>

            </div>

        </a>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;

        {{-- Welcome Back --}}
        <div class="mx-auto mb-6 w-full max-w-[620px]">

            <div class="mb-3 inline-flex items-center gap-2
                        rounded-full border border-white/10
                        bg-white/10 px-3 py-1.5 backdrop-blur-md">

                <span class="seller-signal h-2 w-2 rounded-full
                             bg-emerald-400"></span>

                <span class="text-[10px] font-bold uppercase
                             tracking-[.15em] text-blue-600">
                    Welcome back
                </span>

            </div>

        </div>

    </div>






                 

                    {{-- Errors --}}
                    @if ($errors->any())

                        <div class="mb-4 rounded-xl border border-red-200
                                    bg-red-50 px-4 py-3">

                            <div class="flex items-start gap-2.5">

                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-500"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>

                                </svg>

                                <div class="space-y-0.5 text-xs text-red-700">

                                    @foreach ($errors->all() as $error)
                                        <p>{{ $error }}</p>
                                    @endforeach

                                </div>

                            </div>

                        </div>

                    @endif


                    {{-- Session Status --}}
                    @if (session('status'))

                        <div class="mb-4 rounded-xl border border-emerald-200
                                    bg-emerald-50 px-4 py-3 text-xs
                                    font-medium text-emerald-700">

                            {{ session('status') }}

                        </div>

                    @endif


                    {{-- =====================================================
                         LOGIN FORM
                    ====================================================== --}}
                    <form
                    action="{{ route('agent.login.store') }}"
                        @csrf


                        {{-- Email --}}
                        <div>

                            <label for="email"
                                   class="mb-1.5 block text-xs font-bold
                                          text-slate-700">

                                Email Address

                            </label>

                            <div class="relative">

                                <div class="pointer-events-none absolute inset-y-0
                                            left-0 flex items-center pl-3.5">

                                    <svg class="h-4.5 w-4.5 text-slate-400"
                                         fill="none"
                                         stroke="currentColor"
                                         viewBox="0 0 24 24">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="1.8"
                                              d="M3 8l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/>

                                    </svg>

                                </div>

                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    placeholder="you@example.com"
                                    class="block h-11 w-full rounded-xl border
                                           border-slate-200 bg-slate-50 pl-10
                                           pr-4 text-sm text-slate-900
                                           placeholder-slate-400 outline-none
                                           transition
                                           focus:border-blue-500
                                           focus:bg-white
                                           focus:ring-4
                                           focus:ring-blue-500/10"
                                >

                            </div>

                        </div>


                        {{-- Password --}}
                        <div>

                            <div class="mb-1.5 flex items-center justify-between">

                                <label for="password"
                                       class="block text-xs font-bold
                                              text-slate-700">

                                    Password

                                </label>

                                <a href="{{ route('agent.password.request') }}">
                                   class="text-[11px] font-bold text-blue-600
                                          transition hover:text-indigo-600">

                                    Forgot Password?

                                </a>

                            </div>

                            <div class="relative">

                                <div class="pointer-events-none absolute inset-y-0
                                            left-0 flex items-center pl-3.5">

                                    <svg class="h-4.5 w-4.5 text-slate-400"
                                         fill="none"
                                         stroke="currentColor"
                                         viewBox="0 0 24 24">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="1.8"
                                              d="M16 10V7a4 4 0 00-8 0v3m-2 0h12a2 2 0 012 2v7a2 2 0 01-2 2H6a2 2 0 01-2-2v-7a2 2 0 012-2z"/>

                                    </svg>

                                </div>

                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                    class="block h-11 w-full rounded-xl border
                                           border-slate-200 bg-slate-50 pl-10
                                           pr-4 text-sm text-slate-900
                                           placeholder-slate-400 outline-none
                                           transition
                                           focus:border-blue-500
                                           focus:bg-white
                                           focus:ring-4
                                           focus:ring-blue-500/10"
                                >

                            </div>

                        </div>


                        {{-- Remember --}}
                        <div class="flex items-center pt-0.5">

                            <label class="inline-flex cursor-pointer items-center
                                          gap-2">

                                <input
                                    type="checkbox"
                                    name="remember"
                                    class="h-3.5 w-3.5 rounded border-slate-300
                                           text-blue-600 focus:ring-blue-500/20"
                                >

                                <span class="text-[11px] text-slate-500">
                                    Keep me signed in
                                </span>

                            </label>

                        </div>


                        {{-- Sign In --}}
                        <button
                            type="submit"
                            class="group flex h-11 w-full items-center
                                   justify-center gap-2 rounded-xl
                                   bg-gradient-to-r from-blue-600
                                   via-indigo-600 to-purple-600
                                   text-sm font-bold text-white
                                   shadow-lg shadow-indigo-600/20
                                   transition-all duration-200
                                   hover:-translate-y-0.5
                                   hover:shadow-xl hover:shadow-indigo-600/25
                                   focus:outline-none
                                   focus:ring-4
                                   focus:ring-indigo-500/20
                                   active:translate-y-0">

                            <span>Sign In to Seller Panel</span>

                            <svg class="h-4 w-4 transition-transform duration-200
                                        group-hover:translate-x-1"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M13 7l5 5m0 0l-5 5m5-5H6"/>

                            </svg>

                        </button>

                    </form>


                    {{-- Divider --}}
                    <div class="relative my-4">

                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-slate-200"></div>
                        </div>

                        <div class="relative flex justify-center">

                            <span class="bg-white px-3 text-[10px] font-medium
                                         uppercase tracking-wider text-slate-400">

                                Or continue with

                            </span>

                        </div>

                    </div>


                    {{-- Social Login --}}
                    <div class="grid grid-cols-2 gap-2.5">

                        {{-- Google --}}
                        <a href="{{ route('google.redirect', ['portal' => 'agent']) }}"
                           class="flex h-10 items-center justify-center gap-2
                                  rounded-xl border border-slate-200 bg-white
                                  text-xs font-bold text-slate-700
                                  transition hover:border-slate-300
                                  hover:bg-slate-50 hover:shadow-sm">

                            <svg class="h-4.5 w-4.5"
                                 viewBox="0 0 24 24">

                                <path fill="#4285F4"
                                      d="M21.35 12.23c0-.79-.07-1.55-.2-2.27H12v4.3h5.24a4.48 4.48 0 01-1.94 2.94v2.45h3.14c1.84-1.7 2.91-4.2 2.91-7.42z"/>

                                <path fill="#34A853"
                                      d="M12 21c2.63 0 4.84-.87 6.45-2.35l-3.14-2.45c-.87.58-1.98.93-3.31.93-2.54 0-4.69-1.72-5.46-4.03H3.3v2.53A9.74 9.74 0 0012 21z"/>

                                <path fill="#FBBC05"
                                      d="M6.54 13.1A5.86 5.86 0 016.23 12c0-.38.06-.75.18-1.1V8.37H3.3A9.73 9.73 0 002.25 12c0 1.57.38 3.05 1.05 4.37l3.24-2.53z"/>

                                <path fill="#EA4335"
                                      d="M12 6.87c1.43 0 2.72.49 3.73 1.45l2.8-2.8C16.84 3.93 14.63 3 12 3a9.74 9.74 0 00-8.7 5.37l3.24 2.53C7.31 8.59 9.46 6.87 12 6.87z"/>

                            </svg>

                            Google

                        </a>


                        {{-- Facebook --}}
                        <a href="#"
                           class="flex h-10 items-center justify-center gap-2
                                  rounded-xl border border-slate-200 bg-white
                                  text-xs font-bold text-slate-700
                                  transition hover:border-blue-200
                                  hover:bg-blue-50 hover:shadow-sm">

                            <svg class="h-4.5 w-4.5 text-[#1877F2]"
                                 fill="currentColor"
                                 viewBox="0 0 24 24">

                                <path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073c0 6.019 4.388 11.005 10.125 11.926v-8.433H7.078v-3.493h3.047V9.413c0-3.017 1.791-4.685 4.533-4.685 1.312 0 2.686.235 2.686.235v2.973h-1.514c-1.491 0-1.955.93-1.955 1.887v2.25h3.328l-.532 3.493h-2.796v8.433C19.612 23.078 24 18.092 24 12.073z"/>

                            </svg>

                            Facebook

                        </a>

                    </div>


                    {{-- Register --}}
                    <p class="mt-4 text-center text-xs text-slate-500">

                        Don't have a seller account?

                       <a href="{{ route('agent.register') }}"
    class="font-bold text-blue-600 transition
           hover:text-indigo-600">

                    </p>


                    {{-- Security --}}
                    <div class="mt-4 flex items-center justify-center gap-1.5
                                text-[10px] text-slate-400">

                        <svg class="h-3.5 w-3.5"
                             fill="none"
                             stroke="currentColor"
                             viewBox="0 0 24 24">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  stroke-width="1.8"
                                  d="M12 3l7 4v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V7l7-4z"/>

                        </svg>

                        Secure seller authentication

                    </div>

                </div>

            </section>


            {{-- =========================================================
                 RIGHT SIDE — ANIMATED SELLER SHOWCASE
            ========================================================== --}}
            <section class="relative hidden overflow-hidden bg-gradient-to-br
                            from-[#101c4f] via-[#20246b] to-[#4c1d95]
                            lg:block">

                {{-- Background glow --}}
                <div class="pointer-events-none absolute -left-32 -top-32
                            h-96 w-96 rounded-full bg-blue-500/20 blur-3xl
                            seller-pulse"></div>

                <div class="pointer-events-none absolute -bottom-40 -right-32
                            h-[500px] w-[500px] rounded-full bg-purple-500/20
                            blur-3xl seller-pulse"></div>

                <div class="pointer-events-none absolute left-1/2 top-1/2
                            h-64 w-64 -translate-x-1/2 -translate-y-1/2
                            rounded-full bg-indigo-400/10 blur-3xl"></div>


                {{-- Decorative dots --}}
                <div class="absolute left-8 top-10 h-2 w-2 rounded-full
                            bg-blue-300/50"></div>

                <div class="absolute left-16 top-16 h-1.5 w-1.5 rounded-full
                            bg-purple-300/50"></div>

                <div class="absolute bottom-20 left-10 h-2 w-2 rounded-full
                            bg-white/20"></div>


                <div class="relative z-10 flex h-full min-h-[650px]
                            flex-col justify-center px-8 py-8 xl:px-12">

                    {{-- Right heading --}}
                  


                    {{-- =================================================
                         DASHBOARD SHOWCASE
                    ================================================== --}}
                    <div class="relative mx-auto w-full max-w-[620px]">

                        {{-- Main dashboard glass --}}
                        <div class="seller-shimmer overflow-hidden rounded-[24px]
                                    border border-white/15 bg-white/[0.07]
                                    p-4 shadow-2xl shadow-black/20
                                    backdrop-blur-xl">

                            {{-- Dashboard top --}}
                            <div class="mb-4 flex items-center justify-between">

                                <div class="flex items-center gap-2">

                                    <div class="flex h-8 w-8 items-center justify-center
                                                rounded-lg bg-gradient-to-br
                                                from-blue-400 to-indigo-500">

                                        <svg class="h-4 w-4 text-white"
                                             fill="none"
                                             stroke="currentColor"
                                             viewBox="0 0 24 24">

                                            <path stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  stroke-width="2"
                                                  d="M13 10V3L4 14h7v7l9-11h-7z"/>

                                        </svg>

                                    </div>

                                    <div>
                                        <p class="text-[10px] font-bold text-white">
                                            Seller Dashboard
                                        </p>

                                        <p class="text-[8px] text-blue-100/50">
                                            Live activity
                                        </p>
                                    </div>

                                </div>

                                <div class="flex items-center gap-1.5 rounded-full
                                            bg-emerald-400/10 px-2.5 py-1">

                                    <span class="seller-signal h-1.5 w-1.5
                                                 rounded-full bg-emerald-400"></span>

                                    <span class="text-[8px] font-bold text-emerald-300">
                                        ONLINE
                                    </span>

                                </div>

                            </div>


                            {{-- Wallet --}}
                            <div class="mb-3 rounded-2xl border border-white/10
                                        bg-gradient-to-r from-blue-500/20
                                        to-purple-500/20 p-4">

                                <div class="flex items-start justify-between">

                                    <div>

                                        <p class="text-[9px] font-medium
                                                  text-blue-100/60">
                                            Available Wallet Balance
                                        </p>

                                        <div class="mt-1 flex items-end gap-1">

                                            <span class="text-[9px] text-blue-100/60">
                                                ₦
                                            </span>

                                            <span class="text-2xl font-extrabold
                                                         tracking-tight text-white">
                                                25,450
                                            </span>

                                            <span class="mb-1 text-[9px]
                                                         text-emerald-300">
                                                .00
                                            </span>

                                        </div>

                                    </div>

                                    <div class="rounded-xl bg-white/10 p-2">

                                        <svg class="h-5 w-5 text-blue-200"
                                             fill="none"
                                             stroke="currentColor"
                                             viewBox="0 0 24 24">

                                            <path stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  stroke-width="1.7"
                                                  d="M3 7h18M3 7a2 2 0 012-2h14a2 2 0 012 2M3 7v10a2 2 0 002 2h14a2 2 0 002-2V7m-4 6h3"/>

                                        </svg>

                                    </div>

                                </div>

                                <div class="mt-3 flex items-center justify-between">

                                    <span class="text-[8px] text-blue-100/50">
                                        Today's transactions
                                    </span>

                                    <span class="text-[9px] font-bold text-emerald-300">
                                        +₦8,420
                                    </span>

                                </div>

                            </div>


                            {{-- Service cards --}}
                            <div class="grid grid-cols-3 gap-2.5">

                                {{-- Data --}}
                                <div class="seller-float rounded-2xl border
                                            border-white/10 bg-white/[0.07]
                                            p-3">

                                    <div class="flex items-center justify-between">

                                        <div class="flex h-8 w-8 items-center
                                                    justify-center rounded-xl
                                                    bg-blue-500/20">

                                            <svg class="h-4 w-4 text-blue-300"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 viewBox="0 0 24 24">

                                                <path stroke-linecap="round"
                                                      stroke-linejoin="round"
                                                      stroke-width="1.8"
                                                      d="M12 18h.01M8 22h8a2 2 0 002-2V4a2 2 0 00-2-2H8a2 2 0 00-2 2v16a2 2 0 002 2z"/>

                                            </svg>

                                        </div>

                                        <span class="rounded-full bg-emerald-400/10
                                                     px-1.5 py-0.5 text-[7px]
                                                     font-bold text-emerald-300">
                                            DONE
                                        </span>

                                    </div>

                                    <p class="mt-2 text-[9px] font-bold text-white">
                                        Data Purchase
                                    </p>

                                    <p class="mt-1 text-[8px] text-blue-100/50">
                                        MTN • 10GB
                                    </p>

                                    <p class="mt-2 text-[11px] font-extrabold
                                              text-white">
                                        ₦3,500
                                    </p>

                                </div>


                                {{-- Airtime --}}
                                <div class="seller-float-reverse rounded-2xl
                                            border border-white/10
                                            bg-white/[0.07] p-3">

                                    <div class="flex items-center justify-between">

                                        <div class="flex h-8 w-8 items-center
                                                    justify-center rounded-xl
                                                    bg-purple-500/20">

                                            <svg class="h-4 w-4 text-purple-300"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 viewBox="0 0 24 24">

                                                <path stroke-linecap="round"
                                                      stroke-linejoin="round"
                                                      stroke-width="1.8"
                                                      d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 013 5.18 2 2 0 015 3h3a2 2 0 012 1.72c.12.9.33 1.78.62 2.63a2 2 0 01-.45 2.11L8.91 10.73a16 16 0 006.36 6.36l1.27-1.27a2 2 0 012.11-.45c.85.29 1.73.5 2.63.62A2 2 0 0122 16.92z"/>

                                            </svg>

                                        </div>

                                        <span class="rounded-full bg-emerald-400/10
                                                     px-1.5 py-0.5 text-[7px]
                                                     font-bold text-emerald-300">
                                            DONE
                                        </span>

                                    </div>

                                    <p class="mt-2 text-[9px] font-bold text-white">
                                        Airtime
                                    </p>

                                    <p class="mt-1 text-[8px] text-blue-100/50">
                                        Airtel • ₦5,000
                                    </p>

                                    <p class="mt-2 text-[11px] font-extrabold
                                              text-white">
                                        ₦4,850
                                    </p>

                                </div>


                                {{-- Airtime to Cash --}}
                                <div class="seller-float rounded-2xl border
                                            border-white/10 bg-white/[0.07]
                                            p-3"
                                     style="animation-delay: .8s;">

                                    <div class="flex items-center justify-between">

                                        <div class="flex h-8 w-8 items-center
                                                    justify-center rounded-xl
                                                    bg-emerald-500/20">

                                            <svg class="h-4 w-4 text-emerald-300"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 viewBox="0 0 24 24">

                                                <path stroke-linecap="round"
                                                      stroke-linejoin="round"
                                                      stroke-width="1.8"
                                                      d="M12 8c-2.21 0-4 1.12-4 2.5S9.79 13 12 13s4 1.12 4 2.5S14.21 18 12 18m0-14v2m0 14v2m8-10a8 8 0 11-16 0 8 8 0 0116 0z"/>

                                            </svg>

                                        </div>

                                        <span class="rounded-full bg-amber-400/10
                                                     px-1.5 py-0.5 text-[7px]
                                                     font-bold text-amber-300">
                                            LIVE
                                        </span>

                                    </div>

                                    <p class="mt-2 text-[9px] font-bold text-white">
                                        Airtime to Cash
                                    </p>

                                    <p class="mt-1 text-[8px] text-blue-100/50">
                                        Conversion • 5%
                                    </p>

                                    <p class="mt-2 text-[11px] font-extrabold
                                              text-white">
                                        ₦9,500
                                    </p>

                                </div>

                            </div>


                            {{-- Recent transaction --}}
                            <div class="mt-3 rounded-2xl border border-white/10
                                        bg-black/10 p-3">

                                <div class="mb-2 flex items-center justify-between">

                                    <span class="text-[9px] font-bold text-white">
                                        Recent Activity
                                    </span>

                                    <span class="text-[8px] text-blue-100/40">
                                        Just now
                                    </span>

                                </div>

                                <div class="flex items-center justify-between">

                                    <div class="flex items-center gap-2.5">

                                        <div class="flex h-7 w-7 items-center
                                                    justify-center rounded-lg
                                                    bg-emerald-400/10">

                                            <svg class="h-3.5 w-3.5 text-emerald-300"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 viewBox="0 0 24 24">

                                                <path stroke-linecap="round"
                                                      stroke-linejoin="round"
                                                      stroke-width="2"
                                                      d="M5 13l4 4L19 7"/>

                                            </svg>

                                        </div>

                                        <div>

                                            <p class="text-[8px] font-bold text-white">
                                                Transaction Successful
                                            </p>

                                            <p class="text-[7px] text-blue-100/40">
                                                Data purchase • 080••••1234
                                            </p>

                                        </div>

                                    </div>

                                    <span class="text-[9px] font-bold text-emerald-300">
                                        -₦2,000
                                    </span>

                                </div>

                            </div>

                        </div>


                        {{-- Floating notification --}}
                        <div class="seller-float absolute -right-3 top-8 hidden
                                    rounded-2xl border border-white/15
                                    bg-white/10 px-3 py-2.5 shadow-xl
                                    backdrop-blur-xl xl:block">

                            <div class="flex items-center gap-2.5">

                                <div class="flex h-8 w-8 items-center justify-center
                                            rounded-xl bg-emerald-400/15">

                                    <svg class="h-4 w-4 text-emerald-300"
                                         fill="none"
                                         stroke="currentColor"
                                         viewBox="0 0 24 24">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="2"
                                              d="M5 13l4 4L19 7"/>

                                    </svg>

                                </div>

                                <div>

                                    <p class="text-[7px] text-blue-100/50">
                                        Payment
                                    </p>

                                    <p class="text-[9px] font-bold text-white">
                                        Successful
                                    </p>

                                </div>

                            </div>

                        </div>


                        {{-- Floating data notification --}}
                        <div class="seller-float-reverse absolute -left-3 bottom-12
                                    hidden rounded-2xl border border-white/15
                                    bg-white/10 px-3 py-2.5 shadow-xl
                                    backdrop-blur-xl xl:block">

                            <div class="flex items-center gap-2.5">

                                <div class="flex h-8 w-8 items-center justify-center
                                            rounded-xl bg-blue-400/15">

                                    <svg class="h-4 w-4 text-blue-300"
                                         fill="none"
                                         stroke="currentColor"
                                         viewBox="0 0 24 24">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="1.8"
                                              d="M12 18h.01M8 22h8a2 2 0 002-2V4a2 2 0 00-2-2H8a2 2 0 00-2 2v16a2 2 0 002 2z"/>

                                    </svg>

                                </div>

                                <div>

                                    <p class="text-[7px] text-blue-100/50">
                                        Data
                                    </p>

                                    <p class="text-[9px] font-bold text-white">
                                        10GB Delivered
                                    </p>

                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- Bottom benefits --}}
                    <div class="mx-auto mt-5 grid w-full max-w-[620px]
                                grid-cols-3 gap-2.5">

                        <div class="rounded-xl border border-white/10
                                    bg-white/[0.05] px-3 py-2.5 text-center">

                            <div class="text-xs font-extrabold text-white">
                                24/7
                            </div>

                            <div class="mt-0.5 text-[8px] text-blue-100/50">
                                Available
                            </div>

                        </div>

                        <div class="rounded-xl border border-white/10
                                    bg-white/[0.05] px-3 py-2.5 text-center">

                            <div class="text-xs font-extrabold text-white">
                                Instant
                            </div>

                            <div class="mt-0.5 text-[8px] text-blue-100/50">
                                Transactions
                            </div>

                        </div>

                        <div class="rounded-xl border border-white/10
                                    bg-white/[0.05] px-3 py-2.5 text-center">

                            <div class="text-xs font-extrabold text-white">
                                Secure
                            </div>

                            <div class="mt-0.5 text-[8px] text-blue-100/50">
                                Wallet
                            </div>

                        </div>

                    </div>

                </div>

            </section>

        </div>

    </div>

</div>

</body>
</html>