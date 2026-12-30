<footer class="bg-slate-950 text-slate-300">

    {{-- Main Footer --}}
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">

        <div class="grid grid-cols-1 gap-10 md:grid-cols-2 lg:grid-cols-4">

            {{-- =====================================================
                 BRAND / ABOUT
            ====================================================== --}}

            <div>

                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center gap-3"
                >

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg">
                       <img
                src="{{ asset('images/sslogo.jpeg') }}"
                alt="BHK DataSellingD Logo"
                class="h-11 w-11 rounded-xl object-cover shadow-sm"
            > </div>

                    <div>
                        <span class="block text-xl font-bold text-white">
                            ssahmad
                        </span>

                        <span class="block text-xs font-medium text-indigo-400">
                            VIRTUAL TOP-UP
                        </span>
                    </div>

                </a>


                <p class="mt-5 max-w-sm text-sm leading-6 text-slate-400">

                    ssahmad.com.ng is a virtual top-up platform owned and
                    operated by ssahmad Technologies (BN 200000).
                    We provide reliable airtime, data, electricity,
                    cable TV, EPIN and airtime-to-cash services.

                </p>


                {{-- Trust Badge --}}

                <div class="mt-6 inline-flex items-center gap-2 rounded-xl border border-slate-800 bg-slate-900 px-4 py-3">

                    <i
                        data-lucide="shield-check"
                        class="h-5 w-5 text-green-400"
                    ></i>

                    <div>

                        <p class="text-xs font-semibold text-white">
                            Secure & Reliable
                        </p>

                        <p class="text-xs text-slate-500">
                            Fast digital services
                        </p>

                    </div>

                </div>

            </div>


            {{-- =====================================================
                 SERVICES
            ====================================================== --}}

            <div>

                <h3 class="mb-5 text-sm font-bold uppercase tracking-wider text-white">
                    Services
                </h3>

                <ul class="space-y-3">

                    <li>
                        <a
                            href="{{ route('airtime') }}"
                            class="group flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            <i data-lucide="phone" class="h-4 w-4 text-slate-600 transition group-hover:text-indigo-400"></i>
                            Airtime
                        </a>
                    </li>


                    <li>
                        <a
                            href="{{ route('data') }}"
                            class="group flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            <i data-lucide="wifi" class="h-4 w-4 text-slate-600 transition group-hover:text-indigo-400"></i>
                            Data
                        </a>
                    </li>


                    <li>
                        <a
                            href="{{ route('cable') }}"
                            class="group flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            <i data-lucide="tv" class="h-4 w-4 text-slate-600 transition group-hover:text-indigo-400"></i>
                            Cable TV
                        </a>
                    </li>


                    <li>
                        <a
                            href="{{ route('electricity') }}"
                            class="group flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            <i data-lucide="lightbulb" class="h-4 w-4 text-slate-600 transition group-hover:text-indigo-400"></i>
                            Electricity
                        </a>
                    </li>


                    <li>
                        <a
                            href="{{ route('epins') }}"
                            class="group flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            <i data-lucide="ticket" class="h-4 w-4 text-slate-600 transition group-hover:text-indigo-400"></i>
                            EPINs
                        </a>
                    </li>


                    <li>
                        <a
                            href="{{ route('airtime-to-cash') }}"
                            class="group flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            <i data-lucide="arrow-left-right" class="h-4 w-4 text-slate-600 transition group-hover:text-indigo-400"></i>
                            Airtime to Cash
                        </a>
                    </li>

                </ul>

            </div>


            {{-- =====================================================
                 COMPANY / RESOURCES
            ====================================================== --}}

            <div>

                <h3 class="mb-5 text-sm font-bold uppercase tracking-wider text-white">
                    Company
                </h3>

                <ul class="space-y-3">

                    <li>
                        <a
                            href="{{ route('about') }}"
                            class="flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            About Us
                        </a>
                    </li>


                    <li>
                        <a
                            href="{{ route('pricing') }}"
                            class="flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            Pricing
                        </a>
                    </li>


                    <li>
                        <a
                            href="{{ route('api') }}"
                            class="flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            API Documentation
                        </a>
                    </li>


                    <li>
                        <a
                            href="{{ route('contact') }}"
                            class="flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            Contact Us
                        </a>
                    </li>


                    <li>
                        <a
                            href="{{ route('terms') }}"
                            class="flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            Terms & Conditions
                        </a>
                    </li>


                    <li>
                        <a
                            href="{{ route('privacy') }}"
                            class="flex items-center gap-2 text-sm transition hover:text-indigo-400"
                        >
                            Privacy Policy
                        </a>
                    </li>

                </ul>

            </div>


            {{-- =====================================================
                 CONTACT / SOCIAL
            ====================================================== --}}

            <div>

                <h3 class="mb-5 text-sm font-bold uppercase tracking-wider text-white">
                    Contact Us
                </h3>


                {{-- Address --}}

                <div class="mb-4 flex items-start gap-3">

                    <i
                        data-lucide="map-pin"
                        class="mt-0.5 h-5 w-5 shrink-0 text-indigo-400"
                    ></i>

                    <p class="text-sm leading-6 text-slate-400">
                        Sabuwar Kasuwa Area,<br>
                        Tambuwal, Gudu, Kebbe,<br>
                        Sokoto, Nigeria.
                    </p>

                </div>


                {{-- Phone --}}

                <a
                    href="tel:+2348033334353"
                    class="mb-4 flex items-center gap-3 text-sm text-slate-400 transition hover:text-indigo-400"
                >

                    <i
                        data-lucide="phone"
                        class="h-5 w-5 text-indigo-400"
                    ></i>

                    +234 803 333 4353

                </a>


                {{-- Email --}}

                <a
                    href="mailto:support@ssahmad.com.ng"
                    class="mb-5 flex items-center gap-3 text-sm text-slate-400 transition hover:text-indigo-400"
                >

                    <i
                        data-lucide="mail"
                        class="h-5 w-5 text-indigo-400"
                    ></i>

                    support@ssahmad.com.ng

                </a>


                {{-- Working Hours --}}

                <div class="mb-6 flex items-start gap-3">

                    <i
                        data-lucide="clock"
                        class="mt-0.5 h-5 w-5 text-indigo-400"
                    ></i>

                    <div>

                        <p class="text-sm font-medium text-white">
                            Working Hours
                        </p>

                        <p class="mt-1 text-sm text-slate-400">
                            Mon - Sat · 9:00 AM - 5:00 PM
                        </p>

                    </div>

                </div>


                {{-- Social Media --}}

                <div>

                    <p class="mb-3 text-sm font-semibold text-white">
                        Follow Us
                    </p>

                    <div class="flex flex-wrap gap-2">

                        <a
                            href="#"
                            aria-label="Facebook"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-800 bg-slate-900 text-slate-400 transition hover:border-indigo-500 hover:bg-indigo-600 hover:text-white"
                        >
                            <i data-lucide="facebook" class="h-4 w-4"></i>
                        </a>


                        <a
                            href="#"
                            aria-label="Twitter"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-800 bg-slate-900 text-slate-400 transition hover:border-indigo-500 hover:bg-indigo-600 hover:text-white"
                        >
                            <i data-lucide="twitter" class="h-4 w-4"></i>
                        </a>


                        <a
                            href="#"
                            aria-label="Instagram"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-800 bg-slate-900 text-slate-400 transition hover:border-indigo-500 hover:bg-indigo-600 hover:text-white"
                        >
                            <i data-lucide="instagram" class="h-4 w-4"></i>
                        </a>


                        <a
                            href="#"
                            aria-label="TikTok"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-800 bg-slate-900 text-slate-400 transition hover:border-indigo-500 hover:bg-indigo-600 hover:text-white"
                        >
                            <i data-lucide="music-2" class="h-4 w-4"></i>
                        </a>


                        <a
                            href="https://wa.me/2348033334353"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="WhatsApp"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-800 bg-slate-900 text-slate-400 transition hover:border-green-500 hover:bg-green-600 hover:text-white"
                        >
                            <i data-lucide="message-circle" class="h-4 w-4"></i>
                        </a>


                        <a
                            href="#"
                            aria-label="Telegram"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-800 bg-slate-900 text-slate-400 transition hover:border-indigo-500 hover:bg-indigo-600 hover:text-white"
                        >
                            <i data-lucide="send" class="h-4 w-4"></i>
                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>


    {{-- =============================================================
         BOTTOM BAR
    ============================================================= --}}

    <div class="border-t border-slate-800">

        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-6 text-center sm:px-6 md:flex-row md:text-left lg:px-8">

            <p class="text-sm text-slate-500">

                © {{ date('Y') }} ssahmad.com.ng.
                All Rights Reserved.

            </p>


            <div class="flex items-center gap-4 text-sm">

                <a
                    href="{{ route('terms') }}"
                    class="text-slate-500 transition hover:text-white"
                >
                    Terms & Conditions
                </a>

                <span class="text-slate-700">|</span>

                <a
                    href="{{ route('privacy') }}"
                    class="text-slate-500 transition hover:text-white"
                >
                    Privacy Policy
                </a>

            </div>

        </div>

    </div>

</footer>


{{-- =============================================================
     LUCIDE ICONS
============================================================= --}}

<script>
    document.addEventListener('DOMContentLoaded', function () {

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

    });
</script>