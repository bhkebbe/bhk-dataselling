<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataVoucher;
use App\Models\DataVoucherImportError;
use App\Models\DataVoucherPlan;
use App\Services\Data\DataVoucherPrintService;
use App\Services\Data\DataVoucherInternalGenerationService;
use App\Models\DataVoucherPrintJob;
use App\Models\DataVoucherPrintTemplate;
use App\Models\DataVoucherProduct;
use App\Models\DataVoucherSale;
use App\Models\DataVoucherStockBatch;
use App\Models\DataVoucherSupplier;
use App\Models\DataVoucherSupplierPlanCode;
use App\Services\Data\DataVoucherStockImportService;
use App\Services\Providers\AccessVtuDataCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DataVoucherPrintingController extends Controller
{
    /**
     * Display the voucher inventory dashboard.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $batches = DataVoucherStockBatch::query()
            ->with(['supplier', 'product', 'receiver'])
            ->withCount('vouchers')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('batch_reference', 'like', "%{$search}%")
                        ->orWhere('supplier_batch_reference', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('product', function ($q) use ($search) {
                            $q->where('plan_name', 'like', "%{$search}%")
                                ->orWhere('network', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $suppliers = DataVoucherSupplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $importOptions = DB::table('data_voucher_supplier_plan_codes as mapping')
            ->join('data_voucher_suppliers as supplier', 'supplier.id', '=', 'mapping.supplier_id')
            ->join('data_voucher_plans as plan', 'plan.id', '=', 'mapping.plan_id')
            ->join('data_voucher_products as product', 'product.plan_id', '=', 'mapping.plan_id')
            ->where('mapping.is_active', true)
            ->where('supplier.is_active', true)
            ->where('plan.is_active', true)
            ->where('product.is_active', true)
            ->orderBy('supplier.name')
            ->orderBy('plan.network')
            ->orderBy('plan.plan_name')
            ->select([
                'supplier.id as supplier_id',
                'product.id as product_id',
                'plan.network',
                'plan.plan_name',
                'plan.validity',
            ])
            ->get();

        $inventoryCount = DataVoucher::query()->count();
        $availableCount = DataVoucher::query()->where('status', 'in_stock')->count();
        $reservedCount = DataVoucher::query()->where('status', 'reserved')->count();
        $soldCount = DataVoucher::query()->where('status', 'sold')->count();
        $redeemedCount = DataVoucher::query()->where('status', 'redeemed')->count();
        $batchCount = DataVoucherStockBatch::query()->count();
        $supplierCount = DataVoucherSupplier::query()->where('is_active', true)->count();
        $productCount = DataVoucherProduct::query()->where('is_active', true)->count();
        $pendingSalesCount = DataVoucherSale::query()
            ->where('status', 'pending_payment')
            ->count();

        return view('admin.data-vouchers.index', compact(
            'batches',
            'suppliers',
            'importOptions',
            'search',
            'status',
            'inventoryCount',
            'availableCount',
            'reservedCount',
            'soldCount',
            'redeemedCount',
            'batchCount',
            'supplierCount',
            'productCount',
            'pendingSalesCount'
        ));
    }

    /**
     * Display individual voucher stock and printing controls.
     */
    public function inventory(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $productId = $request->query('product_id');

        if (!in_array($status, ['', 'in_stock', 'reserved', 'sold', 'redeemed', 'void'], true)) {
            $status = '';
        }

        $productId = is_numeric($productId) ? (int) $productId : null;

        $vouchers = DataVoucher::query()
            ->with(['product:id,network,plan_name,validity', 'batch:id,batch_reference,supplier_id'])
            ->withExists('printJobItems')
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('batch', function ($batchQuery) use ($search) {
                    $batchQuery->where('batch_reference', 'like', "%{$search}%")
                        ->orWhere('supplier_batch_reference', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                })->orWhereHas('product', function ($productQuery) use ($search) {
                    $productQuery->where('plan_name', 'like', "%{$search}%")
                        ->orWhere('network', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $suppliers = DataVoucherSupplier::query()
            ->where('is_active', true)
            ->whereHas('batches.vouchers')
            ->orderBy('name')
            ->get(['id', 'name']);

        $products = DataVoucherProduct::query()
            ->whereHas('batches.vouchers')
            ->with(['batches' => function ($query) {
                $query->whereHas('vouchers')
                    ->select(['id', 'product_id', 'supplier_id']);
            }])
            ->orderBy('network')
            ->orderBy('plan_name')
            ->get(['id', 'network', 'plan_name', 'validity']);

        $printOptions = DB::table("data_vouchers as voucher")
            ->join("data_voucher_stock_batches as batch", "batch.id", "=", "voucher.batch_id")
            ->join("data_voucher_suppliers as supplier", "supplier.id", "=", "batch.supplier_id")
            ->join("data_voucher_products as product", "product.id", "=", "voucher.product_id")
            ->whereIn("voucher.status", ["in_stock", "reserved", "sold"])
            ->where("supplier.is_active", true)
            ->where("product.is_active", true)
            ->orderBy("supplier.name")
            ->orderBy("product.network")
            ->orderBy("product.plan_name")
            ->distinct()
            ->get([
                "supplier.id as supplier_id",
                "product.id as product_id",
                "product.network",
                "product.plan_name",
                "product.validity",
            ]);
        $internalProducts = DataVoucherProduct::query()
            ->where('is_active', true)
            ->whereHas('plan', fn ($query) => $query->where('is_active', true))
            ->orderBy('network')
            ->orderBy('plan_name')
            ->get(['id', 'network', 'plan_name', 'validity', 'selling_price', 'currency']);

        $internalPrintOptions = DB::table('data_vouchers as voucher')
            ->join('data_voucher_stock_batches as batch', 'batch.id', '=', 'voucher.batch_id')
            ->join('data_voucher_products as product', 'product.id', '=', 'voucher.product_id')
            ->whereNull('batch.supplier_id')
            ->where('batch.source_format', 'internal')
            ->whereIn('voucher.status', ['in_stock', 'reserved', 'sold'])
            ->where('product.is_active', true)
            ->orderByDesc('batch.id')
            ->orderBy('product.network')
            ->orderBy('product.plan_name')
            ->distinct()
            ->get([
                'batch.id as batch_id',
                'batch.batch_reference',
                'product.id as product_id',
                'product.network',
                'product.plan_name',
                'product.validity',
            ]);

        $inventorySummary = [
            'total' => DataVoucher::query()->count(),
            'available' => DataVoucher::query()->where('status', 'in_stock')->count(),
            'reserved' => DataVoucher::query()->where('status', 'reserved')->count(),
            'sold' => DataVoucher::query()->where('status', 'sold')->count(),
            'redeemed' => DataVoucher::query()->where('status', 'redeemed')->count(),
            'void' => DataVoucher::query()->where('status', 'void')->count(),
        ];

        return view('admin.data-vouchers.inventory.index', compact(
            'vouchers',
            'products',
            'suppliers',
            'printOptions',
            'internalProducts',
            'internalPrintOptions',
            'search',
            'status',
            'productId',
            'inventorySummary'
        ));
    }

    public function storeInternalGeneration(
        Request $request,
        DataVoucherInternalGenerationService $generationService
    ): RedirectResponse {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:data_voucher_products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $batch = $generationService->generate(
            (int) $validated['product_id'],
            (int) $validated['quantity'],
            (int) $request->user()->id
        );

        return redirect()
            ->route('admin.data-vouchers.inventory.index')
            ->with('success', "Generated {$validated['quantity']} internal vouchers. Batch: {$batch->batch_reference}");
    }

    public function storeInternalPrintJob(
        Request $request,
        DataVoucherPrintService $printService
    ): RedirectResponse {
        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:data_voucher_stock_batches,id'],
            'product_id' => ['required', 'integer', 'exists:data_voucher_products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'print_type' => ['required', Rule::in(['initial', 'reprint'])],
            'selling_price' => [
                'required_if:print_type,initial',
                'nullable',
                'numeric',
                'min:0.01',
                'max:999999999999.99',
                'decimal:0,2',
            ],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $job = $printService->createJobFromInternalStock(
            (int) $validated['batch_id'],
            (int) $validated['product_id'],
            (int) $validated['quantity'],
            $validated['print_type'],
            isset($validated['selling_price']) ? (string) $validated['selling_price'] : null,
            $validated['reason'] ?? null,
            (int) $request->user()->id
        );

        return redirect()
            ->route('admin.data-vouchers.print.show', $job)
            ->with('success', 'Internal voucher print job generated.');
    }

    public function storePrintJob(
        Request $request,
        DataVoucherPrintService $printService
    ): RedirectResponse {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:data_voucher_suppliers,id'],
            'network' => ['required', Rule::in(['MTN', 'Glo', 'Airtel', '9mobile'])],
            'product_id' => ['required', 'integer', 'exists:data_voucher_products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'print_type' => ['required', Rule::in(['initial', 'reprint'])],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $selectedProduct = DataVoucherProduct::query()
            ->select(['id', 'network'])
            ->findOrFail($validated['product_id']);

        if ($selectedProduct->network !== $validated['network']) {
            throw ValidationException::withMessages([
                'network' => 'The selected network does not match the chosen voucher plan.',
            ]);
        }

        $job = $printService->createJobFromStock(
            (int) $validated['supplier_id'],
            (int) $validated['product_id'],
            (int) $validated['quantity'],
            $validated['print_type'],
            $validated['reason'] ?? null,
            (int) $request->user()->id
        );

        return redirect()
            ->route('admin.data-vouchers.print.show', $job)
            ->with('success', 'Print job generated. Voucher stock has not been deducted.');
    }

    /**
     * Display print-job history without exposing voucher credentials.
     */
    public function indexPrintJobs(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $printType = $request->query('print_type');

        $jobs = DataVoucherPrintJob::query()
            ->with(['generator:id,name', 'template'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('generator', function ($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                in_array($printType, ['initial', 'reprint'], true),
                fn ($query) => $query->where('print_type', $printType)
            )
            ->orderByDesc('generated_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.data-vouchers.print-jobs.index', compact(
            'jobs',
            'search',
            'printType'
        ));
    }

    public function showPrintJob(DataVoucherPrintJob $job)
    {
        $job->load([
            'template',
            'generator:id,name',
            'items.voucher.product',
            'items.voucher.batch',
        ]);

        abort_unless($job->status === 'generated', 404);

        $templateSnapshot = data_get(
            $job->metadata,
            'template_snapshot',
            []
        );

        $response = response()->view(
            'admin.data-vouchers.print.show',
            compact('job', 'templateSnapshot')
        );

        $response->headers->set(
            'Cache-Control',
            'no-store, no-cache, must-revalidate, private, max-age=0'
        );
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Robots-Tag', 'noindex, noarchive, nosnippet');

        return $response;
    }



    /**
     * List configurable voucher card templates.
     */
    public function indexPrintTemplates(): View
    {
        $templates = DataVoucherPrintTemplate::query()
            ->with('creator:id,name')
            ->withCount('jobs')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.data-vouchers.print-templates.index', compact('templates'));
    }

    /**
     * Create a safe, structured voucher print template.
     */
    public function storePrintTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'paper_size' => ['required', Rule::in(['A4'])],
            'brand_name' => ['nullable', 'string', 'max:100'],
            'footer_text' => ['nullable', 'string', 'max:300'],
            'whatsapp_number' => ['nullable', 'string', 'max:25', 'regex:/^[+0-9() .-]*$/'],
            'redemption_instructions' => ['nullable', 'string', 'max:180'],
            'columns' => ['required', 'integer', 'in:4'],
            'show_serial' => ['sometimes', 'boolean'],
            'show_selling_price' => ['sometimes', 'boolean'],
            'show_validity' => ['sometimes', 'boolean'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $settings = [
            'brand_name' => trim($validated['brand_name'] ?? ''),
            'footer_text' => trim($validated['footer_text'] ?? ''),
            'whatsapp_number' => trim($validated['whatsapp_number'] ?? ''),
            'redemption_instructions' => trim($validated['redemption_instructions'] ?? ''),
            'columns' => (int) $validated['columns'],
            'show_serial' => $request->boolean('show_serial'),
            'show_selling_price' => $request->boolean('show_selling_price'),
            'show_validity' => $request->boolean('show_validity'),
            'accent_color' => strtoupper($validated['accent_color']),
        ];

        DB::transaction(function () use ($validated, $settings, $request) {
            $isDefault = $request->boolean('is_default');

            if ($isDefault) {
                DataVoucherPrintTemplate::query()->lockForUpdate()->update([
                    'is_default' => false,
                ]);
            }

            DataVoucherPrintTemplate::query()->create([
                'name' => trim($validated['name']),
                'paper_size' => $validated['paper_size'],
                'template_content' => null,
                'layout_settings' => $settings,
                'is_default' => $isDefault,
                'is_active' => true,
                'created_by' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('admin.data-vouchers.print-templates.index')
            ->with('success', 'Voucher print template created.');
    }

    /**
     * Update a template without deleting its historical print jobs.
     */
    public function updatePrintTemplate(
        Request $request,
        DataVoucherPrintTemplate $template
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'paper_size' => ['required', Rule::in(['A4'])],
            'brand_name' => ['nullable', 'string', 'max:100'],
            'footer_text' => ['nullable', 'string', 'max:300'],
            'whatsapp_number' => ['nullable', 'string', 'max:25', 'regex:/^[+0-9() .-]*$/'],
            'redemption_instructions' => ['nullable', 'string', 'max:180'],
            'columns' => ['required', 'integer', 'in:4'],
            'show_serial' => ['sometimes', 'boolean'],
            'show_selling_price' => ['sometimes', 'boolean'],
            'show_validity' => ['sometimes', 'boolean'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $settings = [
            'brand_name' => trim($validated['brand_name'] ?? ''),
            'footer_text' => trim($validated['footer_text'] ?? ''),
            'whatsapp_number' => trim($validated['whatsapp_number'] ?? ''),
            'redemption_instructions' => trim($validated['redemption_instructions'] ?? ''),
            'columns' => (int) $validated['columns'],
            'show_serial' => $request->boolean('show_serial'),
            'show_selling_price' => $request->boolean('show_selling_price'),
            'show_validity' => $request->boolean('show_validity'),
            'accent_color' => strtoupper($validated['accent_color']),
        ];

        DB::transaction(function () use ($template, $validated, $settings, $request) {
            $lockedTemplate = DataVoucherPrintTemplate::query()
                ->lockForUpdate()
                ->findOrFail($template->id);

            $isDefault = $request->boolean('is_default');

            if ($isDefault && !$lockedTemplate->is_active) {
                throw ValidationException::withMessages([
                    'template' => 'Activate this template before selecting it as the default.',
                ]);
            }

            if ($isDefault) {
                DataVoucherPrintTemplate::query()
                    ->where('id', '!=', $lockedTemplate->id)
                    ->lockForUpdate()
                    ->update(['is_default' => false]);
            }

            $lockedTemplate->update([
                'name' => trim($validated['name']),
                'paper_size' => $validated['paper_size'],
                'layout_settings' => $settings,
                'is_default' => $isDefault,
            ]);
        });

        return redirect()
            ->route('admin.data-vouchers.print-templates.index')
            ->with('success', 'Voucher print template updated.');
    }

    /**
     * Activate or deactivate a template.
     */
    public function togglePrintTemplate(DataVoucherPrintTemplate $template): RedirectResponse
    {
        DB::transaction(function () use ($template) {
            $lockedTemplate = DataVoucherPrintTemplate::query()
                ->lockForUpdate()
                ->findOrFail($template->id);

            if ($lockedTemplate->is_default && $lockedTemplate->is_active) {
                throw ValidationException::withMessages([
                    'template' => 'Choose another default template before deactivating this one.',
                ]);
            }

            $lockedTemplate->update([
                'is_active' => !$lockedTemplate->is_active,
            ]);
        });

        return back()->with('success', 'Voucher print template status updated.');
    }

    /**
     * Make an active template the default.
     */
    public function setDefaultPrintTemplate(DataVoucherPrintTemplate $template): RedirectResponse
    {
        DB::transaction(function () use ($template) {
            $lockedTemplate = DataVoucherPrintTemplate::query()
                ->lockForUpdate()
                ->findOrFail($template->id);

            if (!$lockedTemplate->is_active) {
                throw ValidationException::withMessages([
                    'template' => 'Only an active template can be selected as the default.',
                ]);
            }

            DataVoucherPrintTemplate::query()
                ->lockForUpdate()
                ->update(['is_default' => false]);

            $lockedTemplate->update(['is_default' => true]);
        });

        return back()->with('success', 'Default voucher print template updated.');
    }


    /**
     * Import genuine supplier voucher PINs into inventory.
     */
    public function storeImport(
        Request $request,
        DataVoucherStockImportService $importService
    ): RedirectResponse {
        $validated = $request->validate([
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('data_voucher_suppliers', 'id')->where('is_active', true),
            ],
            'network' => ['required', 'string', Rule::in(['MTN', 'Glo', 'Airtel', '9mobile'])],
            'product_id' => [
                'required',
                'integer',
                Rule::exists('data_voucher_products', 'id')->where('is_active', true),
            ],
            'unit_cost' => [
                'required', 'numeric', 'min:0', 'max:9999999999999.99',
                'regex:/^\d{1,13}(\.\d{1,2})?$/',
            ],
            'supplier_batch_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
        ]);

        $selectedProduct = DataVoucherProduct::query()
            ->with('plan:id,network')
            ->findOrFail((int) $validated['product_id']);

        if (!$selectedProduct->plan || $selectedProduct->plan->network !== $validated['network']) {
            throw ValidationException::withMessages([
                'network' => 'The selected network does not match the chosen voucher plan.',
            ]);
        }

        try {
            $batch = $importService->import(
                $validated['file'],
                (int) $validated['supplier_id'],
                (int) $validated['product_id'],
                (string) $validated['unit_cost'],
                $validated['supplier_batch_reference'] ?? null,
                $validated['notes'] ?? null,
                (int) $request->user()->id
            );

            return redirect()
                ->route('admin.data-vouchers.batches.show', $batch)
                ->with('success', sprintf(
                    'Import completed. %d voucher(s) added and %d row(s) rejected. Batch: %s',
                    $batch->quantity_imported,
                    $batch->quantity_rejected,
                    $batch->batch_reference
                ));
        } catch (RuntimeException $exception) {
            return back()
                ->withInput($request->except('file'))
                ->withErrors(['file' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput($request->except('file'))
                ->withErrors([
                    'file' => 'The voucher import could not be completed. Please review the file and try again.',
                ]);
        }
    }

    public function showBatch(DataVoucherStockBatch $batch): View
    {
        $batch->load(['supplier', 'product', 'receiver']);

        $batch->loadCount([
            'vouchers',
            'vouchers as available_vouchers_count' => fn ($query) =>
                $query->where('status', 'in_stock'),
            'vouchers as sold_vouchers_count' => fn ($query) =>
                $query->where('status', 'sold'),
        ]);

        $importErrors = DataVoucherImportError::query()
            ->where('batch_id', $batch->id)
            ->orderBy('row_number')
            ->paginate(30);

        return view('admin.data-vouchers.batches.show', compact(
            'batch',
            'importErrors'
        ));
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'wb');

            if ($output !== false) {
                fputcsv($output, ['PIN', 'Serial']);
                fclose($output);
            }
        }, 'data-voucher-import-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function indexSuppliers(): View
    {
        $suppliers = DataVoucherSupplier::query()
            ->withCount('batches')
            ->with('creator:id,name')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.data-vouchers.suppliers.index', compact('suppliers'));
    }

    public function storeSupplier(
        Request $request,
        \App\Services\Data\DataVoucherAuditService $audit
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:60',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('data_voucher_suppliers', 'code'),
            ],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated, $request, $audit) {
            $supplier = new DataVoucherSupplier();
            $supplier->name = trim($validated['name']);
            $supplier->code = strtoupper(trim($validated['code']));
            $supplier->contact_person = $validated['contact_person'] ?? null;
            $supplier->phone = $validated['phone'] ?? null;
            $supplier->email = $validated['email'] ?? null;
            $supplier->address = $validated['address'] ?? null;
            $supplier->notes = $validated['notes'] ?? null;
            $supplier->is_active = true;
            $supplier->created_by = $request->user()->id;
            $supplier->save();

            $audit->record(
                'data_voucher.supplier_created',
                $supplier,
                null,
                $supplier->only([
                    'name', 'code', 'contact_person', 'phone',
                    'email', 'address', 'notes', 'is_active',
                ]),
                (int) $request->user()->id
            );
        });

        return redirect()->route('admin.data-vouchers.suppliers.index')
            ->with('success', 'Voucher supplier created successfully.');
    }

    public function updateSupplier(
        Request $request,
        DataVoucherSupplier $supplier,
        \App\Services\Data\DataVoucherAuditService $audit
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:60',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('data_voucher_suppliers', 'code')->ignore($supplier->id),
            ],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($supplier, $validated, $request, $audit) {
            $locked = DataVoucherSupplier::query()
                ->lockForUpdate()
                ->findOrFail($supplier->id);

            $old = $locked->only([
                'name', 'code', 'contact_person', 'phone',
                'email', 'address', 'notes', 'is_active',
            ]);

            $locked->name = trim($validated['name']);
            $locked->code = strtoupper(trim($validated['code']));
            $locked->contact_person = $validated['contact_person'] ?? null;
            $locked->phone = $validated['phone'] ?? null;
            $locked->email = $validated['email'] ?? null;
            $locked->address = $validated['address'] ?? null;
            $locked->notes = $validated['notes'] ?? null;
            $locked->save();

            $audit->record(
                'data_voucher.supplier_updated',
                $locked,
                $old,
                $locked->only(array_keys($old)),
                (int) $request->user()->id
            );
        });

        return redirect()->route('admin.data-vouchers.suppliers.index')
            ->with('success', 'Voucher supplier updated successfully.');
    }

    public function toggleSupplier(
        Request $request,
        DataVoucherSupplier $supplier,
        \App\Services\Data\DataVoucherAuditService $audit
    ): RedirectResponse {
        DB::transaction(function () use ($supplier, $request, $audit) {
            $locked = DataVoucherSupplier::query()
                ->lockForUpdate()
                ->findOrFail($supplier->id);

            $old = ['is_active' => (bool) $locked->is_active];
            $locked->is_active = !$locked->is_active;
            $locked->save();

            $audit->record(
                $locked->is_active
                    ? 'data_voucher.supplier_activated'
                    : 'data_voucher.supplier_deactivated',
                $locked,
                $old,
                ['is_active' => (bool) $locked->is_active],
                (int) $request->user()->id
            );
        });

        return redirect()->route('admin.data-vouchers.suppliers.index')
            ->with('success', 'Supplier status updated. Existing batches are preserved.');
    }


    public function indexSupplierPlans(DataVoucherSupplier $supplier): View
    {
        $supplier->load('planCodes.plan');

        $availablePlans = DataVoucherPlan::query()
            ->where('is_active', true)
            ->orderBy('network')
            ->orderBy('plan_name')
            ->orderBy('validity')
            ->get();

        return view('admin.data-vouchers.suppliers.plans', compact(
            'supplier',
            'availablePlans'
        ));
    }

    public function storeSupplierPlanCode(
        Request $request,
        DataVoucherSupplier $supplier,
        \App\Services\Data\DataVoucherAuditService $audit
    ): RedirectResponse {
        if (!$supplier->is_active) {
            throw ValidationException::withMessages([
                'supplier' => 'Activate this supplier before adding plan codes.',
            ]);
        }

        $validated = $request->validate([
            'plan_id' => [
                'required',
                'integer',
                Rule::exists('data_voucher_plans', 'id')->where('is_active', true),
            ],
            'supplier_code' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($supplier, $validated, $request, $audit) {
            $lockedSupplier = DataVoucherSupplier::query()
                ->lockForUpdate()
                ->findOrFail($supplier->id);

            if (!$lockedSupplier->is_active) {
                throw ValidationException::withMessages([
                    'supplier' => 'This supplier is inactive.',
                ]);
            }

            $plan = DataVoucherPlan::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($validated['plan_id']);

            $mapping = DataVoucherSupplierPlanCode::query()
                ->where('supplier_id', $lockedSupplier->id)
                ->where('plan_id', $plan->id)
                ->lockForUpdate()
                ->first();

            if ($mapping) {
                throw ValidationException::withMessages([
                    'plan_id' => 'This catalogue plan is already mapped to this supplier. Edit its existing mapping instead.',
                ]);
            }

            $mapping = DataVoucherSupplierPlanCode::create([
                'supplier_id' => $lockedSupplier->id,
                'plan_id' => $plan->id,
                'supplier_code' => trim($validated['supplier_code']),
                'is_active' => true,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $audit->record(
                'data_voucher.supplier_plan_code_created',
                $mapping,
                null,
                $mapping->only([
                    'supplier_id', 'plan_id', 'supplier_code', 'is_active', 'notes',
                ]),
                (int) $request->user()->id
            );
        });

        return redirect()
            ->route('admin.data-vouchers.suppliers.plans.index', $supplier)
            ->with('success', 'Supplier plan code mapped successfully.');
    }

    public function updateSupplierPlanCode(
        Request $request,
        DataVoucherSupplier $supplier,
        DataVoucherSupplierPlanCode $planCode,
        \App\Services\Data\DataVoucherAuditService $audit
    ): RedirectResponse {
        if ((int) $planCode->supplier_id !== (int) $supplier->id) {
            abort(404);
        }

        $validated = $request->validate([
            'supplier_code' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($supplier, $planCode, $validated, $request, $audit) {
            $locked = DataVoucherSupplierPlanCode::query()
                ->where('supplier_id', $supplier->id)
                ->lockForUpdate()
                ->findOrFail($planCode->id);

            $old = $locked->only(['supplier_code', 'notes', 'is_active']);

            $locked->supplier_code = trim($validated['supplier_code']);
            $locked->notes = $validated['notes'] ?? null;
            $locked->save();

            $audit->record(
                'data_voucher.supplier_plan_code_updated',
                $locked,
                $old,
                $locked->only(array_keys($old)),
                (int) $request->user()->id
            );
        });

        return redirect()
            ->route('admin.data-vouchers.suppliers.plans.index', $supplier)
            ->with('success', 'Supplier plan code updated successfully.');
    }

    public function toggleSupplierPlanCode(
        Request $request,
        DataVoucherSupplier $supplier,
        DataVoucherSupplierPlanCode $planCode,
        \App\Services\Data\DataVoucherAuditService $audit
    ): RedirectResponse {
        if ((int) $planCode->supplier_id !== (int) $supplier->id) {
            abort(404);
        }

        DB::transaction(function () use ($supplier, $planCode, $request, $audit) {
            $locked = DataVoucherSupplierPlanCode::query()
                ->where('supplier_id', $supplier->id)
                ->lockForUpdate()
                ->findOrFail($planCode->id);

            $old = ['is_active' => (bool) $locked->is_active];
            $locked->is_active = !$locked->is_active;
            $locked->save();

            $audit->record(
                $locked->is_active
                    ? 'data_voucher.supplier_plan_code_activated'
                    : 'data_voucher.supplier_plan_code_deactivated',
                $locked,
                $old,
                ['is_active' => (bool) $locked->is_active],
                (int) $request->user()->id
            );
        });

        return redirect()
            ->route('admin.data-vouchers.suppliers.plans.index', $supplier)
            ->with('success', 'Supplier plan mapping status updated.');
    }

    public function indexProducts(): View
    {
        $products = DataVoucherProduct::query()
            ->withCount(["batches", "vouchers"])
            ->with("creator:id,name", "plan:id,network,plan_name,validity")
            ->orderBy("network")
            ->orderBy("plan_name")
            ->paginate(15);

        $plans = DataVoucherPlan::query()
            ->where("is_active", true)
            ->orderBy("network")
            ->orderBy("plan_name")
            ->orderBy("validity")
            ->get(["id", "network", "plan_name", "validity"]);

        return view("admin.data-vouchers.products.index", compact("products", "plans"));
    }

    public function storeProduct(
        Request $request,
        \App\Services\Data\DataVoucherAuditService $audit
    ): RedirectResponse {
        $validated = $request->validate([
            "plan_id" => [
                "required",
                "integer",
                Rule::exists("data_voucher_plans", "id")->where("is_active", true),
            ],
            "description" => ["nullable", "string", "max:2000"],
            "selling_price" => [
                "required", "numeric", "min:0.01", "max:9999999999999.99",
                "regex:/^\d{1,13}(\.\d{1,2})?$/",
            ],
            "accessvtu_variation_id" => [
                "nullable", "required_with:accessvtu_provider_cost",
                "integer", "min:1",
                Rule::unique("data_voucher_products", "accessvtu_variation_id"),
            ],
            "accessvtu_provider_cost" => [
                "nullable", "required_with:accessvtu_variation_id",
                "numeric", "min:0.01", "max:9999999999999.99",
                "regex:/^\d{1,13}(\.\d{1,2})?$/",
            ],
        ]);

        if (!empty($validated["accessvtu_variation_id"])) {
            $mappingPlan = DataVoucherPlan::query()
                ->where("is_active", true)
                ->findOrFail($validated["plan_id"]);

            try {
                app(AccessVtuDataCatalogue::class)->assertProductMapping(
                    (int) $validated["accessvtu_variation_id"],
                    (string) $mappingPlan->network,
                    (string) $mappingPlan->plan_name,
                    (string) $mappingPlan->validity,
                    (string) $validated["accessvtu_provider_cost"]
                );
            } catch (\RuntimeException $exception) {
                throw ValidationException::withMessages([
                    "accessvtu_variation_id" => $exception->getMessage(),
                ]);
            }
        }

        DB::transaction(function () use ($validated, $request, $audit) {
            $plan = DataVoucherPlan::query()
                ->where("is_active", true)
                ->lockForUpdate()
                ->findOrFail($validated["plan_id"]);

            $product = new DataVoucherProduct();
            $product->plan_id = $plan->id;
            $product->network = $plan->network;
            $product->network_code = null;
            $product->accessvtu_variation_id = $validated["accessvtu_variation_id"] ?? null;
            $product->accessvtu_provider_cost = $validated["accessvtu_provider_cost"] ?? null;
            $product->plan_name = $plan->plan_name;
            $product->validity = $plan->validity;
            $product->description = $validated["description"] ?? null;
            $product->selling_price = $validated["selling_price"];
            $product->currency = "NGN";
            $product->is_active = true;
            $product->created_by = $request->user()->id;
            $product->save();

            $audit->record(
                "data_voucher.product_created",
                $product,
                null,
                $product->only([
                    "plan_id", "network", "network_code",
                    "accessvtu_variation_id", "accessvtu_provider_cost",
                    "plan_name", "validity", "description",
                    "selling_price", "currency", "is_active",
                ]),
                (int) $request->user()->id
            );
        });

        return redirect()->route("admin.data-vouchers.products.index")
            ->with("success", "Voucher product created successfully.");
    }

    public function updateProduct(
        Request $request,
        DataVoucherProduct $product,
        \App\Services\Data\DataVoucherAuditService $audit
    ): RedirectResponse {
        $validated = $request->validate([
            "plan_id" => [
                "required",
                "integer",
                Rule::exists("data_voucher_plans", "id")->where("is_active", true),
            ],
            "description" => ["nullable", "string", "max:2000"],
            "selling_price" => [
                "required", "numeric", "min:0.01", "max:9999999999999.99",
                "regex:/^\d{1,13}(\.\d{1,2})?$/",
            ],
            "accessvtu_variation_id" => [
                "nullable", "required_with:accessvtu_provider_cost",
                "integer", "min:1",
                Rule::unique("data_voucher_products", "accessvtu_variation_id")
                    ->ignore($product->id),
            ],
            "accessvtu_provider_cost" => [
                "nullable", "required_with:accessvtu_variation_id",
                "numeric", "min:0", "max:9999999999999.99",
                "regex:/^\d{1,13}(\.\d{1,2})?$/",
            ],
        ]);

        $mappingSubmitted = $request->exists("accessvtu_variation_id")
            || $request->exists("accessvtu_provider_cost");

        $effectiveVariationId = $mappingSubmitted
            ? ($validated["accessvtu_variation_id"] ?? null)
            : $product->accessvtu_variation_id;

        $effectiveProviderCost = $mappingSubmitted
            ? ($validated["accessvtu_provider_cost"] ?? null)
            : $product->accessvtu_provider_cost;

        if ($effectiveVariationId !== null && $effectiveProviderCost !== null) {
            $mappingPlan = DataVoucherPlan::query()
                ->where("is_active", true)
                ->findOrFail($validated["plan_id"]);

            try {
                app(AccessVtuDataCatalogue::class)->assertProductMapping(
                    (int) $effectiveVariationId,
                    (string) $mappingPlan->network,
                    (string) $mappingPlan->plan_name,
                    (string) $mappingPlan->validity,
                    (string) $effectiveProviderCost
                );
            } catch (\RuntimeException $exception) {
                throw ValidationException::withMessages([
                    "accessvtu_variation_id" => $exception->getMessage(),
                ]);
            }
        }

        DB::transaction(function () use ($product, $validated, $request, $audit) {
            $locked = DataVoucherProduct::query()
                ->lockForUpdate()
                ->findOrFail($product->id);

            $plan = DataVoucherPlan::query()
                ->where("is_active", true)
                ->lockForUpdate()
                ->findOrFail($validated["plan_id"]);

            if ((int) $locked->plan_id !== (int) $plan->id) {
                $hasHistory = $locked->batches()->exists()
                    || $locked->vouchers()->exists()
                    || $locked->saleItems()->exists();

                if ($hasHistory) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "plan_id" => "This product already has stock or sales history. Its catalogue plan cannot be changed.",
                    ]);
                }
            }

            $mappingSubmitted = $request->exists("accessvtu_variation_id")
                || $request->exists("accessvtu_provider_cost");

            if ($mappingSubmitted) {
                $newVariationId = $validated["accessvtu_variation_id"] ?? null;
                $newProviderCost = $validated["accessvtu_provider_cost"] ?? null;

                $mappingChanged =
                    (string) ($locked->accessvtu_variation_id ?? "") !== (string) ($newVariationId ?? "")
                    || (string) ($locked->accessvtu_provider_cost ?? "") !== (string) ($newProviderCost ?? "");

                if ($mappingChanged) {
                    $hasHistory = $locked->batches()->exists()
                        || $locked->vouchers()->exists()
                        || $locked->saleItems()->exists();

                    if ($hasHistory) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "accessvtu_variation_id" => "This product already has stock or sales history. Its AccessVTU mapping cannot be changed.",
                        ]);
                    }
                }
            }

            $old = $locked->only([
                "plan_id", "network", "network_code",
                "accessvtu_variation_id", "accessvtu_provider_cost",
                "plan_name", "validity", "description",
                "selling_price", "currency", "is_active",
            ]);

            $locked->plan_id = $plan->id;
            $locked->network = $plan->network;

            // Preserve the existing network_code; it is not an AccessVTU variation ID.
            // Omitted mapping fields preserve the existing mapping.
            if ($mappingSubmitted) {
                $locked->accessvtu_variation_id = $newVariationId;
                $locked->accessvtu_provider_cost = $newProviderCost;
            }
            $locked->plan_name = $plan->plan_name;
            $locked->validity = $plan->validity;
            $locked->description = $validated["description"] ?? null;
            $locked->selling_price = $validated["selling_price"];
            $locked->save();

            $audit->record(
                "data_voucher.product_updated",
                $locked,
                $old,
                $locked->only(array_keys($old)),
                (int) $request->user()->id
            );
        });

        return redirect()->route("admin.data-vouchers.products.index")
            ->with("success", "Voucher product updated successfully.");
    }

    public function toggleProduct(
        Request $request,
        DataVoucherProduct $product,
        \App\Services\Data\DataVoucherAuditService $audit
    ): RedirectResponse {
        DB::transaction(function () use ($product, $request, $audit) {
            $locked = DataVoucherProduct::query()
                ->lockForUpdate()
                ->findOrFail($product->id);

            $old = ['is_active' => (bool) $locked->is_active];
            $locked->is_active = !$locked->is_active;
            $locked->save();

            $audit->record(
                $locked->is_active
                    ? 'data_voucher.product_activated'
                    : 'data_voucher.product_deactivated',
                $locked,
                $old,
                ['is_active' => (bool) $locked->is_active],
                (int) $request->user()->id
            );
        });

        return redirect()->route('admin.data-vouchers.products.index')
            ->with('success', 'Voucher plan status updated. Existing stock and sales are preserved.');
    }




    public function indexPlans(): View
    {
        $plans = DataVoucherPlan::query()
            ->withCount(['products', 'supplierCodes'])
            ->with('creator:id,name')
            ->orderBy('network')
            ->orderBy('plan_name')
            ->orderBy('validity')
            ->paginate(25);

        return view('admin.data-vouchers.plans.index', compact('plans'));
    }

    public function storePlan(Request $request, \App\Services\Data\DataVoucherAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'network' => ['required', Rule::in(['MTN', 'Glo', 'Airtel', '9mobile'])],
            'plan_name' => ['required', 'string', 'max:150'],
            'validity' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $network = trim($validated['network']);
        $name = trim($validated['plan_name']);
        $validity = trim($validated['validity']);
        $key = hash('sha256', mb_strtolower($network . '|' . $name . '|' . $validity));

        DB::transaction(function () use ($network, $name, $validity, $key, $validated, $request, $audit) {
            if (DataVoucherPlan::where('plan_key', $key)->exists()) {
                throw ValidationException::withMessages([
                    'plan_name' => 'This network, plan name and validity combination already exists.',
                ]);
            }

            $plan = DataVoucherPlan::create([
                'network' => $network,
                'plan_name' => $name,
                'validity' => $validity,
                'description' => $validated['description'] ?? null,
                'plan_key' => $key,
                'is_active' => true,
                'created_by' => $request->user()->id,
            ]);

            $audit->record('data_voucher.plan_created', $plan, null,
                $plan->only(['network', 'plan_name', 'validity', 'description', 'is_active']),
                (int) $request->user()->id);
        });

        return redirect()->route('admin.data-vouchers.plans.index')
            ->with('success', 'Voucher catalogue plan created successfully.');
    }

    public function updatePlan(Request $request, DataVoucherPlan $plan, \App\Services\Data\DataVoucherAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'network' => ['required', Rule::in(['MTN', 'Glo', 'Airtel', '9mobile'])],
            'plan_name' => ['required', 'string', 'max:150'],
            'validity' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($plan, $validated, $request, $audit) {
            $locked = DataVoucherPlan::lockForUpdate()->findOrFail($plan->id);
            $network = trim($validated['network']);
            $name = trim($validated['plan_name']);
            $validity = trim($validated['validity']);

            $changed = $locked->network !== $network
                || $locked->plan_name !== $name
                || $locked->validity !== $validity;

            if ($changed && ($locked->products()->exists() || $locked->supplierCodes()->exists())) {
                throw ValidationException::withMessages([
                    'plan_name' => 'This plan is already linked to products or suppliers. Its identity cannot be changed.',
                ]);
            }

            $key = hash('sha256', mb_strtolower($network . '|' . $name . '|' . $validity));

            if (DataVoucherPlan::where('plan_key', $key)->where('id', '!=', $locked->id)->exists()) {
                throw ValidationException::withMessages([
                    'plan_name' => 'This network, plan name and validity combination already exists.',
                ]);
            }

            $old = $locked->only(['network', 'plan_name', 'validity', 'description']);
            $locked->fill([
                'network' => $network,
                'plan_name' => $name,
                'validity' => $validity,
                'description' => $validated['description'] ?? null,
                'plan_key' => $key,
            ]);
            $locked->save();

            $audit->record('data_voucher.plan_updated', $locked, $old,
                $locked->only(array_keys($old)), (int) $request->user()->id);
        });

        return redirect()->route('admin.data-vouchers.plans.index')
            ->with('success', 'Voucher catalogue plan updated successfully.');
    }

    public function togglePlan(Request $request, DataVoucherPlan $plan, \App\Services\Data\DataVoucherAuditService $audit): RedirectResponse
    {
        DB::transaction(function () use ($plan, $request, $audit) {
            $locked = DataVoucherPlan::lockForUpdate()->findOrFail($plan->id);
            $old = ['is_active' => (bool) $locked->is_active];
            $locked->is_active = !$locked->is_active;
            $locked->save();

            $audit->record(
                $locked->is_active ? 'data_voucher.plan_activated' : 'data_voucher.plan_deactivated',
                $locked, $old, ['is_active' => (bool) $locked->is_active],
                (int) $request->user()->id
            );
        });

        return redirect()->route('admin.data-vouchers.plans.index')
            ->with('success', 'Voucher catalogue plan status updated.');
    }


}
