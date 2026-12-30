@extends('layouts.admin')

@section('title', 'My Profile')
@section('page-title', 'My Profile')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    <div>
        <h2 class="text-2xl font-bold text-slate-900">Administrator Profile</h2>
        <p class="mt-1 text-sm text-slate-500">
            Manage your administrator account information.
        </p>
    </div>

    @if (session('status') === 'profile-updated')
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            Profile information updated successfully.
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-gradient-to-r from-indigo-50 to-white px-5 py-6 sm:px-7">
            <h3 class="text-lg font-bold text-slate-900">Personal Information</h3>
            <p class="mt-1 text-sm text-slate-500">
                Update your name, email address, and contact phone number.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-6 p-5 sm:p-7">
            @csrf
            @method('PATCH')

            <div>
                <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">
                    Full name <span class="text-red-500">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $user->name) }}"
                    required
                    autocomplete="name"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('name') border-red-400 @enderror"
                >
                @error('name')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">
                    Email address <span class="text-red-500">*</span>
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $user->email) }}"
                    required
                    autocomplete="email"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('email') border-red-400 @enderror"
                >
                <p class="mt-2 text-xs text-slate-500">
                    Changing your email requires verification using a six-digit code.
                </p>
                @error('email')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="mb-2 block text-sm font-semibold text-slate-700">
                    Phone number
                </label>
                <input
                    id="phone"
                    name="phone"
                    type="tel"
                    value="{{ old('phone', $user->phone) }}"
                    autocomplete="tel"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('phone') border-red-400 @enderror"
                >
                @error('phone')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end border-t border-slate-100 pt-5">
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200"
                >
                    <i class="fas fa-save"></i>
                    Save profile changes
                </button>
            </div>
        </form>

        @if ($pendingEmailChange)
            <div class="mx-5 mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:mx-7 sm:mb-7">
                <p class="text-sm font-semibold text-amber-900">Email change awaiting verification</p>
                <p class="mt-1 text-xs text-amber-800">
                    Your current email remains active until you verify the new address:
                </p>
                <p class="mt-2 break-all text-sm font-semibold text-amber-950">
                    {{ $pendingEmailChange->new_email }}
                </p>
                <a href="{{ route('admin.profile.email.verify') }}"
                   class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-amber-800 underline">
                    Enter verification code
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        @elseif ($user->email_verified_at)
            <div class="mx-5 mb-5 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 sm:mx-7 sm:mb-7">
                <i class="fas fa-check-circle"></i>
                Email address verified
            </div>
        @else
            <div class="mx-5 mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:mx-7 sm:mb-7">
                <p class="text-sm font-semibold text-amber-900">Email verification required</p>
                <p class="mt-1 text-xs text-amber-800">
                    Your email address is not verified. You can change it and verify the new address from this profile.
                </p>
            </div>
        @endif
    </section>
</div>
@endsection
