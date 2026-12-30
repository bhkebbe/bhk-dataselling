@props([
    'icon',
    'title',
    'description',
    'url' => '#',
])

<a
    href="{{ $url }}"
    class="group rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-blue-200 hover:shadow-lg"
>

    <div
        class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-600 group-hover:text-white"
    >
        <i
            data-lucide="{{ $icon }}"
            class="h-6 w-6"
        ></i>
    </div>

    <h3 class="mt-5 text-lg font-bold text-slate-900">
        {{ $title }}
    </h3>

    <p class="mt-2 text-sm leading-6 text-slate-500">
        {{ $description }}
    </p>

    <div class="mt-5 flex items-center gap-2 text-sm font-semibold text-blue-600">

        Get started

        <i
            data-lucide="arrow-right"
            class="h-4 w-4 transition group-hover:translate-x-1"
        ></i>

    </div>

</a>