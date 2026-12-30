@extends('layouts.admin')

@section('title', 'API Provider Management')

@section('content')
<div class="min-h-screen bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">

    @php
        $totalProviders = $providers->count();
        $activeProviders = $providers->where('is_enabled', true)->count();
        $healthyProviders = $providers->where('health_status', 'healthy')->count();
        $totalAssignments = $providers->sum('services_count');
    @endphp

    {{-- HEADER --}}
    <div class="mb-8 flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
        <div>
            <div class="mb-2 flex items-center gap-2 text-sm font-semibold text-indigo-600">
                <i data-lucide="plug" class="h-4 w-4"></i>
                SYSTEM CONFIGURATION
            </div>

            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                API Provider Management
            </h1>

            <p class="mt-2 max-w-2xl text-sm text-slate-500">
                Manage integrations, API credentials, service assignments,
                provider priorities and connection health.
            </p>
        </div>

        <button type="button"
                onclick="document.getElementById('addProviderModal').classList.remove('hidden')"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700">
            <i data-lucide="plus" class="h-5 w-5"></i>
            Add New Provider
        </button>
    </div>

    {{-- ALERTS --}}
    @if(session('success'))
        <div class="mb-6 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
            <i data-lucide="check-circle" class="h-5 w-5"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <i data-lucide="alert-circle" class="h-5 w-5"></i>
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <strong>Please correct these errors:</strong>
            <ul class="mt-2 list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- SUMMARY CARDS --}}
    <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="rounded-xl bg-indigo-50 p-3 text-indigo-600">
                    <i data-lucide="plug" class="h-6 w-6"></i>
                </div>
                <span class="text-xs font-medium text-slate-400">ALL PROVIDERS</span>
            </div>
            <h2 class="mt-4 text-3xl font-bold text-slate-900">{{ $totalProviders }}</h2>
            <p class="mt-1 text-sm text-slate-500">Registered providers</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="rounded-xl bg-emerald-50 p-3 text-emerald-600">
                    <i data-lucide="power" class="h-6 w-6"></i>
                </div>
                <span class="text-xs font-medium text-slate-400">ACTIVE</span>
            </div>
            <h2 class="mt-4 text-3xl font-bold text-slate-900">{{ $activeProviders }}</h2>
            <p class="mt-1 text-sm text-slate-500">Enabled providers</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="rounded-xl bg-blue-50 p-3 text-blue-600">
                    <i data-lucide="heart-pulse" class="h-6 w-6"></i>
                </div>
                <span class="text-xs font-medium text-slate-400">HEALTHY</span>
            </div>
            <h2 class="mt-4 text-3xl font-bold text-slate-900">{{ $healthyProviders }}</h2>
            <p class="mt-1 text-sm text-slate-500">Healthy connections</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="rounded-xl bg-amber-50 p-3 text-amber-600">
                    <i data-lucide="layers" class="h-6 w-6"></i>
                </div>
                <span class="text-xs font-medium text-slate-400">ASSIGNMENTS</span>
            </div>
            <h2 class="mt-4 text-3xl font-bold text-slate-900">{{ $totalAssignments }}</h2>
            <p class="mt-1 text-sm text-slate-500">Configured services</p>
        </div>

    </div>

    {{-- PROVIDER LIST HEADER --}}
    <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Registered Providers</h2>
            <p class="mt-1 text-sm text-slate-500">
                Manage your external API connections.
            </p>
        </div>

        <span class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200">
            {{ $totalProviders }} Provider(s)
        </span>
    </div>

    {{-- PROVIDER CARDS --}}
    <div class="space-y-6">

        @forelse($providers as $provider)

            @php
                $healthStyles = [
                    'healthy' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                    'degraded' => 'bg-amber-50 text-amber-700 ring-amber-200',
                    'unavailable' => 'bg-red-50 text-red-700 ring-red-200',
                    'unknown' => 'bg-slate-100 text-slate-600 ring-slate-200',
                ];

                $healthIcons = [
                    'healthy' => 'check-circle',
                    'degraded' => 'alert-triangle',
                    'unavailable' => 'x-circle',
                    'unknown' => 'help-circle',
                ];
            @endphp

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">

                {{-- PROVIDER HEADER --}}
                <div class="border-b border-slate-100 p-5 sm:p-6">
                    <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-center">

                        <div class="flex items-start gap-4">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                                <i data-lucide="server" class="h-7 w-7"></i>
                            </div>

                            <div class="min-w-0">
                                <h3 class="text-lg font-bold text-slate-900">
                                    {{ $provider->name }}
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    Provider Code:
                                    <code class="rounded bg-slate-100 px-2 py-1 font-semibold text-indigo-700">
                                        {{ $provider->code }}
                                    </code>
                                </p>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $healthStyles[$provider->health_status] ?? $healthStyles['unknown'] }}">
                                        <i data-lucide="{{ $healthIcons[$provider->health_status] ?? 'help-circle' }}" class="h-3.5 w-3.5"></i>
                                        {{ ucfirst($provider->health_status) }}
                                    </span>

                                    @if($provider->is_enabled)
                                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                                            Enabled
                                        </span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 ring-1 ring-slate-200">
                                            Disabled
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('admin.providers.toggle', $provider) }}">
                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                        class="rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ $provider->is_enabled ? 'border border-red-200 bg-white text-red-600 hover:bg-red-50' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                                    {{ $provider->is_enabled ? 'Disable Provider' : 'Enable Provider' }}
                                </button>
                            </form>

                            <button type="button"
                                    onclick="document.getElementById('editProvider{{ $provider->id }}').classList.toggle('hidden')"
                                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i data-lucide="settings" class="mr-1 inline h-4 w-4"></i>
                                Settings
                            </button>
                        </div>

                    </div>
                </div>

                {{-- PROVIDER INFORMATION --}}
                <div class="grid grid-cols-1 gap-4 border-b border-slate-100 bg-slate-50/70 p-5 sm:grid-cols-3 sm:p-6">

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">API Base URL</p>
                        <p class="mt-2 break-all text-sm font-medium text-slate-700">
                            {{ $provider->api_base_url ?: 'Not configured' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Authentication</p>
                        <p class="mt-2 text-sm font-semibold text-slate-700">
                            {{ strtoupper($provider->auth_type) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Credentials</p>
                        <p class="mt-2 text-sm font-semibold {{ $provider->isConfigured() ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $provider->isConfigured() ? 'Configured' : 'Incomplete' }}
                        </p>
                    </div>

                </div>


                {{-- ACCESSVTU OPERATIONS --}}
                @if(strtolower((string) $provider->code) === 'accessvtu')
                    <div class="border-b border-violet-100 bg-violet-50/40 p-5 sm:p-6">
                        <div class="mb-4">
                            <h4 class="font-bold text-slate-900">AccessVTU Operations</h4>
                            <p class="mt-1 text-xs text-slate-500">
                                Check API connectivity and independently verify the provider wallet balance.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <div class="rounded-xl border border-slate-200 bg-white p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        API Connection
                                    </p>

                                    <span class="rounded-full px-3 py-1 text-xs font-semibold
                                        {{ $provider->health_status === 'healthy'
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : ($provider->health_status === 'degraded'
                                                ? 'bg-amber-50 text-amber-700'
                                                : 'bg-slate-100 text-slate-600') }}">
                                        {{ ucfirst($provider->health_status ?? 'unknown') }}
                                    </span>
                                </div>

                                <p class="mt-3 text-sm text-slate-600">
                                    Last connection check:
                                    <strong class="text-slate-800">
                                        {{ $provider->last_health_check_at
                                            ? $provider->last_health_check_at->format('d M Y, h:i A')
                                            : 'Never checked' }}
                                    </strong>
                                </p>

                                <form method="POST"
                                      action="{{ route('admin.providers.check-connection', $provider) }}"
                                      class="mt-4">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-2 rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-700">
                                        <i data-lucide="plug" class="h-4 w-4"></i>
                                        Test API Connection
                                    </button>
                                </form>

                                <p class="mt-2 text-xs text-slate-500">
                                    Checks the AccessVTU data catalogue. This does not verify wallet balance.
                                </p>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-white p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Provider Wallet
                                    </p>

                                    @if($provider->balance_status === 'verified' && $provider->last_balance_check_at)
                                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                            Verified
                                        </span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                                            Unverified
                                        </span>
                                    @endif
                                </div>

                                <p class="mt-3 text-2xl font-bold tabular-nums text-slate-900">
                                    @if($provider->wallet_balance !== null)
                                        {{ $provider->balance_currency ?: 'NGN' }}
                                        {{ number_format((float) $provider->wallet_balance, 2) }}
                                    @else
                                        Not available
                                    @endif
                                </p>

                                <p class="mt-2 text-xs text-slate-500">
                                    Last balance verification:
                                    <strong class="text-slate-700">
                                        {{ $provider->last_balance_check_at
                                            ? $provider->last_balance_check_at->format('d M Y, h:i A')
                                            : 'Never verified' }}
                                    </strong>
                                </p>

                                <form method="POST"
                                      action="{{ route('admin.providers.refresh-balance', $provider) }}"
                                      class="mt-4">
                                    @csrf
                                    <button type="submit"
                                            {{ !$provider->is_enabled ? 'disabled' : '' }}
                                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition
                                                {{ $provider->is_enabled
                                                    ? 'bg-indigo-600 hover:bg-indigo-700'
                                                    : 'cursor-not-allowed bg-slate-400' }}">
                                        <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                                        Refresh Wallet Balance
                                    </button>
                                </form>

                                @unless($provider->is_enabled)
                                    <p class="mt-2 text-xs text-amber-700">
                                        Enable AccessVTU before refreshing its wallet balance.
                                    </p>
                                @endunless

                                <p class="mt-2 text-xs text-slate-500">
                                    An unsuccessful verification does not make the previous balance current.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- SERVICES --}}
                <div class="p-5 sm:p-6">

                    <div class="mb-4 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                        <div>
                            <h4 class="font-bold text-slate-900">Service Assignments</h4>
                            <p class="mt-1 text-xs text-slate-500">
                                Configure which services this provider supports.
                            </p>
                        </div>

                        <span class="text-xs font-semibold text-slate-500">
                            {{ $provider->services->count() }} assigned
                        </span>
                    </div>

                    @if($provider->services->count())
                        <div class="mb-5 space-y-2">
                            @foreach($provider->services as $service)
                                <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 p-3 sm:flex-row sm:items-center">

                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">
                                            {{ $serviceOptions[$service->service_code] ?? $service->service_code }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Network: {{ $service->network_code ?: 'All networks' }}
                                            <span class="mx-1">•</span>
                                            Priority: {{ $service->priority }}
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        @if($service->is_primary)
                                            <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                                                Primary
                                            </span>
                                        @else
                                            <form method="POST" action="{{ route('admin.provider-services.primary', $service) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50"
                                                    {{ (!$service->is_enabled || !$provider->is_enabled) ? 'disabled' : '' }}
                                                >
                                                    Set as Primary
                                                </button>
                                            </form>
                                        @endif

                                        @if($service->is_enabled)
                                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Enabled</span>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Disabled</span>
                                        @endif

                                        <form method="POST" action="{{ route('admin.provider-services.toggle', $service) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                {{ $service->is_enabled ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('admin.provider-services.destroy', $service) }}"
                                              onsubmit="return confirm('Remove this service assignment?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">
                                                Remove
                                            </button>
                                        </form>
                                    </div>

                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="mb-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center">
                            <i data-lucide="layers" class="mx-auto h-8 w-8 text-slate-400"></i>
                            <p class="mt-2 text-sm font-semibold text-slate-700">No services assigned</p>
                            <p class="mt-1 text-xs text-slate-500">Add a service below to configure this provider.</p>
                        </div>
                    @endif

                    {{-- ADD SERVICE FORM --}}
                    <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-4">
                        <h5 class="mb-4 text-sm font-bold text-slate-800">
                            <i data-lucide="plus-circle" class="mr-1 inline h-4 w-4 text-indigo-600"></i>
                            Add Service Assignment
                        </h5>

                        <form method="POST" action="{{ route('admin.providers.services.store', $provider) }}">
                            @csrf

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">Service</label>
                                    <select name="service_code" required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                                        <option value="">Select service</option>
                                        @foreach($serviceOptions as $code => $label)
                                            <option value="{{ $code }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">Network</label>
                                    <select name="network_code"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                                        <option value="">All networks</option>
                                        <option value="mtn">MTN</option>
                                        <option value="airtel">Airtel</option>
                                        <option value="glo">Glo</option>
                                        <option value="9mobile">9mobile</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">Priority</label>
                                    <input type="number" name="priority" value="100" min="1" max="100000" required
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                                </div>

                                <div class="flex items-end gap-3">
                                    <label class="flex flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm font-medium text-slate-700">
                                        <input type="checkbox" name="is_enabled" value="1"
                                               class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        Enable
                                    </label>

                                    <button type="submit"
                                            class="rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                                        Add
                                    </button>
                                </div>

                            </div>
                        </form>
                    </div>

                    {{-- EDIT PROVIDER --}}
                    <div id="editProvider{{ $provider->id }}" class="mt-5 hidden rounded-xl border border-slate-200 bg-slate-50 p-5">

                        <h5 class="mb-4 font-bold text-slate-900">Edit Provider Settings</h5>

                        <form method="POST" action="{{ route('admin.providers.update', $provider) }}">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">Provider Name</label>
                                    <input type="text" name="name" value="{{ $provider->name }}" required
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">Provider Code</label>
                                    <input type="text" name="code" value="{{ $provider->code }}" required
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">API Base URL</label>
                                    <input type="url" name="api_base_url" value="{{ $provider->api_base_url }}"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">Authentication Type</label>
                                    <select name="auth_type" required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                        @foreach(['token', 'bearer', 'basic', 'custom', 'none'] as $type)
                                            <option value="{{ $type }}" @selected($provider->auth_type === $type)>
                                                {{ strtoupper($type) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">New API Key</label>
                                    <input type="password" name="credentials[api_key]" autocomplete="new-password"
                                           placeholder="Leave blank to keep existing key"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">New API Secret</label>
                                    <input type="password" name="credentials[api_secret]" autocomplete="new-password"
                                           placeholder="Leave blank to keep existing secret"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">New Public Key</label>
                                    <input type="password" name="credentials[public_key]" autocomplete="new-password"
                                           placeholder="Leave blank to keep existing public key"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">VTpass E-PIN Business Phone</label>
                                    <input type="tel" name="credentials[epin_phone]" autocomplete="off"
                                           placeholder="Leave blank to keep existing number"
                                           inputmode="tel"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ filled(data_get($provider->credentials ?? [], 'epin_phone')) ? 'A business phone is configured.' : 'No business phone configured.' }}
                                    </p>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">Description</label>
                                    <textarea name="description" rows="3"
                                              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">{{ $provider->description }}</textarea>
                                </div>

                            </div>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                                    Save Changes
                                </button>

                                <button type="button"
                                        onclick="document.getElementById('editProvider{{ $provider->id }}').classList.add('hidden')"
                                        class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">
                                    Cancel
                                </button>
                            </div>

                        </form>
                    </div>

                    {{-- DELETE PROVIDER --}}
                    <div class="mt-5 flex justify-end border-t border-slate-100 pt-4">
                        <form method="POST"
                              action="{{ route('admin.providers.destroy', $provider) }}"
                              onsubmit="return confirm('Delete this provider? Providers with service assignments cannot be deleted.')">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="text-xs font-semibold text-red-500 hover:text-red-700">
                                <i data-lucide="trash-2" class="mr-1 inline h-4 w-4"></i>
                                Delete Provider
                            </button>
                        </form>
                    </div>

                </div>

            </div>

        @empty

            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center shadow-sm">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                    <i data-lucide="plug" class="h-8 w-8"></i>
                </div>

                <h3 class="mt-5 text-lg font-bold text-slate-900">No API providers yet</h3>

                <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                    Start by registering your first API provider.
                    You can then configure credentials and assign supported services.
                </p>

                <button type="button"
                        onclick="document.getElementById('addProviderModal').classList.remove('hidden')"
                        class="mt-6 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                    Register First Provider
                </button>
            </div>

        @endforelse

    </div>

    {{-- ADD PROVIDER MODAL --}}
    <div id="addProviderModal"
         class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm">

        <div class="flex min-h-full items-center justify-center py-8">

            <div class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">

                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Register API Provider</h3>
                        <p class="mt-1 text-xs text-slate-500">Add a new external API integration.</p>
                    </div>

                    <button type="button"
                            onclick="document.getElementById('addProviderModal').classList.add('hidden')"
                            class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.providers.store') }}" class="p-6">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">Provider Name *</label>
                            <input type="text" name="name" required placeholder="e.g. AccessVtu"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">Provider Code *</label>
                            <input type="text" name="code" required placeholder="e.g. accessvtu"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">API Base URL</label>
                            <input type="url" name="api_base_url" placeholder="https://provider.com.ng/api"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">Authentication Type *</label>
                            <select name="auth_type" required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                                <option value="token">Token</option>
                                <option value="bearer">Bearer</option>
                                <option value="basic">Basic Authentication</option>
                                <option value="custom">Custom</option>
                                <option value="none">No Authentication</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">API Key</label>
                            <input type="password" name="credentials[api_key]" autocomplete="new-password"
                                   placeholder="Enter API key"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">API Secret</label>
                            <input type="password" name="credentials[api_secret]" autocomplete="new-password"
                                   placeholder="Enter API secret"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">Public Key</label>
                            <input type="password" name="credentials[public_key]" autocomplete="new-password"
                                   placeholder="Enter public key"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">VTpass E-PIN Business Phone</label>
                            <input type="tel" name="credentials[epin_phone]" autocomplete="off"
                                   placeholder="e.g. 08012345678 or +2348012345678"
                                   inputmode="tel"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">Description</label>
                            <textarea name="description" rows="3" placeholder="Describe this provider and its services..."
                                      class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"></textarea>
                        </div>

                    </div>

                    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-800">
                        <strong>Security notice:</strong>
                        Credentials are stored encrypted. New providers are registered disabled.
                        Registering a provider does not automatically connect it to live transactions.
                    </div>

                    <div class="mt-6 flex flex-col-reverse justify-end gap-3 sm:flex-row">
                        <button type="button"
                                onclick="document.getElementById('addProviderModal').classList.add('hidden')"
                                class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                            Cancel
                        </button>

                        <button type="submit"
                                class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 hover:bg-indigo-700">
                            Register Provider
                        </button>
                    </div>

                </form>
            </div>

        </div>
    </div>

</div>
@endsection
