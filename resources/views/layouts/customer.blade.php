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

    <title>
        @yield('title', 'Customer Dashboard') | BHK DataSelling
    </title>

    <meta
        name="description"
        content="@yield('description', 'BHK DataSelling Customer Dashboard')"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>


<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">

@php
    $currentUser = auth()->user();

    $customerName = $currentUser?->name ?? 'Customer';

    $customerInitial = strtoupper(
        substr(trim($customerName), 0, 1)
    );

    $walletBalance = (float) ($currentUser?->wallet?->balance ?? 0);

    $accountStatus = $currentUser?->status ?? 'active';

    $unreadNotifications = $currentUser
        ? $currentUser->unreadNotifications()->count()
        : 0;
@endphp


{{-- ================================================================
     MOBILE SIDEBAR OVERLAY
================================================================= --}}

<div
    id="sidebarOverlay"
    class="fixed inset-0 z-40 hidden bg-slate-950/50
           backdrop-blur-sm lg:hidden"
    aria-hidden="true"
></div>


{{-- ================================================================
     SIDEBAR
================================================================= --}}

<aside
    id="sidebar"
    class="fixed inset-y-0 left-0 z-50 flex w-72
           -translate-x-full flex-col
           border-r border-slate-200 bg-white
           shadow-xl transition-transform duration-300
           ease-in-out lg:translate-x-0 lg:shadow-none"
    aria-label="Customer navigation"
>

    {{-- ============================================================
         SIDEBAR BRAND
    ============================================================= --}}

    <div
        class="flex h-20 shrink-0 items-center
               border-b border-slate-100 px-5"
    >

        <a
            href="{{ route('dashboard') }}"
            class="flex min-w-0 items-center gap-3"
        >

            <div
                class="flex h-11 w-11 shrink-0 items-center
                       justify-center overflow-hidden
                       rounded-full bg-slate-900 shadow-sm"
            >

                <img
                    src="{{ asset('images/bhklogo.jpg') }}"
                    alt="BHK DataSelling"
                    class="h-full w-full rounded-full object-cover"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >

                <span
                    class="hidden h-full w-full items-center
                           justify-center text-sm font-black
                           tracking-tight text-white"
                >
                    SS
                </span>

            </div>


            <div class="min-w-0">

                <p
                    class="truncate text-base font-black
                           tracking-tight text-slate-900"
                >
                    BHK DataSelling
                </p>

                <p
                    class="truncate text-[11px] font-semibold
                           uppercase tracking-wider text-slate-400"
                >
                    Customer Portal
                </p>

            </div>

        </a>


        {{-- Mobile Close Button --}}
        <button
            id="closeSidebar"
            type="button"
            aria-label="Close navigation"
            class="ml-auto flex h-9 w-9 items-center
                   justify-center rounded-lg
                   text-slate-400 transition
                   hover:bg-slate-100 hover:text-slate-700
                   lg:hidden"
        >
            <i
                data-lucide="x"
                class="h-5 w-5"
            ></i>
        </button>

    </div>


    {{-- ============================================================
         SIDEBAR NAVIGATION
    ============================================================= --}}

    <nav
        class="flex-1 overflow-y-auto px-4 py-5"
        aria-label="Customer navigation links"
    >

        {{-- OVERVIEW --}}
        <p
            class="mb-2 px-3 text-[10px] font-bold
                   uppercase tracking-[0.16em]
                   text-slate-400"
        >
            Overview
        </p>


        {{-- Dashboard --}}
        <a
            href="{{ route('dashboard') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold transition
                   {{ request()->routeIs('dashboard')
                        ? 'bg-slate-900 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
        >

            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       {{ request()->routeIs('dashboard')
                            ? 'bg-white/10 text-white'
                            : 'bg-slate-100 text-slate-500 group-hover:bg-white group-hover:text-slate-900' }}"
            >
                <i
                    data-lucide="layout-dashboard"
                    class="h-4.5 w-4.5"
                ></i>
            </span>

            <span class="flex-1">
                Dashboard
            </span>

            @if(request()->routeIs('dashboard'))
                <i
                    data-lucide="chevron-right"
                    class="h-4 w-4 opacity-60"
                ></i>
            @endif

        </a>


        {{-- SERVICES --}}
        <p
            class="mb-2 mt-7 px-3 text-[10px] font-bold
                   uppercase tracking-[0.16em]
                   text-slate-400"
        >
            Services
        </p>


        {{-- Airtime --}}
        <a
            href="{{ route('airtime') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold transition
                   {{ request()->routeIs('airtime')
                        ? 'bg-slate-900 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       {{ request()->routeIs('airtime')
                            ? 'bg-white/10 text-white'
                            : 'bg-blue-50 text-blue-600 group-hover:bg-white' }}"
            >
                <i
                    data-lucide="smartphone"
                    class="h-4.5 w-4.5"
                ></i>
            </span>

            <span>Airtime</span>
        </a>


        {{-- Data --}}
        <a
            href="{{ route('data') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold transition
                   {{ request()->routeIs('data')
                        ? 'bg-slate-900 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       {{ request()->routeIs('data')
                            ? 'bg-white/10 text-white'
                            : 'bg-violet-50 text-violet-600 group-hover:bg-white' }}"
            >
                <i
                    data-lucide="signal"
                    class="h-4.5 w-4.5"
                ></i>
            </span>

            <span>Data</span>
        </a>


        {{-- Cable TV --}}
        <a
            href="{{ route('cable') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold transition
                   {{ request()->routeIs('cable')
                        ? 'bg-slate-900 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       {{ request()->routeIs('cable')
                            ? 'bg-white/10 text-white'
                            : 'bg-purple-50 text-purple-600 group-hover:bg-white' }}"
            >
                <i
                    data-lucide="tv"
                    class="h-4.5 w-4.5"
                ></i>
            </span>

            <span>Cable TV</span>
        </a>


        {{-- Electricity --}}
        <a
            href="{{ route('electricity') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold transition
                   {{ request()->routeIs('electricity*')
                        ? 'bg-slate-900 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       {{ request()->routeIs('electricity*')
                            ? 'bg-white/10 text-white'
                            : 'bg-amber-50 text-amber-600 group-hover:bg-white' }}"
            >
                <i
                    data-lucide="zap"
                    class="h-4.5 w-4.5"
                ></i>
            </span>

            <span>Electricity</span>
        </a>


        {{-- E-PIN --}}
        <a
            href="{{ route('epins') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold transition
                   {{ request()->routeIs('epins*')
                        ? 'bg-slate-900 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       {{ request()->routeIs('epins*')
                            ? 'bg-white/10 text-white'
                            : 'bg-rose-50 text-rose-600 group-hover:bg-white' }}"
            >
                <i
                    data-lucide="key-round"
                    class="h-4.5 w-4.5"
                ></i>
            </span>

            <span>E-PIN</span>
        </a>


        {{-- Airtime to Cash --}}
        <a
            href="{{ route('airtime-to-cash') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold transition
                   {{ request()->routeIs('airtime-to-cash*')
                        ? 'bg-slate-900 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       {{ request()->routeIs('airtime-to-cash*')
                            ? 'bg-white/10 text-white'
                            : 'bg-emerald-50 text-emerald-600 group-hover:bg-white' }}"
            >
                <i
                    data-lucide="arrow-left-right"
                    class="h-4.5 w-4.5"
                ></i>
            </span>

            <span>Airtime to Cash</span>
        </a>


        {{-- BUSINESS --}}
        <p
            class="mb-2 mt-7 px-3 text-[10px] font-bold
                   uppercase tracking-[0.16em]
                   text-slate-400"
        >
            Business
        </p>


        {{-- Transactions --}}
        <a
            href="{{ route('transactions') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold transition
                   {{ request()->routeIs('transactions*')
                        ? 'bg-slate-900 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       {{ request()->routeIs('transactions*')
                            ? 'bg-white/10 text-white'
                            : 'bg-slate-100 text-slate-500 group-hover:bg-white group-hover:text-slate-900' }}"
            >
                <i
                    data-lucide="receipt-text"
                    class="h-4.5 w-4.5"
                ></i>
            </span>

            <span>Transactions</span>
        </a>


        {{-- Earnings --}}
        <a
            href="{{ route('earnings') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold transition
                   {{ request()->routeIs('earnings*')
                        ? 'bg-slate-900 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       {{ request()->routeIs('earnings*')
                            ? 'bg-white/10 text-white'
                            : 'bg-emerald-50 text-emerald-600 group-hover:bg-white' }}"
            >
                <i
                    data-lucide="badge-dollar-sign"
                    class="h-4.5 w-4.5"
                ></i>
            </span>

            <span>Earnings</span>
        </a>


        {{-- Referrals --}}
        <a
            href="{{ route('referrals') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold transition
                   {{ request()->routeIs('referrals*')
                        ? 'bg-slate-900 text-white shadow-sm'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       {{ request()->routeIs('referrals*')
                            ? 'bg-white/10 text-white'
                            : 'bg-indigo-50 text-indigo-600 group-hover:bg-white' }}"
            >
                <i
                    data-lucide="users-round"
                    class="h-4.5 w-4.5"
                ></i>
            </span>

            <span>Referrals</span>
        </a>


        {{-- Profile --}}
        <a
            href="{{ route('profile.edit') }}"
            class="group mb-1 flex items-center gap-3
                   rounded-full px-3 py-2.5 text-sm
                   font-semibold text-slate-600 transition
                   hover:bg-slate-100 hover:text-slate-900"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-lg
                       bg-slate-100 text-slate-500
                       group-hover:bg-white group-hover:text-slate-900"
            >
                <i
                    data-lucide="settings-2"
                    class="h-4.5 w-4.5"
                ></i>
            </span>
            <span>Profile & Settings</span>
        </a>

        {{-- Logout - Last Item --}}
<div class="my-2 border-t border-slate-100"></div>

<form
    method="POST"
    action="{{ route('logout') }}"
    class="customer-logout-form"
>
    @csrf

    <button
        type="submit"
        class="customer-logout-button group flex w-full
               items-center gap-3 rounded-full px-3 py-2.5
               text-sm font-semibold text-red-600
               transition hover:bg-red-50
               disabled:cursor-not-allowed
               disabled:opacity-70"
    >

        {{-- Normal logout icon --}}
        <span
            class="customer-logout-icon flex h-8 w-8 shrink-0
                   items-center justify-center rounded-lg
                   bg-red-50 text-red-500
                   group-hover:bg-red-100"
        >
            <i
                data-lucide="log-out"
                class="h-4 w-4"
            ></i>
        </span>

        {{-- Loading spinner --}}
        <span
            class="customer-logout-spinner hidden h-8 w-8
                   shrink-0 items-center justify-center
                   rounded-lg bg-red-50 text-red-500"
            aria-hidden="true"
        >
            <svg
                class="h-4 w-4 animate-spin"
                viewBox="0 0 24 24"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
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

        <span class="customer-logout-text">
            Sign out
        </span>

    </button>
</form>

    </nav>


    {{-- ============================================================
         DESKTOP LOGOUT
    ============================================================= --}}

   


    {{-- ============================================================
         MOBILE LOGOUT
         This is deliberately separate from desktop logout.
         It is visible ONLY on mobile/tablet.
    ============================================================= --}}

    <div
        class="shrink-0 border-t border-slate-200
               bg-slate-50 p-4 lg:hidden"
    >

        <div class="mb-2 flex items-center gap-2 px-1">

            <i
                data-lucide="shield-check"
                class="h-4 w-4 text-slate-400"
            ></i>

            <span
                class="text-[10px] font-bold uppercase
                       tracking-[0.15em] text-slate-400"
            >
                Account
            </span>

        </div>


        <form
            method="POST"
            action="{{ route('logout') }}"
            class="customer-logout-form"
        >

            @csrf

            <button
                type="submit"
                class="customer-logout-button group flex w-full
                       items-center gap-3 rounded-full
                       border border-red-100
                       bg-white px-3 py-3
                       text-sm font-bold text-red-600
                       shadow-sm transition
                       hover:border-red-200
                       hover:bg-red-50
                       active:scale-[0.99]
                       disabled:cursor-not-allowed
                       disabled:opacity-70"
            >

                {{-- Mobile normal icon --}}
                <span
                    class="customer-logout-icon flex h-10 w-10
                           shrink-0 items-center justify-center
                           rounded-full bg-red-50 text-red-500
                           group-hover:bg-red-100"
                >
                    <i
                        data-lucide="log-out"
                        class="h-5 w-5"
                    ></i>
                </span>


                {{-- Mobile spinner --}}
                <span
                    class="customer-logout-spinner hidden h-10 w-10
                           shrink-0 items-center justify-center
                           rounded-full bg-red-50 text-red-500"
                    aria-hidden="true"
                >
                    <svg
                        class="h-5 w-5 animate-spin"
                        viewBox="0 0 24 24"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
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


                <span class="flex-1 text-left">

                    <span
                        class="customer-logout-text block"
                    >
                        Sign out
                    </span>

                    <span
                        class="customer-logout-subtext block
                               text-[10px] font-medium
                               text-slate-400"
                    >
                        Log out of your customer account
                    </span>

                </span>


                <i
                    data-lucide="chevron-right"
                    class="h-4 w-4 text-slate-300
                           transition group-hover:text-red-400"
                ></i>

            </button>

        </form>

    </div>

</aside>


{{-- ================================================================
     MAIN APPLICATION AREA
================================================================= --}}

<div class="min-h-screen lg:ml-72">


    {{-- ============================================================
         TOP NAVBAR
    ============================================================= --}}

    <header
        class="sticky top-0 z-30 border-b border-slate-200
               bg-white/95 backdrop-blur"
    >

        <div
            class="flex h-20 items-center justify-between
                   px-4 sm:px-6 lg:px-8"
        >

            {{-- LEFT --}}
            <div class="flex min-w-0 items-center gap-3">

                {{-- Mobile Menu --}}
                <button
                    id="openSidebar"
                    type="button"
                    aria-label="Open navigation"
                    aria-expanded="false"
                    class="flex h-10 w-10 shrink-0
                           items-center justify-center
                           rounded-full border border-slate-200
                           bg-white text-slate-600 shadow-sm
                           transition hover:bg-slate-50
                           hover:text-slate-900 lg:hidden"
                >
                    <i
                        data-lucide="menu"
                        class="h-5 w-5"
                    ></i>
                </button>


                {{-- Mobile Brand --}}
                <a
                    href="{{ route('dashboard') }}"
                    class="flex items-center gap-2 lg:hidden"
                >

                    <div
                        class="flex h-9 w-9 items-center
                               justify-center overflow-hidden
                               rounded-lg bg-slate-900"
                    >

                        <img
                            src="{{ asset('images/bhklogo.jpg') }}"
                            alt="BHK DataSelling"
                            class="h-full w-full rounded-full object-cover"
                        >

                    </div>

                    <span
                        class="text-sm font-black
                               tracking-tight text-slate-900"
                    >
                        BHK DataSelling
                    </span>

                </a>


                {{-- Page Heading --}}
                <div class="hidden min-w-0 sm:block">

                    <p
                        class="text-[10px] font-bold uppercase
                               tracking-[0.16em] text-slate-400"
                    >
                        Customer Portal
                    </p>

                    <h1
                        class="mt-0.5 truncate text-lg
                               font-bold tracking-tight
                               text-slate-900"
                    >
                        @yield('page-title', 'Dashboard')
                    </h1>

                </div>

            </div>


            {{-- RIGHT --}}
            <div class="flex items-center gap-2 sm:gap-3">

                @include('components.notification-dropdown')


                {{-- Customer Profile --}}
                <div class="relative">

                    <button
                        id="profileButton"
                        type="button"
                        aria-expanded="false"
                        aria-haspopup="true"
                        class="flex items-center gap-2
                               rounded-full px-2 py-2
                               transition hover:bg-slate-50"
                    >

                        <div
                            class="flex h-10 w-10 shrink-0
                                   items-center justify-center
                                   rounded-full bg-indigo-100
                                   text-sm font-bold
                                   text-indigo-700"
                        >
                            {{ $customerInitial }}
                        </div>


                        <div class="hidden text-left sm:block">

                            <p
                                class="max-w-32 truncate text-sm
                                       font-bold text-slate-800"
                            >
                                {{ $customerName }}
                            </p>

                            <p
                                class="text-xs font-medium
                                       text-slate-400"
                            >
                                Customer
                            </p>

                        </div>


                        <i
                            id="profileChevron"
                            data-lucide="chevron-down"
                            class="hidden h-4 w-4
                                   text-slate-400
                                   transition-transform
                                   duration-200 sm:block"
                        ></i>

                    </button>


                    {{-- =================================================
                         PROFILE DROPDOWN
                    ================================================== --}}

                    <div
                        id="profileDropdown"
                        class="absolute right-0 z-50 mt-2
                               hidden w-80 overflow-hidden
                               rounded-2xl border
                               border-slate-200 bg-white
                               shadow-2xl"
                    >

                        {{-- USER INFORMATION --}}
                        <div
                            class="border-b border-slate-100
                                   px-4 py-4"
                        >

                            <div class="flex items-center gap-3">

                                <div
                                    class="flex h-12 w-12 shrink-0
                                           items-center justify-center
                                           rounded-full bg-indigo-100
                                           text-base font-bold
                                           text-indigo-700"
                                >
                                    {{ $customerInitial }}
                                </div>

                                <div class="min-w-0">

                                    <p
                                        class="truncate text-sm
                                               font-bold text-slate-900"
                                    >
                                        {{ $customerName }}
                                    </p>

                                    <p
                                        class="truncate text-xs
                                               text-slate-500"
                                    >
                                        {{ $currentUser?->email ?? '' }}
                                    </p>

                                    <span
                                        class="mt-1 inline-flex
                                               rounded-full
                                               bg-indigo-50 px-2 py-0.5
                                               text-[10px] font-bold
                                               text-indigo-600"
                                    >
                                        Customer Account
                                    </span>

                                </div>

                            </div>

                        </div>


                        

                        <div
                            class="max-h-[60vh] overflow-y-auto p-2"
                        >

                          

                          
                            {{-- Profile --}}
                            <a
                                href="{{ route('profile.edit') }}"
                                class="flex items-center gap-3
                                       rounded-full px-3 py-2.5
                                       text-sm font-medium
                                       text-slate-600
                                       hover:bg-slate-50
                                       hover:text-indigo-600"
                            >
                                <i
                                    data-lucide="settings-2"
                                    class="h-4 w-4"
                                ></i>
                                Profile & Settings
                            </a>

                        </div>


                        {{-- PROFILE DROPDOWN LOGOUT --}}
                        <div
                            class="border-t border-slate-100 p-2"
                        >

                            <form
                                method="POST"
                                action="{{ route('logout') }}"
                                class="customer-logout-form"
                            >

                                @csrf

                                <button
                                    type="submit"
                                    class="customer-logout-button group flex w-full
                                           items-center gap-3
                                           rounded-full px-3 py-2.5
                                           text-sm font-semibold
                                           text-red-600 transition
                                           hover:bg-red-50
                                           disabled:cursor-not-allowed
                                           disabled:opacity-70"
                                >

                                    <span
                                        class="customer-logout-icon flex h-8 w-8
                                               shrink-0 items-center justify-center
                                               rounded-lg bg-red-50
                                               text-red-500"
                                    >
                                        <i
                                            data-lucide="log-out"
                                            class="h-4 w-4"
                                        ></i>
                                    </span>

                                    <span
                                        class="customer-logout-spinner hidden
                                               h-8 w-8 shrink-0 items-center
                                               justify-center rounded-lg
                                               bg-red-50 text-red-500"
                                        aria-hidden="true"
                                    >
                                        <svg
                                            class="h-4 w-4 animate-spin"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            xmlns="http://www.w3.org/2000/svg"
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

                                    <span class="customer-logout-text">
                                        Sign out
                                    </span>

                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </header>


    {{-- ============================================================
         MAIN CONTENT
    ============================================================= --}}

    <main class="min-w-0 p-4 sm:p-6 lg:p-8">

        {{-- Flash Success --}}
        @if(session('success'))

            <div
                class="mb-6 flex items-start gap-3
                       rounded-2xl border border-emerald-200
                       bg-emerald-50 p-4 text-emerald-800"
            >

                <div
                    class="flex h-8 w-8 shrink-0 items-center
                           justify-center rounded-lg bg-white
                           text-emerald-600 shadow-sm"
                >
                    <i
                        data-lucide="circle-check"
                        class="h-4 w-4"
                    ></i>
                </div>

                <div class="pt-1">

                    <p class="text-sm font-semibold">
                        {{ session('success') }}
                    </p>

                </div>

            </div>

        @endif


        {{-- Flash Error --}}
        @if(session('error'))

            <div
                class="mb-6 flex items-start gap-3
                       rounded-2xl border border-red-200
                       bg-red-50 p-4 text-red-800"
            >

                <div
                    class="flex h-8 w-8 shrink-0 items-center
                           justify-center rounded-lg bg-white
                           text-red-600 shadow-sm"
                >
                    <i
                        data-lucide="circle-alert"
                        class="h-4 w-4"
                    ></i>
                </div>

                <div class="pt-1">

                    <p class="text-sm font-semibold">
                        {{ session('error') }}
                    </p>

                </div>

            </div>

        @endif


        {{-- Validation Errors --}}
        @if($errors->any())

            <div
                class="mb-6 rounded-2xl border border-red-200
                       bg-red-50 p-4 text-red-800"
            >

                <div class="flex items-start gap-3">

                    <div
                        class="flex h-8 w-8 shrink-0 items-center
                               justify-center rounded-lg bg-white
                               text-red-600 shadow-sm"
                    >
                        <i
                            data-lucide="triangle-alert"
                            class="h-4 w-4"
                        ></i>
                    </div>

                    <div>

                        <p class="text-sm font-bold">
                            Please correct the following:
                        </p>

                        <ul
                            class="mt-2 list-inside list-disc
                                   space-y-1 text-xs font-medium"
                        >

                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach

                        </ul>

                    </div>

                </div>

            </div>

        @endif


        {{-- PAGE CONTENT --}}
        @yield('content')

    </main>

</div>


{{-- ================================================================
     JAVASCRIPT
================================================================= --}}

@stack('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {

    /*
    |--------------------------------------------------------------------------
    | Elements
    |--------------------------------------------------------------------------
    */

    const sidebar =
        document.getElementById('sidebar');

    const sidebarOverlay =
        document.getElementById('sidebarOverlay');

    const openSidebarButton =
        document.getElementById('openSidebar');

    const closeSidebarButton =
        document.getElementById('closeSidebar');

    const profileButton =
        document.getElementById('profileButton');

    const profileDropdown =
        document.getElementById('profileDropdown');

    const profileChevron =
        document.getElementById('profileChevron');

    const notificationContainer = document.getElementById('notificationContainer');
    const notificationButton = document.getElementById('notificationButton');
    const notificationDropdown = document.getElementById('notificationDropdown');


    /*
    |--------------------------------------------------------------------------
    | Mobile Sidebar
    |--------------------------------------------------------------------------
    */

    function openSidebar() {

        if (!sidebar) {
            return;
        }

        sidebar.classList.remove(
            '-translate-x-full'
        );

        if (sidebarOverlay) {

            sidebarOverlay.classList.remove(
                'hidden'
            );

            sidebarOverlay.setAttribute(
                'aria-hidden',
                'false'
            );

        }

        if (openSidebarButton) {

            openSidebarButton.setAttribute(
                'aria-expanded',
                'true'
            );

        }

        document.body.classList.add(
            'overflow-hidden'
        );

    }


    function closeSidebar() {

        if (!sidebar) {
            return;
        }

        sidebar.classList.add(
            '-translate-x-full'
        );

        if (sidebarOverlay) {

            sidebarOverlay.classList.add(
                'hidden'
            );

            sidebarOverlay.setAttribute(
                'aria-hidden',
                'true'
            );

        }

        if (openSidebarButton) {

            openSidebarButton.setAttribute(
                'aria-expanded',
                'false'
            );

        }

        document.body.classList.remove(
            'overflow-hidden'
        );

    }


    if (openSidebarButton) {

        openSidebarButton.addEventListener(
            'click',
            function () {
                openSidebar();
            }
        );

    }


    if (closeSidebarButton) {

        closeSidebarButton.addEventListener(
            'click',
            function () {
                closeSidebar();
            }
        );

    }


    if (sidebarOverlay) {

        sidebarOverlay.addEventListener(
            'click',
            function () {
                closeSidebar();
            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | Close Mobile Sidebar When Navigation Link Is Clicked
    |--------------------------------------------------------------------------
    */

    if (sidebar) {

        sidebar.querySelectorAll('a').forEach(
            function (link) {

                link.addEventListener(
                    'click',
                    function () {

                        if (
                            window.innerWidth < 1024
                        ) {
                            closeSidebar();
                        }

                    }
                );

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */

    function closeNotificationDropdown() {
        if (notificationDropdown) {
            notificationDropdown.classList.add('hidden');
        }

        if (notificationButton) {
            notificationButton.setAttribute('aria-expanded', 'false');
        }
    }

    function openNotificationDropdown() {
        if (!notificationDropdown || !notificationButton) {
            return;
        }

        closeProfileDropdown();
        notificationDropdown.classList.remove('hidden');
        notificationButton.setAttribute('aria-expanded', 'true');
    }

    if (notificationButton && notificationDropdown) {
        notificationButton.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (notificationDropdown.classList.contains('hidden')) {
                openNotificationDropdown();
            } else {
                closeNotificationDropdown();
            }
        });

        notificationDropdown.addEventListener('click', function (event) {
            event.stopPropagation();
        });

        if (
            notificationContainer &&
            window.matchMedia('(hover: hover) and (pointer: fine)').matches
        ) {
            notificationContainer.addEventListener('mouseenter', function () {
                openNotificationDropdown();
            });

            notificationContainer.addEventListener('mouseleave', function () {
                closeNotificationDropdown();
            });
        }
    }

    document.addEventListener('click', function (event) {
        if (
            notificationContainer &&
            !notificationContainer.contains(event.target)
        ) {
            closeNotificationDropdown();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | Profile Dropdown
    |--------------------------------------------------------------------------
    */

    function openProfileDropdown() {

        if (!profileDropdown) {
            return;
        }

        profileDropdown.classList.remove(
            'hidden'
        );

        if (profileButton) {

            profileButton.setAttribute(
                'aria-expanded',
                'true'
            );

        }

        if (profileChevron) {

            profileChevron.classList.add(
                'rotate-180'
            );

        }

    }


    function closeProfileDropdown() {

        if (!profileDropdown) {
            return;
        }

        profileDropdown.classList.add(
            'hidden'
        );

        if (profileButton) {

            profileButton.setAttribute(
                'aria-expanded',
                'false'
            );

        }

        if (profileChevron) {

            profileChevron.classList.remove(
                'rotate-180'
            );

        }

    }


    function toggleProfileDropdown(event) {

        event.stopPropagation();
        closeNotificationDropdown();

        if (!profileDropdown) {
            return;
        }

        if (
            profileDropdown.classList.contains(
                'hidden'
            )
        ) {

            openProfileDropdown();

        } else {

            closeProfileDropdown();

        }

    }


    if (profileButton) {

        profileButton.addEventListener(
            'click',
            toggleProfileDropdown
        );

    }


    /*
    |--------------------------------------------------------------------------
    | Close Profile Dropdown Outside
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        'click',
        function (event) {

            if (
                !profileDropdown ||
                !profileButton
            ) {
                return;
            }

            if (
                !profileDropdown.contains(
                    event.target
                ) &&
                !profileButton.contains(
                    event.target
                )
            ) {

                closeProfileDropdown();

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Escape Key
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        'keydown',
        function (event) {

            if (event.key === 'Escape') {

                closeProfileDropdown();
                closeNotificationDropdown();
                closeSidebar();

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Desktop Resize
    |--------------------------------------------------------------------------
    */

    window.addEventListener(
        'resize',
        function () {

            if (window.innerWidth >= 1024) {

                if (sidebarOverlay) {

                    sidebarOverlay.classList.add(
                        'hidden'
                    );

                    sidebarOverlay.setAttribute(
                        'aria-hidden',
                        'true'
                    );

                }

                document.body.classList.remove(
                    'overflow-hidden'
                );

                if (openSidebarButton) {

                    openSidebarButton.setAttribute(
                        'aria-expanded',
                        'false'
                    );

                }

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | LOGOUT LOADING
    |--------------------------------------------------------------------------
    |
    | Handles:
    | 1. Desktop sidebar logout
    | 2. Mobile sidebar logout
    | 3. Profile dropdown logout
    |
    */

    document.querySelectorAll(
        '.customer-logout-form'
    ).forEach(
        function (form) {

            form.addEventListener(
                'submit',
                function (event) {

                    /*
                    |--------------------------------------------------------------------------
                    | Prevent double submission
                    |--------------------------------------------------------------------------
                    */

                    if (
                        form.dataset.submitting ===
                        'true'
                    ) {

                        event.preventDefault();

                        return;

                    }


                    form.dataset.submitting =
                        'true';


                    const button =
                        form.querySelector(
                            '.customer-logout-button'
                        );

                    const normalIcon =
                        form.querySelector(
                            '.customer-logout-icon'
                        );

                    const spinner =
                        form.querySelector(
                            '.customer-logout-spinner'
                        );

                    const text =
                        form.querySelector(
                            '.customer-logout-text'
                        );

                    const subtext =
                        form.querySelector(
                            '.customer-logout-subtext'
                        );


                    /*
                    |--------------------------------------------------------------------------
                    | Disable button
                    |--------------------------------------------------------------------------
                    */

                    if (button) {

                        button.disabled = true;

                        button.setAttribute(
                            'aria-disabled',
                            'true'
                        );

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Hide normal logout icon
                    |--------------------------------------------------------------------------
                    */

                    if (normalIcon) {

                        normalIcon.classList.add(
                            'hidden'
                        );

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Show spinner
                    |--------------------------------------------------------------------------
                    */

                    if (spinner) {

                        spinner.classList.remove(
                            'hidden'
                        );

                        spinner.classList.add(
                            'flex'
                        );

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Change text
                    |--------------------------------------------------------------------------
                    */

                    if (text) {

                        text.textContent =
                            'Signing out...';

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Hide secondary mobile text
                    |--------------------------------------------------------------------------
                    */

                    if (subtext) {

                        subtext.textContent =
                            'Please wait...';

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Close menus
                    |--------------------------------------------------------------------------
                    */

                    closeProfileDropdown();

                    closeSidebar();

                }
            );

        }
    );

});
</script>


</body>
</html>