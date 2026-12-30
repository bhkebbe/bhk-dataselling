@extends('layouts.customer')

@section('title', 'E-PIN Details | BHK DataSelling')
@section('page-title', 'E-PIN Details')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">

        <div class="mb-6">
            <a href="{{ route('epins.history') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Purchase History
            </a>
        </div>

        <div class="mb-8">
            <p class="mb-2 text-sm font-semibold text-blue-600">SECURE DELIVERY</p>
            <h1 class="text-3xl font-bold tracking-tight text-slate-900">Your Examination PINs</h1>
            <p class="mt-2 text-sm text-slate-500">Your purchased PINs are displayed below. Keep them private and secure.</p>
        </div>

        <div class="mb-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Transaction Reference</p>
                    <p class="mt-2 break-all text-sm font-bold text-slate-900">{{ $ownedTransaction->reference }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Examination</p>
                    <p class="mt-2 text-sm font-bold text-slate-900">{{ $ownedTransaction->exam_type }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Product</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900">{{ $ownedTransaction->product }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Quantity / Amount</p>
                    <p class="mt-2 text-sm font-bold text-slate-900">{{ number_format((int) $ownedTransaction->quantity) }} PIN(s) · ₦{{ number_format((float) $ownedTransaction->amount, 2) }}</p>
                </div>
            </div>
        </div>

        @if(!$inventoryComplete)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                <div class="flex items-start gap-3">
                    <i data-lucide="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>
                    <div>
                        <h2 class="font-bold text-amber-900">PIN delivery requires verification</h2>
                        <p class="mt-1 text-sm leading-6 text-amber-800">The complete PIN quantity could not be verified. No PIN values have been displayed. Please contact support with your transaction reference.</p>
                    </div>
                </div>
            </div>
        @else
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                <div class="flex items-center gap-3">
                    <i data-lucide="shield-check" class="h-5 w-5 text-emerald-600"></i>
                    <p class="text-sm font-semibold text-emerald-800">Your purchase was completed successfully.</p>
                </div>
            </div>

            <div class="space-y-4">
                @foreach($pins as $index => $pin)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                         x-data="{ copied: false }">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">PIN {{ $index + 1 }}</p>
                                <p class="mt-2 break-all font-mono text-lg font-bold tracking-wider text-slate-900">{{ $pin }}</p>
                            </div>
                            <button type="button"
                                    @click="navigator.clipboard.writeText(@js((string) $pin)).then(() => { copied = true; setTimeout(() => copied = false, 1800) })"
                                    class="inline-flex items-center gap-2 rounded-xl bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-100">
                                <i data-lucide="copy" class="h-4 w-4" x-show="!copied"></i>
                                <i data-lucide="check" class="h-4 w-4" x-show="copied"></i>
                                <span x-text="copied ? 'Copied' : 'Copy PIN'"></span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-start gap-3">
                <i data-lucide="lock" class="mt-0.5 h-5 w-5 shrink-0 text-slate-500"></i>
                <p class="text-xs leading-5 text-slate-500">For your protection, do not share your PINs with unauthorized persons. This page is private to your account.</p>
            </div>
        </div>

    </div>
</div>
@endsection
