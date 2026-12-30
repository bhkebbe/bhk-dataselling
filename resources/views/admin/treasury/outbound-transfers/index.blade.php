@extends('layouts.admin')

@section('title', 'Outbound Transfers')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Outbound Transfers</h1>
            <p class="text-sm text-gray-500 mt-1">
                Manage company bank and wallet payments with approval, evidence and accounting controls.
            </p>
        </div>
        <a href="{{ route('admin.treasury.outbound-transfers.create') }}"
           class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Create transfer
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold mb-2">Please correct the following:</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3">
        @foreach([
            ['Total', $statistics['total'], 'layers'],
            ['Drafts', $statistics['draft'], 'file-edit'],
            ['Awaiting approval', $statistics['pending'], 'clock'],
            ['Awaiting verification', $statistics['awaiting'], 'shield-question'],
            ['Successful', $statistics['successful'], 'check-circle'],
            ['Uncertain', $statistics['uncertain'], 'alert-triangle'],
        ] as [$label, $value, $icon])
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-gray-500">{{ $label }}</span>
                    <i data-lucide="{{ $icon }}" class="h-4 w-4 text-gray-400"></i>
                </div>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($value) }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <div class="flex gap-3">
            <i data-lucide="info" class="h-5 w-5 shrink-0"></i>
            <div>
                <p class="font-semibold">Manual transfer workflow</p>
                <p class="mt-1">
                    Creating, submitting and approving a transfer do not move money.
                    Payment is made separately through the company's bank or wallet application.
                    Accounting is posted only after manual verification.
                </p>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search reference, payment reference or description"
                       class="w-full rounded-xl border-gray-300 text-sm">

                <select name="status" class="w-full rounded-xl border-gray-300 text-sm">
                    <option value="">All statuses</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>
                            {{ ucwords(str_replace('_', ' ', $status)) }}
                        </option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <button class="flex-1 rounded-xl bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                        <i data-lucide="search" class="inline h-4 w-4 mr-1"></i>
                        Search
                    </button>
                    <a href="{{ route('admin.treasury.outbound-transfers.index') }}"
                       class="rounded-xl border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">Beneficiary</th>
                        <th class="px-5 py-3">Source account</th>
                        <th class="px-5 py-3">Amount</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Created</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($transfers as $transfer)
                        @php
                            $statusStyles = [
                                'draft' => 'bg-gray-100 text-gray-700',
                                'pending_approval' => 'bg-amber-100 text-amber-800',
                                'approved' => 'bg-blue-100 text-blue-800',
                                'awaiting_confirmation' => 'bg-violet-100 text-violet-800',
                                'successful' => 'bg-green-100 text-green-800',
                                'failed' => 'bg-red-100 text-red-800',
                                'uncertain' => 'bg-orange-100 text-orange-800',
                                'cancelled' => 'bg-gray-100 text-gray-600',
                                'reconciled' => 'bg-emerald-100 text-emerald-800',
                            ];
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.treasury.outbound-transfers.show', $transfer) }}"
                                   class="font-semibold text-indigo-600 hover:text-indigo-800">
                                    {{ $transfer->reference }}
                                </a>
                                <p class="text-xs text-gray-500 mt-1">
                                    {{ ucfirst($transfer->execution_method) }}
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-sm font-medium text-gray-900">
                                    {{ $transfer->beneficiary?->beneficiary_name ?? 'Recipient unavailable' }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    {{ $transfer->beneficiary?->institution_name ?? $transfer->beneficiary?->wallet_provider ?? $transfer->beneficiary?->recipient_type }}
                                    @if($transfer->beneficiary?->account_number_last4)
                                        · •••• {{ $transfer->beneficiary->account_number_last4 }}
                                    @elseif($transfer->beneficiary?->wallet_identifier_last4)
                                        · •••• {{ $transfer->beneficiary->wallet_identifier_last4 }}
                                    @endif
                                </p>
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-700">
                                {{ $transfer->sourceBankAccount?->bank_name ?? '—' }}
                                <p class="text-xs text-gray-500">
                                    {{ $transfer->sourceBankAccount?->account_number_last4 ? '•••• '.$transfer->sourceBankAccount->account_number_last4 : '' }}
                                </p>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <p class="text-sm font-semibold text-gray-900">
                                    ₦{{ number_format((float) $transfer->amount, 2) }}
                                </p>
                                @if((float) $transfer->fee_amount > 0)
                                    <p class="text-xs text-gray-500">
                                        Fee ₦{{ number_format((float) $transfer->fee_amount, 2) }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$transfer->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ ucwords(str_replace('_', ' ', $transfer->status)) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $transfer->created_at?->format('d M Y, h:i A') }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.treasury.outbound-transfers.show', $transfer) }}"
                                   class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                    View <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-14 text-center">
                                <i data-lucide="send" class="h-10 w-10 mx-auto text-gray-300"></i>
                                <p class="mt-3 font-semibold text-gray-700">No outbound transfers yet</p>
                                <p class="mt-1 text-sm text-gray-500">
                                    Create a draft when the company needs to make a bank or wallet payment.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-100">
            {{ $transfers->links() }}
        </div>
    </div>
</div>
@endsection
