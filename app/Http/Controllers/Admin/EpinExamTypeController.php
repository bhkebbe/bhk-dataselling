<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EpinExamType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EpinExamTypeController extends Controller
{
    public function index(): View
    {
        $examTypes = EpinExamType::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.epin-catalogue.exam-types.index', compact('examTypes'));
    }

    public function create(): View
    {
        return view('admin.epin-catalogue.exam-types.form', [
            'examType' => new EpinExamType(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:epin_exam_types,name'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        EpinExamType::create([
            ...$validated,
            'code' => $this->uniqueCode($validated['name']),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.epin-exam-types.index')
            ->with('success', 'Examination type created successfully.');
    }

    public function edit(EpinExamType $examType): View
    {
        abort_if($examType->archived_at, 404);

        return view('admin.epin-catalogue.exam-types.form', compact('examType'));
    }

    public function update(Request $request, EpinExamType $examType): RedirectResponse
    {
        abort_if($examType->archived_at, 404);

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('epin_exam_types', 'name')->ignore($examType->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $examType->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.epin-exam-types.index')
            ->with('success', 'Examination type updated successfully.');
    }

    public function toggle(EpinExamType $examType): RedirectResponse
    {
        abort_if($examType->archived_at, 404);

        $examType->update(['is_active' => !$examType->is_active]);

        return back()->with('success', 'Examination type status updated.');
    }

    public function archive(EpinExamType $examType): RedirectResponse
    {
        abort_if($examType->archived_at, 404);

        if ($examType->products()->exists()) {
            return back()->with(
                'error',
                'This examination type has products. Deactivate it instead; referenced types cannot be archived.'
            );
        }

        $examType->update([
            'is_active' => false,
            'archived_at' => now(),
        ]);

        return redirect()->route('admin.epin-exam-types.index')
            ->with('success', 'Examination type archived.');
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::upper(Str::slug($name, '_'));
        $base = substr($base ?: 'EXAM', 0, 22);
        $code = $base;
        $number = 2;

        while (EpinExamType::where('code', $code)->exists()) {
            $suffix = '_' . $number++;
            $code = substr($base, 0, 30 - strlen($suffix)) . $suffix;
        }

        return $code;
    }
}
