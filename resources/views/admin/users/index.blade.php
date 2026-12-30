@extends('layouts.admin')

@section('title', 'User Management| BHK DataSelling')
@section('page-title', 'User Management - Admin')
@section('description', 'Manage BHK DataSelling customers, agents and administrators.')

@section('content')

<div class="min-h-screen bg-slate-50">

    {{-- Page Header --}}
    <div class="border-b border-slate-200 bg-white">

        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">

                <div>

                    <div class="mb-2 flex items-center gap-2 text-sm text-slate-500">

                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="transition hover:text-slate-900"
                        >
                            Admin
                        </a>

                        <i data-lucide="chevron-right" class="h-4 w-4"></i>

                        <span class="text-slate-700">
                            Users
                        </span>

                    </div>

                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        User Management
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        Manage customers, agents and administrators across your platform.
                    </p>

                </div>


                <div class="flex flex-wrap items-center gap-2">

                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50"
                    >
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        Dashboard
                    </a>

                    <a
                        href="{{ route('admin.users.create') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700"
                    >
                        <i data-lucide="user-plus" class="h-4 w-4"></i>
                        Add User
                    </a>

                </div>

            </div>

        </div>

    </div>


    {{-- Main Content --}}
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">


        {{-- Success Message --}}
        @if (session('success'))

            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">

                <div class="mt-0.5 shrink-0">
                    <i data-lucide="circle-check" class="h-5 w-5"></i>
                </div>

                <div class="flex-1">

                    <p class="text-sm font-semibold">
                        Success
                    </p>

                    <p class="mt-0.5 text-sm">
                        {{ session('success') }}
                    </p>

                </div>

            </div>

        @endif


        {{-- Error Message --}}
        @if (session('error'))

            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">

                <div class="mt-0.5 shrink-0">
                    <i data-lucide="circle-alert" class="h-5 w-5"></i>
                </div>

                <div class="flex-1">

                    <p class="text-sm font-semibold">
                        Action Failed
                    </p>

                    <p class="mt-0.5 text-sm">
                        {{ session('error') }}
                    </p>

                </div>

            </div>

        @endif


        {{-- Validation Errors --}}
        @if ($errors->any())

            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">

                <div class="flex items-start gap-3">

                    <i data-lucide="circle-alert" class="mt-0.5 h-5 w-5 shrink-0"></i>

                    <div>

                        <p class="text-sm font-semibold">
                            Please correct the following:
                        </p>

                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm">

                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach

                        </ul>

                    </div>

                </div>

            </div>

        @endif


        {{-- Statistics --}}
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3 lg:grid-cols-4">


            {{-- Total Users --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Total Users
                        </p>

                        <p class="mt-2 text-2xl font-bold text-slate-900">
                            {{ number_format(\App\Models\User::count()) }}
                        </p>

                        <p class="mt-1 text-xs text-slate-400">
                            Registered accounts
                        </p>

                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                        <i data-lucide="users" class="h-5 w-5"></i>
                    </div>

                </div>

            </div>


            {{-- Customers --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Customers
                        </p>

                        <p class="mt-2 text-2xl font-bold text-slate-900">
                            {{ number_format(\App\Models\User::where('role', 'customer')->count()) }}
                        </p>

                        <p class="mt-1 text-xs text-slate-400">
                            Customer accounts
                        </p>

                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <i data-lucide="user" class="h-5 w-5"></i>
                    </div>

                </div>

            </div>


            {{-- Agents --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Agents
                        </p>

                        <p class="mt-2 text-2xl font-bold text-slate-900">
                            {{ number_format(\App\Models\User::where('role', 'agent')->count()) }}
                        </p>

                        <p class="mt-1 text-xs text-slate-400">
                            Agent accounts
                        </p>

                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                        <i data-lucide="briefcase-business" class="h-5 w-5"></i>
                    </div>

                </div>

            </div>


            {{-- Administrators --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between">

                    <div>

                        <p class="text-sm font-medium text-slate-500">
                            Administrators
                        </p>

                        <p class="mt-2 text-2xl font-bold text-slate-900">
                            {{ number_format(\App\Models\User::where('role', 'admin')->count()) }}
                        </p>

                        <p class="mt-1 text-xs text-slate-400">
                            Admin accounts
                        </p>

                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <i data-lucide="shield-check" class="h-5 w-5"></i>
                    </div>

                </div>

            </div>

        </div>


        {{-- Users Card --}}
        <div class="w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">


            {{-- Card Header --}}
            <div class="border-b border-slate-200 px-5 py-5 sm:px-6">

                <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">

                    <div>

                        <h2 class="text-lg font-bold text-slate-900">
                            Platform Users
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            View, create, edit and manage platform users.
                        </p>

                    </div>


                    {{-- Search + Filter --}}
                    <form
                        method="GET"
                        action="{{ route('admin.users.index') }}"
                        class="flex w-full flex-col gap-2 sm:flex-row xl:max-w-2xl"
                    >

                        {{-- Search --}}
                        <div class="relative min-w-0 flex-1">

                            <i
                                data-lucide="search"
                                class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            ></i>

                            <input
                                type="search"
                                name="search"
                                value="{{ $search }}"
                                placeholder="Search by name or email..."
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-10 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-slate-400 focus:bg-white focus:ring-2 focus:ring-slate-100"
                            >

                            @if ($search)

                                <a
                                    href="{{ route('admin.users.index', ['role' => $role]) }}"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 transition hover:text-slate-700"
                                    title="Clear search"
                                >
                                    <i data-lucide="x" class="h-4 w-4"></i>
                                </a>

                            @endif

                        </div>


                        {{-- Role Filter --}}
                        <select
                            name="role"
                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700 outline-none transition focus:border-slate-400 focus:bg-white focus:ring-2 focus:ring-slate-100"
                        >

                            <option value="">
                                All Roles
                            </option>

                            <option
                                value="customer"
                                @selected($role === 'customer')
                            >
                                Customers
                            </option>

                            <option
                                value="agent"
                                @selected($role === 'agent')
                            >
                                Agents
                            </option>

                        </select>


                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700"
                        >
                            <i data-lucide="search" class="h-4 w-4"></i>
                            Filter
                        </button>

                    </form>

                </div>

            </div>


            {{-- Active Filters --}}
            @if ($search || $role)

                <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50 px-5 py-3 sm:px-6">

                    <span class="text-xs font-semibold text-slate-500">
                        Active filters:
                    </span>

                    @if ($search)

                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700">
                            <i data-lucide="search" class="h-3 w-3"></i>
                            {{ $search }}
                        </span>

                    @endif

                    @if ($role)

                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700">
                            <i data-lucide="shield" class="h-3 w-3"></i>
                            {{ ucfirst($role) }}
                        </span>

                    @endif

                    <a
                        href="{{ route('admin.users.index') }}"
                        class="ml-auto text-xs font-semibold text-slate-600 hover:text-slate-900 hover:underline"
                    >
                        Clear all
                    </a>

                </div>

            @endif


            {{-- Desktop Table --}}
           {{-- ============================================================
     RESPONSIVE USERS TABLE
     
     DESKTOP:
     - Normal full table

     MOBILE / SMALL SCREEN:
     - Compact user row
     - Expand button
     - All additional fields appear when opened
============================================================= --}}


{{-- ============================================================
     DESKTOP TABLE
============================================================= --}}
<div class="hidden overflow-x-auto md:block">

    <table class="min-w-full divide-y divide-slate-200">

        <thead class="bg-slate-50">

            <tr>

                <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    User
                </th>

                <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Role
                </th>

                <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Joined
                </th>

                <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Email Status
                </th>

                <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Actions
                </th>

            </tr>

        </thead>


        <tbody class="divide-y divide-slate-100 bg-white">

            @forelse ($users as $user)

                @php

                    $roleClasses = match ($user->role) {
                        'admin' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'agent' => 'bg-violet-50 text-violet-700 border-violet-200',
                        default => 'bg-blue-50 text-blue-700 border-blue-200',
                    };

                    $roleIcon = match ($user->role) {
                        'admin' => 'shield-check',
                        'agent' => 'briefcase-business',
                        default => 'user',
                    };

                @endphp


                <tr class="transition hover:bg-slate-50">


                    {{-- USER --}}
                    <td class="whitespace-nowrap px-6 py-4">

                        <div class="flex items-center gap-3">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-900 text-sm font-bold text-white">

                                {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}

                            </div>


                            <div class="min-w-0">

                                <p class="truncate text-sm font-semibold text-slate-900">

                                    {{ $user->name }}

                                </p>

                                <p class="truncate text-xs text-slate-500">

                                    {{ $user->email }}

                                </p>

                            </div>

                        </div>

                    </td>


                    {{-- ROLE --}}
                    <td class="whitespace-nowrap px-6 py-4">

                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $roleClasses }}">

                            <i
                                data-lucide="{{ $roleIcon }}"
                                class="h-3.5 w-3.5"
                            ></i>

                            {{ ucfirst($user->role ?? 'customer') }}

                        </span>

                    </td>


                    {{-- JOINED --}}
                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">

                        <div class="flex items-center gap-2">

                            <i
                                data-lucide="calendar-days"
                                class="h-4 w-4 text-slate-400"
                            ></i>

                            {{ $user->created_at?->format('M d, Y') ?? '—' }}

                        </div>

                    </td>


                    {{-- EMAIL STATUS --}}
                    <td class="whitespace-nowrap px-6 py-4">

                        @if ($user->email_verified_at)

                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600">

                                <i
                                    data-lucide="badge-check"
                                    class="h-4 w-4"
                                ></i>

                                Verified

                            </span>

                        @else

                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600">

                                <i
                                    data-lucide="clock-3"
                                    class="h-4 w-4"
                                ></i>

                                Unverified

                            </span>

                        @endif

                    </td>


                    {{-- ACTIONS --}}
                    <td class="whitespace-nowrap px-6 py-4">

                        <div class="flex items-center justify-end gap-2">

                            {{-- VIEW --}}
                            <a
                                href="{{ route('admin.users.show', $user) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                title="View User"
                            >

                                <i
                                    data-lucide="eye"
                                    class="h-4 w-4"
                                ></i>

                            </a>


                            {{-- EDIT --}}
                            <a
                                href="{{ route('admin.users.edit', $user) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900"
                                title="Edit User"
                            >

                                <i
                                    data-lucide="pencil"
                                    class="h-4 w-4"
                                ></i>

                            </a>


                            {{-- EMAIL VERIFICATION ACTIONS --}}
@if (in_array($user->role, ['customer', 'agent'], true) && !$user->email_verified_at)
    <form method="POST"
          action="{{ route('admin.users.verify-email', $user) }}"
          onsubmit="return confirm('Manually verify this user email address?');">
        @csrf
        <button type="submit"
                class="inline-flex items-center justify-center rounded-lg border border-emerald-200 bg-white p-2 text-emerald-700 transition hover:bg-emerald-50"
                title="Manually Verify Email">
            <i data-lucide="badge-check" class="h-4 w-4"></i>
        </button>
    </form>

    <form method="POST" action="{{ route('admin.users.resend-verification', $user) }}">
        @csrf
        <button type="submit"
                class="inline-flex items-center justify-center rounded-lg border border-amber-200 bg-white p-2 text-amber-700 transition hover:bg-amber-50"
                title="Resend Verification Email">
            <i data-lucide="mail" class="h-4 w-4"></i>
        </button>
    </form>
@endif

{{-- DELETE --}}
                            @if ($user->id !== auth()->id())

                                <form
                                    method="POST"
                                    action="{{ route('admin.users.destroy', $user) }}"
                                    onsubmit="return confirm('Are you sure you want to delete {{ addslashes($user->name) }}? This action cannot be undone.');"
                                >

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white p-2 text-red-600 transition hover:bg-red-50"
                                        title="Delete User"
                                    >

                                        <i
                                            data-lucide="trash-2"
                                            class="h-4 w-4"
                                        ></i>

                                    </button>

                                </form>

                            @else

                                <span
                                    class="inline-flex items-center justify-center rounded-lg bg-slate-100 p-2 text-slate-400"
                                    title="You cannot delete your own account"
                                >

                                    <i
                                        data-lucide="lock"
                                        class="h-4 w-4"
                                    ></i>

                                </span>

                            @endif

                        </div>


                        {{-- ROLE MANAGEMENT --}}
                        @if ($user->id !== auth()->id())

                            <form
                                method="POST"
                                action="{{ route('admin.users.update-role', $user) }}"
                                class="mt-2 flex items-center justify-end gap-2"
                            >

                                @csrf
                                @method('PATCH')

                                <select
                                    name="role"
                                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-100"
                                >

                                    <option
                                        value="customer"
                                        @selected($user->role === 'customer')
                                    >
                                        Customer
                                    </option>

                                    <option
                                        value="agent"
                                        @selected($user->role === 'agent')
                                    >
                                        Agent
                                    </option>

                                    

                                </select>


                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-1 rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-700"
                                >

                                    <i
                                        data-lucide="save"
                                        class="h-3.5 w-3.5"
                                    ></i>

                                    Save

                                </button>

                            </form>

                        @else

                            <div class="mt-2 text-right text-[11px] font-medium text-slate-400">

                                Current Account

                            </div>

                        @endif

                    </td>

                </tr>


            @empty

                <tr>

                    <td
                        colspan="5"
                        class="px-6 py-16 text-center"
                    >

                        <div class="mx-auto flex max-w-sm flex-col items-center">

                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">

                                <i
                                    data-lucide="users-round"
                                    class="h-7 w-7"
                                ></i>

                            </div>

                            <h3 class="mt-4 text-sm font-bold text-slate-900">
                                No users found
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">

                                @if ($search || $role)

                                    No users match your current filters.

                                @else

                                    There are currently no registered users.

                                @endif

                            </p>


                            @if ($search || $role)

                                <a
                                    href="{{ route('admin.users.index') }}"
                                    class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-slate-900 hover:underline"
                                >

                                    <i
                                        data-lucide="rotate-ccw"
                                        class="h-4 w-4"
                                    ></i>

                                    Clear filters

                                </a>

                            @else

                                <a
                                    href="{{ route('admin.users.create') }}"
                                    class="mt-4 inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700"
                                >

                                    <i
                                        data-lucide="user-plus"
                                        class="h-4 w-4"
                                    ></i>

                                    Add First User

                                </a>

                            @endif

                        </div>

                    </td>

                </tr>

            @endforelse

        </tbody>

    </table>

</div>



{{-- ============================================================
     MOBILE / SMALL-SCREEN USER LIST
     
     Instead of horizontal scrolling:
     each user becomes an expandable row.
============================================================= --}}

<div class="block md:hidden">

    <div class="divide-y divide-slate-100">

        @forelse ($users as $user)

            @php

                $roleClasses = match ($user->role) {
                    'admin' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'agent' => 'bg-violet-50 text-violet-700 border-violet-200',
                    default => 'bg-blue-50 text-blue-700 border-blue-200',
                };

                $roleIcon = match ($user->role) {
                    'admin' => 'shield-check',
                    'agent' => 'briefcase-business',
                    default => 'user',
                };

            @endphp


            <div
                x-data="{ open: false }"
                class="bg-white"
            >


                {{-- =================================================
                     COMPACT ROW
                ================================================== --}}
                <button
                    type="button"
                    @click="open = !open"
                    class="flex w-full items-center gap-3 px-4 py-4 text-left transition hover:bg-slate-50"
                    :aria-expanded="open.toString()"
                >

                    {{-- Avatar --}}
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-900 text-sm font-bold text-white">

                        {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}

                    </div>


                    {{-- Main User Information --}}
                    <div class="min-w-0 flex-1">

                        <p class="truncate text-sm font-bold text-slate-900">

                            {{ $user->name }}

                        </p>


                        <div class="mt-1 flex min-w-0 items-center gap-2">

                            <span class="truncate text-xs text-slate-500">

                                {{ $user->email }}

                            </span>

                        </div>

                    </div>


                    {{-- Role --}}
                    <span class="hidden shrink-0 items-center gap-1 rounded-full border px-2 py-1 text-[10px] font-semibold sm:inline-flex {{ $roleClasses }}">

                        <i
                            data-lucide="{{ $roleIcon }}"
                            class="h-3 w-3"
                        ></i>

                        {{ ucfirst($user->role ?? 'customer') }}

                    </span>


                    {{-- Expand Button --}}
                    <span
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition"
                        :class="open ? 'bg-slate-900 text-white border-slate-900' : ''"
                    >

                        <i
                            data-lucide="chevron-down"
                            class="h-4 w-4 transition-transform duration-200"
                            :class="open ? 'rotate-180' : ''"
                        ></i>

                    </span>

                </button>


                {{-- =================================================
                     EXPANDED DETAILS
                ================================================== --}}
                <div
                    x-show="open"
                    x-collapse
                    x-cloak
                    class="border-t border-slate-100 bg-slate-50/70 px-4 pb-4 pt-3"
                >

                    <div class="rounded-xl border border-slate-200 bg-white">


                        {{-- ROLE --}}
                        <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-4 py-3">

                            <span class="text-xs font-medium text-slate-500">
                                Role
                            </span>

                            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $roleClasses }}">

                                <i
                                    data-lucide="{{ $roleIcon }}"
                                    class="h-3.5 w-3.5"
                                ></i>

                                {{ ucfirst($user->role ?? 'customer') }}

                            </span>

                        </div>


                        {{-- EMAIL --}}
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-4 py-3">

                            <span class="shrink-0 text-xs font-medium text-slate-500">
                                Email
                            </span>

                            <span class="break-all text-right text-xs font-semibold text-slate-700">
                                {{ $user->email }}
                            </span>

                        </div>


                        {{-- JOINED --}}
                        <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-4 py-3">

                            <span class="text-xs font-medium text-slate-500">
                                Joined
                            </span>

                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700">

                                <i
                                    data-lucide="calendar-days"
                                    class="h-3.5 w-3.5 text-slate-400"
                                ></i>

                                {{ $user->created_at?->format('M d, Y') ?? '—' }}

                            </span>

                        </div>


                        {{-- EMAIL STATUS --}}
                        <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-4 py-3">

                            <span class="text-xs font-medium text-slate-500">
                                Email Status
                            </span>


                            @if ($user->email_verified_at)

                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600">

                                    <i
                                        data-lucide="badge-check"
                                        class="h-4 w-4"
                                    ></i>

                                    Verified

                                </span>

                            @else

                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600">

                                    <i
                                        data-lucide="clock-3"
                                        class="h-4 w-4"
                                    ></i>

                                    Unverified

                                </span>

                            @endif

                        </div>


                        {{-- ACTIONS --}}
                        <div class="px-4 py-3">

                            <p class="mb-2 text-xs font-semibold text-slate-500">
                                Actions
                            </p>


                            <div class="flex flex-wrap gap-2">


                                {{-- VIEW --}}
                                <a
                                    href="{{ route('admin.users.show', $user) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                                >

                                    <i
                                        data-lucide="eye"
                                        class="h-3.5 w-3.5"
                                    ></i>

                                    View

                                </a>


                                {{-- EDIT --}}
                                <a
                                    href="{{ route('admin.users.edit', $user) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                                >

                                    <i
                                        data-lucide="pencil"
                                        class="h-3.5 w-3.5"
                                    ></i>

                                    Edit

                                </a>


                                {{-- EMAIL VERIFICATION ACTIONS --}}
@if (in_array($user->role, ['customer', 'agent'], true) && !$user->email_verified_at)
    <form method="POST"
          action="{{ route('admin.users.verify-email', $user) }}"
          onsubmit="return confirm('Manually verify this user email address?');">
        @csrf
        <button type="submit"
                class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50">
            <i data-lucide="badge-check" class="h-3.5 w-3.5"></i>
            Verify Email
        </button>
    </form>

    <form method="POST" action="{{ route('admin.users.resend-verification', $user) }}">
        @csrf
        <button type="submit"
                class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-white px-3 py-2 text-xs font-semibold text-amber-700 transition hover:bg-amber-50">
            <i data-lucide="mail" class="h-3.5 w-3.5"></i>
            Resend
        </button>
    </form>
@endif

{{-- DELETE --}}
                                @if ($user->id !== auth()->id())

                                    <form
                                        method="POST"
                                        action="{{ route('admin.users.destroy', $user) }}"
                                        onsubmit="return confirm('Are you sure you want to delete {{ addslashes($user->name) }}? This action cannot be undone.');"
                                    >

                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                        >

                                            <i
                                                data-lucide="trash-2"
                                                class="h-3.5 w-3.5"
                                            ></i>

                                            Delete

                                        </button>

                                    </form>

                                @else

                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-400"
                                    >

                                        <i
                                            data-lucide="lock"
                                            class="h-3.5 w-3.5"
                                        ></i>

                                        Current Account

                                    </span>

                                @endif

                            </div>

                        </div>


                        {{-- ROLE MANAGEMENT --}}
                        <div class="border-t border-slate-100 px-4 py-3">

                            @if ($user->id !== auth()->id())

                                <p class="mb-2 text-xs font-semibold text-slate-500">
                                    Change Role
                                </p>

                                <form
                                    method="POST"
                                    action="{{ route('admin.users.update-role', $user) }}"
                                    class="flex flex-col gap-2 sm:flex-row"
                                >

                                    @csrf
                                    @method('PATCH')

                                    <select
                                        name="role"
                                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100 sm:flex-1"
                                    >

                                        <option
                                            value="customer"
                                            @selected($user->role === 'customer')
                                        >
                                            Customer
                                        </option>

                                        <option
                                            value="agent"
                                            @selected($user->role === 'agent')
                                        >
                                            Agent
                                        </option>

                                        

                                    </select>


                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-700"
                                    >

                                        <i
                                            data-lucide="save"
                                            class="h-3.5 w-3.5"
                                        ></i>

                                        Save Role

                                    </button>

                                </form>

                            @else

                                <div class="text-xs font-medium text-slate-400">

                                    This is your current account.

                                </div>

                            @endif

                        </div>

                    </div>

                </div>

            </div>

        @empty

            <div class="px-6 py-16 text-center">

                <div class="mx-auto flex max-w-sm flex-col items-center">

                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">

                        <i
                            data-lucide="users-round"
                            class="h-7 w-7"
                        ></i>

                    </div>

                    <h3 class="mt-4 text-sm font-bold text-slate-900">
                        No users found
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">

                        @if ($search || $role)

                            No users match your current filters.

                        @else

                            There are currently no registered users.

                        @endif

                    </p>


                    @if ($search || $role)

                        <a
                            href="{{ route('admin.users.index') }}"
                            class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-slate-900 hover:underline"
                        >

                            <i
                                data-lucide="rotate-ccw"
                                class="h-4 w-4"
                            ></i>

                            Clear filters

                        </a>

                    @else

                        <a
                            href="{{ route('admin.users.create') }}"
                            class="mt-4 inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700"
                        >

                            <i
                                data-lucide="user-plus"
                                class="h-4 w-4"
                            ></i>

                            Add First User

                        </a>

                    @endif

                </div>

            </div>

        @endforelse

    </div>

</div>

            {{-- Mobile Users --}}
            <div class="divide-y divide-slate-100 md:hidden">

                @forelse ($users as $user)

                    <div class="p-5">

                        <div class="flex items-start justify-between gap-4">

                            <div class="flex min-w-0 items-center gap-3">

                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-slate-900 text-sm font-bold text-white">
                                    {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
                                </div>

                                <div class="min-w-0">

                                    <p class="truncate text-sm font-semibold text-slate-900">
                                        {{ $user->name }}
                                    </p>

                                    <p class="truncate text-xs text-slate-500">
                                        {{ $user->email }}
                                    </p>

                                </div>

                            </div>


                            @php

                                $mobileRoleClasses = match ($user->role) {
                                    'admin' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'agent' => 'bg-violet-50 text-violet-700 border-violet-200',
                                    default => 'bg-blue-50 text-blue-700 border-blue-200',
                                };

                            @endphp

                            <span class="shrink-0 rounded-full border px-2.5 py-1 text-[11px] font-semibold {{ $mobileRoleClasses }}">
                                {{ ucfirst($user->role ?? 'customer') }}
                            </span>

                        </div>


                        <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3">

                            <div>

                                <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">
                                    Joined
                                </p>

                                <p class="mt-1 text-xs font-semibold text-slate-700">
                                    {{ $user->created_at?->format('M d, Y') ?? '—' }}
                                </p>

                            </div>


                            <div>

                                <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">
                                    Email
                                </p>

                                @if ($user->email_verified_at)

                                    <p class="mt-1 text-xs font-semibold text-emerald-600">
                                        Verified
                                    </p>

                                @else

                                    <p class="mt-1 text-xs font-semibold text-amber-600">
                                        Unverified
                                    </p>

                                @endif

                            </div>

                        </div>


                        {{-- Mobile Actions --}}
                        <div class="mt-4 grid grid-cols-3 gap-2">

                            <a
                                href="{{ route('admin.users.show', $user) }}"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                            >
                                <i data-lucide="eye" class="h-4 w-4"></i>
                                View
                            </a>

                            <a
                                href="{{ route('admin.users.edit', $user) }}"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                            >
                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                Edit
                            </a>

                            @if ($user->id !== auth()->id())

                                <form
                                    method="POST"
                                    action="{{ route('admin.users.destroy', $user) }}"
                                    onsubmit="return confirm('Are you sure you want to delete {{ addslashes($user->name) }}? This action cannot be undone.');"
                                >

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-red-200 bg-white px-3 py-2.5 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                    >
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                        Delete
                                    </button>

                                </form>

                            @else

                                <span class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2.5 text-xs font-semibold text-slate-400">
                                    <i data-lucide="lock" class="h-4 w-4"></i>
                                    Current
                                </span>

                            @endif

                        </div>


                        {{-- Mobile Role Management --}}
                        @if ($user->id !== auth()->id())

                            <form
                                method="POST"
                                action="{{ route('admin.users.update-role', $user) }}"
                                class="mt-4"
                            >

                                @csrf
                                @method('PATCH')

                                <label class="mb-2 block text-xs font-semibold text-slate-600">
                                    Change User Role
                                </label>

                                <div class="flex gap-2">

                                    <select
                                        name="role"
                                        class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-700 outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100"
                                    >

                                        <option
                                            value="customer"
                                            @selected($user->role === 'customer')
                                        >
                                            Customer
                                        </option>

                                        <option
                                            value="agent"
                                            @selected($user->role === 'agent')
                                        >
                                            Agent
                                        </option>

                                        

                                    </select>

                                    <button
                                        type="submit"
                                        class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700"
                                    >
                                        <i data-lucide="save" class="h-4 w-4"></i>
                                        Save
                                    </button>

                                </div>

                            </form>

                        @else

                            <div class="mt-4 flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-3 text-xs font-semibold text-slate-500">
                                <i data-lucide="lock" class="h-4 w-4"></i>
                                This is your current account
                            </div>

                        @endif

                    </div>

                @empty

                    <div class="px-5 py-16 text-center">

                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <i data-lucide="users-round" class="h-7 w-7"></i>
                        </div>

                        <h3 class="mt-4 text-sm font-bold text-slate-900">
                            No users found
                        </h3>

                        <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">
                            @if ($search || $role)
                                No users match your current filters.
                            @else
                                There are currently no registered users.
                            @endif
                        </p>

                        <a
                            href="{{ route('admin.users.create') }}"
                            class="mt-4 inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700"
                        >
                            <i data-lucide="user-plus" class="h-4 w-4"></i>
                            Add User
                        </a>

                    </div>

                @endforelse

            </div>


            {{-- Pagination --}}
            @if ($users->hasPages())

                <div class="border-t border-slate-200 px-5 py-4 sm:px-6">

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                        <p class="text-sm text-slate-500">

                            Showing

                            <span class="font-semibold text-slate-700">
                                {{ $users->firstItem() ?? 0 }}
                            </span>

                            to

                            <span class="font-semibold text-slate-700">
                                {{ $users->lastItem() ?? 0 }}
                            </span>

                            of

                            <span class="font-semibold text-slate-700">
                                {{ $users->total() }}
                            </span>

                            users

                        </p>

                        <div>
                            {{ $users->links() }}
                        </div>

                    </div>

                </div>

            @endif

        </div>

    </div>

</div>

@endsection


@push('scripts')

<script>

    document.addEventListener('DOMContentLoaded', function () {

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

    });

</script>

@endpush
