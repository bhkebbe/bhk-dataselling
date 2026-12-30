<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EpinInventoryBatch;
use App\Models\EpinProduct;
use App\Services\Epin\EpinInventoryImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class EpinInventoryController extends Controller
{
    public function index(): View
    {
        $batches = EpinInventoryBatch::query()
            ->with(['product', 'creator'])
            ->latest()
            ->paginate(20);

        return view('admin.epin.inventory.index', compact('batches'));
    }

    public function create(): View
    {
        $products = EpinProduct::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.epin.inventory.create', compact('products'));
    }

    public function store(
        Request $request,
        EpinInventoryImportService $importer
    ): RedirectResponse {
        $validated = $request->validate([
            'epin_product_id' => ['required', 'integer', 'exists:epin_products,id'],
            'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt,xlsx'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $batch = $importer->import(
                $request->file('file'),
                (int) $validated['epin_product_id'],
                (int) $request->user()->id,
                $validated['notes'] ?? null
            );
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->withErrors(['file' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.epin-inventory.show', $batch)
            ->with('success', 'E-PIN inventory import completed.');
    }

    public function show(EpinInventoryBatch $batch): View
    {
        $batch->load(['product', 'creator']);

        $errors = $batch->importErrors()
            ->orderBy('row_number')
            ->paginate(50);

        return view(
            'admin.epin.inventory.show',
            compact('batch', 'errors')
        );
    }
}
