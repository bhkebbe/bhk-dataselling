<?php

namespace App\Services\Treasury;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalPostingService
{
    /**
     * Public posting cannot attach a reversal to an arbitrary journal.
     */
    public function post(
        array $entry,
        array $lines,
        ?int $postedBy = null
    ): JournalEntry {
        if (array_key_exists('reversal_of_id', $entry)) {
            $this->fail('reversal_of_id', 'Reversals must use the dedicated reverse method.');
        }

        return $this->createAndPost($entry, $lines, $postedBy, false);
    }

    /**
     * Create and post a balanced journal atomically.
     */
    private function createAndPost(
        array $entry,
        array $lines,
        ?int $postedBy,
        bool $isReversal
    ): JournalEntry {
        if (count($lines) < 2 || count($lines) > 500) {
            $this->fail('lines', 'A journal must contain between 2 and 500 lines.');
        }

        $entryNumber = trim((string) ($entry['entry_number'] ?? ''));

        if ($entryNumber === '' || strlen($entryNumber) > 50) {
            $this->fail('entry_number', 'A journal entry number is required and must not exceed 50 characters.');
        }

        $reference = trim((string) ($entry['reference'] ?? $entryNumber));

        if ($reference === '' || strlen($reference) > 100) {
            $this->fail('reference', 'A valid journal reference of at most 100 characters is required.');
        }

        $eventType = trim((string) ($entry['event_type'] ?? 'manual'));

        if ($eventType === '' || strlen($eventType) > 50) {
            $this->fail('event_type', 'A valid event type is required (maximum 50 characters).');
        }

        $description = trim((string) ($entry['description'] ?? ''));

        if ($description === '') {
            $this->fail('description', 'A journal description is required.');
        }

        $sourceType = isset($entry['source_type'])
            ? trim((string) $entry['source_type'])
            : null;

        if ($sourceType === '') {
            $sourceType = null;
        }

        if ($sourceType !== null && strlen($sourceType) > 100) {
            $this->fail('source_type', 'The source type must not exceed 100 characters.');
        }

        $sourceId = $entry['source_id'] ?? null;

        if ($sourceId !== null && (!filter_var($sourceId, FILTER_VALIDATE_INT) || (int) $sourceId < 1)) {
            $this->fail('source_id', 'The source ID must be a positive integer.');
        }

        $currency = strtoupper(trim((string) ($entry['currency'] ?? 'NGN')));

        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            $this->fail('currency', 'A valid three-letter currency code is required.');
        }

        $dateInput = trim((string) ($entry['transaction_date'] ?? now()->format('Y-m-d')));

        $transactionDate = $this->normalizeTransactionDate($dateInput);

        $reversalOfId = $entry['reversal_of_id'] ?? null;

        if (!$isReversal && $reversalOfId !== null) {
            $this->fail('reversal_of_id', 'Only the reversal process may set a reversal reference.');
        }

        return DB::transaction(function () use (
            $entryNumber,
            $reference,
            $eventType,
            $description,
            $sourceType,
            $sourceId,
            $currency,
            $transactionDate,
            $lines,
            $postedBy,
            $reversalOfId
        ) {
            if (JournalEntry::where('entry_number', $entryNumber)->exists()) {
                $this->fail('entry_number', 'This journal entry number has already been used.');
            }

            if (JournalEntry::where('reference', $reference)->exists()) {
                $this->fail('reference', 'This journal reference has already been used.');
            }

            $prepared = [];
            $accountIds = [];
            $totalDebits = 0;
            $totalCredits = 0;

            foreach ($lines as $index => $line) {
                if (!is_array($line)) {
                    $this->fail("lines.{$index}", 'Invalid journal line.');
                }

                $hasId = isset($line['chart_of_account_id']);
                $hasCode = isset($line['account_code']);

                if ($hasId === $hasCode) {
                    $this->fail("lines.{$index}", 'Specify exactly one account ID or account code.');
                }

                $accountId = null;
                $accountCode = null;

                if ($hasId) {
                    $accountId = filter_var(
                        $line['chart_of_account_id'],
                        FILTER_VALIDATE_INT
                    );

                    if (!$accountId || $accountId < 1) {
                        $this->fail("lines.{$index}", 'Invalid chart-of-account ID.');
                    }

                    $accountIds[] = $accountId;
                } else {
                    $accountCode = trim((string) $line['account_code']);

                    if ($accountCode === '' || strlen($accountCode) > 20) {
                        $this->fail("lines.{$index}", 'A valid account code is required.');
                    }
                }

                $debit = $this->toMinorUnits($line['debit'] ?? '0');
                $credit = $this->toMinorUnits($line['credit'] ?? '0');

                if (($debit > 0) === ($credit > 0)) {
                    $this->fail(
                        "lines.{$index}",
                        'Each line must contain a debit or a credit, never both or neither.'
                    );
                }

                if (
                    $totalDebits > PHP_INT_MAX - $debit ||
                    $totalCredits > PHP_INT_MAX - $credit
                ) {
                    $this->fail('lines', 'The journal total exceeds the supported monetary limit.');
                }

                $totalDebits += $debit;
                $totalCredits += $credit;

                $prepared[] = [
                    'index' => $index,
                    'account_id' => $accountId,
                    'account_code' => $accountCode,
                    'debit' => $debit,
                    'credit' => $credit,
                ];
            }

            if ($totalDebits <= 0 || $totalDebits !== $totalCredits) {
                $this->fail(
                    'lines',
                    'Journal is not balanced. Total debits must equal total credits and be greater than zero.'
                );
            }

            $accounts = collect();

            if ($accountIds !== []) {
                $accounts = ChartOfAccount::whereIn('id', array_unique($accountIds))
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
            }

            $codes = collect($prepared)
                ->pluck('account_code')
                ->filter()
                ->unique()
                ->values();

            $accountsByCode = $codes->isEmpty()
                ? collect()
                : ChartOfAccount::whereIn('account_code', $codes)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('account_code');

            $resolved = [];
            $resolvedLines = [];

            foreach ($prepared as $line) {
                $account = $line['account_id'] !== null
                    ? $accounts->get($line['account_id'])
                    : $accountsByCode->get($line['account_code']);

                if (!$account) {
                    $this->fail(
                        "lines.{$line['index']}",
                        'The specified chart-of-accounts record does not exist.'
                    );
                }

                if (!$account->is_active) {
                    $this->fail("lines.{$line['index']}", 'Posting to an inactive account is prohibited.');
                }

                $resolved[$account->id] = $account;
                $line['chart_of_account_id'] = $account->id;
                $resolvedLines[] = $line;
            }

            $parentIds = ChartOfAccount::whereIn('parent_id', array_keys($resolved))
                ->pluck('parent_id')
                ->unique()
                ->all();

            foreach ($resolvedLines as $line) {
                if (in_array($line['chart_of_account_id'], $parentIds, true)) {
                    $this->fail(
                        "lines.{$line['index']}",
                        'Posting directly to a parent account is prohibited.'
                    );
                }
            }

            $journal = JournalEntry::create([
                'entry_number' => $entryNumber,
                'reference' => $reference,
                'event_type' => $eventType,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description' => $description,
                'transaction_date' => $transactionDate,
                'currency' => $currency,
                'status' => 'draft',
                'posted_by' => null,
                'posted_at' => null,
                'reversal_of_id' => $reversalOfId,
            ]);

            foreach ($resolvedLines as $line) {
                $journal->lines()->create([
                    'chart_of_account_id' => $line['chart_of_account_id'],
                    'debit' => $this->fromMinorUnits($line['debit']),
                    'credit' => $this->fromMinorUnits($line['credit']),
                ]);
            }

            $journal->forceFill([
                'status' => 'posted',
                'posted_by' => $postedBy,
                'posted_at' => now(),
            ])->save();

            return $journal->load('lines.account');
        }, 3);
    }

    /**
     * Reverse a posted journal with equal and opposite lines.
     */
    public function reverse(
        int $journalId,
        string $reversalEntryNumber,
        ?int $postedBy = null,
        ?string $reason = null
    ): JournalEntry {
        return DB::transaction(function () use (
            $journalId,
            $reversalEntryNumber,
            $postedBy,
            $reason
        ) {
            $original = JournalEntry::whereKey($journalId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($original->status !== 'posted') {
                $this->fail('journal', 'Only posted journals can be reversed.');
            }

            if ($original->reversal_of_id !== null) {
                $this->fail('journal', 'A reversal journal cannot itself be reversed.');
            }

            if ($original->reversal()->exists()) {
                $this->fail('journal', 'This journal has already been reversed.');
            }

            $original->load('lines');

            if ($original->lines->count() < 2) {
                $this->fail('journal', 'The original journal has invalid or incomplete lines.');
            }

            $reversalLines = $original->lines->map(fn ($line) => [
                'chart_of_account_id' => $line->chart_of_account_id,
                'debit' => $line->credit,
                'credit' => $line->debit,
            ])->all();

            $entryNumber = trim($reversalEntryNumber);

            if ($entryNumber === '' || strlen($entryNumber) > 50) {
                $this->fail('entry_number', 'A valid reversal entry number is required.');
            }

            return $this->createAndPost([
                'entry_number' => $entryNumber,
                'reference' => $entryNumber,
                'event_type' => 'reversal',
                'source_type' => JournalEntry::class,
                'source_id' => $original->id,
                'description' => trim($reason ?: 'Reversal of journal ' . $original->entry_number),
                'transaction_date' => now()->format('Y-m-d H:i:s'),
                'currency' => $original->currency,
                'reversal_of_id' => $original->id,
            ], $reversalLines, $postedBy, true);
        }, 3);
    }

    /**
     * Accept only exact calendar dates or exact SQL date-time values.
     * Reject PHP date normalization, such as February 30.
     */
    private function normalizeTransactionDate(string $value): string
    {
        foreach (['!Y-m-d', '!Y-m-d H:i:s'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();

            if (
                $date !== false &&
                ($errors === false || (
                    $errors['warning_count'] === 0 &&
                    $errors['error_count'] === 0
                ))
            ) {
                $expected = $format === '!Y-m-d'
                    ? $date->format('Y-m-d')
                    : $date->format('Y-m-d H:i:s');

                if ($expected === $value) {
                    return $date->format('Y-m-d H:i:s');
                }
            }
        }

        $this->fail('transaction_date', 'Use a valid date (YYYY-MM-DD) or date-time (YYYY-MM-DD HH:MM:SS).');
    }
    private function toMinorUnits(mixed $amount): int
    {
        if (!is_string($amount) && !is_int($amount)) {
            $this->fail('amount', 'Amounts must be supplied as strings or integers, not floating-point values.');
        }

        $value = trim((string) $amount);

        if (!preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/', $value)) {
            $this->fail('amount', 'Amounts must be non-negative numbers with at most two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
        $fraction = str_pad($fraction, 2, '0');

        if (strlen($whole) > 15) {
            $this->fail('amount', 'The amount exceeds the supported limit.');
        }

        return ((int) $whole * 100) + (int) $fraction;
    }

    private function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100) . '.' . str_pad(
            (string) ($amount % 100),
            2,
            '0',
            STR_PAD_LEFT
        );
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
