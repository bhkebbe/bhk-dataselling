@extends(auth()->user()->role === 'agent' ? 'layouts.agent' : 'layouts.customer')

@section('content')

<div class="mx-auto max-w-3xl px-4 py-8">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black text-slate-900">
                Transfer Receipt
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Your wallet transfer confirmation.
            </p>
        </div>

        <button
            type="button"
            onclick="window.print()"
            class="rounded-xl bg-blue-600 px-5 py-3 font-bold text-white hover:bg-blue-700"
        >
            <i data-lucide="printer" class="mr-2 inline h-4 w-4"></i>
            Print Receipt
        </button>
    </div>

    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">

        <div class="bg-emerald-600 px-6 py-8 text-center text-white">
            <div class="mx-auto mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-white/20">
                <i data-lucide="check-circle" class="h-9 w-9"></i>
            </div>

            <h2 class="text-2xl font-black">
                Transfer Successful
            </h2>

            <p class="mt-2 text-sm text-emerald-50">
                Your wallet transfer has been completed.
            </p>

            <p class="mt-5 text-3xl font-black">
                NGN {{ number_format((float) $transfer->amount, 2) }}
            </p>
        </div>

        <div class="p-6 sm:p-8">

            <div class="mb-6 rounded-xl bg-slate-50 p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                    Transaction Reference
                </p>

                <p class="mt-2 break-all font-black text-slate-900">
                    {{ $transfer->reference }}
                </p>
            </div>

            <h3 class="mb-4 font-black text-slate-900">
                Transaction Details
            </h3>

            <div class="space-y-4">

                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3">
                    <span class="text-sm text-slate-500">Status</span>
                    <span class="font-bold text-emerald-600">
                        {{ ucfirst($transfer->status) }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3">
                    <span class="text-sm text-slate-500">Date</span>
                    <span class="text-right text-sm font-semibold text-slate-800">
                        {{ $transfer->completed_at?->format('d M Y, h:i A') ?? $transfer->created_at?->format('d M Y, h:i A') }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3">
                    <span class="text-sm text-slate-500">Transfer Type</span>
                    <span class="text-right text-sm font-semibold text-slate-800">
                        Wallet-to-Wallet
                    </span>
                </div>

                <div class="border-b border-slate-100 pb-4">
                    <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                        Sender
                    </p>

                    <p class="font-bold text-slate-900">
                        {{ $transfer->sender->name }}
                    </p>

                    <p class="text-sm text-slate-500">
                        {{ ucfirst($transfer->sender->role) }}
                    </p>

                    <p class="text-sm text-slate-500">
                        Wallet: {{ $transfer->senderWallet->wallet_number }}
                    </p>
                </div>

                <div class="border-b border-slate-100 pb-4">
                    <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                        Recipient
                    </p>

                    <p class="font-bold text-slate-900">
                        {{ $transfer->recipient->name }}
                    </p>

                    <p class="text-sm text-slate-500">
                        {{ ucfirst($transfer->recipient->role) }}
                    </p>

                    <p class="text-sm text-slate-500">
                        Wallet: {{ $transfer->recipientWallet->wallet_number }}
                    </p>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-slate-500">Description</span>
                    <span class="text-right text-sm font-semibold text-slate-800">
                        {{ $transfer->description ?? 'Wallet transfer' }}
                    </span>
                </div>

            </div>

            <div class="mt-8 rounded-xl border border-blue-100 bg-blue-50 p-4">
                <p class="text-sm text-blue-800">
                    Keep this receipt for your records. It confirms the transfer recorded by BHK DataSelling.
                </p>
            </div>

            <div class="mt-6 flex flex-wrap gap-3 print:hidden">
                <a
                    href="{{ url()->previous() }}"
                    class="rounded-xl bg-slate-100 px-5 py-3 font-bold text-slate-700 hover:bg-slate-200"
                >
                    Back to Wallet
                </a>

                <button
                    type="button"
                    onclick="window.print()"
                    class="rounded-xl bg-blue-600 px-5 py-3 font-bold text-white hover:bg-blue-700"
                >
                    Print Receipt
                </button>
            </div>

        </div>
    </div>
</div>

<style>
@media print {
    body {
        background: white !important;
    }

    body * {
        visibility: hidden;
    }

    .max-w-3xl,
    .max-w-3xl * {
        visibility: visible;
    }

    .max-w-3xl {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        max-width: 100%;
        padding: 0;
    }

    .print\:hidden {
        display: none !important;
    }
}
</style>


{{-- =========================================================
     WALLET TRANSFER HISTORY
     ========================================================= --}}

<div class="mt-8 border-t border-slate-100 pt-7">

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-lg font-black text-slate-900">
                Transfer History
            </h3>
            <p class="mt-1 text-sm text-slate-500">
                View money sent and received through your wallet.
            </p>
        </div>

        <span class="rounded-full bg-blue-50 px-3 py-2 text-xs font-bold text-blue-700">
            {{ $transfers->total() }} Transfers
        </span>
    </div>

    @forelse($transfers as $transfer)

        @php
            $isOutgoing = (int) $transfer->sender_user_id === (int) auth()->id();

            $otherParty = $isOutgoing
                ? $transfer->recipient
                : $transfer->sender;

            $receiptRoute = $isAgent
                ? 'agent.wallet.transfers.receipt'
                : 'wallet.transfers.receipt';
        @endphp

        <div class="mb-3 rounded-2xl border border-slate-200 p-4 transition hover:bg-slate-50">

            <div class="flex flex-wrap items-start justify-between gap-4">

                <div class="flex min-w-0 items-start gap-3">

                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl
                        {{ $isOutgoing ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-600' }}">

                        <i
                            data-lucide="{{ $isOutgoing ? 'arrow-up-right' : 'arrow-down-left' }}"
                            class="h-5 w-5"
                        ></i>
                    </div>

                    <div class="min-w-0">
                        <p class="font-bold text-slate-900">
                            {{ $isOutgoing ? 'Money Sent' : 'Money Received' }}
                        </p>

                        <p class="mt-1 truncate text-sm text-slate-600">
                            {{ $otherParty?->name ?? 'Unknown account' }}
                        </p>

                        <p class="mt-1 text-xs text-slate-400">
                            {{ $isOutgoing ? 'Recipient' : 'Sender' }}
                            · {{ ucfirst($otherParty?->role ?? 'Unknown') }}
                        </p>

                        <p class="mt-1 break-all text-xs text-slate-400">
                            Ref: {{ $transfer->reference }}
                        </p>

                        <p class="mt-1 text-xs text-slate-400">
                            {{ $transfer->created_at?->format('d M Y, h:i A') }}
                        </p>
                    </div>

                </div>

                <div class="text-right">

                    <p class="font-black tabular-nums
                        {{ $isOutgoing ? 'text-red-600' : 'text-emerald-600' }}">
                        {{ $isOutgoing ? '-' : '+' }}NGN
                        {{ number_format((float) $transfer->amount, 2) }}
                    </p>

                    <span class="mt-2 inline-flex rounded-full px-3 py-1 text-xs font-bold
                        {{ $transfer->status === 'completed'
                            ? 'bg-emerald-50 text-emerald-700'
                            : ($transfer->status === 'failed'
                                ? 'bg-red-50 text-red-700'
                                : 'bg-amber-50 text-amber-700') }}">

                        {{ ucfirst($transfer->status) }}
                    </span>

                    @if($transfer->status === 'completed')
                        <div class="mt-3">
                            <a
                                href="{{ route($receiptRoute, ['reference' => $transfer->reference]) }}"
                                class="text-xs font-bold text-blue-700 hover:underline"
                            >
                                View Receipt
                            </a>
                        </div>
                    @endif

                </div>

            </div>

        </div>

    @empty

        <div class="rounded-2xl border border-dashed border-slate-300 px-5 py-10 text-center">
            <i data-lucide="wallet" class="mx-auto h-10 w-10 text-slate-300"></i>

            <h4 class="mt-3 font-bold text-slate-700">
                No Transfers Yet
            </h4>

            <p class="mt-1 text-sm text-slate-500">
                Your incoming and outgoing wallet transfers will appear here.
            </p>
        </div>

    @endforelse

    @if($transfers->hasPages())
        <div class="mt-5">
            {{ $transfers->links() }}
        </div>
    @endif

</div>


@endsection
