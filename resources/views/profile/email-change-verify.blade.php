@extends($user->role === 'admin' ? 'layouts.admin' : ($user->role === 'agent' ? 'layouts.agent' : 'layouts.customer'))

@section('title', 'Verify New Email Address')
@section('page-title', 'Verify New Email Address')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 sm:p-8">
            <div class="flex items-center gap-3 mb-6">
                <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-indigo-100 text-indigo-700">
                    <i class="fas fa-envelope-open-text text-xl"></i>
                </div>

                <div>
                    <h2 class="text-xl font-bold text-gray-900">
                        Verify your new email
                    </h2>
                    <p class="text-sm text-gray-500">
                        One more step to update your account.
                    </p>
                </div>
            </div>

            @if (session('status'))
                <div class="mb-5 rounded-lg bg-green-50 border border-green-200 p-4 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-5 rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <div class="mb-6 rounded-xl bg-indigo-50 border border-indigo-100 p-4">
                <p class="text-sm text-indigo-700 mb-1">
                    Verification code sent to:
                </p>
                <p class="font-semibold text-indigo-950 break-all">
                    {{ $verification->new_email }}
                </p>
                <p class="text-xs text-indigo-700 mt-2">
                    Your current email address remains active until verification succeeds.
                </p>
            </div>

            <form method="POST" action="{{ route($verifyRoute) }}">
                @csrf

                <div class="mb-5">
                    <label for="otp" class="block text-sm font-semibold text-gray-700 mb-2">
                        Six-digit verification code
                    </label>

                    <input
                        type="text"
                        id="otp"
                        name="otp"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        minlength="6"
                        required
                        autofocus
                        placeholder="Enter 6-digit code"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-center text-2xl tracking-[0.5em] font-bold focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                    >

                    @error('otp')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="w-full rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-4 transition"
                >
                    Verify and Update Email
                </button>
            </form>

            <div class="mt-6 pt-6 border-t border-gray-200">
                <p class="text-sm text-gray-600 mb-3">
                    Didn't receive the code? You can request another one after the resend cooldown.
                </p>

                <form method="POST" action="{{ route($resendRoute) }}">
                    @csrf

                    <button
                        type="submit"
                        class="w-full rounded-xl border border-indigo-200 text-indigo-700 hover:bg-indigo-50 font-semibold py-3 px-4 transition"
                    >
                        <i class="fas fa-redo-alt mr-2"></i>
                        Resend verification code
                    </button>
                </form>

                <a
                    href="{{ route($profileRoute) }}"
                    class="block text-center text-sm text-gray-600 hover:text-indigo-700 mt-5"
                >
                    <i class="fas fa-arrow-left mr-1"></i>
                    Back to profile
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
