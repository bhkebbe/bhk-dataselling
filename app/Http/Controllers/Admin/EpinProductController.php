<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EpinExamType;
use App\Models\EpinProduct;
use App\Models\EpinProductType;
use App\Models\EpinTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EpinProductController extends Controller
{
    public function index(): View
    {
        $products = EpinProduct::query()
            ->with(['examType', 'productType'])
            ->withCount([
                'inventory as available_stock' => fn ($query) =>
                    $query->where('status', 'available'),
            ])
            ->orderBy('exam_type')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.epin-products.index', compact('products'));
    }

    public function create(): View
    {
        return view('admin.epin-products.create', [
            'examTypes' => $this->availableExamTypes(),
            'productTypes' => $this->availableProductTypes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'epin_exam_type_id' => [
                'required', 'integer', 'exists:epin_exam_types,id',
            ],
            'epin_product_type_id' => [
                'required', 'integer', 'exists:epin_product_types,id',
            ],
            'unit_price' => [
                'required', 'numeric', 'min:1', 'max:500000',
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $examType = EpinExamType::query()->findOrFail(
            $validated['epin_exam_type_id']
        );

        $productType = EpinProductType::query()->findOrFail(
            $validated['epin_product_type_id']
        );

        $this->ensureSelectable($examType, $productType);

        DB::transaction(function () use ($validated, $examType, $productType, $request) {
            // Temporary unique SKU satisfies the existing unique database index.
            $product = EpinProduct::create([
                'epin_exam_type_id' => $examType->id,
                'epin_product_type_id' => $productType->id,
                'exam_type' => $examType->name,
                'name' => $this->productName($examType, $productType),
                'sku' => 'EPIN-PENDING-' . Str::uuid(),
                'unit_price' => $validated['unit_price'],
                'is_active' => $request->boolean('is_active'),
            ]);

            $product->update([
                'sku' => $this->generateSku($examType, $productType, $product->id),
            ]);
        });

        return redirect()
            ->route('admin.epin-products.index')
            ->with('success', 'EPIN product created successfully.');
    }

    public function edit(EpinProduct $product): View
    {
        return view('admin.epin-products.edit', [
            'product' => $product->load(['examType', 'productType']),
            'examTypes' => $this->availableExamTypes($product),
            'productTypes' => $this->availableProductTypes($product),
        ]);
    }

    public function update(Request $request, EpinProduct $product): RedirectResponse
    {
        $validated = $request->validate([
            'epin_exam_type_id' => [
                'required', 'integer', 'exists:epin_exam_types,id',
            ],
            'epin_product_type_id' => [
                'required', 'integer', 'exists:epin_product_types,id',
            ],
            'unit_price' => [
                'required', 'numeric', 'min:1', 'max:500000',
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request, $product) {
            $lockedProduct = EpinProduct::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $examType = EpinExamType::query()->findOrFail(
                $validated['epin_exam_type_id']
            );

            $productType = EpinProductType::query()->findOrFail(
                $validated['epin_product_type_id']
            );

            $typesChanged =
                (int) $lockedProduct->epin_exam_type_id !== (int) $examType->id ||
                (int) $lockedProduct->epin_product_type_id !== (int) $productType->id;

            if ($typesChanged) {
                $hasInventory = $lockedProduct->inventory()->exists();

                $hasTransactions = EpinTransaction::query()
                    ->where('epin_product_id', $lockedProduct->id)
                    ->exists();

                if ($hasInventory || $hasTransactions) {
                    throw ValidationException::withMessages([
                        'epin_exam_type_id' =>
                            'This product already has inventory or transaction history. Its examination and product types cannot be changed. Create a new product instead.',
                    ]);
                }
            }

            $this->ensureSelectable($examType, $productType, $lockedProduct);

            $lockedProduct->update([
                'epin_exam_type_id' => $examType->id,
                'epin_product_type_id' => $productType->id,
                'exam_type' => $examType->name,
                'name' => $this->productName($examType, $productType),
                'unit_price' => $validated['unit_price'],
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($typesChanged) {
                $lockedProduct->update([
                    'sku' => $this->generateSku(
                        $examType,
                        $productType,
                        $lockedProduct->id
                    ),
                ]);
            }
        });

        return redirect()
            ->route('admin.epin-products.index')
            ->with('success', 'EPIN product updated successfully.');
    }

    public function activate(EpinProduct $product): RedirectResponse
    {
        $product->update(['is_active' => true]);

        return back()->with('success', 'EPIN product activated successfully.');
    }

    public function deactivate(EpinProduct $product): RedirectResponse
    {
        $product->update(['is_active' => false]);

        return back()->with('success', 'EPIN product deactivated successfully.');
    }

    private function availableExamTypes(?EpinProduct $product = null)
    {
        return EpinExamType::query()
            ->where(function ($query) use ($product) {
                $query->where(function ($active) {
                    $active->where('is_active', true)
                        ->whereNull('archived_at');
                });

                if ($product?->epin_exam_type_id) {
                    $query->orWhere('id', $product->epin_exam_type_id);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function availableProductTypes(?EpinProduct $product = null)
    {
        return EpinProductType::query()
            ->where(function ($query) use ($product) {
                $query->where(function ($active) {
                    $active->where('is_active', true)
                        ->whereNull('archived_at');
                });

                if ($product?->epin_product_type_id) {
                    $query->orWhere('id', $product->epin_product_type_id);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function ensureSelectable(
        EpinExamType $examType,
        EpinProductType $productType,
        ?EpinProduct $currentProduct = null
    ): void {
        $examIsCurrent = $currentProduct
            && (int) $currentProduct->epin_exam_type_id === (int) $examType->id;

        $productIsCurrent = $currentProduct
            && (int) $currentProduct->epin_product_type_id === (int) $productType->id;

        if (
            $examType->archived_at ||
            (!$examIsCurrent && !$examType->is_active)
        ) {
            throw ValidationException::withMessages([
                'epin_exam_type_id' => 'Select an active examination type.',
            ]);
        }

        if (
            $productType->archived_at ||
            (!$productIsCurrent && !$productType->is_active)
        ) {
            throw ValidationException::withMessages([
                'epin_product_type_id' => 'Select an active product type.',
            ]);
        }
    }

    private function productName(
        EpinExamType $examType,
        EpinProductType $productType
    ): string {
        return Str::limit(
            trim($examType->name . ' ' . $productType->name),
            150,
            ''
        );
    }

    private function generateSku(
        EpinExamType $examType,
        EpinProductType $productType,
        int $productId
    ): string {
        $examCode = Str::upper(Str::slug($examType->code, '-'));
        $productCode = Str::upper(Str::slug($productType->code, '-'));

        // Keep the unique product ID intact at the end of the SKU.
        return 'EPIN-'
            . substr($examCode, 0, 30)
            . '-'
            . substr($productCode, 0, 30)
            . '-'
            . $productId;
    }

}
