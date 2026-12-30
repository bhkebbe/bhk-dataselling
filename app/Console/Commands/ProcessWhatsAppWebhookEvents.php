<?php

namespace App\Console\Commands;

use App\Models\WhatsAppWebhookEvent;
use App\Services\Data\WhatsAppWebhookProcessor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessWhatsAppWebhookEvents extends Command
{
    protected $signature = 'whatsapp:process-webhook-events
                            {--limit=20}
                            {--max-attempts=10}
                            {--retry-minutes=2}';

    protected $description = 'Process persisted WhatsApp webhook events safely.';

    public function handle(WhatsAppWebhookProcessor $processor): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        $maxAttempts = filter_var(
            $this->option('max-attempts'),
            FILTER_VALIDATE_INT
        );
        $retryMinutes = filter_var(
            $this->option('retry-minutes'),
            FILTER_VALIDATE_INT
        );

        if ($limit === false || $limit < 1 || $limit > 100) {
            $this->error('The limit must be between 1 and 100.');
            return self::FAILURE;
        }

        if ($maxAttempts === false || $maxAttempts < 1 || $maxAttempts > 20) {
            $this->error('Max attempts must be between 1 and 20.');
            return self::FAILURE;
        }

        if ($retryMinutes === false || $retryMinutes < 1 || $retryMinutes > 60) {
            $this->error('Retry minutes must be between 1 and 60.');
            return self::FAILURE;
        }

        $cutoff = now()->subMinutes($retryMinutes);

        $eventIds = WhatsAppWebhookEvent::query()
            ->where('status', 'received')
            ->where('attempts', '<', $maxAttempts)
            ->where(function ($query) use ($cutoff) {
                $query->whereNull('last_attempt_at')
                    ->orWhere('last_attempt_at', '<=', $cutoff);
            })
            ->orderBy('received_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $processed = 0;
        $deferred = 0;
        $failed = 0;

        foreach ($eventIds as $eventId) {
            $id = (int) $eventId;

            try {
                if ($processor->process($id)) {
                    $processed++;
                    continue;
                }

                $deferred++;

                // Bound retries for unmatched delivery-status events too.
                DB::transaction(function () use ($id, $maxAttempts, &$failed): void {
                    $event = WhatsAppWebhookEvent::query()
                        ->lockForUpdate()
                        ->find($id);

                    if (
                        !$event
                        || $event->status !== 'received'
                        || $event->attempts < $maxAttempts
                    ) {
                        return;
                    }

                    $event->update([
                        'status' => 'failed',
                        'last_error' => 'Automatic retry limit reached. Manual review is required.',
                    ]);

                    $failed++;
                });
            } catch (Throwable $exception) {
                // The processor transaction rolls back on exceptions.
                // Record the failed attempt separately so retries are bounded.
                DB::transaction(function () use (
                    $id,
                    $maxAttempts,
                    $exception,
                    &$failed
                ): void {
                    $event = WhatsAppWebhookEvent::query()
                        ->lockForUpdate()
                        ->find($id);

                    if (!$event || $event->status === 'processed') {
                        return;
                    }

                    $attempts = (int) $event->attempts + 1;
                    $exhausted = $attempts >= $maxAttempts;

                    $event->update([
                        'attempts' => $attempts,
                        'last_attempt_at' => now(),
                        'status' => $exhausted ? 'failed' : 'received',
                        'last_error' => $exhausted
                            ? 'Automatic retry limit reached. Last exception: '
                                . get_class($exception)
                            : 'Processing failed: ' . get_class($exception),
                    ]);

                    if ($exhausted) {
                        $failed++;
                    }
                });

                // Log database error identifiers only. Never log SQL,
                // bindings, webhook payloads, PINs, phone numbers or secrets.
                $databaseException = $exception instanceof \PDOException
                    ? $exception
                    : $exception->getPrevious();

                $errorInfo = $databaseException instanceof \PDOException
                    ? $databaseException->errorInfo
                    : null;

                $sqlState = is_array($errorInfo) && isset($errorInfo[0])
                    ? (string) $errorInfo[0]
                    : (string) $exception->getCode();

                $driverErrorNumber = is_array($errorInfo)
                    && isset($errorInfo[1])
                    && is_numeric($errorInfo[1])
                        ? (int) $errorInfo[1]
                        : null;

                // Extract only the missing table name for MySQL error 1146.
                $databaseMessage = is_array($errorInfo)
                    && isset($errorInfo[2])
                        ? (string) $errorInfo[2]
                        : '';

                $missingTable = null;

                if (
                    $sqlState === '42S02'
                    && $driverErrorNumber === 1146
                    && preg_match(
                        "/Table '[^']*\\.([^']+)' doesn't exist/i",
                        $databaseMessage,
                        $matches
                    )
                ) {
                    $missingTable = $matches[1];
                }

                Log::error('WhatsApp webhook event processing failed.', [
                    'event_id' => $id,
                    'exception_class' => get_class($exception),
                    'sqlstate' => $sqlState,
                    'driver_error_number' => $driverErrorNumber,
                    'missing_table' => $missingTable,
                ]);
            }
        }

        $this->info(
            "Processed: {$processed}; deferred: {$deferred}; "
            . "failed permanently: {$failed}; examined: {$eventIds->count()}."
        );

        return self::SUCCESS;
    }
}
