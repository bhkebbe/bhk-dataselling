@extends('layouts.agent')

@section('title', 'ePIN Purchase History')
@section('page-title', 'ePIN Purchase History')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                <i data-lucide="history" class="h-6 w-6"></i>
            </div>
            <div>
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl">ePIN Purchase History</h1>
                <p class="mt-1 text-sm text-slate-500">Review your examination ePIN transactions and completed purchases.</p>
            </div>
        </div>

        <a href="{{ route('agent.epins') }}"
           class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Buy ePINs
        </a>
    </div>

    @if($transactions->isEmpty())
        <div class="rounded-3xl border border-slate-200 bg-white px-6 py-16 text-center shadow-sm">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                <i data-lucide="receipt-text" class="h-7 w-7"></i>
            </div>
            <h2 class="mt-5 text-lg font-black text-slate-900">No ePIN purchases yet</h2>
            <p class="mt-2 text-sm text-slate-500">Your ePIN transaction history will appear here after a purchase.</p>
            <a href="{{ route('agent.epins') }}" class="mt-6 inline-flex rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-700">Purchase ePINs</a>
        </div>
    @else
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-5">
                <h2 class="font-black text-slate-900">Transaction records</h2>
                <p class="mt-1 text-xs text-slate-500">PIN values are shown only on the secure details page of a successful purchase.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-black uppercase tracking-wider text-slate-500">Reference / Date</th>
                            <th class="px-6 py-4 text-left text-xs font-black uppercase tracking-wider text-slate-500">Product</th>
                            <th class="px-6 py-4 text-right text-xs font-black uppercase tracking-wider text-slate-500">Quantity</th>
                            <th class="px-6 py-4 text-right text-xs font-black uppercase tracking-wider text-slate-500">Amount</th>
                            <th class="px-6 py-4 text-left text-xs font-black uppercase tracking-wider text-slate-500">Status</th>
                            <th class="px-6 py-4 text-right text-xs font-black uppercase tracking-wider text-slate-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($transactions as $transaction)
                            <tr class="transition hover:bg-slate-50">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <p class="text-sm font-bold text-slate-900">{{ $transaction->reference }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $transaction->created_at?->format('d M Y, h:i A') }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm font-bold text-slate-800">{{ $transaction->exam_type }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $transaction->product }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-slate-700">{{ number_format((int) $transaction->quantity) }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-bold text-slate-900">₦{{ number_format((float) $transaction->amount, 2) }}</td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    @php($status = strtolower((string) $transaction->status))
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold
                                        {{ $status === 'successful' ? 'bg-emerald-50 text-emerald-700' : ($status === 'reversed' ? 'bg-slate-100 text-slate-600' : ($status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700')) }}">
                                        {{ ucfirst($status) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    @if($status === 'successful')
                                        <a href="{{ route('agent.epins.show', $transaction->id) }}"
                                           class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-100">
                                            <i data-lucide="key-round" class="h-3.5 w-3.5"></i>
                                            View PINs
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">Not available</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-6 py-4">
                {{ $transactions->links() }}
            </div>
        </div>
    @endif
</div>
@endsection
