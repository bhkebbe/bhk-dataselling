@extends('layouts.admin')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Bulk Data Plan Pricing</h1>
            <p class="mt-1 text-sm text-slate-500">
                Calculate and preview selling prices before applying them.
            </p>
        </div>
        <a href="{{ route('admin.data-plans.index') }}"
           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Back to Data Plans
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-bold text-slate-900">1. Pricing rules</h2>
        <p class="mt-1 text-sm text-slate-500">
            Select one provider. You may optionally restrict the operation to one network.
        </p>

        <form method="GET" action="{{ route('admin.data-plans.bulk-pricing') }}"
              class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <label for="provider" class="mb-1 block text-sm font-semibold text-slate-700">Provider</label>
                <select id="provider" name="provider" required
                        class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Select provider</option>
                    @foreach($providers as $item)
                        <option value="{{ $item }}" @selected(($validated['provider'] ?? '') === $item)>
                            {{ strtoupper($item) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="network" class="mb-1 block text-sm font-semibold text-slate-700">Network</label>
                <select id="network" name="network" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">All networks</option>
                    @foreach($networks as $item)
                        <option value="{{ $item }}" @selected(($validated['network'] ?? '') === $item)>
                            {{ $item }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="pricing_mode" class="mb-1 block text-sm font-semibold text-slate-700">Pricing method</label>
                <select id="pricing_mode" name="pricing_mode" required
                        class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="percentage" @selected(($validated['pricing_mode'] ?? 'percentage') === 'percentage')>
                        Percentage markup (%)
                    </option>
                    <option value="fixed" @selected(($validated['pricing_mode'] ?? '') === 'fixed')>
                        Fixed profit (₦)
                    </option>
                </select>
            </div>

            <div>
                <label for="pricing_value" class="mb-1 block text-sm font-semibold text-slate-700">
                    Markup / Profit value
                </label>
                <input id="pricing_value" name="pricing_value" type="number"
                       min="0.01" max="100000" step="0.01" required
                       value="{{ $validated['pricing_value'] ?? '' }}"
                       placeholder="e.g. 10"
                       class="w-full rounded-lg border-slate-300 text-sm">
            </div>

            <div class="md:col-span-2 xl:col-span-4">
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Preview Prices
                </button>
            </div>
        </form>
    </section>

    @if($plans->isNotEmpty())
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">2. Pricing preview</h2>
                    <p class="text-sm text-slate-500">
                        {{ $plans->count() }} plans matched. No changes have been saved yet.
                    </p>
                </div>
                <div class="text-sm font-semibold text-slate-700">
                    Expected gross profit:
                    <span class="text-green-700">
                        ₦{{ number_format($plans->sum('expected_gross_profit'), 2) }}
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Network / Plan</th>
                            <th class="px-4 py-3">Provider Cost</th>
                            <th class="px-4 py-3">Current Selling</th>
                            <th class="px-4 py-3">New Selling</th>
                            <th class="px-4 py-3">Expected Gross Profit</th>
                            <th class="px-4 py-3">Current Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($plans as $plan)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800">{{ $plan['network'] }}</div>
                                    <div class="text-xs text-slate-500">{{ $plan['plan_name'] }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">₦{{ number_format($plan['provider_price'], 2) }}</td>
                                <td class="whitespace-nowrap px-4 py-3">₦{{ number_format($plan['current_selling_price'], 2) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-bold text-blue-700">₦{{ number_format($plan['new_selling_price'], 2) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-green-700">₦{{ number_format($plan['expected_gross_profit'], 2) }}</td>
                                <td class="px-4 py-3">{{ ucfirst($plan['status']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 bg-slate-50 p-5">
                <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                    Applying these prices changes selling prices and recalculates commission amounts.
                    Provider costs and current plan statuses are preserved. This does not activate plans.
                </div>

                <form method="POST" action="{{ route('admin.data-plans.apply-bulk-pricing') }}"
                      onsubmit="return confirm('Apply the displayed pricing rule to all matching plans? This will update their selling prices and commission amounts.');">
                    @csrf
                    <input type="hidden" name="provider" value="{{ $validated['provider'] }}">
                    <input type="hidden" name="network" value="{{ $validated['network'] ?? '' }}">
                    <input type="hidden" name="pricing_mode" value="{{ $validated['pricing_mode'] }}">
                    <input type="hidden" name="pricing_value" value="{{ $validated['pricing_value'] }}">

                    <label class="mb-4 flex items-start gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="confirm" value="1" required class="mt-1 rounded border-slate-300">
                        <span>I have reviewed the preview and authorize applying these prices to all matching plans.</span>
                    </label>

                    <button type="submit"
                            class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-700">
                        Apply Bulk Pricing to {{ $plans->count() }} Plans
                    </button>
                </form>
            </div>
        </section>
    @elseif(!empty($validated['provider']))
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
            No matching plans with a positive provider price were found for the selected filters.
        </div>
    @endif
</div>
@endsection
