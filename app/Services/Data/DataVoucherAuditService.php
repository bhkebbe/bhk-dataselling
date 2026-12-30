<?php

namespace App\Services\Data;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DataVoucherAuditService
{
    /**
     * Record an immutable voucher audit event.
     *
     * Callers must provide safe, non-secret business metadata.
     */
    public function record(
        string $action,
        Model $auditable,
        ?array $oldValues,
        array $newValues,
        ?int $userId = null,
        ?string $reference = null
    ): void {
        $safeOldValues = $this->redact($oldValues ?? []);
        $safeNewValues = $this->redact($newValues);

        $auditReference = $reference
            ?? $auditable->getAttribute('reference')
            ?? $auditable->getAttribute('batch_reference')
            ?? (string) $auditable->getKey();

        DB::table('treasury_audit_logs')->insert([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'auditable_type' => $auditable::class,
            'auditable_id' => $auditable->getKey(),
            'reference' => mb_substr((string) $auditReference, 0, 150),
            'old_values' => $oldValues !== null
                ? json_encode(
                    $safeOldValues,
                    JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE
                )
                : null,
            'new_values' => json_encode(
                $safeNewValues,
                JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE
            ),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Recursively redact sensitive fields and omit unsupported values.
     */
    private function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (preg_match(
                '/pin|serial|password|secret|token|account.?number|credential|authorization|cookie|api.?key|private.?key|access.?key|otp|cvv|card.?number|voucher.?code/i',
                (string) $key
            )) {
                $values[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $values[$key] = $this->redact($value);
                continue;
            }

            if (is_object($value) || is_resource($value)) {
                $values[$key] = '[OMITTED]';
            }
        }

        return $values;
    }
}
