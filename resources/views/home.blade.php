@extends('layouts.app')

@section('title', 'Home | BHK DataSelling')

@section('description', 'Fast and reliable airtime, data, cable TV, electricity and digital services.')

@section('content')

{{-- =========================================================
     HERO
========================================================= --}}

<section class="relative overflow-hidden bg-white">

    <div class="absolute inset-0 -z-10">

        <div class="absolute left-1/2 top-0 h-[500px] w-[500px] -translate-x-1/2 rounded-full bg-blue-100/60 blur-3xl"></div>

    </div>

    <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 sm:py-28 lg:px-8">

        <div class="mx-auto max-w-4xl text-center">

            <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-4 py-2 text-sm font-medium text-blue-700">

                <i data-lucide="sparkles" class="h-4 w-4"></i>

                Simple. Fast. Reliable.

            </div>


            <h1 class="text-4xl font-black tracking-tight text-slate-900 sm:text-5xl lg:text-7xl">

                All Your Digital Services

                <span class="text-blue-600">
                    In One Place
                </span>

            </h1>


            <p class="mx-auto mt-6 max-w-2xl text-base leading-7 text-slate-600 sm:text-lg">

                Buy airtime and data, pay electricity and cable TV bills,
                purchase EPINs and access powerful digital services from one
                secure platform.

            </p>


            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">

                <a
                    href="{{ route('register') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700"
                >

                    Get Started

                    <i data-lucide="arrow-right" class="h-4 w-4"></i>

                </a>


                <a
                    href="{{ url('/pricing') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-3.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50"
                >

                    View Pricing

                    <i data-lucide="tag" class="h-4 w-4"></i>

                </a>

            </div>

        </div>

    </div>

</section>


{{-- =========================================================
     SERVICES
========================================================= --}}

<section class="bg-slate-50 py-20">

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        <div class="mx-auto max-w-2xl text-center">

            <span class="text-sm font-bold uppercase tracking-wider text-blue-600">
                Our Services
            </span>

            <h2 class="mt-3 text-3xl font-black text-slate-900 sm:text-4xl">
                Everything you need
            </h2>

            <p class="mt-4 text-slate-600">
                Access essential digital services quickly and securely.
            </p>

        </div>

        <div class="mt-12 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">

            <x-service-card
                icon="smartphone"
                title="Airtime"
                description="Recharge any supported network quickly and securely."
                url="{{ url('/airtime') }}"
            />

            <x-service-card
                icon="wifi"
                title="Data"
                description="Buy affordable data plans for all supported networks."
                url="{{ url('/data') }}"
            />

            <x-service-card
                icon="tv"
                title="Cable TV"
                description="Pay your cable subscription without stress."
                url="{{ url('/cable') }}"
            />

            <x-service-card
                icon="zap"
                title="Electricity"
                description="Pay electricity bills and receive your token quickly."
                url="{{ url('/electricity') }}"
            />

            <x-service-card
                icon="ticket"
                title="EPINs"
                description="Purchase educational and digital examination PINs."
                url="{{ url('/epins') }}"
            />

            <x-service-card
                icon="refresh-cw"
                title="Airtime to Cash"
                description="Convert eligible airtime into cash through our platform."
                url="{{ url('/airtime-to-cash') }}"
            />

            <x-service-card
                icon="code-2"
                title="API"
                description="Connect your applications to our digital services."
                url="{{ url('/api') }}"
            />

        </div>

    </div>

</section>

{{-- =========================================================
     HOW IT WORKS
========================================================= --}}

<section class="bg-white py-20">

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        <div class="text-center">

            <span class="text-sm font-bold uppercase tracking-wider text-blue-600">
                How It Works
            </span>

            <h2 class="mt-3 text-3xl font-black text-slate-900 sm:text-4xl">
                Get started in three simple steps
            </h2>

        </div>


        <div class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-3">

            <div class="rounded-2xl border border-slate-200 bg-white p-7 text-center shadow-sm">

                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-lg font-black text-white">
                    1
                </div>

                <h3 class="mt-5 text-xl font-bold">
                    Create an account
                </h3>

                <p class="mt-3 text-sm leading-6 text-slate-500">
                    Register for a secure account in just a few moments.
                </p>

            </div>


            <div class="rounded-2xl border border-slate-200 bg-white p-7 text-center shadow-sm">

                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-lg font-black text-white">
                    2
                </div>

                <h3 class="mt-5 text-xl font-bold">
                    Fund your wallet
                </h3>

                <p class="mt-3 text-sm leading-6 text-slate-500">
                    Add money to your wallet using an available payment method.
                </p>

            </div>


            <div class="rounded-2xl border border-slate-200 bg-white p-7 text-center shadow-sm">

                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-blue-600 text-lg font-black text-white">
                    3
                </div>

                <h3 class="mt-5 text-xl font-bold">
                    Buy any service
                </h3>

                <p class="mt-3 text-sm leading-6 text-slate-500">
                    Choose a service, complete your transaction and receive confirmation.
                </p>

            </div>

        </div>

    </div>

</section>


{{-- =========================================================
     CTA
========================================================= --}}

<section class="bg-blue-600 py-20">

    <div class="mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8">

        <i
            data-lucide="rocket"
            class="mx-auto h-12 w-12 text-white"
        ></i>

        <h2 class="mt-6 text-3xl font-black text-white sm:text-4xl">
            Ready to get started?
        </h2>

        <p class="mx-auto mt-4 max-w-xl text-blue-100">
            Join our platform and enjoy fast, convenient and reliable digital services.
        </p>

        <a
            href="{{ route('register') }}"
            class="mt-8 inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3.5 text-sm font-bold text-blue-600 shadow-lg transition hover:bg-blue-50"
        >

            Create your account

            <i data-lucide="arrow-right" class="h-4 w-4"></i>

        </a>

    </div>

</section>

@endsection