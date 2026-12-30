@extends('layouts.admin')

@section('title', 'Airtime Transactions | BHK DataSelling')
@section('page-title', 'Airtime Transactions')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Heading --}}
        <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">
                    Airtime Transactions
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Monitor customer and agent Airtime purchases.
                </p>
            </div>

            <a href="{{ route('admin.dashboard') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800">
                Back to Dashboard
            </a>
        </div>

        {{-- Messages --}}
        @if(session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Filters --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 mb-6">
            <form method="GET"
                  action="{{ route('admin.airtime.index') }}"
                  class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4">

                <div class="xl:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Search transactions
                    </label>
                    <input type="text"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Reference, phone, network, customer or email"
                           class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Transaction status
                    </label>
                    <select name="status"
                            class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach(['all' => 'All statuses', 'pending' => 'Pending', 'successful' => 'Successful', 'failed' => 'Failed', 'reversed' => 'Reversed'] as $value => $label)
                            <option value="{{ $value }}" @selected(($status ?? 'all') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Provider
                    </label>
                    <select name="provider"
                            class="w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="all" @selected(($provider ?? 'all') === 'all')>
                            All providers
                        </option>

                        @foreach(($providers ?? collect()) as $providerOption)
                            <option value="{{ $providerOption }}"
                                @selected(($provider ?? 'all') === $providerOption)>
                                {{ strtoupper($providerOption) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">
                        Filter
                    </button>

                    <a href="{{ route('admin.airtime.index') }}"
                       class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold hover:bg-slate-50">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Transactions --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">

            {{-- Desktop table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="min-w-[1150px] w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            @foreach(['Customer', 'Transaction', 'Network / Phone', 'Airtime', 'Charged', 'Provider', 'Status', 'Actions'] as $heading)
                                <th class="px-5 py-4 text-left text-xs font-bold uppercase text-slate-500">
                                    {{ $heading }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse($transactions as $transaction)

                            @php
                                $statusClasses = match ($transaction->status) {
                                    'successful' => 'bg-emerald-100 text-emerald-700',
                                    'failed' => 'bg-red-100 text-red-700',
                                    'reversed' => 'bg-slate-200 text-slate-700',
                                    default => 'bg-amber-100 text-amber-700',
                                };

                                $providerData = $transaction->provider_response;

                                if (is_string($providerData)) {
                                    $decoded = json_decode($providerData, true);
                                    $providerData = is_array($decoded)
                                        ? $decoded
                                        : ['raw_response' => $providerData];
                                }

                                if (!is_array($providerData)) {
                                    $providerData = [];
                                }

                                $statusHistory = $providerData['status_check_history'] ?? [];
                                $lastStatusCheck = $providerData['last_status_check'] ?? null;
                                $adapterClassification = $providerData['verification']['verified_outcome'] ?? null;
                            @endphp

                            <tr class="hover:bg-slate-50">

                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-900">
                                        {{ $transaction->user?->name ?? 'Unknown User' }}
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        {{ $transaction->user?->email ?? 'No email' }}
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="font-mono text-xs font-semibold text-slate-700">
                                        {{ $transaction->reference }}
                                    </div>
                                    <div class="text-xs text-slate-400 mt-1">
                                        {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-900">
                                        {{ $transaction->network }}
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        {{ $transaction->phone_number }}
                                    </div>
                                </td>

                                <td class="px-5 py-4 font-semibold text-slate-900 whitespace-nowrap">
                                    ₦{{ number_format((float) $transaction->amount, 2) }}
                                </td>

                                <td class="px-5 py-4 font-bold text-indigo-600 whitespace-nowrap">
                                    ₦{{ number_format((float) ($transaction->charged_amount ?? $transaction->amount), 2) }}
                                </td>

                                <td class="px-5 py-4">
                                    <div class="text-sm font-semibold text-slate-700">
                                        {{ strtoupper($transaction->provider ?? 'N/A') }}
                                    </div>
                                    <div class="text-xs text-slate-400 mt-1 break-all">
                                        {{ $transaction->provider_reference ?? 'No provider reference' }}
                                    </div>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusClasses }}">
                                        {{ ucfirst($transaction->status) }}
                                    </span>
                                </td>

                               
                                <td class="px-5 py-4 min-w-[280px]">
                                    @if($transaction->status === 'pending')
                                        <div class="space-y-3">

<form method="POST"
      action="{{ route('admin.airtime.check-status', $transaction->id) }}">
    @csrf

    <button type="submit"
            class="w-full rounded-lg bg-indigo-600 px-3 py-2.5 text-xs font-bold text-white"
            onclick="return confirm('Check the original provider for this transaction?')">
        Check Provider Status
    </button>
</form>

                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">
                                            Already resolved
                                        </span>
                                    @endif
                                </td>
                            </tr>

                            {{-- Reconciliation and provider response --}}
                            @if($transaction->provider_response)
                                <tr class="bg-slate-50">
                                    <td colspan="8" class="px-5 py-4">
                                        <details class="group">
                                            <summary class="cursor-pointer list-none text-sm font-semibold text-indigo-700 hover:text-indigo-900">
                                                <span class="group-open:hidden">＋ View provider response and reconciliation history</span>
                                                <span class="hidden group-open:inline">− Hide provider response and reconciliation history</span>

                                                @if(is_array($statusHistory) && count($statusHistory))
                                                    <span class="ml-2 rounded-full bg-indigo-100 text-indigo-700 px-2 py-1 text-xs">
                                                        {{ count($statusHistory) }} status checks
                                                    </span>
                                                @endif
                                            </summary>

                                            <div class="mt-4 grid grid-cols-1 xl:grid-cols-2 gap-4">

                                                {{-- Reconciliation --}}
                                                <div class="rounded-xl border border-slate-200 bg-white p-4">
                                                    <h4 class="font-bold text-slate-800 mb-3">
                                                        Reconciliation History
                                                    </h4>

                                                    @if(is_array($statusHistory) && count($statusHistory))
                                                        <div class="space-y-3">
                                                           
                                                            @foreach($statusHistory as $historyIndex => $historyItem)
                                                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                                                    <p class="text-xs font-bold text-slate-700 mb-2">
                                                                        Status check #{{ $historyIndex + 1 }}
                                                                    </p>

                                                                    <pre class="provider-json">{{ json_encode($historyItem, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <p class="text-sm text-slate-500">
                                                            No reconciliation status checks have been recorded yet.
                                                        </p>
                                                    @endif

                                                    @if($lastStatusCheck)
                                                        <div class="mt-4">
                                                            <h5 class="text-xs font-bold text-slate-700 mb-2">
                                                                Latest status check
                                                            </h5>
                                                            <pre class="provider-json">{{ json_encode($lastStatusCheck, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                                        </div>
                                                    @endif

                                                    @if($adapterClassification !== null)
                                                        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3">
                                                            <p class="text-xs font-bold text-amber-800">
                                                                Processed provider outcome
                                                            </p>
                                                            <pre class="provider-json mt-2">{{ json_encode($adapterClassification, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                            <p class="mt-2 text-xs text-amber-800">
                                                                This is the outcome processed by the Airtime transaction processor.
                                                            </p>
                                                        </div>
                                                    @endif
                                                </div>

                                                {{-- Full response --}}
                                                <div class="rounded-xl border border-slate-200 bg-white p-4">
                                                    <h4 class="font-bold text-slate-800 mb-3">
                                                        Complete Provider Response
                                                    </h4>

                                                    <pre class="provider-json">{{ json_encode($providerData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                                </div>

                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endif

                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center">
                                    <h3 class="text-lg font-bold text-slate-700">
                                        No Airtime transactions found
                                    </h3>
                                    <p class="text-sm text-slate-500 mt-1">
                                        Try changing your search or filters.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile and tablet cards --}}
            <div class="lg:hidden divide-y divide-slate-200">
                @forelse($transactions as $transaction)

                    @php
                        $mobileStatusClasses = match ($transaction->status) {
                            'successful' => 'bg-emerald-100 text-emerald-700',
                            'failed' => 'bg-red-100 text-red-700',
                            'reversed' => 'bg-slate-200 text-slate-700',
                            default => 'bg-amber-100 text-amber-700',
                        };

                        $mobileData = $transaction->provider_response;

                        if (is_string($mobileData)) {
                            $decoded = json_decode($mobileData, true);
                            $mobileData = is_array($decoded) ? $decoded : ['raw_response' => $mobileData];
                        }

                        if (!is_array($mobileData)) {
                            $mobileData = [];
                        }

                        $mobileHistory = $mobileData['status_check_history'] ?? [];
                    @endphp

                    <div class="p-5">
                        <div class="flex justify-between items-start gap-3">
                            <div>
                                <h3 class="font-bold text-slate-900">
                                    {{ $transaction->user?->name ?? 'Unknown User' }}
                                </h3>
                                <p class="text-xs text-slate-500 mt-1">
                                    {{ $transaction->user?->email ?? 'No email' }}
                                </p>
                                <p class="text-xs text-slate-500 mt-2">
                                    {{ $transaction->network }} · {{ $transaction->phone_number }}
                                </p>
                            </div>

                            <span class="text-xs font-bold px-3 py-1 rounded-full {{ $mobileStatusClasses }}">
                                {{ ucfirst($transaction->status) }}
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs text-slate-400">Airtime amount</p>
                                <p class="font-bold text-slate-900">
                                    ₦{{ number_format((float) $transaction->amount, 2) }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-400">Charged amount</p>
                                <p class="font-bold text-indigo-600">
                                    ₦{{ number_format((float) ($transaction->charged_amount ?? $transaction->amount), 2) }}
                                </p>
                            </div>

                            <div class="col-span-2">
                                <p class="text-xs text-slate-400">Transaction reference</p>
                                <p class="font-mono text-xs break-all text-slate-700">
                                    {{ $transaction->reference }}
                                </p>
                            </div>

                            <div class="col-span-2">
                                <p class="text-xs text-slate-400">Provider</p>
                                <p class="font-semibold text-sm text-slate-800">
                                    {{ strtoupper($transaction->provider ?? 'N/A') }}
                                </p>
                                <p class="text-xs text-slate-500 break-all mt-1">
                                    {{ $transaction->provider_reference ?? 'No provider reference' }}
                                </p>
                            </div>

                            <div class="col-span-2">
                                <p class="text-xs text-slate-400">Date</p>
                                <p class="text-sm text-slate-700">
                                    {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                </p>
                            </div>
                        </div>

                        {{-- Mobile provider status check --}}
                        @if($transaction->status === 'pending')
                            <div class="mt-5 border-t border-slate-200 pt-4">
                                <h4 class="text-sm font-bold text-slate-800 mb-3">
                                    Automatic transaction verification
                                </h4>
                                <form method="POST"
                                      action="{{ route('admin.airtime.check-status', $transaction->id) }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full rounded-lg bg-indigo-600 px-3 py-2.5 text-xs font-bold text-white"
                                            onclick="return confirm('Check the original provider for this transaction?')">
                                        Check Provider Status
                                    </button>
                                </form>
                                <p class="mt-2 text-xs text-slate-500">
                                    Transactions are resolved automatically when the provider confirms their final outcome.
                                </p>
                            </div>
                        @else
                            <p class="mt-4 text-xs text-slate-400">
                                This transaction has already been resolved.
                            </p>
                        @endif

                        {{-- Mobile reconciliation --}}
                        @if($transaction->provider_response)
                            <details class="mt-5 border-t border-slate-200 pt-4 group">
                                <summary class="cursor-pointer text-sm font-semibold text-indigo-700">
                                    <span class="group-open:hidden">＋ View provider response and reconciliation</span>
                                    <span class="hidden group-open:inline">− Hide provider response and reconciliation</span>
                                </summary>

                                <div class="mt-4">
                                    <h5 class="text-xs font-bold text-slate-700 mb-2">
                                        Reconciliation History
                                    </h5>

                                    @if(is_array($mobileHistory) && count($mobileHistory))
                                        @foreach($mobileHistory as $historyIndex => $historyItem)
                                            <div class="mb-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                                <p class="text-xs font-bold text-slate-700 mb-2">
                                                    Status check #{{ $historyIndex + 1 }}
                                                </p>
                                                <pre class="provider-json">{{ json_encode($historyItem, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                            </div>
                                        @endforeach
                                    @else
                                        <p class="text-xs text-slate-500 mb-4">
                                            No reconciliation checks recorded yet.
                                        </p>
                                    @endif

                                    <h5 class="text-xs font-bold text-slate-700 mb-2">
                                        Complete Provider Response
                                    </h5>
                                    <pre class="provider-json">{{ json_encode($mobileData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            </details>
                        @endif
                    </div>

                @empty
                    <div class="p-10 text-center text-slate-500">
                        No Airtime transactions found.
                    </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if($transactions->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $transactions->links() }}
                </div>
            @endif

        </div>
    </div>
</div>

{{-- High-contrast provider response styling --}}
<style>
    .provider-json {
        display: block;
        width: 100%;
        max-width: 100%;
        max-height: 420px;
        overflow: auto;
        padding: 16px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background-color: #f1f5f9 !important;
        color: #1e293b !important;
        font-family: Consolas, Monaco, monospace;
        font-size: 12px;
        line-height: 1.7;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        word-break: break-word;
        opacity: 1 !important;
        text-shadow: none !important;
    }

    .provider-json::selection {
        background-color: #bfdbfe;
        color: #0f172a;
    }
</style>
@endsection
