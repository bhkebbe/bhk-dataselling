<?php

namespace App\Services\Treasury;

use App\Models\JournalEntry;
use App\Models\TreasuryFinancialEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class FinancialEventProcessor
{
    /**
     * Process one source event and attach its posted journal atomically.
     *
     * The callback must return a persisted, successfully posted JournalEntry.
     * It must not perform unrelated external API calls inside this transaction.
     */
    public function process(
        string $eventType,
        string $eventReference,
        string $sourceType,
        int $sourceId,
        callable $journalFactory
    ): ?JournalEntry {
        $eventType = trim($eventType);
        $eventReference = trim($eventReference);
        $sourceType = trim($sourceType);

        if ($eventType === '' || strlen($eventType) > 100) {
            $this->fail('event_type', 'A valid event type is required (maximum 100 characters).');
        }

        if ($eventReference === '' || strlen($eventReference) > 150) {
            $this->fail('event_reference', 'A valid event reference is required (maximum 150 characters).');
        }

        if ($sourceType === '' || strlen($sourceType) > 100 || $sourceId < 1) {
            $this->fail('source', 'A valid source type and positive source ID are required.');
        }

        try {
            return DB::transaction(function () use (
                $eventType,
                $eventReference,
                $sourceType,
                $sourceId,
                $journalFactory
            ) {
                TreasuryFinancialEvent::firstOrCreate(
                    [
                        'event_type' => $eventType,
                        'event_reference' => $eventReference,
                    ],
                    [
                        'source_type' => $sourceType,
                        'source_id' => $sourceId,
                        'processing_status' => 'pending',
                        'attempts' => 0,
                    ]
                );

                $event = TreasuryFinancialEvent::query()
                    ->where('event_type', $eventType)
                    ->where('event_reference', $eventReference)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $event->source_type !== $sourceType ||
                    (int) $event->source_id !== $sourceId
                ) {
                    $this->fail(
                        'event_reference',
                        'This event reference is already assigned to a different source.'
                    );
                }

                if ($event->processing_status === 'posted') {
                    $existingJournal = $event->journalEntry;

                    if (
                        !$existingJournal ||
                        $existingJournal->status !== 'posted' ||
                        !$existingJournal->exists
                    ) {
                        throw new RuntimeException(
                            'Financial event integrity error: the event is marked posted but its posted journal is missing or invalid.'
                        );
                    }

                    return $existingJournal;
                }

                if ($event->processing_status === 'ignored') {
                    return null;
                }

                $event->forceFill([
                    'processing_status' => 'processing',
                    'attempts' => (int) $event->attempts + 1,
                    'last_error' => null,
                ])->save();

                $journal = $journalFactory($event);

                if (
                    !$journal instanceof JournalEntry ||
                    $journal->status !== 'posted' ||
                    !$journal->exists ||
                    !$journal->getKey()
                ) {
                    throw new RuntimeException(
                        'The financial-event callback must return a persisted, posted JournalEntry.'
                    );
                }

                $journalExists = JournalEntry::query()
                    ->whereKey($journal->getKey())
                    ->where('status', 'posted')
                    ->exists();

                if (!$journalExists) {
                    throw new RuntimeException(
                        'The returned journal entry could not be verified as a persisted posted journal.'
                    );
                }

                $event->forceFill([
                    'processing_status' => 'posted',
                    'journal_entry_id' => $journal->getKey(),
                    'processed_at' => now(),
                    'last_error' => null,
                ])->save();

                return $journal;
            }, 3);
        } catch (Throwable $exception) {
            throw $exception;
        }
    }

    /**
     * Record failure separately because the posting transaction rolls back.
     */
    public function recordFailure(
        string $eventType,
        string $eventReference,
        string $sourceType,
        int $sourceId,
        Throwable $exception
    ): void {
        try {
            DB::transaction(function () use (
                $eventType,
                $eventReference,
                $sourceType,
                $sourceId,
                $exception
            ) {
                $event = TreasuryFinancialEvent::query()
                    ->where('event_type', $eventType)
                    ->where('event_reference', $eventReference)
                    ->lockForUpdate()
                    ->first();

                if (!$event) {
                    TreasuryFinancialEvent::create([
                        'event_type' => $eventType,
                        'event_reference' => $eventReference,
                        'source_type' => $sourceType,
                        'source_id' => $sourceId,
                        'processing_status' => 'failed',
                        'attempts' => 1,
                        'last_error' => 'Financial event processing failed. Review application logs for technical details.',
                    ]);

                    return;
                }

                // Never overwrite a completed or deliberately ignored event.
                if (
                    $event->processing_status === 'posted' ||
                    $event->processing_status === 'ignored'
                ) {
                    return;
                }

                // Defensive protection against changing another source's event.
                if (
                    $event->source_type !== $sourceType ||
                    (int) $event->source_id !== $sourceId
                ) {
                    report(new RuntimeException(
                        'Financial event failure was not recorded because its reference belongs to a different source.'
                    ));

                    return;
                }

                $event->forceFill([
                    'processing_status' => 'failed',
                    'attempts' => (int) $event->attempts + 1,
                    'last_error' => 'Financial event processing failed. Review application logs for technical details.',
                ])->save();
            }, 3);
        } catch (Throwable $recordingException) {
            report($recordingException);
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
