@extends('layouts.agent')

@section('title', 'Profile')

@section('content')
<div class="mx-auto max-w-5xl">

    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">
            Profile
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Manage your agent account information and security settings.
        </p>
    </div>


    {{-- Profile Information --}}
    <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
            <h2 class="text-lg font-semibold text-slate-900">
                Profile Information
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Update your name and email address.
            </p>
        </div>

        <form
            method="POST"
            action="{{ route('agent.profile.update') }}"
            class="p-5 sm:p-6"
        >
            @csrf
            @method('PATCH')

            {{-- Name --}}
            <div class="mb-5">
                <label
                    for="name"
                    class="mb-2 block text-sm font-medium text-slate-700"
                >
                    Name
                </label>

                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $user->name) }}"
                    required
                    autofocus
                    autocomplete="name"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                >

                @error('name')
                    <p class="mt-2 text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            </div>


            {{-- Email --}}
            <div class="mb-5">
                <label
                    for="email"
                    class="mb-2 block text-sm font-medium text-slate-700"
                >
                    Email Address
                </label>

                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $user->email) }}"
                    required
                    autocomplete="username"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                >

                @error('email')
                    <p class="mt-2 text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <div class="mt-3 rounded-xl bg-amber-50 p-4">
                        <p class="text-sm text-amber-800">
                            Your email address is not verified.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('verification.send') }}"
                            class="mt-2"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="text-sm font-semibold text-amber-700 underline hover:text-amber-900"
                            >
                                Click here to resend the verification email.
                            </button>
                        </form>

                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-2 text-sm font-medium text-emerald-600">
                                A new verification link has been sent to your email address.
                            </p>
                        @endif
                    </div>
                @endif
            </div>


            {{-- Save --}}
            <div class="flex items-center gap-4">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100"
                >
                    Save Changes
                </button>

                @if (session('status') === 'profile-updated')
                    <p class="text-sm font-medium text-emerald-600">
                        Profile updated successfully.
                    </p>
                @endif
            </div>

        </form>
    </div>


    {{-- Update Password --}}
    <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
            <h2 class="text-lg font-semibold text-slate-900">
                Update Password
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Make sure your account is using a long, secure password.
            </p>
        </div>

        <form
            method="POST"
            action="{{ route('password.update') }}"
            class="p-5 sm:p-6"
        >
            @csrf
            @method('PUT')

            {{-- Current Password --}}
            <div class="mb-5">
                <label
                    for="current_password"
                    class="mb-2 block text-sm font-medium text-slate-700"
                >
                    Current Password
                </label>

                <input
                    id="current_password"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                >

                @error('current_password', 'updatePassword')
                    <p class="mt-2 text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            </div>


            {{-- New Password --}}
            <div class="mb-5">
                <label
                    for="password"
                    class="mb-2 block text-sm font-medium text-slate-700"
                >
                    New Password
                </label>

                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                >

                @error('password', 'updatePassword')
                    <p class="mt-2 text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            </div>


            {{-- Confirm Password --}}
            <div class="mb-5">
                <label
                    for="password_confirmation"
                    class="mb-2 block text-sm font-medium text-slate-700"
                >
                    Confirm New Password
                </label>

                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                >

                @error('password_confirmation', 'updatePassword')
                    <p class="mt-2 text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            </div>


            <div class="flex items-center gap-4">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-200"
                >
                    Update Password
                </button>

                @if (session('status') === 'password-updated')
                    <p class="text-sm font-medium text-emerald-600">
                        Password updated successfully.
                    </p>
                @endif
            </div>

        </form>
    </div>


    {{-- Delete Account --}}
    <div class="overflow-hidden rounded-2xl border border-red-200 bg-white shadow-sm">

        <div class="border-b border-red-100 px-5 py-4 sm:px-6">
            <h2 class="text-lg font-semibold text-red-700">
                Delete Account
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Permanently delete your agent account and all associated data.
            </p>
        </div>

        <div class="p-5 sm:p-6">

            <div class="mb-5 rounded-xl bg-red-50 p-4">
                <div class="flex gap-3">
                    <div class="mt-0.5 text-red-600">
                        <i data-lucide="triangle-alert" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-red-800">
                            This action cannot be undone.
                        </p>

                        <p class="mt-1 text-sm text-red-700">
                            Once your account is deleted, your profile and associated account data
                            will be permanently removed.
                        </p>
                    </div>
                </div>
            </div>


            <form
                method="POST"
                action="{{ route('agent.profile.destroy') }}"
                onsubmit="return confirm('Are you sure you want to permanently delete your account? This action cannot be undone.');"
            >
                @csrf
                @method('DELETE')

                <div class="mb-5 max-w-md">
                    <label
                        for="delete_password"
                        class="mb-2 block text-sm font-medium text-slate-700"
                    >
                        Confirm with your password
                    </label>

                    <input
                        id="delete_password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-red-500 focus:ring-4 focus:ring-red-100"
                    >

                    @error('password', 'userDeletion')
                        <p class="mt-2 text-sm text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-4 focus:ring-red-100"
                >
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    Delete Account
                </button>
            </form>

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
