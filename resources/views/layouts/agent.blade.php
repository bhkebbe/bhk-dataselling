<!DOCTYPE html>
<html lang="en">

<head>
    @include('components.brand-meta')

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>
        @yield('title', 'Agent Dashboard') - {{ config('app.name', 'BHK DataSelling') }}
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')

</head>


<body class="bg-slate-50 text-slate-800 antialiased overflow-x-hidden">

@php
    $currentUser = auth()->user();

    $walletBalance = (float) ($currentUser?->wallet?->balance ?? 0);

    $accountStatus = $currentUser?->status ?? 'active';

    $isAccountActive = strtolower((string) $accountStatus) === 'active';

    $userInitial = strtoupper(
        substr($currentUser?->name ?? 'A', 0, 1)
    );
@endphp


<div class="min-h-screen">


    {{-- ==========================================================
        MOBILE SIDEBAR OVERLAY
    =========================================================== --}}

    <div
        id="sidebarOverlay"
        class="fixed inset-0 z-40 hidden bg-slate-950/50 backdrop-blur-sm lg:hidden"
    ></div>



    {{-- ==========================================================
        SIDEBAR
    =========================================================== --}}

    <aside
        id="sidebar"
        class="fixed inset-y-0 left-0 z-50 w-64
               -translate-x-full transform
               border-r border-slate-200
               bg-white
               transition-transform duration-300
               lg:translate-x-0"
    >


        {{-- ======================================================
            SIDEBAR HEADER
        ======================================================= --}}

        <div
            class="flex h-20 items-center justify-between
                   border-b border-slate-200
                   px-5"
        >

            <a
                href="{{ route('agent.dashboard') }}"
                class="flex min-w-0 items-center gap-3"
            >

                <img
                    src="{{ asset('images/bhklogo.jpg') }}"
                    alt="BHK DataSelling Logo"
                    class="h-11 w-11 shrink-0 rounded-full
                           object-cover shadow-sm"
                >

                <div class="min-w-0">

                    <p class="truncate text-lg font-extrabold
                              tracking-tight text-slate-900">
                        BHK DataSelling
                    </p>

                    <p class="truncate text-[10px] font-semibold
                              uppercase tracking-wider text-indigo-500">
                        Agent Portal
                    </p>

                </div>

            </a>


            {{-- Mobile close --}}
            <button
                id="closeSidebar"
                type="button"
                aria-label="Close menu"
                class="flex h-9 w-9 shrink-0 items-center
                       justify-center rounded-xl
                       text-slate-500 transition
                       hover:bg-slate-100 hover:text-slate-900
                       lg:hidden"
            >

                <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M6 6l12 12M18 6L6 18"
                    />
                </svg>

            </button>

        </div>



        {{-- ======================================================
            AGENT MINI PROFILE
        ======================================================= --}}



        {{-- ======================================================
            SIDEBAR NAVIGATION
        ======================================================= --}}

        <nav
            class="h-[calc(100vh-9.5rem)]
                   overflow-y-auto px-3 py-4"
        >


            {{-- ==================================================
                OVERVIEW
            =================================================== --}}

            <p
                class="mb-2 px-3 text-[10px] font-bold
                       uppercase tracking-widest text-slate-400"
            >
                Overview
            </p>


            {{-- Agent Dashboard --}}
            <a
                href="{{ route('agent.dashboard') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agent.dashboard')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agent.dashboard')
                                ? 'bg-indigo-600 text-white shadow-sm'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >

                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>

                </span>

                <span class="flex-1 text-sm font-semibold">
                    Agent Dashboard
                </span>

            </a>


            
            



            {{-- ==================================================
                SERVICES
            =================================================== --}}

            <p
                class="mb-2 mt-6 px-3 text-[10px] font-bold
                       uppercase tracking-widest text-slate-400"
            >
                Services
            </p>


            {{-- Airtime --}}
            <a
                href="{{ route('agent.airtime') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agent.airtime')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agent.airtime')
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <rect x="5" y="2" width="14" height="20" rx="3"/>
                        <path
                            stroke-linecap="round"
                            d="M9 18h6"
                        />
                    </svg>
                </span>

                <span class="text-sm font-semibold">
                    Airtime
                </span>

            </a>


            {{-- Data --}}
            <a
                href="{{ route('agent.data') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agent.data')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agent.data')
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M5 8.5A10 10 0 0 1 19 8.5M8 12a6 6 0 0 1 8 0M11 15.5a2 2 0 0 1 2 0M12 19h.01"
                        />
                    </svg>
                </span>

                <span class="text-sm font-semibold">
                    Data
                </span>

            </a>


            {{-- Cable TV --}}
            <a
                href="{{ route('agent.cable') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agent.cable')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agent.cable')
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                        <path
                            stroke-linecap="round"
                            d="M8 21h8M12 19v2"
                        />
                    </svg>
                </span>

                <span class="text-sm font-semibold">
                    Cable TV
                </span>

            </a>


            {{-- Electricity --}}
            <a
                href="{{ route('agent.electricity') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agent.electricity')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agent.electricity')
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"
                        />
                    </svg>
                </span>

                <span class="text-sm font-semibold">
                    Electricity
                </span>

            </a>


            {{-- E-PINs --}}
            <a
                href="{{ route('agent.epins') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agentepins')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agentepins')
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M15 7a5 5 0 1 0-7 7l1 1 4-4"
                        />
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="m14 10 7 7-3 3-7-7"
                        />
                    </svg>
                </span>

                <span class="text-sm font-semibold">
                    E-PINs
                </span>

            </a>


            {{-- Airtime To Cash --}}
            <a
                href="{{ route('agent.airtime-to-cash') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agent.airtime-to-cash')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agent.airtime-to-cash')
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M7 7h10l-3-3m3 3-3 3"
                        />
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M17 17H7l3 3m-3-3 3-3"
                        />
                    </svg>
                </span>

                <span class="text-sm font-semibold">
                    Airtime to Cash
                </span>

            </a>



            {{-- ==================================================
                BUSINESS
            =================================================== --}}

            <p
                class="mb-2 mt-6 px-3 text-[10px] font-bold
                       uppercase tracking-widest text-slate-400"
            >
                Business
            </p>


            {{-- Transactions --}}
            <a
                href="{{ route('agent.transactions') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agent.transactions')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agent.transactions')
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M7 3h8l4 4v14H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"
                        />
                        <path
                            stroke-linecap="round"
                            d="M9 12h6M9 16h6M9 8h3"
                        />
                    </svg>
                </span>

                <span class="text-sm font-semibold">
                    Transactions
                </span>

            </a>


            {{-- Earnings --}}
            <a
                href="{{ route('agent.earnings') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agent.earnings')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agent.earnings')
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M4 19V5M4 19h17"
                        />
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="m7 15 4-4 3 2 6-7"
                        />
                    </svg>
                </span>

                <span class="text-sm font-semibold">
                    Earnings
                </span>

            </a>


            {{-- Referrals --}}
            <a
                href="{{ route('agent.referrals') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agent.referrals')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agent.referrals')
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <circle cx="9" cy="7" r="3"/>
                        <circle cx="17" cy="9" r="2.5"/>
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M3 20a6 6 0 0 1 12 0M15 17a5 5 0 0 1 6 3"
                        />
                    </svg>
                </span>

                <span class="text-sm font-semibold">
                    Referrals
                </span>

            </a>


            {{-- Profile --}}
            <a
                href="{{ route('agent.profile.edit') }}"
                class="group mb-1 flex items-center gap-3
                       rounded-xl px-3 py-3 transition
                       {{ request()->routeIs('agent.profile.*')
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            >

                <span
                    class="flex h-9 w-9 items-center justify-center
                           rounded-lg
                           {{ request()->routeIs('agent.profile.*')
                                ? 'bg-indigo-600 text-white'
                                : 'bg-slate-100 text-slate-500 group-hover:bg-indigo-50 group-hover:text-indigo-600' }}"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <circle cx="12" cy="8" r="3"/>
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M5 20a7 7 0 0 1 14 0"
                        />
                    </svg>
                </span>

                <span class="text-sm font-semibold">
                    My Profile
                </span>

            </a>



            {{-- ==================================================
                LOGOUT
            =================================================== --}}

            <div class="mt-5 border-t border-slate-100 pt-4">

                <form
                    method="POST"
                    action="{{ route('agent.logout') }}"
                >

                    @csrf

                    <button
                        type="submit"
                        class="group flex w-full items-center gap-3
                               rounded-xl px-3 py-3
                               text-left text-red-600
                               transition hover:bg-red-50"
                    >

                        <span
                            class="flex h-9 w-9 items-center justify-center
                                   rounded-lg bg-red-50
                                   text-red-500
                                   group-hover:bg-red-100"
                        >

                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"
                                />
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="m16 17 5-5-5-5M21 12H9"
                                />
                            </svg>

                        </span>

                        <span class="text-sm font-semibold">
                            Sign out
                        </span>

                    </button>

                </form>

            </div>

        </nav>

    </aside>



    {{-- ==========================================================
        MAIN APPLICATION AREA
    =========================================================== --}}

    <div class="min-h-screen min-w-0 w-full lg:ml-64 lg:w-[calc(100%-16rem)]">


        {{-- ======================================================
            TOP NAVBAR
        ======================================================= --}}

        <header
            class="sticky top-0 z-30 flex h-20
                   items-center justify-between
                   border-b border-slate-200
                   bg-white/95 px-4 backdrop-blur
                   sm:px-6"
        >


            {{-- LEFT --}}
            <div class="flex min-w-0 items-center gap-3">


                {{-- Mobile menu --}}
                <button
                    id="openSidebar"
                    type="button"
                    aria-label="Open menu"
                    class="flex h-10 w-10 shrink-0
                           items-center justify-center
                           rounded-xl text-slate-600
                           transition hover:bg-slate-100
                           lg:hidden"
                >

                    <svg
                        class="h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                    </svg>

                </button>


                {{-- Mobile logo --}}
                <a
                    href="{{ route('agent.dashboard') }}"
                    class="flex min-w-0 items-center gap-2 lg:hidden"
                >

                    <img
                        src="{{ asset('images/bhklogo.jpg') }}"
                        alt="BHK DataSelling"
                        class="h-9 w-9 shrink-0 rounded-xl object-cover"
                    >

                    <span class="truncate text-base font-extrabold text-slate-900">
                        BHK DataSelling
                    </span>

                </a>


                {{-- Page title --}}
                <div class="hidden min-w-0 sm:block">

                    <p class="text-[10px] font-bold uppercase
                              tracking-widest text-indigo-500">
                        Agent Portal
                    </p>

                    <h1 class="truncate text-lg font-bold text-slate-900">
                        @yield('page-title', 'Agent Dashboard')
                    </h1>

                </div>

            </div>



            {{-- RIGHT --}}
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">




                @include('components.notification-dropdown')


                {{-- =================================================
                    PROFESSIONAL AGENT PROFILE
                ================================================== --}}

                <div class="relative">

                    <button
                        id="profileButton"
                        type="button"
                        aria-label="Agent profile"
                        aria-expanded="false"
                        aria-haspopup="true"
                        class="group flex items-center gap-2
                               rounded-2xl border border-transparent
                               p-1.5 transition
                               hover:border-slate-200
                               hover:bg-slate-50"
                    >

                        {{-- Avatar --}}
                        <div
                            class="flex h-10 w-10 shrink-0 items-center
                                   justify-center rounded-xl
                                   bg-gradient-to-br from-indigo-600
                                   to-violet-600
                                   text-sm font-bold text-white
                                   shadow-sm"
                        >
                            {{ $userInitial }}
                        </div>


                        {{-- Name --}}
                        <div class="hidden min-w-0 text-left md:block">

                            <p class="max-w-[130px] truncate
                                      text-sm font-bold text-slate-900">
                                {{ $currentUser?->name ?? 'Agent' }}
                            </p>

                            <p class="text-[11px] font-semibold text-indigo-600">
                                Agent
                            </p>

                        </div>


                        {{-- Chevron --}}
                        <svg
                            id="profileChevron"
                            class="hidden h-4 w-4 text-slate-400
                                   transition-transform duration-200 md:block"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="m6 9 6 6 6-6"
                            />
                        </svg>

                    </button>



                    {{-- =================================================
                        PROFESSIONAL PROFILE DROPDOWN
                    ================================================== --}}

                    <div
                        id="profileDropdown"
                        class="absolute right-0 top-full z-[100]
                               mt-3 hidden w-[350px]
                               max-w-[calc(100vw-1.5rem)]
                               overflow-hidden rounded-2xl
                               border border-slate-200
                               bg-white shadow-2xl"
                    >


                        {{-- PROFILE HEADER --}}
                        <div
                            class="bg-gradient-to-br
                                   from-indigo-600 to-violet-700
                                   p-5 text-white"
                        >

                            <div class="flex items-center gap-4">

                                <div
                                    class="flex h-14 w-14 shrink-0
                                           items-center justify-center
                                           rounded-2xl bg-white/15
                                           text-xl font-bold
                                           ring-1 ring-white/20"
                                >
                                    {{ $userInitial }}
                                </div>


                                <div class="min-w-0 flex-1">

                                    <p class="truncate text-base font-bold">
                                        {{ $currentUser?->name ?? 'Agent' }}
                                    </p>

                                    <p class="mt-1 truncate text-sm text-indigo-100">
                                        {{ $currentUser?->email ?? 'No email available' }}
                                    </p>


                                    <div
                                        class="mt-3 inline-flex items-center
                                               gap-2 rounded-full
                                               bg-white/10 px-3 py-1.5
                                               text-xs font-semibold"
                                    >

                                        <span
                                            class="h-2 w-2 rounded-full
                                            {{ $isAccountActive
                                                ? 'bg-emerald-300'
                                                : 'bg-amber-300' }}"
                                        ></span>

                                        {{ $isAccountActive
                                            ? 'Active Agent Account'
                                            : ucfirst($accountStatus) }}

                                    </div>

                                </div>

                            </div>

                        </div>



                       



                        {{-- QUICK ACCESS --}}
                        <div
                            class="border-t border-slate-100 p-2"
                        >

                            <p
                                class="px-3 pb-2 pt-1 text-[10px]
                                       font-bold uppercase
                                       tracking-widest text-slate-400"
                            >
                                Quick Access
                            </p>


                            {{-- My Profile --}}
                            <a
                                href="{{ route('agent.profile.edit') }}"
                                class="group flex items-center gap-3
                                       rounded-xl px-3 py-3
                                       transition hover:bg-slate-50"
                            >

                                <div
                                    class="flex h-9 w-9 items-center
                                           justify-center rounded-lg
                                           bg-slate-100 text-slate-600
                                           transition
                                           group-hover:bg-indigo-100
                                           group-hover:text-indigo-600"
                                >

                                    <svg
                                        class="h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle cx="12" cy="8" r="3"/>
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M5 20a7 7 0 0 1 14 0"
                                        />
                                    </svg>

                                </div>

                                <div class="flex-1">

                                    <p class="text-sm font-bold text-slate-800">
                                        My Profile
                                    </p>

                                    <p class="text-xs text-slate-400">
                                        Manage your account
                                    </p>

                                </div>

                                <svg
                                    class="h-4 w-4 text-slate-300
                                           transition
                                           group-hover:text-indigo-500"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="m9 18 6-6-6-6"
                                    />
                                </svg>

                            </a>


                            {{-- Agent Dashboard --}}
                            <a
                                href="{{ route('agent.dashboard') }}"
                                class="group flex items-center gap-3
                                       rounded-xl px-3 py-3
                                       transition hover:bg-slate-50"
                            >

                                <div
                                    class="flex h-9 w-9 items-center
                                           justify-center rounded-lg
                                           bg-indigo-100 text-indigo-600
                                           transition
                                           group-hover:bg-indigo-600
                                           group-hover:text-white"
                                >

                                    <svg
                                        class="h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        viewBox="0 0 24 24"
                                    >
                                        <rect
                                            x="3"
                                            y="3"
                                            width="7"
                                            height="7"
                                            rx="1"
                                        />
                                        <rect
                                            x="14"
                                            y="3"
                                            width="7"
                                            height="7"
                                            rx="1"
                                        />
                                        <rect
                                            x="3"
                                            y="14"
                                            width="7"
                                            height="7"
                                            rx="1"
                                        />
                                        <rect
                                            x="14"
                                            y="14"
                                            width="7"
                                            height="7"
                                            rx="1"
                                        />
                                    </svg>

                                </div>

                                <div class="flex-1">

                                    <p class="text-sm font-bold text-slate-800">
                                        Agent Dashboard
                                    </p>

                                    <p class="text-xs text-slate-400">
                                        View your business overview
                                    </p>

                                </div>

                                <svg
                                    class="h-4 w-4 text-slate-300
                                           transition
                                           group-hover:text-indigo-500"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="m9 18 6-6-6-6"
                                    />
                                </svg>

                            </a>

                        </div>



                        {{-- SIGN OUT --}}
                        <div
                            class="border-t border-slate-100 p-2"
                        >

                            <form
                                method="POST"
                                action="{{ route('agent.logout') }}"
                            >

                                @csrf

                                <button
                                    type="submit"
                                    class="group flex w-full items-center
                                           gap-3 rounded-xl px-3 py-3
                                           text-left transition
                                           hover:bg-red-50"
                                >

                                    <div
                                        class="flex h-9 w-9 items-center
                                               justify-center rounded-lg
                                               bg-red-50 text-red-500
                                               group-hover:bg-red-100"
                                    >

                                        <svg
                                            class="h-4 w-4"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"
                                            />
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="m16 17 5-5-5-5M21 12H9"
                                            />
                                        </svg>

                                    </div>

                                    <div class="flex-1">

                                        <p class="text-sm font-bold text-red-600">
                                            Sign out
                                        </p>

                                        <p class="text-xs text-red-400">
                                            End your current session
                                        </p>

                                    </div>

                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </header>



        {{-- ======================================================
            PAGE CONTENT
        ======================================================= --}}

        <main class="min-w-0 max-w-full overflow-x-hidden p-4 sm:p-6 lg:p-8">

            @yield('content')

        </main>

    </div>

</div>



{{-- ==========================================================
    PAGE SCRIPTS
=========================================================== --}}

@stack('scripts')


<script>

document.addEventListener('DOMContentLoaded', function () {

    /*
    |--------------------------------------------------------------------------
    | ELEMENTS
    |--------------------------------------------------------------------------
    */

    const sidebar =
        document.getElementById('sidebar');

    const sidebarOverlay =
        document.getElementById('sidebarOverlay');

    const openSidebar =
        document.getElementById('openSidebar');

    const closeSidebar =
        document.getElementById('closeSidebar');


    const notificationButton =
        document.getElementById('notificationButton');

    const notificationDropdown =
        document.getElementById('notificationDropdown');

    const notificationBadge =
        document.getElementById('notificationBadge');

    const notificationContainer =
        document.getElementById('notificationContainer');


    const profileButton =
        document.getElementById('profileButton');

    const profileDropdown =
        document.getElementById('profileDropdown');

    const profileChevron =
        document.getElementById('profileChevron');


    /*
    |--------------------------------------------------------------------------
    | MOBILE SIDEBAR
    |--------------------------------------------------------------------------
    */

    function openMobileSidebar() {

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

        }

        document.body.classList.add(
            'overflow-hidden'
        );

    }


    function closeMobileSidebar() {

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

        }

        document.body.classList.remove(
            'overflow-hidden'
        );

    }


    if (openSidebar) {

        openSidebar.addEventListener(
            'click',
            function (event) {

                event.preventDefault();

                event.stopPropagation();

                openMobileSidebar();

            }
        );

    }


    if (closeSidebar) {

        closeSidebar.addEventListener(
            'click',
            function (event) {

                event.preventDefault();

                event.stopPropagation();

                closeMobileSidebar();

            }
        );

    }


    if (sidebarOverlay) {

        sidebarOverlay.addEventListener(
            'click',
            function () {

                closeMobileSidebar();

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | CLOSE SIDEBAR AFTER NAVIGATION
    |--------------------------------------------------------------------------
    */

    if (sidebar) {

        sidebar
            .querySelectorAll('a')
            .forEach(function (link) {

                link.addEventListener(
                    'click',
                    function () {

                        if (
                            window.innerWidth < 1024
                        ) {

                            closeMobileSidebar();

                        }

                    }
                );

            });

    }


    /*
    |--------------------------------------------------------------------------
    | CLOSE ALL DROPDOWNS
    |--------------------------------------------------------------------------
    */

    function closeNotificationDropdown() {

        if (notificationDropdown) {

            notificationDropdown.classList.add(
                'hidden'
            );

            if (notificationButton) {

                notificationButton.setAttribute(
                    'aria-expanded',
                    'false'
                );

            }

        }

    }


    function closeProfileDropdown() {

        if (profileDropdown) {

            profileDropdown.classList.add(
                'hidden'
            );

        }

        if (profileChevron) {

            profileChevron.classList.remove(
                'rotate-180'
            );

        }

        if (profileButton) {

            profileButton.setAttribute(
                'aria-expanded',
                'false'
            );

        }

    }


    /*
    |--------------------------------------------------------------------------
    | NOTIFICATION DROPDOWN
    |--------------------------------------------------------------------------
    */

    if (
        notificationButton &&
        notificationDropdown
    ) {

        notificationButton.addEventListener(
            'click',
            function (event) {

                event.preventDefault();

                event.stopPropagation();


                const isOpen =
                    !notificationDropdown
                        .classList
                        .contains('hidden');


                closeProfileDropdown();


                if (isOpen) {

                    closeNotificationDropdown();

                } else {

                    notificationDropdown
                        .classList
                        .remove('hidden');

                    notificationButton.setAttribute(
                        'aria-expanded',
                        'true'
                    );

                }

            }
        );

    }


    // Desktop notification hover; click remains available on touch devices.
    if (notificationContainer && notificationDropdown && notificationButton) {
        notificationContainer.addEventListener('mouseenter', function () {
            closeProfileDropdown();
            notificationDropdown.classList.remove('hidden');
            notificationButton.setAttribute('aria-expanded', 'true');
        });

        notificationContainer.addEventListener('mouseleave', function () {
            closeNotificationDropdown();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | PROFILE DROPDOWN
    |--------------------------------------------------------------------------
    */

    if (
        profileButton &&
        profileDropdown
    ) {

        profileButton.addEventListener(
            'click',
            function (event) {

                event.preventDefault();

                event.stopPropagation();


                const isOpen =
                    !profileDropdown
                        .classList
                        .contains('hidden');


                closeNotificationDropdown();


                if (isOpen) {

                    closeProfileDropdown();

                } else {

                    profileDropdown
                        .classList
                        .remove('hidden');

                    if (profileChevron) {

                        profileChevron.classList.add(
                            'rotate-180'
                        );

                    }

                    profileButton.setAttribute(
                        'aria-expanded',
                        'true'
                    );

                }

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | PREVENT DROPDOWN CLICK FROM CLOSING
    |--------------------------------------------------------------------------
    */

    if (notificationDropdown) {

        notificationDropdown.addEventListener(
            'click',
            function (event) {

                event.stopPropagation();

            }
        );

    }


    if (profileDropdown) {

        profileDropdown.addEventListener(
            'click',
            function (event) {

                event.stopPropagation();

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | CLICK OUTSIDE
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        'click',
        function () {

            closeNotificationDropdown();

            closeProfileDropdown();

        }
    );


    /*
    |--------------------------------------------------------------------------
    | ESCAPE KEY
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        'keydown',
        function (event) {

            if (event.key === 'Escape') {

                closeNotificationDropdown();

                closeProfileDropdown();

                closeMobileSidebar();

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | DESKTOP RESIZE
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

                }

                document.body.classList.remove(
                    'overflow-hidden'
                );

            }

        }
    );

});

</script>

</body>
</html>
