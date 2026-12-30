@extends('layouts.admin')

@section('title', 'Edit User | BHK DataSelling')

@section('page-title', 'Edit User - Admin')

@section('description', 'Update BHK DataSelling customer and agent account information.')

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
                        Edit User
                    </span>

                </div>

                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Edit User
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Update account information for {{ $user->name }}.
                </p>
            </div>


            {{-- Back Button --}}
            <a
                href="{{ route('admin.users.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Users
            </a>

        </div>
    </div>


    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4">

            <div class="flex items-start gap-3">

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100">
                    <i
                        data-lucide="circle-alert"
                        class="h-5 w-5 text-red-600"
                    ></i>
                </div>

                <div class="flex-1">

                    <h3 class="text-sm font-semibold text-red-800">
                        Please correct the following errors
                    </h3>

                    <ul class="mt-2 space-y-1 text-sm text-red-700">

                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach

                    </ul>

                </div>

            </div>

        </div>
    @endif


    {{-- Admin Protection Notice --}}
    @if ($user->role === 'admin')
        <div class="mb-6 rounded-2xl border border-purple-200 bg-purple-50 p-4">

            <div class="flex items-start gap-3">

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-100">
                    <i
                        data-lucide="shield-check"
                        class="h-5 w-5 text-purple-600"
                    ></i>
                </div>

                <div>

                    <h3 class="text-sm font-semibold text-purple-900">
                        Protected Administrator Account
                    </h3>

                    <p class="mt-1 text-sm leading-6 text-purple-800">
                        This is the system administrator account. Its administrator
                        role cannot be changed or removed from this page.
                    </p>

                </div>

            </div>

        </div>
    @endif


    {{-- Main Card --}}
    <div class="w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        {{-- Card Header --}}
        <div class="border-b border-slate-200 px-6 py-5">

            <div class="flex items-center gap-3">

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100">

                    <i
                        data-lucide="user-cog"
                        class="h-5 w-5 text-indigo-600"
                    ></i>

                </div>

                <div>

                    <h2 class="text-lg font-semibold text-slate-900">
                        Account Information
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Update the user's account details below.
                    </p>

                </div>

            </div>

        </div>


        {{-- Form --}}
        <form
            method="POST"
            action="{{ route('admin.users.update', $user) }}"
        >

            @csrf
            @method('PUT')

            <div class="px-6 py-6">

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                    {{-- Full Name --}}
                    <div class="md:col-span-2">

                        <label
                            for="name"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Full Name
                        </label>

                        <div class="relative">

                            <i
                                data-lucide="user"
                                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            ></i>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="{{ old('name', $user->name) }}"
                                required
                                autocomplete="name"
                                placeholder="Enter full name"
                                class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                            >

                        </div>

                        @error('name')
                            <p class="mt-1.5 text-sm text-red-600">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>


                    {{-- Email --}}
                    <div>

                        <label
                            for="email"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Email Address
                        </label>

                        <div class="relative">

                            <i
                                data-lucide="mail"
                                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            ></i>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email', $user->email) }}"
                                required
                                autocomplete="email"
                                placeholder="example@email.com"
                                class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                            >

                        </div>

                        @error('email')
                            <p class="mt-1.5 text-sm text-red-600">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>


                    {{-- Role --}}
                    <div>

                        <label
                            for="role"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            User Role
                        </label>

                        @if ($user->role === 'admin')

                            {{-- Protected Admin Role --}}
                            <div class="flex min-h-[48px] items-center justify-between rounded-xl border border-purple-200 bg-purple-50 px-4">

                                <div class="flex items-center gap-3">

                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-purple-100">

                                        <i
                                            data-lucide="shield-check"
                                            class="h-4 w-4 text-purple-600"
                                        ></i>

                                    </div>

                                    <div>
                                        <p class="text-sm font-semibold text-purple-900">
                                            Administrator
                                        </p>

                                        <p class="text-xs text-purple-700">
                                            Protected system role
                                        </p>
                                    </div>

                                </div>

                                <span class="rounded-full bg-purple-100 px-3 py-1 text-xs font-semibold text-purple-700">
                                    Protected
                                </span>

                            </div>

                        @else

                            {{-- Customer / Agent Role --}}
                            <div class="relative">

                                <i
                                    data-lucide="shield"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                                <select
                                    id="role"
                                    name="role"
                                    required
                                    class="w-full appearance-none rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-10 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                                >

                                    <option
                                        value="customer"
                                        @selected(old('role', $user->role) === 'customer')
                                    >
                                        Customer
                                    </option>

                                    <option
                                        value="agent"
                                        @selected(old('role', $user->role) === 'agent')
                                    >
                                        Agent
                                    </option>

                                </select>

                                <i
                                    data-lucide="chevron-down"
                                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                ></i>

                            </div>

                            @error('role')
                                <p class="mt-1.5 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                        @endif

                    </div>


                    {{-- New Password --}}
                    <div>

                        <label
                            for="password"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            New Password
                        </label>

                        <div class="relative">

                            <i
                                data-lucide="lock"
                                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            ></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                autocomplete="new-password"
                                placeholder="Leave blank to keep current password"
                                class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                            >

                        </div>

                        @error('password')
                            <p class="mt-1.5 text-sm text-red-600">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>


                    {{-- Confirm New Password --}}
                    <div>

                        <label
                            for="password_confirmation"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Confirm New Password
                        </label>

                        <div class="relative">

                            <i
                                data-lucide="lock-keyhole"
                                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            ></i>

                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                autocomplete="new-password"
                                placeholder="Repeat new password"
                                class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                            >

                        </div>

                    </div>

                </div>


                {{-- Account Details --}}
                <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">

                    {{-- User ID --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">

                        <div class="flex items-center gap-3">

                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-white shadow-sm">

                                <i
                                    data-lucide="hash"
                                    class="h-4 w-4 text-slate-500"
                                ></i>

                            </div>

                            <div>
                                <p class="text-xs font-medium text-slate-500">
                                    User ID
                                </p>

                                <p class="mt-1 text-sm font-semibold text-slate-900">
                                    #{{ $user->id }}
                                </p>
                            </div>

                        </div>

                    </div>


                    {{-- Registration Date --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">

                        <div class="flex items-center gap-3">

                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-white shadow-sm">

                                <i
                                    data-lucide="calendar-days"
                                    class="h-4 w-4 text-slate-500"
                                ></i>

                            </div>

                            <div>
                                <p class="text-xs font-medium text-slate-500">
                                    Registered
                                </p>

                                <p class="mt-1 text-sm font-semibold text-slate-900">
                                    {{ $user->created_at?->format('d M Y, h:i A') }}
                                </p>
                            </div>

                        </div>

                    </div>

                </div>


                {{-- Password Information --}}
                <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4">

                    <div class="flex items-start gap-3">

                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white">
                            <i
                                data-lucide="info"
                                class="h-5 w-5 text-slate-500"
                            ></i>
                        </div>

                        <div>

                            <h3 class="text-sm font-semibold text-slate-800">
                                Password Update
                            </h3>

                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Leave the password fields empty to keep the user's
                                current password unchanged.
                            </p>

                        </div>

                    </div>

                </div>

            </div>


            {{-- Form Footer --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-5 sm:flex-row sm:items-center sm:justify-end">

                <a
                    href="{{ route('admin.users.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                >
                    <i data-lucide="x" class="h-4 w-4"></i>
                    Cancel
                </a>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                >
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>

@endsection