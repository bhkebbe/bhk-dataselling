{{-- ============================================================
     NAVBAR
     File: resources/views/components/navbar.blade.php

     FEATURES:
     - Desktop navigation
     - Mobile hamburger menu
     - Working notification button
     - Unread notification badge
     - User dropdown
     - Wallet balance
     ============================================================ --}}

@php
    $currentUser = auth()->user();

    $unreadNotifications = $currentUser
        ? $currentUser->unreadNotifications()->count()
        : 0;
@endphp


<header
    x-data="{ mobileOpen: false, userOpen: false }"
    class="sticky top-0 z-50 border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur"
>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        <div class="flex h-16 items-center justify-between">


            {{-- ========================================================
                 LOGO
            ========================================================= --}}

            <a
                href="{{ route('home') }}"
                class="flex items-center gap-3"
            >

                <div
                                <img
                    src="{{ asset('images/sslogo.jpeg') }}"
                    alt="ss Logo"
                    class="h-11 w-11 rounded-xl object-cover shadow-sm"
                >

                </div>

                <div class="hidden sm:block">

                    <div class="text-lg font-bold leading-none text-slate-900">
                        SSAHMA
                    </div>

                    <div class="mt-1 text-[10px] font-medium uppercase tracking-wider text-slate-400">
                        Digital Services
                    </div>

                </div>

            </a>


            {{-- ========================================================
                 DESKTOP NAVIGATION
            ========================================================= --}}

            <nav class="hidden items-center gap-1 lg:flex">

                <a
                    href="{{ route('home') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600"
                >
                    Home
                </a>

                <a
                    href="{{ route('airtime') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600"
                >
                    Airtime
                </a>

                <a
                    href="{{ route('data') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600"
                >
                    Data
                </a>

                <a
                    href="{{ route('cable') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600"
                >
                    Cable TV
                </a>

                <a
                    href="{{ route('electricity') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600"
                >
                    Electricity
                </a>

                <a
                    href="{{ route('epins') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600"
                >
                    EPINs
                </a>

                <a
                    href="{{ route('airtime-to-cash') }}"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600"
                >
                    Airtime to Cash
                </a>

            </nav>


            {{-- ========================================================
                 RIGHT SIDE
            ========================================================= --}}

            <div class="flex items-center gap-2">


                {{-- ====================================================
                     WALLET
                ===================================================== --}}

                @auth

                    <a
                        href="{{ route('wallet') }}"
                        class="hidden items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 sm:flex"
                    >

                        <i
                            data-lucide="wallet"
                            class="h-4 w-4 text-indigo-600"
                        ></i>

                        <div class="text-left">

                            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-400">
                                Balance
                            </p>

                            <p class="text-sm font-bold text-slate-900">
                                ₦{{ number_format((float) ($currentUser->wallet?->balance ?? 0), 2) }}
                            </p>

                        </div>

                    </a>


                    {{-- ====================================================
                         NOTIFICATION BUTTON
                         ADDED HERE
                    ===================================================== --}}

                    <a
                        href="{{ route('notifications') }}"
                        class="relative flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600"
                        title="Notifications"
                    >

                        <i
                            data-lucide="bell"
                            class="h-5 w-5"
                        ></i>


                        {{-- =================================================
                             UNREAD NOTIFICATION BADGE
                             ADDED HERE
                        ================================================== --}}

                        @if($unreadNotifications > 0)

                            <span
                                class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white ring-2 ring-white"
                            >
                                {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                            </span>

                        @endif

                    </a>


                    {{-- ====================================================
                         USER DROPDOWN - DESKTOP
                    ===================================================== --}}

                    <div class="relative hidden sm:block">

                        <button
                            type="button"
                            @click="userOpen = !userOpen"
                            class="flex items-center gap-2 rounded-xl px-2 py-2 transition hover:bg-slate-100"
                        >

                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700"
                            >
                                {{ strtoupper(substr($currentUser->name, 0, 1)) }}
                            </div>

                            <div class="hidden max-w-28 text-left md:block">

                                <p class="truncate text-sm font-semibold text-slate-800">
                                    {{ $currentUser->name }}
                                </p>

                                <p class="text-xs text-slate-400">
                                    Account
                                </p>

                            </div>

                            <i
                                data-lucide="chevron-down"
                                class="h-4 w-4 text-slate-400"
                            ></i>

                        </button>


                        {{-- USER DROPDOWN --}}

                        <div
                            x-show="userOpen"
                            x-cloak
                            @click.outside="userOpen = false"
                            x-transition
                            class="absolute right-0 mt-2 w-56 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
                        >

                            <div class="border-b border-slate-100 px-4 py-3">

                                <p class="text-sm font-semibold text-slate-900">
                                    {{ $currentUser->name }}
                                </p>

                                <p class="truncate text-xs text-slate-500">
                                    {{ $currentUser->email }}
                                </p>

                            </div>


                            <div class="p-2">

                                <a
                                    href="{{ route('dashboard') }}"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                                >

                                    <i data-lucide="layout-dashboard" class="h-4 w-4"></i>

                                    Dashboard

                                </a>


                                <a
                                    href="{{ route('wallet') }}"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                                >

                                    <i data-lucide="wallet" class="h-4 w-4"></i>

                                    My Wallet

                                </a>


                                <a
                                    href="{{ route('transactions') }}"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                                >

                                    <i data-lucide="receipt-text" class="h-4 w-4"></i>

                                    Transactions

                                </a>


                                <a
                                    href="{{ route('notifications') }}"
                                    class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                                >

                                    <span class="flex items-center gap-3">

                                        <i data-lucide="bell" class="h-4 w-4"></i>

                                        Notifications

                                    </span>

                                    @if($unreadNotifications > 0)

                                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-600">
                                            {{ $unreadNotifications }}
                                        </span>

                                    @endif

                                </a>


                                <a
                                    href="{{ route('profile.edit') }}"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                                >

                                    <i data-lucide="user" class="h-4 w-4"></i>

                                    Profile

                                </a>

                            </div>


                            <div class="border-t border-slate-100 p-2">

                                <form
                                    method="POST"
                                    action="{{ route('logout') }}"
                                >

                                    @csrf

                                    <button
                                        type="submit"
                                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50"
                                    >

                                        <i
                                            data-lucide="log-out"
                                            class="h-4 w-4"
                                        ></i>

                                        Logout

                                    </button>

                                </form>

                            </div>

                        </div>

                    </div>

                @else

                    {{-- ==================================================
                         GUEST BUTTONS
                    =================================================== --}}

                    <a
                        href="{{ route('login') }}"
                        class="hidden rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 sm:block"
                    >
                        Login
                    </a>

                    <a
                        href="{{ route('register') }}"
                        class="hidden rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 sm:block"
                    >
                        Register
                    </a>

                @endauth


                {{-- ====================================================
                     MOBILE HAMBURGER BUTTON
                     FIXED HERE
                ===================================================== --}}

                <button
                    type="button"
                    @click="mobileOpen = !mobileOpen"
                    class="flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600 lg:hidden"
                    :aria-expanded="mobileOpen"
                    aria-label="Toggle navigation menu"
                >

                    <i
                        x-show="!mobileOpen"
                        data-lucide="menu"
                        class="h-6 w-6"
                    ></i>

                    <i
                        x-show="mobileOpen"
                        data-lucide="x"
                        class="h-6 w-6"
                    ></i>

                </button>

            </div>

        </div>


        {{-- ============================================================
             MOBILE MENU
             THIS IS THE HAMBURGER MENU CONTENT
        ============================================================= --}}

        <div
            x-show="mobileOpen"
            x-cloak
            x-transition
            class="border-t border-slate-100 py-4 lg:hidden"
        >

            <nav class="space-y-1">


                <a
                    href="{{ route('home') }}"
                    @click="mobileOpen = false"
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >

                    <i data-lucide="home" class="h-5 w-5 text-slate-400"></i>

                    Home

                </a>


                <a
                    href="{{ route('airtime') }}"
                    @click="mobileOpen = false"
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >

                    <i data-lucide="phone" class="h-5 w-5 text-slate-400"></i>

                    Airtime

                </a>


                <a
                    href="{{ route('data') }}"
                    @click="mobileOpen = false"
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >

                    <i data-lucide="wifi" class="h-5 w-5 text-slate-400"></i>

                    Data

                </a>


                <a
                    href="{{ route('cable') }}"
                    @click="mobileOpen = false"
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >

                    <i data-lucide="tv" class="h-5 w-5 text-slate-400"></i>

                    Cable TV

                </a>


                <a
                    href="{{ route('electricity') }}"
                    @click="mobileOpen = false"
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >

                    <i data-lucide="zap" class="h-5 w-5 text-slate-400"></i>

                    Electricity

                </a>


                <a
                    href="{{ route('epins') }}"
                    @click="mobileOpen = false"
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >

                    <i data-lucide="ticket" class="h-5 w-5 text-slate-400"></i>

                    EPINs

                </a>


                <a
                    href="{{ route('airtime-to-cash') }}"
                    @click="mobileOpen = false"
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >

                    <i data-lucide="arrow-left-right" class="h-5 w-5 text-slate-400"></i>

                    Airtime to Cash

                </a>


                @auth

                    <div class="my-2 border-t border-slate-100"></div>


                    {{-- MOBILE WALLET --}}

                    <a
                        href="{{ route('wallet') }}"
                        @click="mobileOpen = false"
                        class="flex items-center justify-between rounded-xl bg-indigo-50 px-4 py-3"
                    >

                        <span class="flex items-center gap-3">

                            <i
                                data-lucide="wallet"
                                class="h-5 w-5 text-indigo-600"
                            ></i>

                            <span class="text-sm font-semibold text-indigo-700">
                                Wallet
                            </span>

                        </span>

                        <span class="text-sm font-bold text-indigo-700">
                            ₦{{ number_format((float) ($currentUser->wallet?->balance ?? 0), 2) }}
                        </span>

                    </a>


                    {{-- MOBILE NOTIFICATIONS --}}

                    <a
                        href="{{ route('notifications') }}"
                        @click="mobileOpen = false"
                        class="flex items-center justify-between rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >

                        <span class="flex items-center gap-3">

                            <i
                                data-lucide="bell"
                                class="h-5 w-5 text-slate-400"
                            ></i>

                            Notifications

                        </span>


                        @if($unreadNotifications > 0)

                            <span class="rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-bold text-white">
                                {{ $unreadNotifications }}
                            </span>

                        @endif

                    </a>


                    {{-- MOBILE TRANSACTIONS --}}

                    <a
                        href="{{ route('transactions') }}"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >

                        <i
                            data-lucide="receipt-text"
                            class="h-5 w-5 text-slate-400"
                        ></i>

                        Transactions

                    </a>


                    {{-- MOBILE PROFILE --}}

                    <a
                        href="{{ route('profile.edit') }}"
                        @click="mobileOpen = false"
                        class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >

                        <i
                            data-lucide="user"
                            class="h-5 w-5 text-slate-400"
                        ></i>

                        Profile

                    </a>


                    {{-- MOBILE LOGOUT --}}

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                    >

                        @csrf

                        <button
                            type="submit"
                            class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-red-600 hover:bg-red-50"
                        >

                            <i
                                data-lucide="log-out"
                                class="h-5 w-5"
                            ></i>

                            Logout

                        </button>

                    </form>

                @else

                    <div class="my-2 border-t border-slate-100"></div>

                    <a
                        href="{{ route('login') }}"
                        class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >

                        <i data-lucide="log-in" class="h-5 w-5"></i>

                        Login

                    </a>

                    <a
                        href="{{ route('register') }}"
                        class="mt-2 flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white"
                    >

                        Register

                    </a>

                @endauth

            </nav>

        </div>

    </div>

</header>


{{-- ================================================================
     LUCIDE ICON REFRESH
================================================================ --}}

<script>

    document.addEventListener('DOMContentLoaded', function () {

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

    });

</script>