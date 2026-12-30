@extends('layouts.admin')

@section('title', 'Airtime-to-Cash Providers')

@section('content')
<div x-data="{ loading: false }" class="mx-auto max-w-7xl space-y-6">

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Airtime-to-Cash Providers</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage API providers, authentication, network mappings, priorities and customer rates.
            </p>
        </div>

        <a href="{{ route('admin.airtime-to-cash.index') }}"
           class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
            <i data-lucide="arrow-left" class="mr-1 inline h-4 w-4"></i>
            Airtime-to-Cash Requests
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ADD PROVIDER --}}
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold text-slate-900">Add API Provider</h2>
        <p class="mt-1 text-sm text-slate-500">
            New providers are disabled until their API configuration and network mappings are completed.
        </p>

        <form method="POST"
              action="{{ route('admin.airtime-to-cash.providers.store') }}"
              @submit="loading = true"
              class="mt-5 space-y-5">
            @csrf

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-semibold">Provider Name</label>
                    <input name="name" value="{{ old('name') }}" required
                           placeholder="Example Provider"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Unique Provider Code</label>
                    <input name="code" value="{{ old('code') }}" required
                           placeholder="provider_a"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Priority</label>
                    <input type="number" name="priority" value="{{ old('priority', 100) }}"
                           min="1" max="100000" required
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Lower numbers have higher priority.</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Low Balance Alert Threshold (optional)</label>
                    <input type="number" step="0.01" min="0"
                           name="low_balance_threshold"
                           value="{{ old('low_balance_threshold') }}"
                           placeholder="Leave blank to disable"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                    <p class="mt-1 text-xs text-slate-500">
                        Alert when the confirmed provider balance reaches this amount.
                        The threshold uses the currency returned by that provider.
                    </p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">API Base URL</label>
                    <input type="url" name="api_base_url" value="{{ old('api_base_url') }}"
                           placeholder="https://api.example.com"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">API Key</label>
                    <input type="password" name="api_key" autocomplete="new-password"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">API Secret</label>
                    <input type="password" name="api_secret" autocomplete="new-password"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Webhook Secret</label>
                    <input type="password" name="webhook_secret" autocomplete="new-password"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Request Timeout (seconds)</label>
                    <input type="number" name="timeout_seconds"
                           value="{{ old('timeout_seconds', 30) }}" min="5" max="120"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">SSL Verification</label>
                    <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        Always enabled and enforced for provider API requests.
                    </p>
                </div>
            </div>

            @include('admin.airtime-to-cash.partials.provider-api-guided-fields')

            <div class="grid gap-4 md:grid-cols-2">
                <label class="flex items-center gap-3 rounded-xl border border-slate-200 p-4">
                    <input type="checkbox" name="webhook_enabled" value="1"
                           class="rounded border-slate-300 text-indigo-600">
                    <span>
                        <span class="block text-sm font-semibold">Webhook Setting (Inactive)</span>
                        <span class="block text-xs text-amber-700">Webhook processing is not implemented. This setting does not enable event handling.</span>
                    </span>
                </label>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Provider API Configuration (JSON)</label>
                    <textarea name="configuration_json" rows="3"
                              placeholder='{"api":{"enabled":true,"auth":{"type":"bearer"}}}' 
                              class="atc-config-json w-full rounded-xl border border-slate-200 px-4 py-3 font-mono text-xs">{{ old('configuration_json') }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">
                        Must be a valid JSON object. Generic REST settings belong under the api key.
                        Only configure a balance endpoint after confirming its path and response format
                        in the provider's official API documentation.
                    </p>
                    <details class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <summary class="cursor-pointer text-xs font-semibold text-indigo-700">
                            View Generic REST balance configuration example
                        </summary>
                        <p class="mt-2 text-xs text-slate-600">
                            Illustrative placeholders only. Merge these keys into your existing
                            configuration; preserve existing transaction endpoints and mappings.
                        </p>
                        <pre class="mt-2 overflow-x-auto whitespace-pre-wrap rounded-lg bg-slate-900 p-3 text-xs text-slate-100" style="color: #f8fafc !important; opacity: 1 !important;">{
  "api": {
    "enabled": true,
    "auth": {
      "type": "bearer"
    },
    "endpoints": {
      "balance": {
        "method": "GET",
        "path": "/REPLACE-WITH-OFFICIAL-BALANCE-PATH"
      }
    },
    "response": {
      "balance": {
        "balance_path": "REPLACE.WITH.BALANCE.FIELD",
        "currency_path": "REPLACE.WITH.CURRENCY.FIELD"
      }
    }
  }
}</pre>
                        <p class="mt-2 text-xs text-amber-700">
                            Do not copy the example endpoint or response paths as real provider settings.
                            The authentication type must match the provider's official documentation.
                        </p>
                    </details>
                </div>
            </div>

            <button type="submit" :disabled="loading"
                    class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                <i data-lucide="plus" class="mr-1 inline h-4 w-4"></i>
                Add Provider
            </button>
        </form>
    </section>

    {{-- PROVIDER MANAGEMENT --}}
    <section class="space-y-6">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-bold text-slate-900">Configured Providers</h2>
            <span class="text-sm text-slate-500">{{ $providers->count() }} provider(s)</span>
        </div>

        @forelse($providers as $provider)
            <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">

                <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-6 sm:flex-row sm:items-center">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-lg font-bold text-slate-900">{{ $provider->name }}</h3>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                {{ $provider->code }}
                            </span>

                            <span class="rounded-full px-3 py-1 text-xs font-semibold
                                {{ $provider->is_enabled ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $provider->is_enabled ? 'Enabled' : 'Disabled' }}
                            </span>

                            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                                {{ ucfirst($provider->health_status) }}
                            </span>
                        </div>

                        <p class="mt-2 text-sm text-slate-500">
                            Priority: {{ $provider->priority }}
                            · Timeout: {{ $provider->timeout_seconds }} seconds
                            · SSL: Verified
                            · Webhook: {{ $provider->webhook_enabled ? 'Enabled' : 'Disabled' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <form method="POST"
                              action="{{ route('admin.airtime-to-cash.providers.toggle', $provider) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold hover:bg-slate-50">
                                {{ $provider->is_enabled ? 'Disable Provider' : 'Enable Provider' }}
                            </button>
                        </form>

                        <form method="POST"
                              action="{{ route('admin.airtime-to-cash.providers.destroy', $provider) }}"
                              onsubmit="return confirm('Delete this provider? Providers with transaction history cannot be deleted.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="rounded-xl border border-red-200 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">
                                <i data-lucide="trash-2" class="mr-1 inline h-4 w-4"></i>
                                Delete
                            </button>
                        </form>
                    </div>
                </div>

                {{-- PROVIDER BALANCE MONITORING --}}
                <section class="border-b border-slate-100 bg-slate-50 p-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h4 class="font-bold text-slate-900">Provider Wallet Balance</h4>
                            <p class="mt-1 text-xs text-slate-500">
                                Read-only monitoring. This does not fund the provider wallet or initiate transactions.
                            </p>
                        </div>

                        <form method="POST"
                              action="{{ route('admin.airtime-to-cash.providers.check-balance', $provider) }}">
                            @csrf
                            <button type="submit"
                                    class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                <i data-lucide="refresh-cw" class="mr-1 inline h-4 w-4"></i>
                                Check Balance
                            </button>
                        </form>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs font-semibold uppercase text-slate-500">Last Confirmed Balance</p>
                            <p class="mt-2 text-xl font-bold text-slate-900">
                                @if($provider->wallet_balance !== null)
                                    {{ $provider->balance_currency ? $provider->balance_currency . ' ' : '' }}{{ number_format((float) $provider->wallet_balance, 2) }}
                                @else
                                    Not confirmed
                                @endif
                            </p>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs font-semibold uppercase text-slate-500">Monitoring Status</p>
                            <span class="mt-2 inline-flex rounded-full px-3 py-1 text-sm font-semibold
                                {{ match($provider->balance_status) {
                                    'healthy' => 'bg-green-100 text-green-700',
                                    'low' => 'bg-amber-100 text-amber-700',
                                    'unavailable' => 'bg-red-100 text-red-700',
                                    'unsupported' => 'bg-slate-200 text-slate-700',
                                    default => 'bg-blue-100 text-blue-700',
                                } }}">
                                {{ ucfirst($provider->balance_status ?? 'unknown') }}
                            </span>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs font-semibold uppercase text-slate-500">Last Check</p>
                            <p class="mt-2 text-sm font-semibold text-slate-900">
                                {{ $provider->last_balance_check_at?->format('d M Y, h:i A') ?? 'Never checked' }}
                            </p>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs font-semibold uppercase text-slate-500">Low Balance Threshold</p>
                            <p class="mt-2 text-sm font-semibold text-slate-900">
                                {{ $provider->low_balance_threshold !== null ? number_format((float) $provider->low_balance_threshold, 2) : 'Not configured' }}
                            </p>
                        </div>
                    </div>

                    @if($provider->balance_error)
                        <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                            {{ $provider->balance_error }}
                        </div>
                    @endif

                    <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200 bg-white">
                        <div class="border-b border-slate-100 px-4 py-3">
                            <h5 class="font-semibold text-slate-800">Recent Balance Check History</h5>
                        </div>
                        <table class="min-w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Date</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 font-semibold">Confirmed Balance</th>
                                    <th class="px-4 py-3 font-semibold">Threshold</th>
                                    <th class="px-4 py-3 font-semibold">Response Time</th>
                                    <th class="px-4 py-3 font-semibold">Message</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($provider->balanceHistories as $history)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            {{ $history->checked_at?->format('d M Y, h:i A') ?? '—' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            {{ ucfirst($history->status) }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            @if($history->balance !== null)
                                                {{ $history->currency ? $history->currency . ' ' : '' }}{{ number_format((float) $history->balance, 2) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            {{ $history->threshold !== null ? number_format((float) $history->threshold, 2) : '—' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            {{ $history->response_time_ms !== null ? $history->response_time_ms . ' ms' : '—' }}
                                        </td>
                                        <td class="max-w-xs px-4 py-3 text-slate-500">
                                            {{ $history->error_message ?: '—' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">
                                            No balance checks have been recorded yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="grid gap-6 p-6 xl:grid-cols-2">

                    {{-- EDIT PROVIDER --}}
                    <div>
                        <h4 class="mb-4 font-bold text-slate-900">API & Authentication Settings</h4>

                        <form method="POST"
                              action="{{ route('admin.airtime-to-cash.providers.update', $provider) }}"
                              class="space-y-4">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label class="mb-1 block text-sm font-semibold">Provider Name</label>
                                <input name="name" value="{{ $provider->name }}" required
                                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Provider Code</label>
                                    <input name="code" value="{{ $provider->code }}" required
                                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Priority</label>
                                    <input type="number" name="priority" value="{{ $provider->priority }}"
                                           min="1" required
                                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-semibold">Low Balance Alert Threshold (optional)</label>
                                <input type="number" step="0.01" min="0"
                                       name="low_balance_threshold"
                                       value="{{ $provider->low_balance_threshold }}"
                                       placeholder="Leave blank to disable"
                                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                                <p class="mt-1 text-xs text-slate-500">
                                    A confirmed balance at or below this amount is marked low.
                                    The threshold uses the currency returned by that provider.
                                </p>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-semibold">API Base URL</label>
                                <input type="url" name="api_base_url" value="{{ $provider->api_base_url }}"
                                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-semibold">New API Key</label>
                                <input type="password" name="api_key" autocomplete="new-password"
                                       placeholder="Leave blank to preserve existing key"
                                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-semibold">New API Secret</label>
                                <input type="password" name="api_secret" autocomplete="new-password"
                                       placeholder="Leave blank to preserve existing secret"
                                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-semibold">New Webhook Secret</label>
                                <input type="password" name="webhook_secret" autocomplete="new-password"
                                       placeholder="Leave blank to preserve existing secret"
                                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Timeout (seconds)</label>
                                    <input type="number" name="timeout_seconds"
                                           value="{{ $provider->timeout_seconds }}" min="5" max="120"
                                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm">
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-semibold">SSL Verification</label>
                                    <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                                        Always enabled and enforced for provider API requests.
                                    </p>
                                </div>
                            </div>

                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="webhook_enabled" value="1"
                                       @checked($provider->webhook_enabled)
                                       class="rounded border-slate-300 text-indigo-600">
                                Webhook setting (inactive — event processing is not implemented)
                            </label>

                            @include('admin.airtime-to-cash.partials.provider-api-guided-fields')

                            <div>
                                <label class="mb-1 block text-sm font-semibold">API Configuration (JSON)</label>
                                <textarea name="configuration_json" rows="7"
                                          placeholder='{"api":{"enabled":true,"auth":{"type":"bearer"}}}' 
                                          class="atc-config-json w-full rounded-xl border border-slate-200 px-4 py-3 font-mono text-xs">{{ json_encode($provider->configuration ?? (object) [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</textarea>
                                <p class="mt-1 text-xs text-slate-500">
                                    Configure authentication, request methods, endpoints, headers and response mappings.
                                    Generic REST balance checks require api.auth.type, a GET balance endpoint,
                                    and api.response.balance.balance_path. Preserve existing transaction settings.
                                </p>
                            </div>

                            <button type="submit"
                                    class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-700">
                                <i data-lucide="save" class="mr-1 inline h-4 w-4"></i>
                                Save Provider Settings
                            </button>
                        </form>
                    </div>

                    {{-- NETWORK CONFIGURATION --}}
                    <div>
                        <h4 class="mb-4 font-bold text-slate-900">Network Configuration</h4>

                        <div class="space-y-4">
                            @foreach($networks as $network)
                                @php
                                    $networkConfig = $provider->networks->firstWhere('network', $network);
                                @endphp

                                <div class="rounded-2xl border border-slate-200 p-4">
                                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                        <h5 class="font-bold text-slate-800">{{ $network }}</h5>

                                        <div class="flex items-center gap-2">
                                            @if($networkConfig)
                                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                                    {{ $networkConfig->is_enabled ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                                    {{ $networkConfig->is_enabled ? 'Enabled' : 'Disabled' }}
                                                </span>

                                                <form method="POST"
                                                      action="{{ route('admin.airtime-to-cash.provider-networks.toggle', $networkConfig) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold">
                                                        {{ $networkConfig->is_enabled ? 'Disable' : 'Enable' }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs text-slate-500">Not configured</span>
                                            @endif
                                        </div>
                                    </div>

                                    <form method="POST"
                                          action="{{ route('admin.airtime-to-cash.providers.networks.store', $provider) }}"
                                          class="space-y-3">
                                        @csrf
                                        <input type="hidden" name="network" value="{{ $network }}">

                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Provider Rate (%)</label>
                                                <input type="number" name="provider_rate" step="0.0001"
                                                       min="0" max="100"
                                                       value="{{ $networkConfig?->provider_rate }}"
                                                       class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Provider Fee (₦)</label>
                                                <input type="number" name="provider_fee" step="0.01"
                                                       min="0" value="{{ $networkConfig?->provider_fee ?? 0 }}"
                                                       class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Minimum Amount (₦)</label>
                                                <input type="number" name="minimum_amount" step="0.01"
                                                       min="0" value="{{ $networkConfig?->minimum_amount }}"
                                                       class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold">Maximum Amount (₦)</label>
                                                <input type="number" name="maximum_amount" step="0.01"
                                                       min="0" value="{{ $networkConfig?->maximum_amount }}"
                                                       class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                            </div>
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-xs font-semibold">Network API Configuration (JSON)</label>
                                            <textarea name="network_configuration_json" rows="3"
                                                      placeholder='{"network_id":"123","receive_number":"08000000000"}'
                                                      class="w-full rounded-lg border border-slate-200 px-3 py-2 font-mono text-xs">{{ json_encode($networkConfig?->configuration ?? (object) [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</textarea>
                                        </div>

                                        <button type="submit"
                                                class="w-full rounded-xl bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                                            <i data-lucide="save" class="mr-1 inline h-4 w-4"></i>
                                            Save {{ $network }} Configuration
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <i data-lucide="server" class="mx-auto h-10 w-10 text-slate-400"></i>
                <h3 class="mt-4 font-bold text-slate-900">No providers configured</h3>
                <p class="mt-1 text-sm text-slate-500">Add your first API provider above.</p>
            </div>
        @endforelse
    </section>

    {{-- CUSTOMER CONVERSION RATES --}}
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold text-slate-900">Customer Conversion Rates</h2>
        <p class="mt-1 text-sm text-slate-500">
            Configure the customer payout rate and transaction limits for each network.
        </p>

        <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach($networks as $network)
                @php
                    $setting = $settings->firstWhere('network', $network);
                @endphp

                <form method="POST"
                      action="{{ route('admin.airtime-to-cash.settings.update', $network) }}"
                      class="rounded-2xl border border-slate-200 p-5">
                    @csrf
                    @method('PATCH')

                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-slate-900">{{ $network }}</h3>
                        <label class="flex items-center gap-2 text-xs">
                            <input type="checkbox" name="is_enabled" value="1"
                                   @checked($setting?->is_enabled ?? true)
                                   class="rounded border-slate-300 text-indigo-600">
                            Active
                        </label>
                    </div>

                    <div class="mt-4">
                        <label class="mb-1 block text-xs font-semibold">Customer Rate (%)</label>
                        <input type="number" name="customer_rate" step="0.0001"
                               min="0" max="100" required
                               value="{{ $setting?->customer_rate ?? 95 }}"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Minimum (₦)</label>
                            <input type="number" name="minimum_amount" step="0.01"
                                   min="0" required
                                   value="{{ $setting?->minimum_amount ?? 100 }}"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold">Maximum (₦)</label>
                            <input type="number" name="maximum_amount" step="0.01"
                                   min="0" required
                                   value="{{ $setting?->maximum_amount ?? 100000 }}"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                        </div>
                    </div>

                    <button type="submit"
                            class="mt-4 w-full rounded-xl bg-indigo-600 px-3 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                        <i data-lucide="save" class="mr-1 inline h-4 w-4"></i>
                        Save {{ $network }} Rate
                    </button>
                </form>
            @endforeach
        </div>
    </section>
</div>

<script>
(function () {
    function getPath(object, path) {
        return path.split('.').reduce(function (value, key) {
            return value && typeof value === 'object' ? value[key] : undefined;
        }, object);
    }

    function setPath(object, path, value) {
        var keys = path.split('.');
        var target = object;
        keys.forEach(function (key, index) {
            if (index === keys.length - 1) {
                target[key] = value;
            } else {
                if (!target[key] || typeof target[key] !== 'object' || Array.isArray(target[key])) {
                    target[key] = {};
                }
                target = target[key];
            }
        });
    }

    function start() {
        document.querySelectorAll('form').forEach(function (form) {
            var editor = form.querySelector('.atc-config-json');
            var guided = form.querySelector('[data-atc-guided-config]');
            if (!editor || !guided || guided.dataset.initialised === '1') return;
            guided.dataset.initialised = '1';

            var message = guided.querySelector('.atc-config-message');

            function readConfig() {
                var config = editor.value.trim() ? JSON.parse(editor.value) : {};
                if (!config || typeof config !== 'object' || Array.isArray(config)) {
                    throw new Error('Configuration must be a JSON object.');
                }
                return config;
            }

            try {
                var initial = readConfig();
                guided.querySelectorAll('[data-atc-path]').forEach(function (field) {
                    var value = getPath(initial, field.dataset.atcPath);
                    if (value === undefined || value === null) return;

                    if (field.type === 'checkbox') {
                        field.checked = value === true;
                    } else if (field.dataset.atcList === 'true' && Array.isArray(value)) {
                        field.value = value.join(', ');
                    } else {
                        field.value = String(value);
                    }
                });
            } catch (error) {
                message.textContent = 'Existing JSON is invalid: ' + error.message +
                    '. Correct it in the advanced editor before applying guided settings.';
                message.classList.remove('hidden');
                message.classList.add('border-red-200', 'bg-red-50', 'text-red-700');
            }

            function apply() {
                var config;
                try {
                    config = readConfig();
                } catch (error) {
                    message.textContent = 'Invalid JSON: ' + error.message;
                    message.className = 'atc-config-message rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-700';
                    return false;
                }

                if (!config.api || typeof config.api !== 'object' || Array.isArray(config.api)) {
                    config.api = {};
                }

                guided.querySelectorAll('[data-atc-path]').forEach(function (field) {
                    var value;

                    if (field.type === 'checkbox') {
                        value = field.checked;
                    } else {
                        value = field.value.trim();
                        if (value === '') return;

                        if (field.dataset.atcList === 'true') {
                            value = value.split(',').map(function (item) {
                                return item.trim();
                            }).filter(Boolean);
                        }
                    }

                    setPath(config, field.dataset.atcPath, value);
                });

                editor.value = JSON.stringify(config, null, 2);
                message.textContent = 'Guided settings applied to the JSON editor. Review before saving.';
                message.className = 'atc-config-message rounded-lg border border-green-200 bg-green-50 p-3 text-xs text-green-700';
                return true;
            }

            guided.querySelector('.atc-apply-guided-config').addEventListener('click', apply);

            form.addEventListener('submit', function (event) {
                if (!apply()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
</script>

@endsection
