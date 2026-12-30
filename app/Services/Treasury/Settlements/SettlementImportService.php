<?php

namespace App\Services\Treasury\Settlements;

use App\Models\ProviderSettlement;
use App\Models\SettlementBatch;
use App\Services\Data\DataVoucherAuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SettlementImportService
{
    private const STORAGE_DIRECTORY = 'treasury/provider-settlements';

    public function __construct(
        private readonly DataVoucherAuditService $auditService
    ) {
    }

    public function import(
        string $provider,
        UploadedFile $file,
        array $parsed,
        int $userId
    ): SettlementBatch {
        $provider = strtolower(trim($provider));

        if (!preg_match('/\A[a-z0-9_-]{2,50}\z/', $provider)) {
            throw ValidationException::withMessages([
                'provider' => 'Invalid settlement provider identifier.',
            ]);
        }

        if (!$file->isValid() || strtolower($file->getClientOriginalExtension()) !== 'csv') {
            throw ValidationException::withMessages([
                'file' => 'A valid CSV settlement file is required.',
            ]);
        }

        $required = [
            'rows',
            'row_count',
            'currency',
            'gross_total',
            'fees_total',
            'net_total',
            'period_start',
            'period_end',
        ];

        foreach ($required as $key) {
            if (!array_key_exists($key, $parsed)) {
                throw new RuntimeException("Settlement parser output is missing: {$key}.");
            }
        }

        if (!is_array($parsed['rows']) || count($parsed['rows']) < 1 ||
            count($parsed['rows']) !== (int) $parsed['row_count']) {
            throw ValidationException::withMessages([
                'file' => 'The settlement file contains invalid payout records.',
            ]);
        }

        $realPath = $file->getRealPath();

        if ($realPath === false || !is_readable($realPath)) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded settlement file cannot be read.',
            ]);
        }

        $fileHash = hash_file('sha256', $realPath);

        if ($fileHash === false) {
            throw new RuntimeException('Unable to calculate the settlement file hash.');
        }

        if (SettlementBatch::query()
            ->where('provider', $provider)
            ->where('file_sha256', $fileHash)
            ->exists()) {
            throw ValidationException::withMessages([
                'file' => 'This exact settlement file has already been imported.',
            ]);
        }

        $originalName = basename($file->getClientOriginalName());
        $originalName = mb_substr($originalName, 0, 255);

        $storedName = (string) Str::uuid() . '.csv';

        $storedPath = Storage::disk('local')->putFileAs(
            self::STORAGE_DIRECTORY,
            $file,
            $storedName
        );

        if ($storedPath === false) {
            throw new RuntimeException('Unable to store the original settlement evidence file.');
        }

        try {
            return DB::transaction(function () use (
                $provider,
                $fileHash,
                $originalName,
                $storedPath,
                $parsed,
                $userId
            ) {
                $batch = SettlementBatch::create([
                    'provider' => $provider,
                    'original_filename' => $originalName,
                    'file_sha256' => $fileHash,
                    'currency' => $parsed['currency'],
                    'period_start' => $parsed['period_start'],
                    'period_end' => $parsed['period_end'],
                    'row_count' => $parsed['row_count'],
                    'gross_total' => $parsed['gross_total'],
                    'fees_total' => $parsed['fees_total'],
                    'net_total' => $parsed['net_total'],
                    'status' => 'imported',
                    'imported_by' => $userId,
                    'imported_at' => now(),
                    'metadata' => [
                        'evidence_path' => $storedPath,
                        'storage_disk' => 'local',
                        'import_version' => 1,
                    ],
                ]);

                foreach ($parsed['rows'] as $index => $row) {
                    $contentFingerprint = hash(
                        'sha256',
                        json_encode(
                            $this->fingerprintData($row),
                            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                        )
                    );

                    $rowFingerprint = hash(
                        'sha256',
                        $provider . '|' .
                        $fileHash . '|' .
                        ($index + 1) . '|' .
                        $contentFingerprint
                    );

                    $rawData = $row['raw_data'] ?? [];
                    $rawData['_content_fingerprint'] = $contentFingerprint;

                    ProviderSettlement::create([
                        'settlement_batch_id' => $batch->id,
                        'provider' => $provider,
                        'provider_reference' => null,
                        'payout_date' => $row['payout_date'],
                        'recipient' => $row['recipient'],
                        'currency' => $row['currency'],
                        'gross_amount' => $row['gross_amount'],
                        'transaction_fee' => $row['transaction_fee'],
                        'payable_amount' => $row['payable_amount'],
                        'deducted_amount' => $row['deducted_amount'],
                        'added_amount' => $row['added_amount'],
                        'settled_amount' => $row['settled_amount'],
                        'provider_status' => $row['provider_status'],
                        'row_fingerprint' => $rowFingerprint,
                        'raw_data' => $rawData,
                        'reconciliation_status' => 'unmatched',
                    ]);
                }

                $this->auditService->record(
                    'treasury.provider_settlement.batch_imported',
                    $batch,
                    null,
                    [
                        'provider' => $provider,
                        'row_count' => $batch->row_count,
                        'gross_total' => $batch->gross_total,
                        'fees_total' => $batch->fees_total,
                        'net_total' => $batch->net_total,
                        'file_sha256' => $fileHash,
                    ],
                    $userId,
                    'SETTLEMENT-BATCH-' . $batch->id
                );

                return $batch->loadCount('settlements');
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPath);

            throw $exception;
        }
    }

    private function fingerprintData(array $row): array
    {
        return [
            'payout_date' => isset($row['payout_date'])
                ? $row['payout_date']->format('Y-m-d H:i:s')
                : null,
            'recipient' => $row['recipient'] ?? null,
            'currency' => $row['currency'] ?? null,
            'gross_amount' => $row['gross_amount'] ?? null,
            'transaction_fee' => $row['transaction_fee'] ?? null,
            'payable_amount' => $row['payable_amount'] ?? null,
            'deducted_amount' => $row['deducted_amount'] ?? null,
            'added_amount' => $row['added_amount'] ?? null,
            'settled_amount' => $row['settled_amount'] ?? null,
            'provider_status' => $row['provider_status'] ?? null,
        ];
    }
}
