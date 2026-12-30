@extends('layouts.admin')

@section('title', 'Airtime Pricing | BHK DataSelling')
@section('page-title', 'Airtime Pricing')

@section('content')
<div class="min-h-screen bg-slate-50 py-8">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">Airtime Pricing</h1>
                <p class="mt-1 text-sm text-slate-500">Set the customer discount and availability for each network.</p>
            </div>
            <a href="{{ route('admin.airtime.index') }}"
               class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                Back to Transactions
            </a>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.airtime.pricing.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach($networkRows as $row)
                    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <div class="mb-5 flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">{{ $row['network'] }}</h2>
                                <p class="text-xs text-slate-500">AccessVTU network ID: {{ $row['network_code'] }}</p>
                            </div>
                            <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">Airtime</span>
                        </div>

                        <label for="discount_{{ $row['network_code'] }}" class="mb-2 block text-sm font-semibold text-slate-700">
                            Customer discount (%)
                        </label>
                        <div class="relative">
                            <input
                                id="discount_{{ $row['network_code'] }}"
                                type="number"
                                name="pricing[{{ $row['network'] }}][discount_rate]"
                                min="0" max="99.99" step="0.01" required
                                value="{{ old('pricing.' . $row['network'] . '.discount_rate', $row['discount_rate']) }}"
                                class="w-full rounded-xl border-slate-300 pr-12 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-500">%</span>
                        </div>

                        <label class="mt-5 flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-200 p-4">
                            <span>
                                <span class="block text-sm font-semibold text-slate-800">Enable {{ $row['network'] }} Airtime</span>
                                <span class="mt-1 block text-xs text-slate-500">Allow customers and agents to purchase this network.</span>
                            </span>
                            <input
                                type="checkbox"
                                name="pricing[{{ $row['network'] }}][status]"
                                value="1"
                                class="h-5 w-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                @checked(old('pricing.' . $row['network'] . '.status', $row['status']))
                            >
                        </label>
                    </section>
                @endforeach
            </div>

            <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm leading-6 text-amber-900">
                    AccessVTU is the only provider authorised for new Airtime purchases. Network IDs are MTN 1, Airtel 2, Glo 3 and 9mobile 4.
                </p>
                <button type="submit" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white hover:bg-indigo-700">
                    Save all network pricing
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
