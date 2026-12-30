<?php

namespace App\Services\Epin\Contracts;

use App\Models\EpinSupplierProductMapping;
use App\Models\EpinSupplierPurchase;

interface EpinSupplierInterface
{
    /**
     * Retrieve the supplier's available E-PIN catalogue.
     *
     * Returned catalogue entries must be normalized by the adapter.
     */
    public function getCatalogue(): array;

    /**
     * Submit a supplier purchase using a previously persisted request ID.
     *
     * PIN values may exist in the returned in-memory result but must never
     * be logged or persisted without passing through PIN security handling.
     */
    public function purchase(
        EpinSupplierProductMapping $mapping,
        int $quantity,
        string $requestId
    ): array;

    /**
     * Reconcile an existing purchase using its original request identifier.
     *
     * An inconclusive provider response must return outcome "unknown".
     */
    public function reconcile(EpinSupplierPurchase $purchase): array;
}
