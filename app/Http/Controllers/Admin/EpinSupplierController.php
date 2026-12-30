<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiProvider;
use App\Models\EpinProduct;
use App\Models\EpinSupplierProductMapping;
use App\Models\EpinSupplierPurchase;
use App\Services\Epin\EpinSupplierService;
use App\Services\Epin\EpinSupplierFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Throwable;

class EpinSupplierController extends Controller
{
    private const PROVIDERS = ['accessvtu', 'vtpass'];

    public function __construct(
        private readonly EpinSupplierService $supplierService,
        private readonly EpinSupplierFactory $supplierFactory
    ) {}

    public function index(): View
    {
        $providers = ApiProvider::whereIn('code', self::PROVIDERS)
            ->withCount('epinSupplierMappings', 'epinSupplierPurchases')
            ->orderBy('name')
            ->get();

        $products = EpinProduct::with(['examType', 'productType'])
            ->orderBy('name')->get();

        $mappings = EpinSupplierProductMapping::with(['provider', 'product'])
            ->latest('id')->paginate(20);

        $catalogue = session('supplier_catalogue');
        $catalogueProviderId = session('supplier_catalogue_provider_id');

        return view('admin.epin-suppliers.index', compact(
            'providers',
            'products',
            'mappings',
            'catalogue',
            'catalogueProviderId'
        ));
    }

    public function refreshCatalogue(ApiProvider $provider): RedirectResponse
    {
        abort_unless(
            in_array(strtolower((string) $provider->code), self::PROVIDERS, true),
            404
        );

        try {
            $catalogue = $this->supplierService->getCatalogue($provider);

            return redirect()->route('admin.epin-suppliers.index')
                ->with('supplier_catalogue', $catalogue)
                ->with('supplier_catalogue_provider_id', $provider->id)
                ->with('success', 'Supplier catalogue retrieved.');
        } catch (Throwable $exception) {
            Log::channel('single')->error(
                'E-PIN supplier catalogue retrieval failed.',
                [
                    'provider_id' => $provider->id,
                    'provider_code' => $provider->code,
                    'exception' => get_class($exception),
                    'exception_code' => $exception->getCode(),
                ]
            );

            return back()->with('error', 'Catalogue retrieval failed. Check provider configuration.');
        }
    }

    public function storeMapping(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'provider_id' => ['required', 'integer', 'exists:api_providers,id'],
            'epin_product_id' => ['required', 'integer', 'exists:epin_products,id'],
            'supplier_product_code' => ['required', 'string', 'max:100'],
            'supplier_service_code' => ['nullable', 'string', 'max:100'],
            'supplier_variation_code' => ['nullable', 'string', 'max:100'],
            'supplier_product_name' => ['required', 'string', 'max:150'],
        ]);

        $provider = ApiProvider::findOrFail($data['provider_id']);

        $providerCode = strtolower((string) $provider->code);

        if (!in_array($providerCode, self::PROVIDERS, true)) {
            return back()->withInput()->with('error', 'Unsupported E-PIN supplier.');
        }

        if (
            $providerCode === 'vtpass'
            && (empty($data['supplier_service_code']) || empty($data['supplier_variation_code']))
        ) {
            return back()->withInput()->withErrors([
                'supplier_service_code' => 'VTpass requires both service and variation codes.',
            ]);
        }

        if (EpinSupplierProductMapping::where('provider_id', $provider->id)
            ->where('epin_product_id', $data['epin_product_id'])->exists()) {
            return back()->withInput()->with('error', 'This supplier mapping already exists.');
        }

        $mapping = new EpinSupplierProductMapping();
        $mapping->fill($data);
        $mapping->is_active = false;
        $mapping->save();

        return back()->with('success', 'Mapping created inactive. Verify it before activation.');
    }

    public function updateMapping(
        Request $request,
        EpinSupplierProductMapping $mapping
    ): RedirectResponse {
        $data = $request->validate([
            'supplier_product_code' => ['required', 'string', 'max:100'],
            'supplier_service_code' => ['nullable', 'string', 'max:100'],
            'supplier_variation_code' => ['nullable', 'string', 'max:100'],
            'supplier_product_name' => ['required', 'string', 'max:150'],
            'is_active' => ['required', 'boolean'],
        ]);

        $identityFields = [
            'supplier_product_code',
            'supplier_service_code',
            'supplier_variation_code',
            'supplier_product_name',
        ];

        $identityChanged = false;

        foreach ($identityFields as $field) {
            if ((string) ($mapping->{$field} ?? '') !== (string) ($data[$field] ?? '')) {
                $identityChanged = true;
                break;
            }
        }

        if ($identityChanged && $mapping->purchases()->exists()) {
            return back()->withInput()->with(
                'error',
                'Supplier identity cannot be changed after purchase history exists. Create a separate BHK product and mapping for a different supplier item.'
            );
        }

        $providerCode = strtolower((string) $mapping->provider()->value('code'));

        if (
            $providerCode === 'vtpass'
            && (empty($data['supplier_service_code']) || empty($data['supplier_variation_code']))
        ) {
            return back()->withInput()->withErrors([
                'supplier_service_code' => 'VTpass requires both service and variation codes.',
            ]);
        }

        if ((bool) $data['is_active']) {
            if ($identityChanged) {
                return back()->withInput()->with(
                    'error',
                    'Supplier identifiers changed. Save the mapping inactive, check its new supplier price, then activate it.'
                );
            }

            $product = $mapping->product;
            $supplierCost = $mapping->last_unit_cost;

            if (!$product || !$product->isActive()) {
                return back()->withInput()->with(
                    'error',
                    'The BHK product is inactive. Activate the product before activating its supplier mapping.'
                );
            }

            if (
                $supplierCost === null
                || (float) $supplierCost <= 0
                || strtoupper(trim((string) $mapping->currency)) !== 'NGN'
            ) {
                return back()->withInput()->with(
                    'error',
                    'A valid NGN supplier price must be verified before activation.'
                );
            }

            if (
                !$mapping->last_price_checked_at
                || $mapping->last_price_checked_at->lt(now()->subHours(24))
            ) {
                return back()->withInput()->with(
                    'error',
                    'Supplier price verification is missing or older than 24 hours. Check the price again before activation.'
                );
            }

            if ((float) $product->unit_price <= (float) $supplierCost) {
                return back()->withInput()->with(
                    'error',
                    'Activation blocked: supplier cost must be lower than the BHK selling price.'
                );
            }

            try {
                $this->supplierFactory->make($mapping->provider);
            } catch (Throwable $exception) {
                return back()->withInput()->with(
                    'error',
                    'Activation blocked: the supplier is not currently configured and available for E-PIN service.'
                );
            }

            $identifiersValid = $providerCode === 'accessvtu'
                ? filled($data['supplier_product_code'])
                : (
                    $providerCode === 'vtpass'
                    && filled($data['supplier_service_code'])
                    && filled($data['supplier_variation_code'])
                );

            if (!$identifiersValid) {
                return back()->withInput()->with(
                    'error',
                    'The supplier product identifiers are incomplete. Mapping remains inactive.'
                );
            }
        }

        $mapping->fill($data);

        if ($identityChanged) {
            $mapping->last_unit_cost = null;
            $mapping->last_price_checked_at = null;
            $mapping->is_active = false;
        }

        $mapping->save();

        return back()->with('success', 'Supplier mapping updated.');
    }

    public function checkPrice(
        EpinSupplierProductMapping $mapping
    ): RedirectResponse {
        try {
            $checked = $this->supplierService->checkMappingPrice($mapping);

            return back()->with(
                'success',
                'Supplier price verified: '
                . $checked->currency . ' '
                . number_format((float) $checked->last_unit_cost, 2)
                . ' for ' . ($checked->product?->name ?? 'the mapped product') . '.'
            );
        } catch (Throwable $exception) {
            Log::channel('single')->warning(
                'E-PIN supplier price check failed.',
                [
                    'mapping_id' => $mapping->id,
                    'provider_id' => $mapping->provider_id,
                    'exception' => get_class($exception),
                    'exception_code' => $exception->getCode(),
                ]
            );

            return back()->with(
                'error',
                'Supplier price could not be verified. The last successfully checked price was preserved.'
            );
        }
    }

    public function purchase(
        Request $request,
        EpinSupplierProductMapping $mapping
    ): RedirectResponse {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'confirmed' => ['required', 'accepted'],
        ]);

        try {
            $purchase = $this->supplierService->purchase(
                $mapping,
                (int) $data['quantity'],
                (int) auth()->id(),
                true
            );

            return redirect()
                ->route('admin.epin-suppliers.purchases.show', $purchase)
                ->with('success', 'Purchase request processed. Check its recorded status.');
        } catch (Throwable) {
            return back()->withInput()->with(
                'error',
                'Purchase outcome could not be safely confirmed. Check purchase history before retrying.'
            );
        }
    }

    public function purchases(): View
    {
        $purchases = EpinSupplierPurchase::with([
            'provider', 'product', 'mapping', 'requester', 'inventoryBatch'
        ])->latest('id')->paginate(25);

        return view('admin.epin-suppliers.purchases.index', compact('purchases'));
    }

    public function showPurchase(EpinSupplierPurchase $purchase): View
    {
        $purchase->load([
            'provider', 'product', 'mapping', 'requester', 'inventoryBatch'
        ]);

        return view('admin.epin-suppliers.purchases.show', compact('purchase'));
    }

    public function reconcile(EpinSupplierPurchase $purchase): RedirectResponse
    {
        try {
            $updated = $this->supplierService->reconcile(
                $purchase,
                (int) auth()->id()
            );

            return redirect()
                ->route('admin.epin-suppliers.purchases.show', $updated)
                ->with('success', 'Reconciliation request processed.');
        } catch (Throwable) {
            return back()->with('error', 'Reconciliation failed. The original request remains unchanged.');
        }
    }
}
