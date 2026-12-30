@extends('layouts.admin')

@section('title', 'Voucher Print Templates | BHK DataSelling')
@section('page-title', 'Voucher Print Templates')
@section('description', 'Configure the appearance of printed data voucher cards.')

@section('content')
<div class="min-h-screen bg-slate-50">
    <main class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Voucher Print Templates</h1>
                <p class="mt-1 text-sm text-slate-500">Manage branding and card display options. Printing remains fixed at 40 cards per A4 sheet.</p>
            </div>
            <a href="{{ route('admin.data-vouchers.inventory.index') }}"
               class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Back to inventory
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-semibold">Please correct the following:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold text-slate-900">Create a print template</h2>
            <p class="mt-1 text-sm text-slate-500">Configure card branding and optional internal BHK DataSelling redemption details. Supplier cards retain their existing layout.</p>

            <form method="POST" action="{{ route('admin.data-vouchers.print-templates.store') }}" class="mt-5 space-y-5">
                @csrf
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">Template name *</label>
                        <input name="name" value="{{ old('name') }}" required maxlength="150"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">Paper size</label>
                        <input type="text" value="A4 portrait (40 cards per sheet)" disabled
                               class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3 py-2.5 text-sm text-slate-600">
                        <input type="hidden" name="paper_size" value="A4">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">Business name on card</label>
                        <input name="brand_name" value="{{ old('brand_name') }}" maxlength="100"
                               placeholder="{{ config('app.name') }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">Footer text (optional)</label>
                        <input name="footer_text" value="{{ old('footer_text') }}" maxlength="300"
                               placeholder="Optional short business message"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">WhatsApp contact number (internal vouchers)</label>
                        <input name="whatsapp_number" value="{{ old('whatsapp_number') }}" maxlength="25"
                               placeholder="e.g. 08012345678 or +2348012345678"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">Redemption instructions (internal vouchers)</label>
                        <input name="redemption_instructions" value="{{ old('redemption_instructions') }}" maxlength="180"
                               placeholder="Example: Send your PIN and recipient phone number to our WhatsApp."
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700">Accent colour</label>
                        <input type="color" name="accent_color" value="{{ old('accent_color', '#ffffff') }}" required
                               class="h-11 w-full rounded-xl border border-slate-300 bg-white p-1">
                        <p class="mt-1 text-xs text-slate-500">Used for small template accents; network card colours remain unchanged.</p>
                    </div>
                </div>

                <input type="hidden" name="columns" value="4">

                <div class="flex flex-wrap gap-5">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="show_serial" value="1" checked class="rounded border-slate-300">
                        Show serial number when available
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="show_selling_price" value="1" @checked(old('show_selling_price')) class="rounded border-slate-300">
                        Show selling price on internal vouchers
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_default" value="1" class="rounded border-slate-300">
                        Set as default template
                    </label>
                </div>

                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                    Create template
                </button>
            </form>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Saved templates</h2>
                <p class="mt-1 text-sm text-slate-500">Existing print jobs retain their original template snapshot.</p>
            </div>

            @forelse($templates as $template)
                @php($settings = $template->layout_settings ?? [])
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold text-slate-900">{{ $template->name }}</h3>
                                @if($template->is_default)
                                    <span class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700">Default</span>
                                @endif
                                @if(!$template->is_active)
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Inactive</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $template->paper_size }} · {{ number_format($template->jobs_count) }} print jobs
                                @if($template->creator) · Created by {{ $template->creator->name }} @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($template->is_active && !$template->is_default)
                                <form method="POST" action="{{ route('admin.data-vouchers.print-templates.default', $template) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">
                                        Make default
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.data-vouchers.print-templates.toggle', $template) }}">
                                @csrf
                                @method('PATCH')
                                <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    {{ $template->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </div>
                    </div>

                    <details class="mt-5 border-t border-slate-100 pt-4">
                        <summary class="cursor-pointer text-sm font-semibold text-indigo-700">Edit template settings</summary>
                        <form method="POST" action="{{ route('admin.data-vouchers.print-templates.update', $template) }}" class="mt-4 space-y-4">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">Template name</label>
                                    <input name="name" value="{{ $template->name }}" required maxlength="150"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">Paper size</label>
                                    <input value="A4 portrait (40 cards per sheet)" disabled
                                           class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm">
                                    <input type="hidden" name="paper_size" value="A4">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">Business name</label>
                                    <input name="brand_name" value="{{ data_get($settings, 'brand_name') }}" maxlength="100"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">Footer text</label>
                                    <input name="footer_text" value="{{ data_get($settings, 'footer_text') }}" maxlength="300"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">WhatsApp contact number (internal vouchers)</label>
                                    <input name="whatsapp_number" value="{{ data_get($settings, 'whatsapp_number') }}" maxlength="25"
                                           placeholder="e.g. 08012345678 or +2348012345678"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">Redemption instructions (internal vouchers)</label>
                                    <input name="redemption_instructions" value="{{ data_get($settings, 'redemption_instructions') }}" maxlength="180"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">Accent colour</label>
                                    <input type="color" name="accent_color" value="{{ data_get($settings, 'accent_color', '#ffffff') }}"
                                           class="h-10 w-full rounded-lg border border-slate-300 bg-white p-1">
                                </div>
                            </div>

                            <input type="hidden" name="columns" value="4">
                            <div class="flex flex-wrap gap-5">
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="show_serial" value="1" @checked(data_get($settings, 'show_serial', true)) class="rounded border-slate-300">
                                    Show serial number when available
                                </label>
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="show_selling_price" value="1" @checked(data_get($settings, 'show_selling_price', false)) class="rounded border-slate-300">
                                    Show selling price on internal vouchers
                                </label>
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="is_default" value="1" @checked($template->is_default) class="rounded border-slate-300">
                                    Set as default
                                </label>
                            </div>
                            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">
                                Save changes
                            </button>
                        </form>
                    </details>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                    No print templates have been created yet. Create one above to configure your voucher cards.
                </div>
            @endforelse

            <div>{{ $templates->links() }}</div>
        </section>
    </main>
</div>
@endsection
