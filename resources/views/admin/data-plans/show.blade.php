@extends('layouts.admin')

@section('title', 'View Data Plan | BHK DataSelling')

@section('page-title', 'Data Plan Details - Admin')

@section('description', 'View complete information about a data plan.')

@section('content')

<div class="w-full">

    <div class="mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>

                <div class="mb-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">

                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="transition hover:text-indigo-600"
                    >
                        Dashboard
                    </a>

                    <i data-lucide="chevron-right" class="h-4 w-4"></i>

                    <a
                        href="{{ route('admin.data-plans.index') }}"
                        class="transition hover:text-indigo-600"
                    >
                        Data Plans
                    </a>

                    <i data-lucide="chevron-right" class="h-4 w-4"></i>

                    <span class="text-slate-700">
                        View Plan
                    </span>

                </div>

                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Data Plan Details
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    {{ $dataPlan->plan_name }}
                </p>

            </div>

            <div class="flex flex-col gap-2 sm:flex-row">

                <a
                    href="{{ route('admin.data-plans.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    Back
                </a>

                <a
                    href="{{ route('admin.data-plans.edit', $dataPlan) }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                >
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Plan
                </a>

            </div>

        </div>
    </div>


    <div class="w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 bg-slate-50 px-6 py-6">

            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">

                <div class="flex items-center gap-4">

                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-indigo-100">
                        <i
                            data-lucide="database"
                            class="h-7 w-7 text-indigo-600"
                        ></i>
                    </div>

                    <div>

                        <h2 class="text-xl font-bold text-slate-900">
                            {{ $dataPlan->plan_name }}
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            {{ $dataPlan->network }} · {{ $dataPlan->provider }}
                        </p>

                    </div>

                </div>


                @if ($dataPlan->status === 'active')

                    <span class="inline-flex w-fit items-center gap-2 rounded-full bg-emerald-100 px-4 py-2 text-xs font-semibold text-emerald-700">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Active
                    </span>

                @else

                    <span class="inline-flex w-fit items-center gap-2 rounded-full bg-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">
                        <span class="h-2 w-2 rounded-full bg-slate-400"></span>
                        Inactive
                    </span>

                @endif

            </div>

        </div>


        <div class="p-6">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Provider
                    </p>
                    <p class="mt-2 text-base font-semibold text-slate-900">
                        {{ $dataPlan->provider }}
                    </p>
                </div>


                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Variation ID
                    </p>
                    <p class="mt-2 break-all font-mono text-sm font-semibold text-slate-900">
                        {{ $dataPlan->variation_id }}
                    </p>
                </div>


                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Network
                    </p>
                    <p class="mt-2 text-base font-semibold text-slate-900">
                        {{ $dataPlan->network }}
                    </p>
                </div>


                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Network Code
                    </p>
                    <p class="mt-2 font-mono text-sm font-semibold text-slate-900">
                        {{ $dataPlan->network_code }}
                    </p>
                </div>


                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Provider Price
                    </p>
                    <p class="mt-2 text-lg font-bold text-slate-900">
                        ₦{{ number_format((float) $dataPlan->provider_price, 2) }}
                    </p>
                </div>


                <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-indigo-600">
                        Selling Price
                    </p>
                    <p class="mt-2 text-lg font-bold text-indigo-700">
                        ₦{{ number_format((float) $dataPlan->selling_price, 2) }}
                    </p>
                </div>


                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-amber-600">
                        Commission Rate
                    </p>
                    <p class="mt-2 text-lg font-bold text-amber-700">
                        {{ number_format((float) $dataPlan->commission_rate, 2) }}%
                    </p>
                </div>


                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-emerald-600">
                        Commission Amount
                    </p>
                    <p class="mt-2 text-lg font-bold text-emerald-700">
                        ₦{{ number_format((float) $dataPlan->commission_amount, 2) }}
                    </p>
                </div>


                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Availability
                    </p>
                    <p class="mt-2 text-base font-semibold text-slate-900">
                        {{ $dataPlan->availability ?: 'Not specified' }}
                    </p>
                </div>

            </div>


            <div class="mt-6 rounded-2xl border border-slate-200">

                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">
                        Plan Metadata
                    </h3>
                </div>

                <div class="grid grid-cols-1 divide-y divide-slate-200 sm:grid-cols-2 sm:divide-x sm:divide-y-0">

                    <div class="p-5">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Created
                        </p>
                        <p class="mt-2 text-sm font-semibold text-slate-900">
                            {{ $dataPlan->created_at?->format('d M Y, h:i A') }}
                        </p>
                    </div>

                    <div class="p-5">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Last Updated
                        </p>
                        <p class="mt-2 text-sm font-semibold text-slate-900">
                            {{ $dataPlan->updated_at?->format('d M Y, h:i A') }}
                        </p>
                    </div>

                </div>

            </div>


            <div class="mt-6 border-t border-slate-200 pt-6">

                <form
                    method="POST"
                    action="{{ route('admin.data-plans.destroy', $dataPlan) }}"
                    onsubmit="return confirm('Are you sure you want to delete this data plan? This action cannot be undone.');"
                >

                    @csrf
                    @method('DELETE')

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-5 py-3 text-sm font-semibold text-red-600 transition hover:bg-red-100"
                    >
                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                        Delete Data Plan
                    </button>

                </form>

            </div>

        </div>

    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>
@endpush

@endsection