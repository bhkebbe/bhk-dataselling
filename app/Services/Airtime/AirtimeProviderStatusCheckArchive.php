<?php

namespace App\Services\Airtime;

use App\Models\AirtimeTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;

class AirtimeProviderStatusCheckArchive
{
    /**
     * Archive one provider status-check attempt independently
     * of transaction and financial resolution.
     *
     * @throws JsonException
     */
    public function record(
        AirtimeTransaction $transaction,
        string $provider,
        string $providerReference,
        string $source,
        string $classification,
        ?array $result = null,
        ?string $error = null
    ): int {
        $provider = strtolower(trim($provider));
        $providerReference = trim($providerReference);
        $source = trim($source);
        $classification = strtolower(trim($classification));

        if ($provider === '' || strlen($provider) > 100) {
            throw new InvalidArgumentException(
                'Invalid provider name for status-check archive.'
            );
        }

        if (strlen($source) > 100) {
            throw new InvalidArgumentException(
                'Status-check source exceeds the database limit.'
            );
        }

        if (strlen($classification) > 30) {
            throw new InvalidArgumentException(
                'Status-check classification exceeds the database limit.'
            );
        }

        // Some adapters wrap transport metadata under "raw";
        // others expose it at the top level.
        $raw = isset($result['raw']) && is_array($result['raw'])
            ? $result['raw']
            : [];

        $transport = array_merge($result ?? [], $raw);

        $httpStatus = $transport['http_status'] ?? null;

        $httpStatus = is_numeric($httpStatus)
            && (int) $httpStatus >= 100
            && (int) $httpStatus <= 599
                ? (int) $httpStatus
                : null;

        $httpSuccessful = null;

        if (is_bool($transport['http_successful'] ?? null)) {
            $httpSuccessful = $transport['http_successful'];
        } elseif (is_bool($transport['transport_successful'] ?? null)) {
            $httpSuccessful = $transport['transport_successful'];
        }

        $referenceVerified = is_bool(
            $result['reference_verified'] ?? null
        )
            ? $result['reference_verified']
            : null;

        $safeResult = $result !== null
            ? $this->redactSensitiveFields($result)
            : null;

        $encodedResponse = $safeResult !== null
            ? json_encode(
                $safeResult,
                JSON_UNESCAPED_UNICODE
                | JSON_INVALID_UTF8_SUBSTITUTE
                | JSON_THROW_ON_ERROR
            )
            : null;

        $archiveId = DB::table('airtime_provider_status_checks')->insertGetId([
            'airtime_transaction_id' => $transaction->id,
            'transaction_reference' => $transaction->reference,
            'provider' => $provider,
            'provider_reference' => $providerReference !== ''
                ? $providerReference
                : null,
            'verification_source' => $source !== '' ? $source : null,
            'adapter_classification' => $classification !== ''
                ? $classification
                : null,
            'reference_verified' => $referenceVerified,
            'http_status' => $httpStatus,
            'http_successful' => $httpSuccessful,
            'provider_response' => $encodedResponse,
            'check_error' => $error !== null
                ? substr($error, 0, 5000)
                : null,
            'checked_at' => now(),
        ]);

        return (int) $archiveId;
    }

    /**
     * Prevent credentials and authentication material from being
     * persisted in archived provider response data.
     */
    private function redactSensitiveFields(array $data): array
    {
        $sensitiveKey = '/authorization|api[_-]?key|secret|password'
            . '|credential|access[_-]?token|refresh[_-]?token'
            . '|cookie|set-cookie/i';

        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match($sensitiveKey, $key)) {
                $data[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->redactSensitiveFields($value);
            }
        }

        return $data;
    }
}
