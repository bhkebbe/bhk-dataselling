@extends('layouts.admin')

@section('content')
@php($editing = $examType->exists)

<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <div class="flex items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-900">Dashboard</a>
            <i data-lucide="chevron-right" class="h-4 w-4"></i>
            <a href="{{ route('admin.epin-exam-types.index') }}" class="hover:text-slate-900">Examination Types</a>
            <i data-lucide="chevron-right" class="h-4 w-4"></i>
            <span>{{ $editing ? 'Edit' : 'Create' }}</span>
        </div>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ $editing ? 'Edit Examination Type' : 'Add Examination Type' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Configure an examination body for your E-PIN catalogue.</p>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold">Please correct these errors:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-200 px-6 py-5">
            <div class="rounded-lg bg-slate-100 p-3"><i data-lucide="graduation-cap" class="h-5 w-5 text-slate-700"></i></div>
            <div>
                <h2 class="font-semibold text-slate-900">Examination information</h2>
                <p class="text-sm text-slate-500">The system generates the unique code automatically.</p>
            </div>
        </div>

        <form method="POST" action="{{ $editing ? route('admin.epin-exam-types.update', $examType) : route('admin.epin-exam-types.store') }}">
            @csrf
            @if($editing) @method('PUT') @endif

            <div class="space-y-5 p-6">
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">Examination name</label>
                    <input id="name" name="name" value="{{ old('name', $examType->name) }}" required maxlength="100"
                           placeholder="e.g. WAEC"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200">
                </div>

                <div>
                    <label for="description" class="mb-2 block text-sm font-semibold text-slate-700">Description <span class="font-normal text-slate-400">(optional)</span></label>
                    <textarea id="description" name="description" rows="4" maxlength="2000"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200"
                              placeholder="Describe this examination type">{{ old('description', $examType->description) }}</textarea>
                </div>

                <div>
                    <label for="sort_order" class="mb-2 block text-sm font-semibold text-slate-700">Display order</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" max="9999"
                           value="{{ old('sort_order', $examType->sort_order ?? 0) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Lower numbers appear first.</p>
                </div>

                <label class="flex items-center gap-3 rounded-lg border border-slate-200 p-4">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $editing ? $examType->is_active : true) ? 'checked' : '' }}
                           class="h-4 w-4 rounded border-slate-300 text-slate-900">
                    <span><span class="block text-sm font-semibold text-slate-800">Active</span><span class="text-xs text-slate-500">Allow this type to be selected for new products.</span></span>
                </label>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.epin-exam-types.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-100">Cancel</a>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                    <i data-lucide="save" class="h-4 w-4"></i>{{ $editing ? 'Save Changes' : 'Create Examination Type' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
