<?php

namespace App\Services\Epin;

use App\Models\ApiProvider;
use App\Models\EpinProduct;
use App\Models\EpinSupplierProductMapping;
use App\Models\EpinSupplierPurchase;
use App\Services\Data\DataVoucherAuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class EpinSupplierService
{
    private const UNRESOLVED_STATUSES = [
        EpinSupplierPurchase::STATUS_PENDING,
        EpinSupplierPurchase::STATUS_PROCESSING,
        EpinSupplierPurchase::STATUS_UNKNOWN,
        EpinSupplierPurchase::STATUS_PARTIALLY_RECEIVED,
    ];

    public function __construct(
        private readonly EpinSupplierFactory $factory,
        private readonly EpinInventoryImportService $importer,
        private readonly DataVoucherAuditService $audit,
    ) {}

    /**
     * Retrieve a supplier catalogue.
     *
     * This makes a catalogue HTTP request when invoked.
     * It does not initiate a purchase or persist catalogue entries.
     */
    public function getCatalogue(ApiProvider $provider): array
    {
        return $this->factory->make($provider)->getCatalogue();
    }

    /**
     * Check and persist the current supplier price without purchasing stock.
     */
    public function checkMappingPrice(
        EpinSupplierProductMapping $mapping
    ): EpinSupplierProductMapping {
        if (!$mapping->exists || !$mapping->getKey()) {
            throw new RuntimeException('A persisted supplier mapping is required.');
        }

        $mapping = EpinSupplierProductMapping::query()
            ->with('provider')
            ->findOrFail($mapping->getKey());

        $provider = $mapping->provider;

        if (!$provider) {
            throw new RuntimeException('The supplier provider is unavailable.');
        }

        $adapter = $this->factory->make($provider);
        $catalogue = $adapter->getCatalogue();
        $entry = $this->matchCatalogueEntry($mapping, $catalogue);

        $unitCost = round((float) $entry['unit_cost'], 2);
        $currency = strtoupper(trim((string) ($entry['currency'] ?? '')));

        if ($unitCost <= 0 || $currency !== 'NGN') {
            throw new RuntimeException(
                'The supplier price or currency is invalid.'
            );
        }

        $identity = [
            'provider_id' => (int) $mapping->provider_id,
            'epin_product_id' => (int) $mapping->epin_product_id,
            'supplier_product_code' => (string) $mapping->supplier_product_code,
            'supplier_service_code' => (string) ($mapping->supplier_service_code ?? ''),
            'supplier_variation_code' => (string) ($mapping->supplier_variation_code ?? ''),
        ];

        DB::transaction(function () use (
            $mapping,
            $identity,
            $unitCost,
            $currency,
            $entry
        ): void {
            $lockedMapping = EpinSupplierProductMapping::query()
                ->lockForUpdate()
                ->findOrFail($mapping->getKey());

            foreach ($identity as $field => $expected) {
                $actual = (string) ($lockedMapping->{$field} ?? '');

                if ($actual !== (string) $expected) {
                    throw new RuntimeException(
                        'The supplier mapping changed during the price check. Please retry.'
                    );
                }
            }

            $lockedMapping->forceFill([
                'last_unit_cost' => $unitCost,
                'currency' => $currency,
                'supplier_product_name' => mb_substr(
                    (string) $entry['supplier_product_name'],
                    0,
                    150
                ),
                'last_price_checked_at' => now(),
            ])->save();
        }, 3);

        return $mapping->fresh(['provider', 'product']);
    }

    /**
     * Purchase supplier stock after explicit confirmation.
     *
     * The purchase record and unique request ID are committed before
     * the supplier purchase request is submitted.
     */
    public function purchase(
        EpinSupplierProductMapping $mapping,
        int $quantity,
        int $actorId,
        bool $confirmed
    ): EpinSupplierPurchase {
        if (!$confirmed) {
            throw new RuntimeException(
                'Explicit confirmation is required before purchasing supplier stock.'
            );
        }

        if ($quantity < 1 || $quantity > 100) {
            throw new RuntimeException('The requested supplier quantity is invalid.');
        }

        $providerCode = strtolower(trim((string) $mapping->provider?->code));

        if ($providerCode === 'vtpass' && $quantity > 20) {
            throw new RuntimeException(
                'VTpass E-PIN purchases are limited to 20 units per request.'
            );
        }

        if ($providerCode === 'vtpass') {
            $credentials = $mapping->provider->credentials;
            $phone = is_array($credentials)
                ? trim((string) ($credentials['epin_phone'] ?? ''))
                : '';

            if (!preg_match('/^\\+?[0-9]{10,15}$/', $phone)) {
                throw new RuntimeException(
                    'The dedicated VTpass E-PIN business phone is not configured correctly.'
                );
            }
        }

        if (!$mapping->exists || !$mapping->getKey()) {
            throw new RuntimeException('A persisted supplier mapping is required.');
        }

        $mapping->loadMissing(['provider', 'product']);

        $provider = $mapping->provider;
        $product = $mapping->product;

        if (!$provider || !$product || !$product->isActive()) {
            throw new RuntimeException(
                'The supplier provider or active E-PIN product is unavailable.'
            );
        }

        $adapter = $this->factory->make($provider);

        // Capture the exact supplier identity used for catalogue verification.
        $mappingIdentity = [
            'supplier_product_code' => (string) $mapping->supplier_product_code,
            'supplier_service_code' => (string) ($mapping->supplier_service_code ?? ''),
            'supplier_variation_code' => (string) ($mapping->supplier_variation_code ?? ''),
        ];

        // Obtain a current supplier price before creating the purchase.
        $catalogue = $adapter->getCatalogue();
        $entry = $this->matchCatalogueEntry($mapping, $catalogue);

        $unitCost = round((float) $entry['unit_cost'], 2);
        $currency = strtoupper((string) ($entry['currency'] ?? ''));

        if ($unitCost <= 0 || $currency !== 'NGN') {
            throw new RuntimeException(
                'The supplier price or currency is invalid.'
            );
        }

        $requestId = now('Africa/Lagos')->format('YmdHi')
            . strtoupper(Str::random(12));

        $purchaseContext = DB::transaction(function () use (
            $mapping,
            $provider,
            $product,
            $quantity,
            $actorId,
            $requestId,
            $unitCost,
            $currency,
            $entry,
            $mappingIdentity
        ): array {
            $lockedMapping = EpinSupplierProductMapping::query()
                ->lockForUpdate()
                ->findOrFail($mapping->getKey());

            if (
                !$lockedMapping->is_active
                || (int) $lockedMapping->provider_id !== (int) $provider->id
                || (int) $lockedMapping->epin_product_id !== (int) $product->id
            ) {
                throw new RuntimeException(
                    'The supplier mapping changed or is no longer active.'
                );
            }

            if (
                (string) $lockedMapping->supplier_product_code
                    !== $mappingIdentity['supplier_product_code']
                || (string) ($lockedMapping->supplier_service_code ?? '')
                    !== $mappingIdentity['supplier_service_code']
                || (string) ($lockedMapping->supplier_variation_code ?? '')
                    !== $mappingIdentity['supplier_variation_code']
            ) {
                throw new RuntimeException(
                    'The supplier mapping identity changed during catalogue verification. Check the price again before purchasing.'
                );
            }

            $lockedProduct = EpinProduct::query()
                ->lockForUpdate()
                ->findOrFail($lockedMapping->epin_product_id);

            if (!$lockedProduct->isActive()) {
                throw new RuntimeException('The E-PIN product is inactive.');
            }

            if (
                !is_numeric($lockedProduct->unit_price)
                || (float) $lockedProduct->unit_price <= 0
            ) {
                throw new RuntimeException(
                    'The BHK product selling price is invalid.'
                );
            }

            $supplierCostCents = (int) round($unitCost * 100);
            $sellingPriceCents = (int) round(
                (float) $lockedProduct->unit_price * 100
            );

            if ($supplierCostCents >= $sellingPriceCents) {
                throw new RuntimeException(
                    'Supplier cost must be strictly lower than the current BHK selling price. Purchase rejected.'
                );
            }

            $unresolved = EpinSupplierPurchase::query()
                ->where('mapping_id', $lockedMapping->id)
                ->whereIn('status', self::UNRESOLVED_STATUSES)
                ->exists();

            if ($unresolved) {
                throw new RuntimeException(
                    'An earlier supplier purchase is unresolved. Reconcile it before purchasing again.'
                );
            }

            $lockedMapping->forceFill([
                'last_unit_cost' => $unitCost,
                'currency' => $currency,
                'supplier_product_name' => mb_substr(
                    (string) $entry['supplier_product_name'],
                    0,
                    150
                ),
                'last_price_checked_at' => now(),
            ])->save();

            $reference = 'EPINSUP-' . now()->format('YmdHis')
                . '-' . strtoupper(Str::random(8));

            $purchase = EpinSupplierPurchase::create([
                'reference' => $reference,
                'provider_id' => $provider->id,
                'epin_product_id' => $lockedProduct->id,
                'mapping_id' => $lockedMapping->id,
                'request_id' => $requestId,
                'quantity_requested' => $quantity,
                'quantity_received' => 0,
                'unit_cost' => $unitCost,
                'total_cost' => round($unitCost * $quantity, 2),
                'currency' => $currency,
                'requested_by' => $actorId,
                'confirmed_at' => now(),
            ]);

            $purchase->forceFill([
                'status' => EpinSupplierPurchase::STATUS_PROCESSING,
                'provider_response' => null,
            ])->save();

            $this->audit->record(
                'epin.supplier_purchase_initiated',
                $purchase,
                null,
                [
                    'provider_id' => $provider->id,
                    'epin_product_id' => $lockedProduct->id,
                    'mapping_id' => $lockedMapping->id,
                    'quantity_requested' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => round($unitCost * $quantity, 2),
                    'currency' => $currency,
                    'status' => EpinSupplierPurchase::STATUS_PROCESSING,
                ],
                $actorId,
                $reference
            );

            return [
                'purchase' => $purchase,
                'mapping' => $lockedMapping,
            ];
        }, 3);

        $purchase = $purchaseContext['purchase'];
        $purchaseMapping = $purchaseContext['mapping'];

        // Use the exact mapping record validated and locked before submission.
        // The database transaction has committed before this HTTP request.
        try {
            $result = $adapter->purchase(
                $purchaseMapping,
                $quantity,
                $requestId
            );
        } catch (Throwable) {
            $this->markUnknown(
                $purchase,
                'Supplier purchase outcome requires reconciliation.',
                $actorId
            );

            return $purchase->fresh();
        }

        return $this->processResult($purchase, $result, $actorId);
    }

    /**
     * Reconcile an existing unresolved supplier purchase.
     *
     * Always uses the original persisted request ID.
     */
    public function reconcile(
        EpinSupplierPurchase $purchase,
        int $actorId
    ): EpinSupplierPurchase {
        if (!$purchase->exists || !$purchase->getKey()) {
            throw new RuntimeException('A persisted supplier purchase is required.');
        }

        $purchase = EpinSupplierPurchase::query()
            ->with(['provider', 'mapping'])
            ->findOrFail($purchase->getKey());

        if (!in_array($purchase->status, self::UNRESOLVED_STATUSES, true)) {
            throw new RuntimeException(
                'Only unresolved supplier purchases can be reconciled.'
            );
        }

        if (!$purchase->provider || !$purchase->mapping) {
            throw new RuntimeException(
                'The supplier purchase provider or mapping is unavailable.'
            );
        }

        if (
            trim((string) $purchase->request_id) === ''
            || (int) $purchase->provider_id !== (int) $purchase->mapping->provider_id
        ) {
            throw new RuntimeException(
                'The original supplier purchase identity is invalid.'
            );
        }

        $adapter = $this->factory->make(
            $purchase->provider,
            true
        );

        $purchase->forceFill([
            'reconciliation_attempts' => (int) $purchase->reconciliation_attempts + 1,
            'last_reconciled_at' => now(),
        ])->save();

        try {
            $result = $adapter->reconcile($purchase);
        } catch (Throwable) {
            $this->markUnknown(
                $purchase,
                'Supplier reconciliation remains inconclusive.',
                $actorId
            );

            return $purchase->fresh();
        }

        return $this->processResult($purchase, $result, $actorId);
    }

    private function matchCatalogueEntry(
        EpinSupplierProductMapping $mapping,
        array $catalogue
    ): array {
        $matches = [];

        foreach ($catalogue as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            if (
                (string) ($entry['supplier_product_code'] ?? '')
                !== (string) $mapping->supplier_product_code
            ) {
                continue;
            }

            if (
                (string) ($entry['supplier_service_code'] ?? '')
                !== (string) ($mapping->supplier_service_code ?? '')
            ) {
                continue;
            }

            if (
                (string) ($entry['supplier_variation_code'] ?? '')
                !== (string) ($mapping->supplier_variation_code ?? '')
            ) {
                continue;
            }

            if (
                !isset($entry['unit_cost'], $entry['supplier_product_name'])
                || !is_numeric($entry['unit_cost'])
                || (float) $entry['unit_cost'] <= 0
            ) {
                continue;
            }

            $matches[] = $entry;
        }

        if (count($matches) !== 1) {
            throw new RuntimeException(
                'The supplier catalogue does not contain exactly one valid match for this mapping.'
            );
        }

        return $matches[0];
    }

    private function processResult(
        EpinSupplierPurchase $purchase,
        array $result,
        int $actorId
    ): EpinSupplierPurchase {
        $expectedProvider = strtolower(
            trim((string) $purchase->provider?->code)
        );

        $provider = strtolower(trim((string) ($result['provider'] ?? '')));
        $requestId = $result['request_id'] ?? null;
        $providerReference = $result['provider_reference'] ?? null;

        $referenceVerified = ($result['reference_verified'] ?? false) === true
            && is_string($requestId)
            && hash_equals((string) $purchase->request_id, $requestId)
            && is_string($providerReference)
            && hash_equals((string) $purchase->request_id, $providerReference)
            && $provider === $expectedProvider;

        $outcome = $result['outcome'] ?? 'unknown';

        if (!$referenceVerified) {
            $this->markUnknown(
                $purchase,
                'Supplier response reference could not be verified.',
                $actorId,
                $result
            );

            return $purchase->fresh();
        }

        if ($outcome === 'delivered') {
            $pins = $result['pins'] ?? [];

            if (
                !is_array($pins)
                || count($pins) !== (int) $purchase->quantity_requested
            ) {
                $this->markUnknown(
                    $purchase,
                    'Supplier delivery quantity could not be verified.',
                    $actorId,
                    $result
                );

                return $purchase->fresh();
            }

            $safeResult = [
                'provider' => $expectedProvider,
                'request_id' => (string) $purchase->request_id,
                'provider_reference' => (string) $providerReference,
                'reference_verified' => true,
                'outcome' => 'delivered',
                'quantity_requested' => (int) $purchase->quantity_requested,
                'quantity_received' => count($pins),
                'pins' => $pins,
                'provider_status' => $result['provider_status'] ?? null,
                'http_status' => $result['http_status'] ?? null,
            ];

            try {
                $this->importer->importSupplierDelivery(
                    $purchase,
                    $safeResult,
                    $actorId
                );
            } catch (Throwable) {
                // Check whether the import committed before changing purchase state.
                // Never mark a completed import unknown or attempt another purchase.
                $recovered = $purchase->fresh(['inventoryBatch']);

                if (
                    $recovered
                    && $recovered->status === EpinSupplierPurchase::STATUS_SUCCESSFUL
                    && $recovered->inventoryBatch
                ) {
                    return $recovered;
                }

                $this->markUnknown(
                    $purchase,
                    'Verified supplier delivery could not be imported. Manual reconciliation is required.',
                    $actorId,
                    $result
                );
            }

            return $purchase->fresh(['inventoryBatch']);
        }

        if ($outcome === 'failed') {
            $purchase->forceFill([
                'status' => EpinSupplierPurchase::STATUS_FAILED,
                'provider_reference' => $providerReference,
                'provider_response' => $this->safeMetadata($result),
                'failure_reason' => 'Supplier confirmed that the purchase failed.',
            ])->save();

            $this->audit->record(
                'epin.supplier_purchase_failed',
                $purchase,
                null,
                [
                    'status' => EpinSupplierPurchase::STATUS_FAILED,
                    'provider_id' => $purchase->provider_id,
                ],
                $actorId,
                $purchase->reference
            );

            return $purchase->fresh();
        }

        $status = $outcome === 'pending'
            ? EpinSupplierPurchase::STATUS_PENDING
            : EpinSupplierPurchase::STATUS_UNKNOWN;

        $purchase->forceFill([
            'status' => $status,
            'provider_reference' => $providerReference,
            'provider_response' => $this->safeMetadata($result),
            'failure_reason' => $status === EpinSupplierPurchase::STATUS_UNKNOWN
                ? 'Supplier purchase outcome remains unresolved.'
                : null,
        ])->save();

        return $purchase->fresh();
    }

    private function markUnknown(
        EpinSupplierPurchase $purchase,
        string $reason,
        int $actorId,
        array $result = []
    ): void {
        $purchase->forceFill([
            'status' => EpinSupplierPurchase::STATUS_UNKNOWN,
            'provider_response' => $this->safeMetadata($result),
            'failure_reason' => $reason,
        ])->save();

        $this->audit->record(
            'epin.supplier_purchase_requires_reconciliation',
            $purchase,
            null,
            [
                'status' => EpinSupplierPurchase::STATUS_UNKNOWN,
                'provider_id' => $purchase->provider_id,
                'reason' => $reason,
            ],
            $actorId,
            $purchase->reference
        );
    }

    /**
     * Persist only an explicit allowlist of non-sensitive metadata.
     */
    private function safeMetadata(array $result): array
    {
        $status = $result['provider_status'] ?? null;
        $httpStatus = $result['http_status'] ?? null;

        return [
            'provider' => in_array(
                $result['provider'] ?? null,
                ['accessvtu', 'vtpass'],
                true
            ) ? $result['provider'] : null,
            'provider_status' => is_string($status)
                ? mb_substr($status, 0, 40)
                : null,
            'http_status' => is_numeric($httpStatus)
                ? (int) $httpStatus
                : null,
        ];
    }
}
