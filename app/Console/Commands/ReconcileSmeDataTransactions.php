<?php

namespace App\Console\Commands;

use App\Models\DataTransaction;
use App\Services\Providers\SmeApiService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReconcileSmeDataTransactions extends Command
{
    protected $signature = 'smeapi:reconcile-data
                            {--limit=20 : Maximum pending transactions to check}';

    protected $description =
        'Check pending SME API data transactions without resubmitting purchases or changing balances';

    public function handle(SmeApiService $provider): int
    {
        $limit = filter_var(
            $this->option('limit'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 100]]
        );

        if ($limit === false) {
            $this->error('The limit must be between 1 and 100.');

            return self::FAILURE;
        }

        $transactions = DataTransaction::query()
            ->where('provider', 'smeapi')
            ->where('status', 'pending')
            ->whereNotNull('reference')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($transactions->isEmpty()) {
            $this->info('No pending SME API data transactions found.');

            return self::SUCCESS;
        }

        $this->info(
            'Checking '.$transactions->count()
            .' pending transaction(s). No purchases or refunds will be made.'
        );

        foreach ($transactions as $transaction) {
            try {
                $result = $provider->checkTransactionStatus(
                    $transaction->reference
                );

                $body = $result['body'] ?? null;
                $providerStatus = is_array($body)
                    ? (string) ($body['status'] ?? 'unknown')
                    : 'unknown';

                $bodyJson = json_encode(
                    $body,
                    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
                );

                if (is_string($bodyJson) && strlen($bodyJson) > 3072) {
                    $body = [
                        'truncated' => true,
                        'original_bytes' => strlen($bodyJson),
                        'status' => $providerStatus,
                        'code' => is_array($result['body'] ?? null)
                            ? ($result['body']['code'] ?? null)
                            : null,
                    ];
                }

                $check = [
                    'provider' => 'smeapi',
                    'checked_at' => now()->toIso8601String(),
                    'http_status' => $result['http_status'] ?? null,
                    'http_successful' => $result['http_successful'] ?? false,
                    'provider_status' => $providerStatus,
                    'body' => $body,
                ];

                $this->appendStatusCheck($transaction->id, $check);

                $this->line(
                    'Reference: '.$transaction->reference
                    .' | HTTP: '.($result['http_status'] ?? 'unknown')
                    .' | Provider status: '.$providerStatus
                );

                Log::info('SME API transaction status checked.', [
                    'transaction_id' => $transaction->id,
                    'reference' => $transaction->reference,
                    'http_status' => $result['http_status'] ?? null,
                    'provider_status' => $providerStatus,
                ]);
            } catch (ConnectionException $exception) {
                $this->warn(
                    'Status check timed out or connection failed for '
                    .$transaction->reference.'. It remains pending.'
                );

                Log::warning('SME API status check connection failed.', [
                    'transaction_id' => $transaction->id,
                    'reference' => $transaction->reference,
                ]);
            } catch (Throwable $exception) {
                $this->warn(
                    'Status check failed for '.$transaction->reference
                    .'. Review application logs.'
                );

                Log::warning('SME API status check failed.', [
                    'transaction_id' => $transaction->id,
                    'reference' => $transaction->reference,
                    'exception' => $exception::class,
                ]);
            }
        }

        $this->info(
            'Status checks completed. Local statuses and wallet balances were not changed.'
        );

        return self::SUCCESS;
    }

    /**
     * Append the provider response without changing transaction or wallet status.
     */
    private function appendStatusCheck(int $transactionId, array $check): void
    {
        DB::transaction(function () use ($transactionId, $check) {
            $transaction = DataTransaction::query()
                ->whereKey($transactionId)
                ->lockForUpdate()
                ->first();

            if (!$transaction || $transaction->status !== 'pending') {
                return;
            }

            $existing = $transaction->provider_response;

            if (is_array($existing)) {
                $data = $existing;
            } elseif (is_string($existing) && $existing !== '') {
                $decoded = json_decode($existing, true);

                $data = is_array($decoded)
                    ? $decoded
                    : ['original_provider_response' => $existing];
            } else {
                $data = [];
            }

            $history = $data['status_check_history'] ?? [];
            if (!is_array($history)) {
                $history = [];
            }

            $history[] = $check;
            $history = array_slice($history, -10);

            $data['status_check_history'] = $history;
            $data['last_status_check'] = $check;

            $transaction->update([
                'provider_response' => json_encode(
                    $data,
                    JSON_UNESCAPED_UNICODE
                    | JSON_INVALID_UTF8_SUBSTITUTE
                    | JSON_THROW_ON_ERROR
                ),
            ]);
        }, 5);
    }
}
