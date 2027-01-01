@extends('layouts.admin')

@section('title', 'Voucher Sale Details | BHK DataSelling')
@section('page-title', 'Voucher Sale Details')
@section('description', 'Review sale items, payment details and verification history.')

@section('content')
<div class="min-h-screen bg-slate-50">
    <main class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Sale {{ $sale->reference }}</h1>
                <p class="mt-1 text-sm text-slate-500">Created {{ $sale->created_at?->format('d M Y, h:i A') }}</p>
            </div>
            <a href="{{ route('admin.data-vouchers.sales.index') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i> Back to sales
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Sale amount</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">₦{{ number_format((float)$sale->total_amount, 2) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Sale status</p>
                <p class="mt-2 text-lg font-bold capitalize text-slate-900">{{ str_replace('_', ' ', $sale->status) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Payment status</p>
                <p class="mt-2 text-lg font-bold capitalize text-slate-900">{{ str_replace('_', ' ', $sale->payment_status) }}</p>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-bold text-slate-900">Customer information</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-slate-500">Customer type</dt><dd class="font-medium text-slate-800">{{ $sale->user ? 'Registered BHK DataSelling customer' : 'Walk-in customer' }}</dd></div>
                    <div><dt class="text-slate-500">Name</dt><dd class="font-medium text-slate-800">{{ $sale->user?->name ?? $sale->walk_in_customer_name ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Phone</dt><dd class="font-medium text-slate-800">{{ $sale->user?->phone ?? $sale->walk_in_customer_phone ?? '—' }}</dd></div>
                    @if($sale->user?->email)
                        <div><dt class="text-slate-500">Email</dt><dd class="font-medium text-slate-800">{{ $sale->user->email }}</dd></div>
                    @endif
                    <div><dt class="text-slate-500">Recorded by</dt><dd class="font-medium text-slate-800">{{ $sale->seller?->name ?? '—' }}</dd></div>
                </dl>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-bold text-slate-900">Sale summary</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Subtotal</dt><dd class="font-semibold text-slate-800">₦{{ number_format((float)$sale->subtotal, 2) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Discount</dt><dd class="font-semibold text-slate-800">₦{{ number_format((float)$sale->discount_amount, 2) }}</dd></div>
                    <div class="flex justify-between gap-3 border-t border-slate-100 pt-3"><dt class="font-semibold text-slate-700">Total</dt><dd class="text-lg font-bold text-slate-900">₦{{ number_format((float)$sale->total_amount, 2) }}</dd></div>
                    <div><dt class="text-slate-500">Paid at</dt><dd class="font-medium text-slate-800">{{ $sale->paid_at?->format('d M Y, h:i A') ?? 'Not yet paid' }}</dd></div>
                </dl>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="font-bold text-slate-900">Voucher items</h2>
                <p class="mt-1 text-xs text-slate-500">PINs and serial numbers are intentionally not displayed on this sales page.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Network</th>
                            <th class="px-5 py-3">Bundle</th>
                            <th class="px-5 py-3">Validity</th>
                            <th class="px-5 py-3">Unit price</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($sale->items as $item)
                            <tr>
                                <td class="px-5 py-4 font-medium text-slate-800">{{ $item->network }}</td>
                                <td class="px-5 py-4 text-slate-700">{{ $item->plan_name }}</td>
                                <td class="px-5 py-4 text-slate-500">{{ $item->validity ?: '—' }}</td>
                                <td class="px-5 py-4 text-slate-700">₦{{ number_format((float)$item->unit_price, 2) }}</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $item->voucher?->status === 'redeemed' ? 'bg-emerald-100 text-emerald-800' : ($item->voucher?->status === 'sold' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ ucfirst(str_replace('_', ' ', $item->voucher?->status ?? 'unavailable')) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No voucher items found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="text-lg font-bold text-slate-900">Payment records</h2>
            @forelse($sale->payments as $payment)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-semibold capitalize text-slate-900">{{ str_replace('_', ' ', $payment->payment_method) }}</p>
                            <p class="mt-1 text-xs text-slate-500">Payment reference: {{ $payment->reference }}</p>
                            @if($payment->transfer_reference)
                                <p class="mt-1 text-xs text-slate-500">Transfer reference: {{ $payment->transfer_reference }}</p>
                            @endif
                        </div>
                        <div class="text-left sm:text-right">
                            <p class="text-lg font-bold text-slate-900">₦{{ number_format((float)$payment->amount, 2) }}</p>
                            <span class="text-xs font-semibold {{ $payment->status === 'paid' ? 'text-emerald-700' : 'text-amber-700' }}">{{ ucfirst($payment->status) }}</span>
                        </div>
                    </div>

                    @if($payment->payment_method === 'bank_transfer')
                        <div class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-2">
                            <div><p class="text-xs text-slate-500">Sender's bank</p><p class="font-medium text-slate-800">{{ $payment->transfer_bank_name ?: '—' }}</p></div>
                            <div><p class="text-xs text-slate-500">Sender's account name</p><p class="font-medium text-slate-800">{{ $payment->transfer_account_name ?: '—' }}</p></div>
                            <div><p class="text-xs text-slate-500">Receiving account</p><p class="font-medium text-slate-800">{{ $payment->bankAccount?->bank_name }} — {{ $payment->bankAccount?->account_name }}</p></div>
                            <div><p class="text-xs text-slate-500">Recorded by</p><p class="font-medium text-slate-800">{{ $payment->recorder?->name ?? '—' }}</p></div>
                        </div>

                        @if($payment->status === 'pending' && $sale->status === 'pending_payment')
                            <form method="POST" action="{{ route('admin.data-vouchers.sales.payments.verify', $payment) }}"
                                  class="mt-5 space-y-3 border-t border-amber-100 pt-4">
                                @csrf
                                @method('PATCH')
                                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                                    Confirm the funds in the company's bank account before verifying. The voucher stock reservation is time-limited.
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold text-slate-700">Verification notes (optional)</label>
                                    <textarea name="verification_notes" rows="2" maxlength="2000"
                                              class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                                </div>
                                <button type="submit"
                                        onclick="return confirm('Have you independently confirmed that this transfer was received in the company bank account?')"
                                        class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                                    Verify received transfer
                                </button>
                            </form>
                        @elseif($payment->status === 'paid')
                            <div class="mt-4 border-t border-slate-100 pt-4 text-xs text-slate-500">
                                Verified by {{ $payment->verifier?->name ?? '—' }}
                                @if($payment->verified_at) · {{ $payment->verified_at->format('d M Y, h:i A') }} @endif
                                @if($payment->verification_notes)<p class="mt-2">Notes: {{ $payment->verification_notes }}</p>@endif
                            </div>
                        @endif
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">No payment records found.</div>
            @endforelse
        </section>

        @if($sale->notes)
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-bold text-slate-900">Internal notes</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $sale->notes }}</p>
            </section>
        @endif
    </main>
</div>
@endsection
