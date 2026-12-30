@extends('layouts.customer')

@section('title', 'My Profile')
@section('page-title', 'My Profile')

@section('content')

<div class="max-w-5xl mx-auto space-y-6">

    {{-- Success Message --}}
    @if (session('status') === 'profile-updated')
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            Your profile information has been updated successfully.
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Page Header --}}
    <div>
        <h2 class="text-2xl font-bold text-gray-900">
            My Profile
        </h2>

        <p class="mt-1 text-sm text-gray-500">
            Manage your account information and profile details.
        </p>
    </div>


    {{-- Professional Profile Information --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-gradient-to-r from-indigo-50 to-white px-5 py-6 sm:px-7">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                    <i data-lucide="user-round" class="h-6 w-6"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Personal Information</h3>
                    <p class="mt-1 text-sm text-slate-500">Keep your account details accurate and up to date.</p>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-6 p-5 sm:p-7">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">Full name <span class="text-red-500">*</span></label>
                    <div class="flex items-center gap-3">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
        <i data-lucide="user" class="h-5 w-5"></i>
    </span>
    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                            required autocomplete="name" autofocus
                            placeholder="Enter your full name"
                            class="w-full rounded-xl border border-slate-300 bg-white py-3 px-4 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('name') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror">
</div>
                    @error('name') <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-red-600"><i data-lucide="alert-circle" class="h-3.5 w-3.5"></i>{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email address <span class="text-red-500">*</span></label>
                    <div class="flex items-center gap-3">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
        <i data-lucide="mail" class="h-5 w-5"></i>
    </span>
    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                            required autocomplete="email"
                            placeholder="you@example.com"
                            class="w-full rounded-xl border border-slate-300 bg-white py-3 px-4 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('email') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror">
</div>
                    <p class="mt-2 text-xs text-slate-500">Used for account communication and important updates.</p>
                    @error('email') <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-red-600"><i data-lucide="alert-circle" class="h-3.5 w-3.5"></i>{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="phone" class="mb-2 block text-sm font-semibold text-slate-700">Phone number <span class="text-red-500">*</span></label>
                    <div class="flex items-center gap-3">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
        <i data-lucide="phone" class="h-5 w-5"></i>
    </span>
    <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}"
                            required autocomplete="tel" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                            placeholder="e.g. 08012345678"
                            class="w-full rounded-xl border border-slate-300 bg-white py-3 px-4 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 @error('phone') border-red-400 focus:border-red-500 focus:ring-red-100 @enderror">
</div>
                    <p class="mt-2 text-xs text-slate-500">Enter a phone number where you can be reached.</p>
                    @error('phone') <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-red-600"><i data-lucide="alert-circle" class="h-3.5 w-3.5"></i>{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500"><span class="text-red-500">*</span> Required fields</p>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Save profile changes
                </button>
            </div>
        </form>

        @if ($pendingEmailChange)
            <div class="mx-5 mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:mx-7 sm:mb-7">
                <div class="flex items-start gap-3">
                    <i data-lucide="mail-warning" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-amber-900">Email change awaiting verification</p>
                        <p class="mt-1 text-xs leading-5 text-amber-800">
                            Your current email remains active. Verify the new address to complete the change:
                        </p>
                        <p class="mt-2 break-all text-sm font-semibold text-amber-950">
                            {{ $pendingEmailChange->new_email }}
                        </p>
                        <a href="{{ route('profile.email.verify') }}"
                           class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-amber-800 underline underline-offset-2 hover:text-amber-950">
                            Enter verification code
                            <i data-lucide="arrow-right" class="h-4 w-4"></i>
                        </a>
                    </div>
                </div>
            </div>
        @elseif ($user->email_verified_at)
            <div class="mx-5 mb-5 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 sm:mx-7 sm:mb-7">
                <i data-lucide="badge-check" class="h-5 w-5"></i>
                Email address verified
            </div>
        @else
            <div class="mx-5 mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:mx-7 sm:mb-7">
                <p class="text-sm font-semibold text-amber-900">Email verification required</p>
                <p class="mt-1 text-xs leading-5 text-amber-800">
                    Your email address is not verified. You can change it and verify the new address from this profile.
                </p>
            </div>
        @endif
    </section>

    {{-- Delete Account --}}
    <div class="bg-white rounded-2xl shadow-sm border border-red-100 overflow-hidden">

        <div class="px-6 py-5 border-b border-red-100">
            <h3 class="text-lg font-semibold text-red-700">
                Delete Account
            </h3>

            <p class="mt-1 text-sm text-gray-500">
                Permanently delete your account and all associated data.
            </p>
        </div>

        <div class="p-6">

            <form
                method="post"
                action="{{ route('profile.destroy') }}"
                onsubmit="return confirm('Are you sure you want to permanently delete your account? This action cannot be undone.');"
            >

                @csrf
                @method('delete')

                <div class="mb-4">
                    <label
                        for="password"
                        class="block text-sm font-medium text-gray-700 mb-2"
                    >
                        Confirm Password
                    </label>

                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="w-full rounded-xl border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500"
                    >

                    @error('password', 'userDeletion')
                        <p class="mt-2 text-sm text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-red-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition"
                >
                    Delete My Account
                </button>

            </form>

        </div>
    </div>

</div>

@endsection