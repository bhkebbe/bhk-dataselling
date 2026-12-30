@extends('layouts.admin')

@section('title', 'View User | BHK DataSelling')

@section('page-title', 'User Details - Admin')

@section('description', 'View detailed information about a BHK DataSelling user.')

@section('content')

<div class="w-full">

    {{-- Page Header --}}
    <div class="mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                {{-- Breadcrumb --}}
                <div class="mb-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">

                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="transition hover:text-indigo-600"
                    >
                        Dashboard
                    </a>

                    <i data-lucide="chevron-right" class="h-4 w-4"></i>

                    <a
                        href="{{ route('admin.users.index') }}"
                        class="transition hover:text-indigo-600"
                    >
                        Users
                    </a>

                    <i data-lucide="chevron-right" class="h-4 w-4"></i>

                    <span class="text-slate-700">
                        View User
                    </span>

                </div>

                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    User Details
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    View complete account information for {{ $user->name }}.
                </p>
            </div>


            {{-- Header Actions --}}
            <div class="flex flex-col gap-2 sm:flex-row">

                <a
                    href="{{ route('admin.users.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    Back to Users
                </a>

                <a
                    href="{{ route('admin.users.edit', $user) }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                >
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit User
                </a>

            </div>

        </div>
    </div>


    {{-- Main Grid --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">


        {{-- Profile Card --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-1">

            {{-- Profile Top --}}
            <div class="border-b border-slate-200 px-6 py-8 text-center">

                {{-- Avatar --}}
                <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-indigo-100 text-3xl font-bold text-indigo-700 ring-8 ring-indigo-50">

                    {{ strtoupper(substr($user->name, 0, 1)) }}

                </div>


                <h2 class="mt-5 text-xl font-bold text-slate-900">
                    {{ $user->name }}
                </h2>


                <p class="mt-1 break-all text-sm text-slate-500">
                    {{ $user->email }}
                </p>


                {{-- Role Badge --}}
                <div class="mt-4">

                    @if ($user->role === 'admin')

                        <span class="inline-flex items-center gap-2 rounded-full bg-purple-100 px-4 py-2 text-xs font-semibold text-purple-700">
                            <i
                                data-lucide="shield-check"
                                class="h-4 w-4"
                            ></i>
                            Administrator
                        </span>

                    @elseif ($user->role === 'agent')

                        <span class="inline-flex items-center gap-2 rounded-full bg-blue-100 px-4 py-2 text-xs font-semibold text-blue-700">
                            <i
                                data-lucide="briefcase"
                                class="h-4 w-4"
                            ></i>
                            Agent
                        </span>

                    @else

                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-4 py-2 text-xs font-semibold text-emerald-700">
                            <i
                                data-lucide="user"
                                class="h-4 w-4"
                            ></i>
                            Customer
                        </span>

                    @endif

                </div>

            </div>


            {{-- Profile Actions --}}
            <div class="space-y-3 px-6 py-6">

                <a
                    href="{{ route('admin.users.edit', $user) }}"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800"
                >
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Account
                </a>


                @if ($user->role !== 'admin' && $user->id !== auth()->id())

                    <form
                        method="POST"
                        action="{{ route('admin.users.destroy', $user) }}"
                        onsubmit="return confirm('Are you sure you want to delete {{ addslashes($user->name) }}? This action cannot be undone.');"
                    >

                        @csrf
                        @method('DELETE')

                        <button
                            type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-600 transition hover:bg-red-100"
                        >
                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                            Delete User
                        </button>

                    </form>

                @elseif ($user->role === 'admin')

                    <div class="flex items-center justify-center gap-2 rounded-xl border border-purple-200 bg-purple-50 px-4 py-3 text-sm font-semibold text-purple-700">
                        <i data-lucide="shield-check" class="h-4 w-4"></i>
                        Protected Administrator
                    </div>

                @endif

            </div>

        </div>


        {{-- Details Card --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">

            {{-- Card Header --}}
            <div class="border-b border-slate-200 px-6 py-5">

                <div class="flex items-center gap-3">

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100">

                        <i
                            data-lucide="user-round-search"
                            class="h-5 w-5 text-indigo-600"
                        ></i>

                    </div>

                    <div>

                        <h2 class="text-lg font-semibold text-slate-900">
                            Account Information
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Detailed information about this user account.
                        </p>

                    </div>

                </div>

            </div>


            {{-- Information --}}
            <div class="p-6">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">


                    {{-- User ID --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">

                        <div class="flex items-start gap-3">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm">

                                <i
                                    data-lucide="hash"
                                    class="h-5 w-5 text-slate-500"
                                ></i>

                            </div>

                            <div class="min-w-0">

                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    User ID
                                </p>

                                <p class="mt-1 text-base font-semibold text-slate-900">
                                    #{{ $user->id }}
                                </p>

                            </div>

                        </div>

                    </div>


                    {{-- Full Name --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">

                        <div class="flex items-start gap-3">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm">

                                <i
                                    data-lucide="user"
                                    class="h-5 w-5 text-slate-500"
                                ></i>

                            </div>

                            <div class="min-w-0">

                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Full Name
                                </p>

                                <p class="mt-1 break-words text-base font-semibold text-slate-900">
                                    {{ $user->name }}
                                </p>

                            </div>

                        </div>

                    </div>


                    {{-- Email --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 sm:col-span-2">

                        <div class="flex items-start gap-3">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm">

                                <i
                                    data-lucide="mail"
                                    class="h-5 w-5 text-slate-500"
                                ></i>

                            </div>

                            <div class="min-w-0">

                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Email Address
                                </p>

                                <p class="mt-1 break-all text-base font-semibold text-slate-900">
                                    {{ $user->email }}
                                </p>

                            </div>

                        </div>

                    </div>


                    {{-- Role --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">

                        <div class="flex items-start gap-3">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm">

                                <i
                                    data-lucide="shield"
                                    class="h-5 w-5 text-slate-500"
                                ></i>

                            </div>

                            <div>

                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Account Role
                                </p>

                                @if ($user->role === 'admin')

                                    <div class="mt-2 flex flex-wrap items-center gap-2">

                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-100 px-3 py-1 text-xs font-semibold text-purple-700">
                                            <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                                            Administrator
                                        </span>

                                        <span class="text-xs font-medium text-purple-600">
                                            Protected
                                        </span>

                                    </div>

                                @elseif ($user->role === 'agent')

                                    <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                                        <i data-lucide="briefcase" class="h-3.5 w-3.5"></i>
                                        Agent
                                    </span>

                                @else

                                    <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                        <i data-lucide="user" class="h-3.5 w-3.5"></i>
                                        Customer
                                    </span>

                                @endif

                            </div>

                        </div>

                    </div>


                    {{-- Account Status --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">

                        <div class="flex items-start gap-3">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm">

                                <i
                                    data-lucide="circle-check"
                                    class="h-5 w-5 text-emerald-500"
                                ></i>

                            </div>

                            <div>

                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Account Status
                                </p>

                                <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    Active
                                </span>

                            </div>

                        </div>

                    </div>


                    {{-- Created At --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">

                        <div class="flex items-start gap-3">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm">

                                <i
                                    data-lucide="calendar-plus"
                                    class="h-5 w-5 text-slate-500"
                                ></i>

                            </div>

                            <div class="min-w-0">

                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Registered
                                </p>

                                <p class="mt-1 text-sm font-semibold text-slate-900">
                                    {{ $user->created_at?->format('d M Y') }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $user->created_at?->format('h:i A') }}
                                </p>

                            </div>

                        </div>

                    </div>


                    {{-- Updated At --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">

                        <div class="flex items-start gap-3">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm">

                                <i
                                    data-lucide="refresh-cw"
                                    class="h-5 w-5 text-slate-500"
                                ></i>

                            </div>

                            <div class="min-w-0">

                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Last Updated
                                </p>

                                <p class="mt-1 text-sm font-semibold text-slate-900">
                                    {{ $user->updated_at?->format('d M Y') }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $user->updated_at?->format('h:i A') }}
                                </p>

                            </div>

                        </div>

                    </div>

                </div>


                {{-- Admin Notice --}}
                @if ($user->role === 'admin')

                    <div class="mt-6 rounded-2xl border border-purple-200 bg-purple-50 p-4">

                        <div class="flex items-start gap-3">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-100">

                                <i
                                    data-lucide="shield-alert"
                                    class="h-5 w-5 text-purple-600"
                                ></i>

                            </div>

                            <div>

                                <h3 class="text-sm font-semibold text-purple-900">
                                    Administrator Protection
                                </h3>

                                <p class="mt-1 text-sm leading-6 text-purple-800">
                                    This account is the protected system administrator.
                                    Its role cannot be changed and the account cannot
                                    be deleted through User Management.
                                </p>

                            </div>

                        </div>

                    </div>

                @endif

            </div>

        </div>

    </div>

</div>

@endsection