<?php

namespace App\Console\Commands;

use App\Models\DataTransaction;
use App\Services\Data\DataTransactionProcessor;
use App\Services\Providers\VtpassService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReconcileVtpassDataTransactions extends Command
{
    protected $signature = 'vtpass:reconcile-data {--limit=30 : Maximum pending transactions to query}';

    protected $description = 'Reconcile existing VTpass Data requests without resubmitting purchases';

    public function handle(
        VtpassService $vtpass,
        DataTransactionProcessor $processor
    ): int {
        $limit = filter_var(
            $this->option('limit'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 100]]
        );

        if ($limit === false) {
            $this->error('Limit must be between 1 and 100.');
            return self::FAILURE;
        }

        $rows = DataTransaction::query()
            ->where('provider', 'vtpass')
            ->where('status', 'pending')
            ->whereNotNull('provider_reference')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($rows as $row) {
            try {
                $result = $vtpass->checkTransaction(
                    $row->provider_reference
                );

                $storedResult = $result;
                $responseJson = json_encode(
                    $result['response'] ?? null,
                    JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE
                    | JSON_INVALID_UTF8_SUBSTITUTE
                );

                if (
                    is_string($responseJson)
                    && strlen($responseJson) > 3072
                ) {
                    $storedResult['response'] = [
                        'truncated' => true,
                        'original_bytes' => strlen($responseJson),
                        'request_id' => data_get($result, 'response.requestId'),
                        'code' => data_get($result, 'response.code'),
                        'transaction_status' => data_get(
                            $result,
                            'response.content.transactions.status'
                        ),
                    ];
                }

                $check = [
                    'checked_at' => now()->toIso8601String(),
                    'result' => $storedResult,
                ];

                $outcome = strtolower(
                    (string) ($result['outcome'] ?? 'unknown')
                );

                if (!in_array(
                    $outcome,
                    ['delivered', 'failed'],
                    true
                )) {
                    $this->append($row->id, $check);

                    $this->line(
                        $row->reference
                        . ' — '
                        . $outcome
                        . ' (remains pending; no refund or earnings)'
                    );

                    continue;
                }

                $resolved = $processor->processVerifiedOutcome(
                    $row,
                    $outcome,
                    [
                        'verification_source' => 'vtpass_status_reconciliation',
                        'reference_verified' => $result['reference_verified'] ?? false,
                        'provider_reference' => $result['provider_reference'] ?? null,
                        'provider_status' => $result['provider_status'] ?? null,
                        'code' => $result['code'] ?? null,
                        'status_check' => [
                            'provider' => 'vtpass',
                            'requested_reference' => $row->provider_reference,
                            'provider_reference' => $result['provider_reference'] ?? null,
                            'reference_verified' => $result['reference_verified'] ?? false,
                            'adapter_classification' => $outcome,
                            'provider_status' => $result['provider_status'] ?? null,
                            'code' => $result['code'] ?? null,
                            'response' => $storedResult['response'] ?? null,
                            'checked_at' => $check['checked_at'],
                        ],
                    ]
                );

                $this->info(
                    $resolved->reference
                    . ' — local status: '
                    . $resolved->status
                );
            } catch (Throwable $e) {
                report($e);

                $this->append($row->id, $check ?? [
                    'checked_at' => now()->toIso8601String(),
                    'result' => ['outcome' => 'reconciliation_error'],
                ]);

                $this->warn(
                    $row->reference
                    . ' — reconciliation could not complete; '
                    . 'check logs and transaction status.'
                );
            }
        }

        $this->info(
            'VTpass Data reconciliation finished. '
            . 'No purchase was resubmitted.'
        );

        return self::SUCCESS;
    }

    private function append(int $id, array $check): void
    {
        DB::transaction(function () use ($id, $check) {
            $row = DataTransaction::query()
                ->whereKey($id)
                ->lockForUpdate()
                ->first();

            if (!$row || $row->status !== 'pending') {
                return;
            }

            $data = is_array($row->provider_response)
                ? $row->provider_response
                : (json_decode(
                    (string) $row->provider_response,
                    true
                ) ?: []);

            $history = $data['status_check_history'] ?? [];

            if (!is_array($history)) {
                $history = [];
            }

            $history[] = $check;
            $history = array_slice($history, -10);

            $data['status_check_history'] = $history;
            $data['last_status_check'] = $check;

            $row->update([
                'provider_response' => json_encode(
                    $data,
                    JSON_UNESCAPED_SLASHES
                    | JSON_INVALID_UTF8_SUBSTITUTE
                ),
            ]);
        });
    }
}
