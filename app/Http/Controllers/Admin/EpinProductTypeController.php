<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EpinProductType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EpinProductTypeController extends Controller
{
    public function index(): View
    {
        $productTypes = EpinProductType::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.epin-catalogue.product-types.index', compact('productTypes'));
    }

    public function create(): View
    {
        return view('admin.epin-catalogue.product-types.form', [
            'productType' => new EpinProductType(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:epin_product_types,name'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        EpinProductType::create([
            ...$validated,
            'code' => $this->uniqueCode($validated['name']),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.epin-product-types.index')
            ->with('success', 'Product type created successfully.');
    }

    public function edit(EpinProductType $productType): View
    {
        abort_if($productType->archived_at, 404);

        return view('admin.epin-catalogue.product-types.form', compact('productType'));
    }

    public function update(Request $request, EpinProductType $productType): RedirectResponse
    {
        abort_if($productType->archived_at, 404);

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('epin_product_types', 'name')->ignore($productType->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $productType->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.epin-product-types.index')
            ->with('success', 'Product type updated successfully.');
    }

    public function toggle(EpinProductType $productType): RedirectResponse
    {
        abort_if($productType->archived_at, 404);

        $productType->update(['is_active' => !$productType->is_active]);

        return back()->with('success', 'Product type status updated.');
    }

    public function archive(EpinProductType $productType): RedirectResponse
    {
        abort_if($productType->archived_at, 404);

        if ($productType->products()->exists()) {
            return back()->with(
                'error',
                'This product type has products. Deactivate it instead; referenced types cannot be archived.'
            );
        }

        $productType->update([
            'is_active' => false,
            'archived_at' => now(),
        ]);

        return redirect()->route('admin.epin-product-types.index')
            ->with('success', 'Product type archived.');
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::upper(Str::slug($name, '_'));
        $base = substr($base ?: 'PRODUCT', 0, 42);
        $code = $base;
        $number = 2;

        while (EpinProductType::where('code', $code)->exists()) {
            $suffix = '_' . $number++;
            $code = substr($base, 0, 50 - strlen($suffix)) . $suffix;
        }

        return $code;
    }
}
