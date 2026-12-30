@extends('layouts.agent')

@section('title', 'ePIN Details')
@section('page-title', 'ePIN Details')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8">

    <div class="mb-6">
        <a href="{{ route('agent.epins.history') }}"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to ePIN History
        </a>
    </div>

    <div class="mb-8 flex items-center gap-3">
        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
            <i data-lucide="key-round" class="h-6 w-6"></i>
        </div>
        <div>
            <p class="text-xs font-black uppercase tracking-wider text-indigo-600">Secure Delivery</p>
            <h1 class="text-2xl font-black text-slate-900 sm:text-3xl">Your Examination ePINs</h1>
            <p class="mt-1 text-sm text-slate-500">Access the PINs delivered for your completed purchase.</p>
        </div>
    </div>

    <div class="mb-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Transaction Reference</p>
                <p class="mt-2 break-all text-sm font-black text-slate-900">{{ $ownedTransaction->reference }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Examination</p>
                <p class="mt-2 text-sm font-bold text-slate-900">{{ $ownedTransaction->exam_type }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Product</p>
                <p class="mt-2 text-sm font-bold text-slate-900">{{ $ownedTransaction->product }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Quantity / Amount</p>
                <p class="mt-2 text-sm font-black text-slate-900">{{ number_format((int) $ownedTransaction->quantity) }} PIN(s) · ₦{{ number_format((float) $ownedTransaction->amount, 2) }}</p>
            </div>
        </div>
    </div>

    @if(!$inventoryComplete)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <div class="flex items-start gap-3">
                <i data-lucide="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>
                <div>
                    <h2 class="font-black text-amber-900">ePIN delivery requires verification</h2>
                    <p class="mt-1 text-sm leading-6 text-amber-800">The complete PIN quantity could not be verified. No PIN values have been displayed. Contact support with your transaction reference.</p>
                </div>
            </div>
        </div>
    @else
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
            <div class="flex items-center gap-3">
                <i data-lucide="shield-check" class="h-5 w-5 text-emerald-600"></i>
                <p class="text-sm font-bold text-emerald-800">Your ePIN purchase was completed successfully.</p>
            </div>
        </div>

        <div class="space-y-4">
            @foreach($pins as $index => $pin)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                     x-data="{ copied: false }">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-black uppercase tracking-wider text-slate-500">PIN {{ $index + 1 }}</p>
                            <p class="mt-2 break-all font-mono text-lg font-black tracking-wider text-slate-900">{{ $pin }}</p>
                        </div>
                        <button type="button"
                                @click="navigator.clipboard.writeText(@js((string) $pin)).then(() => { copied = true; setTimeout(() => copied = false, 1800) })"
                                class="inline-flex items-center gap-2 rounded-xl bg-indigo-50 px-4 py-2.5 text-sm font-bold text-indigo-700 transition hover:bg-indigo-100">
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
            <p class="text-xs leading-5 text-slate-500">Keep your examination PINs confidential. They are accessible only through your authenticated account.</p>
        </div>
    </div>
</div>
@endsection
