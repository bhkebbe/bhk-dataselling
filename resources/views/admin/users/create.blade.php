@extends('layouts.admin')

@section('title', 'Add User | BHK DataSelling')

@section('page-title', 'Add New User - Admin')

@section('description', 'Create a new BHK DataSelling customer, agent or administrator.')

@section('content')

<div class="w-full">

    {{-- Page Header --}}
    <div class="mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                {{-- Breadcrumb --}}
                <div class="mb-2 flex items-center gap-2 text-sm text-slate-500">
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
                        Add User
                    </span>
                </div>

                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Add New User
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Create a new customer, agent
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


    {{-- Main Card --}}
    <div class="w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        {{-- Card Header --}}
        <div class="border-b border-slate-200 px-6 py-5">

            <div class="flex items-center gap-3">

                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100">
                    <i
                        data-lucide="user-plus"
                        class="h-5 w-5 text-indigo-600"
                    ></i>
                </div>

                <div>
                    <h2 class="text-lg font-semibold text-slate-900">
                        User Information
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Enter the details for the new account.
                    </p>
                </div>

            </div>

        </div>


        {{-- Form --}}
        <form
            method="POST"
            action="{{ route('admin.users.store') }}"
        >

            @csrf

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
                                value="{{ old('name') }}"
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
                                value="{{ old('email') }}"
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

                                <option value="">
                                    Select role
                                </option>

                                <option
                                    value="customer"
                                    @selected(old('role') === 'customer')
                                >
                                    Customer
                                </option>

                                <option
                                    value="agent"
                                    @selected(old('role') === 'agent')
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

                    </div>


                    {{-- Password --}}
                    <div>

                        <label
                            for="password"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Password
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
                                required
                                autocomplete="new-password"
                                placeholder="Minimum 8 characters"
                                class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                            >

                        </div>

                        @error('password')
                            <p class="mt-1.5 text-sm text-red-600">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>


                    {{-- Confirm Password --}}
                    <div>

                        <label
                            for="password_confirmation"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Confirm Password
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
                                required
                                autocomplete="new-password"
                                placeholder="Repeat password"
                                class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                            >

                        </div>

                    </div>

                </div>


                {{-- Role Information --}}
                <div class="mt-6 rounded-2xl border border-indigo-100 bg-indigo-50 p-4">

                    <div class="flex items-start gap-3">

                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100">
                            <i
                                data-lucide="info"
                                class="h-5 w-5 text-indigo-600"
                            ></i>
                        </div>

                        <div>

                            <h3 class="text-sm font-semibold text-indigo-900">
                                Role Information
                            </h3>

                            <p class="mt-1 text-sm leading-6 text-indigo-800">
                                Customers can access customer services, agents can access
                                agent features, and administrators can manage the system.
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
                    <i data-lucide="user-plus" class="h-4 w-4"></i>
                    Create User
                </button>

            </div>

        </form>

    </div>

</div>

@endsection