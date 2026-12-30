@extends('layouts.admin')

@section('title', 'Voucher Sales | BHK DataSelling')
@section('page-title', 'Data Voucher Sales')
@section('description', 'Manage printed data voucher sales and payment records.')

@section('content')
<div class="min-h-screen bg-slate-50">
    <main class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Data Voucher Sales</h1>
                <p class="mt-1 text-sm text-slate-500">Record sales to registered customers and walk-in customers.</p>
            </div>
            <a href="{{ route('admin.data-vouchers.sales.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                <i data-lucide="plus" class="h-4 w-4"></i>
                New voucher sale
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            @foreach([
                ['label' => 'All sales', 'value' => $summary['total'], 'icon' => 'receipt'],
                ['label' => 'Completed sales', 'value' => $summary['completed'], 'icon' => 'badge-check'],
                ['label' => 'Awaiting payment', 'value' => $summary['pending'], 'icon' => 'clock'],
                ['label' => 'Recorded revenue', 'value' => '₦'.number_format((float)$summary['revenue'], 2), 'icon' => 'wallet'],
            ] as $card)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
                        <i data-lucide="{{ $card['icon'] }}" class="h-5 w-5 text-slate-400"></i>
                    </div>
                    <p class="mt-3 text-2xl font-bold text-slate-900">{{ is_numeric($card['value']) ? number_format((float)$card['value']) : $card['value'] }}</p>
                </div>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <form method="GET" action="{{ route('admin.data-vouchers.sales.index') }}"
                  class="grid grid-cols-1 gap-3 border-b border-slate-200 bg-slate-50 p-5 md:grid-cols-4">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                       maxlength="150" placeholder="Reference, customer or phone..."
                       class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-indigo-500">

                <select name="status" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">All sale statuses</option>
                    <option value="completed" @selected(($filters['status'] ?? '') === 'completed')>Completed</option>
                    <option value="pending_payment" @selected(($filters['status'] ?? '') === 'pending_payment')>Pending payment</option>
                    <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Cancelled</option>
                </select>

                <select name="payment_status" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">All payment statuses</option>
                    <option value="paid" @selected(($filters['payment_status'] ?? '') === 'paid')>Paid</option>
                    <option value="pending" @selected(($filters['payment_status'] ?? '') === 'pending')>Pending</option>
                    <option value="expired" @selected(($filters['payment_status'] ?? '') === 'expired')>Expired</option>
                    <option value="failed" @selected(($filters['payment_status'] ?? '') === 'failed')>Failed</option>
                </select>

                <div class="flex gap-2">
                    <button class="flex-1 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Filter</button>
                    <a href="{{ route('admin.data-vouchers.sales.index') }}"
                       class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-4">Sale reference</th>
                            <th class="px-5 py-4">Customer</th>
                            <th class="px-5 py-4">Amount</th>
                            <th class="px-5 py-4">Payment</th>
                            <th class="px-5 py-4">Sale status</th>
                            <th class="px-5 py-4">Date</th>
                            <th class="px-5 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($sales as $sale)
                            <tr class="hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">{{ $sale->reference }}</td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-800">{{ $sale->user?->name ?? $sale->walk_in_customer_name ?? 'Unknown customer' }}</p>
                                    <p class="text-xs text-slate-500">{{ $sale->user?->phone ?? $sale->walk_in_customer_phone ?? '—' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">₦{{ number_format((float)$sale->total_amount, 2) }}</td>
                                <td class="px-5 py-4">
                                    <p class="capitalize text-slate-700">{{ str_replace('_', ' ', $sale->payments->first()?->payment_method ?? '—') }}</p>
                                    <span class="text-xs {{ $sale->payment_status === 'paid' ? 'text-emerald-700' : 'text-amber-700' }}">{{ ucfirst(str_replace('_', ' ', $sale->payment_status)) }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $sale->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($sale->status === 'cancelled' ? 'bg-slate-100 text-slate-700' : 'bg-amber-100 text-amber-800') }}">
                                        {{ ucfirst(str_replace('_', ' ', $sale->status)) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $sale->created_at?->format('d M Y, h:i A') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <a href="{{ route('admin.data-vouchers.sales.show', $sale) }}"
                                       class="font-semibold text-indigo-600 hover:text-indigo-800">View details</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">No voucher sales found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 p-5">{{ $sales->links() }}</div>
        </section>
    </main>
</div>
@endsection
