@extends('layouts.agent')


@section('title', 'Referrals')

@section('page-title', 'Referrals')
@section('content')
<div class="min-h-screen bg-slate-50 py-6">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        {{-- Page Header --}}
        <div class="mb-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">
                        Referrals
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Invite users and track the people who joined through your referral link.
                    </p>
                </div>
            </div>
        </div>

        {{-- Referral Summary --}}
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">

            {{-- Total Referrals --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Total Referrals
                        </p>

                        <p class="mt-2 text-3xl font-bold text-slate-900">
                            {{ number_format($totalReferrals) }}
                        </p>
                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <i data-lucide="users" class="h-6 w-6"></i>
                    </div>
                </div>
            </div>

            {{-- Referral Code --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Your Referral Code
                        </p>

                        <p class="mt-2 text-xl font-bold tracking-wide text-slate-900">
                            {{ $user->referral_code ?? 'N/A' }}
                        </p>
                    </div>

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i data-lucide="ticket" class="h-6 w-6"></i>
                    </div>
                </div>
            </div>

        </div>

        {{-- Referral Link --}}
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-slate-900">
                    Your Referral Link
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Share this link with people you want to invite.
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <input
                    type="text"
                    id="referral-link"
                    value="{{ $referralLink }}"
                    readonly
                    class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                >

                <button
                    type="button"
                    onclick="copyReferralLink()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700"
                >
                    <i data-lucide="copy" class="h-4 w-4"></i>
                    Copy Link
                </button>
            </div>

            <p id="copy-message" class="mt-3 hidden text-sm font-medium text-emerald-600">
                Referral link copied successfully.
            </p>
        </div>

        {{-- Referral List --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-lg font-semibold text-slate-900">
                    Referred Users
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Users who registered using your referral link.
                </p>
            </div>

            @if($referrals->count() > 0)

                {{-- Desktop Table --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    User
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Email
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Role
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Joined
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($referrals as $referral)
                                <tr class="transition hover:bg-slate-50">

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">
                                                {{ strtoupper(substr($referral->name ?? 'U', 0, 1)) }}
                                            </div>

                                            <div>
                                                <p class="font-medium text-slate-900">
                                                    {{ $referral->name ?? 'Unknown User' }}
                                                </p>

                                                @if(!empty($referral->referral_code))
                                                    <p class="text-xs text-slate-500">
                                                        {{ $referral->referral_code }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                        {{ $referral->email ?? '—' }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold capitalize text-slate-700">
                                            {{ $referral->role ?? 'customer' }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">
                                        {{ optional($referral->created_at)->format('M d, Y') }}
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

                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">
                                        {{ strtoupper(substr($referral->name ?? 'U', 0, 1)) }}
                                    </div>

                                    <div>
                                        <p class="font-semibold text-slate-900">
                                            {{ $referral->name ?? 'Unknown User' }}
                                        </p>

                                        <p class="mt-1 text-sm text-slate-500">
                                            {{ $referral->email ?? '—' }}
                                        </p>
                                    </div>
                                </div>

                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold capitalize text-slate-700">
                                    {{ $referral->role ?? 'customer' }}
                                </span>

                            </div>

                            <div class="mt-4 flex items-center justify-between text-xs text-slate-500">
                                <span>
                                    Joined
                                </span>

                                <span>
                                    {{ optional($referral->created_at)->format('M d, Y') }}
                                </span>
                            </div>

                        </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                @if($referrals->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4">
                        {{ $referrals->links() }}
                    </div>
                @endif

            @else

                {{-- Empty State --}}
                <div class="px-5 py-14 text-center">

                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <i data-lucide="users" class="h-8 w-8"></i>
                    </div>

                    <h3 class="mt-4 text-lg font-semibold text-slate-900">
                        No referrals yet
                    </h3>

                    <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                        Share your referral link with friends, customers, or other users.
                        When they register through your link, they will appear here.
                    </p>

                </div>

            @endif

        </div>

    </div>
</div>

<script>
    function copyReferralLink() {
        const input = document.getElementById('referral-link');
        const message = document.getElementById('copy-message');

        if (!input) {
            return;
        }

        navigator.clipboard.writeText(input.value)
            .then(function () {
                message.classList.remove('hidden');

                setTimeout(function () {
                    message.classList.add('hidden');
                }, 2500);
            })
            .catch(function () {
                input.select();
                document.execCommand('copy');

                message.classList.remove('hidden');

                setTimeout(function () {
                    message.classList.add('hidden');
                }, 2500);
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>
@endsection
