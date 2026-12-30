@extends('layouts.customer')

@section('title', 'All Referrals| BHK DataSelling')
@section('page-title', 'All Referrals')

@section('content')
<div class="mx-auto w-full max-w-6xl space-y-6">

    {{-- Page Header --}}
    <div>
        <h1 class="text-2xl font-bold text-slate-900">
            Referrals
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Invite people to join BHK DataSelling using your referral link.
        </p>
    </div>

    {{-- Referral Code & Link --}}
    <div class="grid gap-6 lg:grid-cols-2">

        {{-- Referral Code --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-100">
                    <svg
                        class="h-5 w-5 text-blue-600"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M13 10V3L4 14h7v7l9-11h-7z"
                        />
                    </svg>
                </div>

                <div>
                    <p class="text-sm font-medium text-slate-500">
                        Your Referral Code
                    </p>

                    <p class="text-2xl font-bold tracking-wider text-slate-900">
                        {{ $user->referral_code }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Total Referrals --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100">
                    <svg
                        class="h-5 w-5 text-emerald-600"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                        />
                    </svg>
                </div>

                <div>
                    <p class="text-sm font-medium text-slate-500">
                        Total Referrals
                    </p>

                    <p class="text-2xl font-bold text-slate-900">
                        {{ $totalReferrals }}
                    </p>
                </div>
            </div>
        </div>

    </div>

    {{-- Referral Link --}}
    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">

        <h2 class="text-lg font-bold text-slate-900">
            Your Referral Link
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            Share this link with friends and family.
        </p>

        <div class="mt-4 flex flex-col gap-3 sm:flex-row">

            <input
                id="referralLink"
                type="text"
                readonly
                value="{{ $referralLink }}"
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none"
            >

            <button
                type="button"
                onclick="copyReferralLink()"
                class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700"
            >
                Copy Link
            </button>

        </div>

        <p
            id="copyMessage"
            class="mt-2 hidden text-sm font-medium text-emerald-600"
        >
            Referral link copied!
        </p>

    </div>

    {{-- Referred Users --}}
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">

        <div class="border-b border-slate-100 px-6 py-5">
            <h2 class="text-lg font-bold text-slate-900">
                People You Referred
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Users who registered using your referral code.
            </p>
        </div>

        @if($referrals->count())

            {{-- Desktop Table --}}
            <div class="hidden overflow-x-auto md:block">

                <table class="min-w-full divide-y divide-slate-100">

                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                                Name
                            </th>

                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                                Email
                            </th>

                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                                Referral Code
                            </th>

                            <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                                Joined
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">

                        @foreach($referrals as $referral)

                            <tr class="transition hover:bg-slate-50">

                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-900">
                                        {{ $referral->name }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-600">
                                    {{ $referral->email }}
                                </td>

                                <td class="px-6 py-4">
                                    <span class="rounded-lg bg-blue-50 px-3 py-1 text-xs font-bold tracking-wider text-blue-700">
                                        {{ $referral->referral_code }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-500">
                                    {{ $referral->created_at->format('d M Y') }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            {{-- Mobile Cards --}}
            <div class="divide-y divide-slate-100 md:hidden">

                @foreach($referrals as $referral)

                    <div class="p-5">

                        <div class="flex items-start justify-between gap-4">

                            <div>
                                <p class="font-bold text-slate-900">
                                    {{ $referral->name }}
                                </p>

                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $referral->email }}
                                </p>
                            </div>

                            <span class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700">
                                {{ $referral->referral_code }}
                            </span>

                        </div>

                        <p class="mt-3 text-xs text-slate-400">
                            Joined {{ $referral->created_at->format('d M Y') }}
                        </p>

                    </div>

                @endforeach

            </div>

            {{-- Pagination --}}
            @if($referrals->hasPages())

                <div class="border-t border-slate-100 px-6 py-4">
                    {{ $referrals->links() }}
                </div>

            @endif

        @else

            {{-- Empty State --}}
            <div class="px-6 py-16 text-center">

                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100">

                    <svg
                        class="h-8 w-8 text-slate-400"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                        />
                    </svg>

                </div>

                <h3 class="mt-4 text-lg font-bold text-slate-900">
                    No referrals yet
                </h3>

                <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                    Share your referral link with others. When they register
                    using your referral code, they will appear here.
                </p>

            </div>

        @endif

    </div>

</div>

{{-- Copy Referral Link Script --}}
<script>
    function copyReferralLink() {
        const input = document.getElementById('referralLink');
        const message = document.getElementById('copyMessage');

        navigator.clipboard.writeText(input.value).then(function () {
            message.classList.remove('hidden');

            setTimeout(function () {
                message.classList.add('hidden');
            }, 2000);
        });
    }
</script>

@endsection