@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('description', 'SSAHMA administration dashboard.')

@section('content')

<div
    x-data="{ sidebarOpen: false }"
    class="min-h-screen bg-slate-100"
>

```
{{-- Mobile Overlay --}}
<div
    x-show="sidebarOpen"
    x-transition.opacity
    @click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden"
    style="display: none;"
></div>


{{-- =========================
     ADMIN SIDEBAR
========================== --}}
<aside
    class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-slate-200 bg-white shadow-xl transition-transform duration-300 lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
>

    {{-- Logo --}}
    <div class="flex h-20 items-center justify-between border-b border-slate-100 px-6">

        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">

            <img
                src="{{ asset('images/bhklogo.jpg') }}"
                alt="SSAHMA"
                class="h-11 w-11 rounded-xl object-cover shadow-sm"
            >

            <div>
                <h1 class="text-lg font-bold tracking-tight text-slate-900">
                    SSAHMA
                </h1>

                <p class="text-xs font-medium text-slate-500">
                    Administration
                </p>
            </div>

        </a>

        <button
            @click="sidebarOpen = false"
            class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
            aria-label="Close sidebar"
        >
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>

    </div>


    {{-- Navigation --}}
    <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-6">

        <p class="mb-3 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
            Overview
        </p>

        <a
            href="{{ route('admin.dashboard') }}"
            class="flex items-center gap-3 rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white shadow-sm"
        >
            <i data-lucide="layout-dashboard" class="h-5 w-5"></i>
            Dashboard
        </a>


        <p class="mb-3 mt-8 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
            Management
        </p>

        <a
            href="{{ route('admin.users.index') }}"
            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        >
            <i data-lucide="users" class="h-5 w-5"></i>
            Users
        </a>

        <a
            href="{{ route('admin.users.index') }}"
            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        >
            <i data-lucide="user-cog" class="h-5 w-5"></i>
            Manage Roles
        </a>


        <p class="mb-3 mt-8 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
            Platform
        </p>

        <a
            href="{{ route('transactions') }}"
            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        >
            <i data-lucide="receipt-text" class="h-5 w-5"></i>
            Transactions
        </a>

        <a
            href="{{ route('wallet') }}"
            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        >
            <i data-lucide="wallet" class="h-5 w-5"></i>
            Wallet
        </a>


        <p class="mb-3 mt-8 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
            Services
        </p>

        <a
            href="{{ route('airtime') }}"
            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        >
            <i data-lucide="smartphone" class="h-5 w-5"></i>
            Airtime
        </a>

        <a
            href="{{ route('data') }}"
            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        >
            <i data-lucide="wifi" class="h-5 w-5"></i>
            Data
        </a>

        <a
            href="{{ route('cable') }}"
            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        >
            <i data-lucide="tv" class="h-5 w-5"></i>
            Cable TV
        </a>

        <a
            href="{{ route('electricity') }}"
            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        >
            <i data-lucide="zap" class="h-5 w-5"></i>
            Electricity
        </a>

        <a
            href="{{ route('epins') }}"
            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        >
            <i data-lucide="ticket" class="h-5 w-5"></i>
            EPINs
        </a>

    </nav>


    {{-- Sidebar Bottom --}}
    <div class="border-t border-slate-100 p-4">

        <div class="mb-3 flex items-center gap-3 rounded-xl bg-slate-50 p-3">

            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-900 text-sm font-bold text-white">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>

            <div class="min-w-0 flex-1">

                <p class="truncate text-sm font-semibold text-slate-900">
                    {{ auth()->user()->name }}
                </p>

                <p class="truncate text-xs text-slate-500">
                    Administrator
                </p>

            </div>

        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button
                type="submit"
                class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-red-600 transition hover:bg-red-50"
            >
                <i data-lucide="log-out" class="h-5 w-5"></i>
                Logout
            </button>
        </form>

    </div>

</aside>


{{-- =========================
     MAIN CONTENT
========================== --}}
<div class="lg:pl-72">

    {{-- Topbar --}}
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">

    </header>


    {{-- Page Content --}}
    <main class="px-4 py-1 sm:px-6 lg:px-8 lg:py-8">

        {{-- Welcome --}}
        <div class="mb-8">

            <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">

                <div>

                    <p class="mb-1 text-sm font-medium text-slate-500">
                        Welcome back,
                    </p>

                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        {{ auth()->user()->name }}
                    </h1>

                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
                        Monitor your SSAHMA platform, manage users and keep track
                        of your digital services from one place.
                    </p>

                </div>

                <a
                    href="{{ route('admin.users.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800"
                >
                    <i data-lucide="users" class="h-4 w-4"></i>
                    Manage Users
                </a>

            </div>

        </div>


        {{-- Statistics --}}
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">

            {{-- Total Users --}}
            <div class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Total Users
                        </p>

                        <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($totalUsers) }}
                        </p>

                        <p class="mt-2 flex items-center gap-1 text-xs font-medium text-slate-500">
                            <i data-lucide="users" class="h-3.5 w-3.5"></i>
                            All registered accounts
                        </p>

                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                        <i data-lucide="users" class="h-6 w-6"></i>
                    </div>

                </div>

            </div>


            {{-- Customers --}}
            <div class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Customers
                        </p>

                        <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($totalCustomers) }}
                        </p>

                        <p class="mt-2 flex items-center gap-1 text-xs font-medium text-slate-500">
                            <i data-lucide="user-round" class="h-3.5 w-3.5"></i>
                            Customer accounts
                        </p>

                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <i data-lucide="user-round" class="h-6 w-6"></i>
                    </div>

                </div>

            </div>


            {{-- Agents --}}
            <div class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Agents
                        </p>

                        <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($totalAgents) }}
                        </p>

                        <p class="mt-2 flex items-center gap-1 text-xs font-medium text-slate-500">
                            <i data-lucide="briefcase-business" class="h-3.5 w-3.5"></i>
                            Agent accounts
                        </p>

                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <i data-lucide="briefcase-business" class="h-6 w-6"></i>
                    </div>

                </div>

            </div>


            {{-- Administrators --}}
            <div class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Administrators
                        </p>

                        <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($totalAdmins) }}
                        </p>

                        <p class="mt-2 flex items-center gap-1 text-xs font-medium text-slate-500">
                            <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                            Admin accounts
                        </p>

                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i data-lucide="shield-check" class="h-6 w-6"></i>
                    </div>

                </div>

            </div>

        </div>


        {{-- Main Grid --}}
        <div class="mt-6 grid gap-6 xl:grid-cols-3">

            {{-- Platform Overview --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">

                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6">

                    <div>

                        <h3 class="font-bold text-slate-900">
                            Platform Overview
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Current account distribution across SSAHMA.
                        </p>

                    </div>

                    <div class="hidden h-10 w-10 items-center justify-center rounded-xl bg-slate-100 sm:flex">
                        <i data-lucide="bar-chart-3" class="h-5 w-5 text-slate-600"></i>
                    </div>

                </div>


                <div class="p-5 sm:p-6">

                    <div class="space-y-6">

                        {{-- Customers --}}
                        <div>

                            <div class="mb-2 flex items-center justify-between">

                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>

                                    <span class="text-sm font-medium text-slate-700">
                                        Customers
                                    </span>
                                </div>

                                <span class="text-sm font-bold text-slate-900">
                                    {{ number_format($totalCustomers) }}
                                </span>

                            </div>

                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">

                                <div
                                    class="h-full rounded-full bg-blue-500"
                                    style="width: {{ $totalUsers > 0 ? min(100, ($totalCustomers / $totalUsers) * 100) : 0 }}%"
                                ></div>

                            </div>

                        </div>


                        {{-- Agents --}}
                        <div>

                            <div class="mb-2 flex items-center justify-between">

                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>

                                    <span class="text-sm font-medium text-slate-700">
                                        Agents
                                    </span>
                                </div>

                                <span class="text-sm font-bold text-slate-900">
                                    {{ number_format($totalAgents) }}
                                </span>

                            </div>

                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">

                                <div
                                    class="h-full rounded-full bg-amber-500"
                                    style="width: {{ $totalUsers > 0 ? min(100, ($totalAgents / $totalUsers) * 100) : 0 }}%"
                                ></div>

                            </div>

                        </div>


                        {{-- Admins --}}
                        <div>

                            <div class="mb-2 flex items-center justify-between">

                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>

                                    <span class="text-sm font-medium text-slate-700">
                                        Administrators
                                    </span>
                                </div>

                                <span class="text-sm font-bold text-slate-900">
                                    {{ number_format($totalAdmins) }}
                                </span>

                            </div>

                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">

                                <div
                                    class="h-full rounded-full bg-emerald-500"
                                    style="width: {{ $totalUsers > 0 ? min(100, ($totalAdmins / $totalUsers) * 100) : 0 }}%"
                                ></div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            {{-- Quick Actions --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 px-5 py-5">

                    <h3 class="font-bold text-slate-900">
                        Quick Actions
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Frequently used administration tools.
                    </p>

                </div>


                <div class="space-y-2 p-4">

                    <a
                        href="{{ route('admin.users.index') }}"
                        class="flex items-center gap-3 rounded-xl p-3 transition hover:bg-slate-50"
                    >

                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100">
                            <i data-lucide="users" class="h-5 w-5 text-slate-700"></i>
                        </div>

                        <div class="flex-1">

                            <p class="text-sm font-semibold text-slate-900">
                                Manage Users
                            </p>

                            <p class="text-xs text-slate-500">
                                View and manage accounts
                            </p>

                        </div>

                        <i data-lucide="chevron-right" class="h-4 w-4 text-slate-400"></i>

                    </a>


                    <a
                        href="{{ route('transactions') }}"
                        class="flex items-center gap-3 rounded-xl p-3 transition hover:bg-slate-50"
                    >

                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100">
                            <i data-lucide="receipt-text" class="h-5 w-5 text-slate-700"></i>
                        </div>

                        <div class="flex-1">

                            <p class="text-sm font-semibold text-slate-900">
                                Transactions
                            </p>

                            <p class="text-xs text-slate-500">
                                Review platform activity
                            </p>

                        </div>

                        <i data-lucide="chevron-right" class="h-4 w-4 text-slate-400"></i>

                    </a>


                    <a
                        href="{{ route('airtime') }}"
                        class="flex items-center gap-3 rounded-xl p-3 transition hover:bg-slate-50"
                    >

                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100">
                            <i data-lucide="smartphone" class="h-5 w-5 text-slate-700"></i>
                        </div>

                        <div class="flex-1">

                            <p class="text-sm font-semibold text-slate-900">
                                Airtime
                            </p>

                            <p class="text-xs text-slate-500">
                                Open airtime service
                            </p>

                        </div>

                        <i data-lucide="chevron-right" class="h-4 w-4 text-slate-400"></i>

                    </a>

                </div>

            </div>

        </div>


        {{-- System Status --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-100 px-5 py-5 sm:px-6">

                <div class="flex items-center gap-3">

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50">
                        <i data-lucide="activity" class="h-5 w-5 text-emerald-600"></i>
                    </div>

                    <div>

                        <h3 class="font-bold text-slate-900">
                            Platform Status
                        </h3>

                        <p class="text-sm text-slate-500">
                            Current system availability.
                        </p>

                    </div>

                </div>

            </div>


            <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4 sm:p-6">

                <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-4">

                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>

                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            Application
                        </p>

                        <p class="text-xs text-emerald-600">
                            Operational
                        </p>
                    </div>

                </div>


                <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-4">

                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>

                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            Database
                        </p>

                        <p class="text-xs text-emerald-600">
                            Connected
                        </p>
                    </div>

                </div>


                <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-4">

                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>

                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            Wallet System
                        </p>

                        <p class="text-xs text-emerald-600">
                            Available
                        </p>
                    </div>

                </div>


                <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-4">

                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>

                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            Services
                        </p>

                        <p class="text-xs text-emerald-600">
                            Available
                        </p>
                    </div>

                </div>

            </div>

        </div>


        {{-- Footer --}}
        <div class="mt-8 border-t border-slate-200 pt-6">

            <div class="flex flex-col justify-between gap-2 text-xs text-slate-500 sm:flex-row">

                <p>
                    © {{ date('Y') }} SSAHMA. Administration Panel.
                </p>

                <p>
                    Secure platform management
                </p>

            </div>

        </div>

    </main>

</div>
```

</div>

@push('scripts')

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

@endpush

@endsection
