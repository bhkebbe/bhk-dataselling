<!DOCTYPE html>
<html lang="en">

<head>
    @include('components.brand-meta')

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>
        @yield('title', 'Admin Dashboard') - {{ config('app.name') }}
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')

</head>


<body class="bg-gray-50 text-gray-800 overflow-x-hidden">

@php
    $currentUser = auth()->user();
@endphp


<div class="min-h-screen">


    {{-- ======================================================
        MOBILE SIDEBAR OVERLAY
    ======================================================= --}}

    <div id="sidebarOverlay"
         class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden">
    </div>



    {{-- ======================================================
        ADMIN SIDEBAR
    ======================================================= --}}

    <aside id="sidebar"
           class="fixed inset-y-0 left-0 z-50
                  w-64 bg-white border-r border-gray-200
                  transform -translate-x-full
                  lg:translate-x-0
                  transition-transform duration-300">


        {{-- ==================================================
            SIDEBAR HEADER / LOGO
        =================================================== --}}

        <div class="h-20 flex items-center justify-between
                    px-5 border-b">

            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center gap-3 min-w-0">

                <img
                    src="{{ asset('images/bhklogo.jpg') }}"
                    alt="BHK DataSelling Logo"
                    class="h-11 w-11 rounded-full
                           object-cover shadow-sm shrink-0"
                >

                <span class="text-xl font-bold truncate">
                    BHK DataSelling
                </span>

            </a>


            {{-- Mobile close button --}}
            <button id="closeSidebar"
                    type="button"
                    aria-label="Close menu"
                    class="lg:hidden flex h-10 w-10
                           items-center justify-center
                           rounded-full text-gray-500
                           hover:bg-gray-100
                           hover:text-gray-900
                           transition">

                <i data-lucide="x" class="h-5 w-5"></i>

            </button>

        </div>



        {{-- ==================================================
            ADMIN SIDEBAR NAVIGATION
        =================================================== --}}

        <nav class="p-4 space-y-1
                    overflow-y-auto
                    h-[calc(100vh-5rem)]">

    {{-- OVERVIEW --}}
    <p class="px-4 pt-2 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-400">
        Overview
    </p>

    <a href="{{ route('admin.dashboard') }}"
       class="flex items-center gap-3 px-4 py-3 rounded-full transition
              {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-50 text-indigo-600 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">
        <i data-lucide="layout-dashboard" class="h-5 w-5 shrink-0"></i>
        <span>Dashboard</span>
    </a>

    {{-- USERS & ACCOUNTS --}}
    <p class="px-4 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-400">
        Users & Accounts
    </p>

    <a href="{{ route('admin.users.index') }}"
       class="flex items-center gap-3 px-4 py-3 rounded-full transition
              {{ request()->routeIs('admin.users.*') ? 'bg-indigo-50 text-indigo-600 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">
        <i data-lucide="users" class="h-5 w-5 shrink-0"></i>
        <span>Users</span>
    </a>

    {{-- VTU SERVICES --}}
    <p class="px-4 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-400">
        VTU Services
    </p>

    <details class="group" {{ request()->routeIs('admin.airtime.*', 'admin.airtime-to-cash.*', 'admin.data-plans.*', 'admin.cable.*', 'admin.electricity.*') ? 'open' : '' }}>
        <summary class="flex items-center justify-between gap-3 px-4 py-3 rounded-full cursor-pointer list-none transition text-gray-700 hover:bg-gray-100">
            <span class="flex items-center gap-3">
                <i data-lucide="smartphone" class="h-5 w-5 shrink-0"></i>
                <span>Service Management</span>
            </span>
            <i data-lucide="chevron-down" class="h-4 w-4 transition-transform group-open:rotate-180"></i>
        </summary>

        <div class="mt-1 ml-5 pl-4 border-l-2 border-gray-200 space-y-1">

            <details class="group" {{ request()->routeIs('admin.airtime.*') ? 'open' : '' }}>
                <summary class="flex items-center justify-between gap-3 px-4 py-2.5 rounded-lg cursor-pointer list-none text-sm transition {{ request()->routeIs('admin.airtime.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                    <span class="flex items-center gap-2">
                        <i data-lucide="phone" class="h-4 w-4"></i>
                        Airtime
                    </span>
                    <i data-lucide="chevron-down" class="h-4 w-4 transition-transform group-open:rotate-180"></i>
                </summary>
                <div class="ml-4 pl-3 border-l border-gray-200 space-y-1">
                    <a href="{{ route('admin.airtime.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('admin.airtime.index') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                        <i data-lucide="receipt" class="h-4 w-4"></i>
                        Transactions
                    </a>
                    <a href="{{ route('admin.airtime.pricing.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('admin.airtime.pricing.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                        <i data-lucide="percent" class="h-4 w-4"></i>
                        Airtime Pricing
                    </a>
                </div>
            </details>

            <details class="group" {{ request()->routeIs('admin.airtime-to-cash.*') ? 'open' : '' }}>
                <summary class="flex items-center justify-between gap-3 px-4 py-2.5 rounded-lg cursor-pointer list-none text-sm transition {{ request()->routeIs('admin.airtime-to-cash.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                    <span class="flex items-center gap-2">
                        <i data-lucide="wallet" class="h-4 w-4"></i>
                        Airtime to Cash
                    </span>
                    <i data-lucide="chevron-down" class="h-4 w-4 transition-transform group-open:rotate-180"></i>
                </summary>
                <div class="ml-4 pl-3 border-l border-gray-200 space-y-1">
                    <a href="{{ route('admin.airtime-to-cash.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('admin.airtime-to-cash.index', 'admin.airtime-to-cash.approve', 'admin.airtime-to-cash.reject') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                        <i data-lucide="receipt" class="h-4 w-4"></i>
                        Transactions
                    </a>
                    <a href="{{ route('admin.airtime-to-cash.providers') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('admin.airtime-to-cash.providers', 'admin.airtime-to-cash.providers.*', 'admin.airtime-to-cash.provider-networks.*', 'admin.airtime-to-cash.settings.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                        <i data-lucide="settings" class="h-4 w-4"></i>
                        Providers & Settings
                    </a>
                </div>
            </details>

            <a href="{{ route('admin.data-plans.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.data-plans.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="database" class="h-4 w-4"></i>
                Data Plans
            </a>

            <a href="{{ route('admin.cable.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.cable.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="tv" class="h-4 w-4"></i>
                Cable TV
            </a>

            <a href="{{ route('admin.electricity.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.electricity.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="zap" class="h-4 w-4"></i>
                Electricity
            </a>

        </div>
    </details>

    {{-- E-PIN MANAGEMENT --}}
    <p class="px-4 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-400">
        E-PIN Management
    </p>

    <details class="group" {{ request()->routeIs('admin.epin-dashboard.*', 'admin.epin.*', 'admin.epin-products.*', 'admin.epin-exam-types.*', 'admin.epin-product-types.*', 'admin.epin-inventory.*', 'admin.epin-suppliers.*') ? 'open' : '' }}>
        <summary class="flex items-center justify-between gap-3 px-4 py-3 rounded-full cursor-pointer list-none transition {{ request()->routeIs('admin.epin-dashboard.*', 'admin.epin.*', 'admin.epin-products.*', 'admin.epin-exam-types.*', 'admin.epin-product-types.*', 'admin.epin-inventory.*', 'admin.epin-suppliers.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-700 hover:bg-gray-100' }}">
            <span class="flex items-center gap-3">
                <i data-lucide="ticket" class="h-5 w-5 shrink-0"></i>
                <span>E-PIN Management</span>
            </span>
            <i data-lucide="chevron-down" class="h-4 w-4 transition-transform group-open:rotate-180"></i>
        </summary>

        <div class="mt-1 ml-5 pl-4 border-l-2 border-gray-200 space-y-1">
            <a href="{{ route('admin.epin-dashboard.index') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.epin-dashboard.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                Dashboard
            </a>

            <a href="{{ route('admin.epin.index') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.epin.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="receipt" class="h-4 w-4"></i>
                Transactions
            </a>

            <a href="{{ route('admin.epin-exam-types.index') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.epin-exam-types.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="graduation-cap" class="h-4 w-4"></i>
                Examination Types
            </a>

            <a href="{{ route('admin.epin-product-types.index') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.epin-product-types.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="layers" class="h-4 w-4"></i>
                Product Types
            </a>

            <a href="{{ route('admin.epin-products.index') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.epin-products.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="package" class="h-4 w-4"></i>
                Products
            </a>

            <a href="{{ route('admin.epin-inventory.index') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.epin-inventory.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="warehouse" class="h-4 w-4"></i>
                Inventory
            </a>

            <a href="{{ route('admin.epin-suppliers.index') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.epin-suppliers.index') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="truck" class="h-4 w-4"></i>
                Supplier Management
            </a>

            <a href="{{ route('admin.epin-suppliers.purchases.index') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.epin-suppliers.purchases.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="clipboard-list" class="h-4 w-4"></i>
                Supplier Purchase History
            </a>
        </div>
    </details>

    {{-- DATA VOUCHER MANAGEMENT --}}
    <p class="px-4 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-400">
        Data Voucher Management
    </p>

    <details class="group" {{ request()->routeIs('admin.data-vouchers.*') ? 'open' : '' }}>
        <summary class="flex items-center justify-between gap-3 px-4 py-3 rounded-full cursor-pointer list-none transition {{ request()->routeIs('admin.data-vouchers.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-700 hover:bg-gray-100' }}">
            <span class="flex items-center gap-3">
                <i data-lucide="ticket" class="h-5 w-5 shrink-0"></i>
                <span>Data Vouchers</span>
            </span>
            <i data-lucide="chevron-down" class="h-4 w-4 transition-transform group-open:rotate-180"></i>
        </summary>

        <div class="mt-1 ml-5 pl-4 border-l-2 border-gray-200 space-y-1">
            <a href="{{ route('admin.data-vouchers.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.data-vouchers.index', 'admin.data-vouchers.batches.*', 'admin.data-vouchers.import*', 'admin.data-vouchers.print.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="printer" class="h-4 w-4"></i>
                Voucher Dashboard
            </a>

            <a href="{{ route('admin.data-vouchers.sales.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.data-vouchers.sales.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="shopping-cart" class="h-4 w-4"></i>
                Voucher Sales
            </a>

            <a href="{{ route('admin.data-vouchers.suppliers.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.data-vouchers.suppliers.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="truck" class="h-4 w-4"></i>
                Voucher Suppliers
            </a>

            <a href="{{ route('admin.data-vouchers.plans.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.data-vouchers.plans.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="book-open" class="h-4 w-4"></i>
                Plan Catalogue
            </a>

            <a href="{{ route('admin.data-vouchers.products.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.data-vouchers.products.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="package" class="h-4 w-4"></i>
                Voucher Products
            </a>

            <a href="{{ route('admin.data-vouchers.inventory.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.data-vouchers.inventory.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="warehouse" class="h-4 w-4"></i>
                Voucher Stock &amp; Printing
            </a>

            <a href="{{ route('admin.data-vouchers.print-jobs.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.data-vouchers.print-jobs.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="history" class="h-4 w-4"></i>
                Print Job History
            </a>

            <a href="{{ route('admin.data-vouchers.print-templates.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.data-vouchers.print-templates.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="layout-template" class="h-4 w-4"></i>
                Print Templates
            </a>
        </div>
    </details>

    {{-- PROVIDER MANAGEMENT --}}
    <p class="px-4 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-400">
        Provider & Integration Management
    </p>

    <a href="{{ route('admin.providers.index') }}"
       class="flex items-center gap-3 px-4 py-3 rounded-full transition {{ request()->routeIs('admin.providers.*', 'admin.provider-services.*') ? 'bg-indigo-50 text-indigo-600 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">
        <i data-lucide="plug" class="h-5 w-5 shrink-0"></i>
        <span>Provider Management</span>
    </a>

    {{-- TREASURY & FINANCE --}}
    <p class="px-4 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-400">
        Treasury & Finance
    </p>

    <details class="group" {{ request()->routeIs('admin.treasury.*') ? 'open' : '' }}>
        <summary class="flex items-center justify-between gap-3 px-4 py-3 rounded-full cursor-pointer list-none transition {{ request()->routeIs('admin.treasury.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-700 hover:bg-gray-100' }}">
            <span class="flex items-center gap-3">
                <i data-lucide="landmark" class="h-5 w-5 shrink-0"></i>
                <span>Treasury</span>
            </span>
            <i data-lucide="chevron-down" class="h-4 w-4 transition-transform group-open:rotate-180"></i>
        </summary>

        <div class="mt-1 ml-5 pl-4 border-l-2 border-gray-200 space-y-1">
            <a href="{{ route('admin.treasury.general-ledger.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.treasury.general-ledger.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="book-open" class="h-4 w-4"></i>
                General Ledger
            </a>

            <a href="{{ route('admin.treasury.bank-accounts.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.treasury.bank-accounts.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="landmark" class="h-4 w-4"></i>
                Company Bank Accounts
            </a>

            <a href="{{ route('admin.treasury.transfer-beneficiaries.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.treasury.transfer-beneficiaries.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="users" class="h-4 w-4"></i>
                Transfer Beneficiaries
            </a>

            <a href="{{ route('admin.treasury.bank-transactions.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.treasury.bank-transactions.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="arrow-left-right" class="h-4 w-4"></i>
                Bank Statement Transactions
            </a>

            <a href="{{ route('admin.treasury.provider-settlements.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.treasury.provider-settlements.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="wallet-cards" class="h-4 w-4"></i>
                Provider Settlements
            </a>

            <a href="{{ route('admin.treasury.airtime-to-cash-settlements.index') }}"
               class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm {{ request()->routeIs('admin.treasury.airtime-to-cash-settlements.*') ? 'bg-indigo-50 text-indigo-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                <i data-lucide="arrow-left-right" class="h-4 w-4"></i>
                Airtime-to-Cash Settlements
            </a>
        </div>
    </details>

    {{-- ACCOUNT --}}
    <p class="px-4 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-400">
        Account
    </p>

    <a href="{{ route('admin.profile.edit') }}"
       class="flex items-center gap-3 px-4 py-3 rounded-full transition {{ request()->routeIs('admin.profile.*') ? 'bg-indigo-50 text-indigo-600 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">
        <i data-lucide="user-round" class="h-5 w-5 shrink-0"></i>
        <span>Profile</span>
    </a>

    <div class="pt-4 mt-4 border-t">
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit"
                    class="w-full flex items-center gap-3 px-4 py-3 rounded-full text-red-600 hover:bg-red-50 transition">
                <i data-lucide="log-out" class="h-5 w-5 shrink-0"></i>
                <span>Logout</span>
            </button>
        </form>
    </div>

</nav>

    </aside>



    {{-- ======================================================
        MAIN APPLICATION AREA

        Desktop:
        Sidebar = 16rem wide
        Main content starts after sidebar using lg:ml-64

        Mobile:
        Sidebar overlays the page.
    ======================================================= --}}

    <div class="lg:ml-64 min-h-screen min-w-0">


        {{-- ==================================================
            TOP NAVBAR
        =================================================== --}}

        <header class="h-20 bg-white border-b
                       flex items-center justify-between
                       px-4 sm:px-6
                       sticky top-0 z-30">


            {{-- ==================================================
                LEFT SIDE
            =================================================== --}}

            <div class="flex items-center gap-3
                        min-w-0">


                {{-- Mobile hamburger --}}
                <button id="openSidebar"
                        type="button"
                        aria-label="Open menu"
                        class="lg:hidden
                               flex h-10 w-10 shrink-0
                               items-center justify-center
                               rounded-full
                               hover:bg-gray-100
                               text-xl
                               transition">

                    <i data-lucide="menu" class="h-5 w-5"></i>

                </button>



                {{-- Mobile logo --}}
                <a href="{{ route('admin.dashboard') }}"
                   class="lg:hidden
                          flex items-center gap-2
                          min-w-0">

                    <img
                        src="{{ asset('images/bhklogo.jpg') }}"
                        alt="BHK DataSelling Logo"
                        class="h-10 w-10 rounded-full
                               object-cover shadow-sm
                               shrink-0"
                    >

                    <span class="text-base font-bold
                                 text-gray-900 truncate">

                        BHK DataSelling

                    </span>

                </a>



                {{-- Desktop page title --}}
                <div class="hidden sm:block min-w-0">

                    <h1 class="font-semibold text-lg truncate">

                        @yield('page-title', 'Admin Dashboard')

                    </h1>

                </div>

            </div>



            {{-- ==================================================
                RIGHT NAVIGATION
            =================================================== --}}

            <div class="flex items-center
                        gap-2 sm:gap-3 shrink-0">


                @include('components.notification-dropdown')


                {{-- =================================================
                    ADMIN PROFILE
                ================================================== --}}

                <div class="relative">

                    <button id="profileButton"
                            type="button"
                            aria-label="Admin profile"
                            class="flex items-center gap-2
                                   rounded-full
                                   hover:bg-gray-100
                                   p-1.5 transition">


                        <div class="w-10 h-10 rounded-full
                                    bg-indigo-100
                                    flex items-center
                                    justify-center
                                    font-semibold
                                    text-indigo-600">

                            {{ strtoupper(substr($currentUser->name ?? 'A', 0, 1)) }}

                        </div>



                        <div class="hidden md:block text-left">

                            <p class="text-sm font-semibold">

                                {{ $currentUser->name }}

                            </p>

                            <p class="text-xs text-gray-500">

                                Admin

                            </p>

                        </div>



                        <span class="hidden md:block">
                            <i data-lucide="chevron-down" class="h-4 w-4"></i>
                        </span>

                    </button>



                    {{-- Profile dropdown --}}
                    <div id="profileDropdown"
                         class="hidden absolute right-0 mt-3 z-50
                                w-56 bg-white
                                rounded-2xl border
                                shadow-xl overflow-hidden">


                        <div class="p-4 border-b">

                            <p class="font-semibold">

                                {{ $currentUser->name }}

                            </p>

                            <p class="text-xs text-gray-500 mt-1">

                                {{ $currentUser->email }}

                            </p>

                        </div>



                        <a href="{{ route('admin.profile.edit') }}"
                           class="flex items-center gap-3
                                  px-4 py-3
                                  hover:bg-gray-50">

                            <i data-lucide="user-round" class="h-5 w-5 shrink-0"></i>

                            Profile

                        </a>



                        {{-- Logout --}}
                        <form method="POST"
                              action="{{ route('admin.logout') }}"
                              class="border-t">

                            @csrf

                            <button type="submit"
                                    class="w-full flex items-center
                                           gap-3 px-4 py-3
                                           text-red-600
                                           hover:bg-red-50">

                                <i data-lucide="log-out" class="h-5 w-5 shrink-0"></i>

                                Logout

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </header>



        {{-- ==================================================
            PAGE CONTENT
        =================================================== --}}

        <main class="p-4 sm:p-6 lg:p-8 min-w-0">

            @yield('content')

        </main>

    </div>

</div>



{{-- ======================================================
    PAGE SCRIPTS
======================================================= --}}

@stack('scripts')


<script>

document.addEventListener('DOMContentLoaded', function () {


    // ==========================================================
    // ELEMENTS
    // ==========================================================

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



    // ==========================================================
    // OPEN MOBILE SIDEBAR
    // ==========================================================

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



    // ==========================================================
    // CLOSE MOBILE SIDEBAR
    // ==========================================================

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



    // ==========================================================
    // OPEN SIDEBAR BUTTON
    // ==========================================================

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



    // ==========================================================
    // CLOSE SIDEBAR BUTTON
    // ==========================================================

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



    // ==========================================================
    // OVERLAY CLOSE
    // ==========================================================

    if (sidebarOverlay) {

        sidebarOverlay.addEventListener(
            'click',
            function () {

                closeMobileSidebar();

            }
        );

    }



    // ==========================================================
    // CLOSE SIDEBAR AFTER NAVIGATION
    // ==========================================================

    if (sidebar) {

        const sidebarLinks =
            sidebar.querySelectorAll('a');

        sidebarLinks.forEach(function (link) {

            link.addEventListener(
                'click',
                function () {

                    closeMobileSidebar();

                }
            );

        });

    }



    // ==========================================================
    // NOTIFICATION DROPDOWN
    // ==========================================================

    if (
        notificationButton &&
        notificationDropdown
    ) {

        notificationButton.addEventListener(
            'click',
            function (event) {

                event.stopPropagation();


                const isOpen =
                    !notificationDropdown
                        .classList
                        .contains('hidden');


                // Close profile
                if (profileDropdown) {

                    profileDropdown.classList.add(
                        'hidden'
                    );

                }


                // Toggle notification
                if (isOpen) {

                    notificationDropdown.classList.add(
                        'hidden'
                    );

                } else {

                    notificationDropdown.classList.remove(
                        'hidden'
                    );

                }

            }
        );

    }



    // Desktop notification hover; click remains available on touch devices.
    if (notificationContainer && notificationDropdown) {
        const notificationHoverEnabled =
            window.matchMedia('(hover: hover) and (pointer: fine)').matches;

        if (notificationHoverEnabled) {
            notificationContainer.addEventListener('mouseenter', function () {
                notificationDropdown.classList.remove('hidden');
                notificationButton.setAttribute('aria-expanded', 'true');

                if (profileDropdown) {
                    profileDropdown.classList.add('hidden');
                }
            });

            notificationContainer.addEventListener('mouseleave', function () {
                notificationDropdown.classList.add('hidden');
                notificationButton.setAttribute('aria-expanded', 'false');
            });
        }
    }
    // ==========================================================
    // PROFILE DROPDOWN
    // ==========================================================

    if (
        profileButton &&
        profileDropdown
    ) {

        profileButton.addEventListener(
            'click',
            function (event) {

                event.stopPropagation();


                const isOpen =
                    !profileDropdown
                        .classList
                        .contains('hidden');


                // Close notification
                if (notificationDropdown) {

                    notificationDropdown.classList.add(
                        'hidden'
                    );

                }


                // Toggle profile
                if (isOpen) {

                    profileDropdown.classList.add(
                        'hidden'
                    );

                } else {

                    profileDropdown.classList.remove(
                        'hidden'
                    );

                }

            }
        );

    }



    // ==========================================================
    // CLICK OUTSIDE DROPDOWNS
    // ==========================================================

    document.addEventListener(
        'click',
        function () {

            if (notificationDropdown) {

                notificationDropdown.classList.add(
                    'hidden'
                );

            }


            if (profileDropdown) {

                profileDropdown.classList.add(
                    'hidden'
                );

            }

        }
    );



    // ==========================================================
    // PREVENT NOTIFICATION DROPDOWN FROM CLOSING
    // ==========================================================

    if (notificationDropdown) {

        notificationDropdown.addEventListener(
            'click',
            function (event) {

                event.stopPropagation();

            }
        );

    }



    // ==========================================================
    // PREVENT PROFILE DROPDOWN FROM CLOSING
    // ==========================================================

    if (profileDropdown) {

        profileDropdown.addEventListener(
            'click',
            function (event) {

                event.stopPropagation();

            }
        );

    }



    // ==========================================================
    // ESCAPE KEY
    // ==========================================================

    document.addEventListener(
        'keydown',
        function (event) {

            if (event.key === 'Escape') {

                if (notificationDropdown) {

                    notificationDropdown.classList.add(
                        'hidden'
                    );

                }


                if (profileDropdown) {

                    profileDropdown.classList.add(
                        'hidden'
                    );

                }


                closeMobileSidebar();

            }

        }
    );



    // ==========================================================
    // DESKTOP RESIZE
    // ==========================================================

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



