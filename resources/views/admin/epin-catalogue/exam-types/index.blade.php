@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-900">Dashboard</a>
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                <span>Examination Types</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">Examination Types</h1>
            <p class="mt-1 text-sm text-slate-500">Manage the examination bodies available in your E-PIN catalogue.</p>
        </div>

        <a href="{{ route('admin.epin-exam-types.create') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Add Examination Type
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total records</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $examTypes->total() }}</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-5">
            <p class="text-sm text-emerald-700">Active on this page</p>
            <p class="mt-2 text-2xl font-bold text-emerald-900">{{ $examTypes->getCollection()->where('is_active', true)->whereNull('archived_at')->count() }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Archived on this page</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $examTypes->getCollection()->whereNotNull('archived_at')->count() }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Examination catalogue</h2>
            <p class="mt-1 text-sm text-slate-500">Examination types referenced by existing products are retained.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Examination</th>
                        <th class="px-5 py-3">Code</th>
                        <th class="px-5 py-3">Products</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($examTypes as $examType)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-900">{{ $examType->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $examType->description ?: 'No description' }}</p>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-600">{{ $examType->code }}</td>
                            <td class="px-5 py-4 text-slate-700">{{ $examType->products_count }}</td>
                            <td class="px-5 py-4">
                                @if($examType->archived_at)
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Archived</span>
                                @elseif($examType->is_active)
                                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Active</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">Inactive</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    @if(!$examType->archived_at)
                                        <a href="{{ route('admin.epin-exam-types.edit', $examType) }}"
                                           class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-100"
                                           title="Edit">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.epin-exam-types.toggle', $examType) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-100" title="{{ $examType->is_active ? 'Deactivate' : 'Activate' }}">
                                                <i data-lucide="{{ $examType->is_active ? 'toggle-right' : 'toggle-left' }}" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                        @if($examType->products_count === 0)
                                            <form method="POST" action="{{ route('admin.epin-exam-types.archive', $examType) }}" onsubmit="return confirm('Archive this examination type? This action cannot be reversed from this screen.')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg border border-red-200 p-2 text-red-600 hover:bg-red-50" title="Archive">
                                                    <i data-lucide="archive" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">No actions</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-slate-500">No examination types found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-5 py-4">{{ $examTypes->links() }}</div>
    </div>
</div>
@endsection
