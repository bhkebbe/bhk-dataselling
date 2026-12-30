<?php

namespace App\Services\Treasury\Settlements;

use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PaystackSettlementCsvParser
{
    public const MAX_FILE_BYTES = 5242880;
    public const MAX_ROWS = 20000;

    private const REQUIRED_HEADERS = [
        'when',
        'recipient',
        'currency',
        'gross amount',
        'transaction fees',
        'payable amount',
        'deducted amount',
        'added amount',
        'settled amount',
        'status',
    ];

    public function parse(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('The uploaded settlement file cannot be read.');
        }

        $size = filesize($path);

        if ($size === false || $size < 1 || $size > self::MAX_FILE_BYTES) {
            throw ValidationException::withMessages([
                'file' => 'The CSV file is empty or exceeds the 5 MB limit.',
            ]);
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to open the settlement CSV file.');
        }

        try {
            $delimiter = $this->detectDelimiter($handle);
            rewind($handle);

            $headers = fgetcsv($handle, 0, $delimiter);

            if (!is_array($headers) || count($headers) < count(self::REQUIRED_HEADERS)) {
                $this->fail('The CSV header row is missing or incomplete.');
            }

            $headerMap = $this->mapHeaders($headers);
            $rows = [];
            $line = 1;

            while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
                $line++;

                if ($this->isBlankRow($values)) {
                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    $this->fail('The CSV exceeds the maximum of 20,000 payout rows.');
                }

                if (count($values) !== count($headers)) {
                    $this->fail("CSV row {$line} has an inconsistent number of columns.");
                }

                $raw = [];

                foreach ($headerMap as $name => $index) {
                    $raw[$name] = trim((string) ($values[$index] ?? ''));
                }

                $rows[] = $this->normalizeRow($raw, $line);
            }

            if ($rows === []) {
                $this->fail('The CSV contains no payout records.');
            }

            return [
                'rows' => $rows,
                'row_count' => count($rows),
                'currency' => $this->singleCurrency($rows),
                'gross_total' => $this->formatMinor(
                    $this->sumMinor($rows, 'gross_minor')
                ),
                'fees_total' => $this->formatMinor(
                    $this->sumMinor($rows, 'fee_minor')
                ),
                'net_total' => $this->formatMinor(
                    $this->sumMinor($rows, 'settled_minor')
                ),
                'period_start' => collect($rows)->min('payout_date')->format('Y-m-d'),
                'period_end' => collect($rows)->max('payout_date')->format('Y-m-d'),
            ];
        } finally {
            fclose($handle);
        }
    }

    private function detectDelimiter($handle): string
    {
        $sample = fgets($handle);

        if ($sample === false) {
            $this->fail('The CSV file is empty.');
        }

        $counts = [
            ',' => substr_count($sample, ','),
            ';' => substr_count($sample, ';'),
            "\t" => substr_count($sample, "\t"),
        ];

        arsort($counts);
        $delimiter = array_key_first($counts);

        if ($counts[$delimiter] < 9) {
            $this->fail('The CSV delimiter or header format is not supported.');
        }

        return $delimiter;
    }

    private function mapHeaders(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $index => $header) {
            $name = strtolower(trim((string) $header));

            if ($index === 0) {
                $name = preg_replace('/^\xEF\xBB\xBF/', '', $name);
            }

            $name = preg_replace('/\s+/', ' ', $name);
            $name = preg_replace('/\s*\([^)]*\)\s*$/', '', $name);
            $normalized[$name] = $index;
        }

        $map = [];

        foreach (self::REQUIRED_HEADERS as $required) {
            if (!array_key_exists($required, $normalized)) {
                $this->fail("Required CSV column is missing: {$required}.");
            }

            $map[$required] = $normalized[$required];
        }

        return $map;
    }

    private function normalizeRow(array $raw, int $line): array
    {
        foreach (['when', 'recipient', 'currency', 'status'] as $field) {
            if (($raw[$field] ?? '') === '') {
                $this->fail("CSV row {$line}: {$field} is required.");
            }
        }

        try {
            $date = Carbon::parse($raw['when']);
        } catch (\Throwable $exception) {
            $this->fail("CSV row {$line}: invalid payout date.");
        }

        if ($date->isFuture()) {
            $this->fail("CSV row {$line}: payout date cannot be in the future.");
        }

        $currency = strtoupper(trim($raw['currency']));

        if (!preg_match('/\A[A-Z]{3}\z/', $currency)) {
            $this->fail("CSV row {$line}: invalid currency code.");
        }

        $gross = $this->toMinor($raw['gross amount'], $line, 'gross amount');
        $fee = $this->toMinor($raw['transaction fees'], $line, 'transaction fees');
        $payable = $this->toMinor($raw['payable amount'], $line, 'payable amount');
        $deducted = $this->toMinor($raw['deducted amount'], $line, 'deducted amount');
        $added = $this->toMinor($raw['added amount'], $line, 'added amount');
        $settled = $this->toMinor($raw['settled amount'], $line, 'settled amount');

        if ($gross <= 0 || $fee < 0 || $deducted < 0 || $added < 0 || $settled < 0) {
            $this->fail("CSV row {$line}: amounts must be valid non-negative values and gross must be positive.");
        }

        if ($gross - $fee !== $payable) {
            $this->fail("CSV row {$line}: payable amount does not equal gross amount minus transaction fees.");
        }

        if ($payable - $deducted + $added !== $settled) {
            $this->fail("CSV row {$line}: settled amount does not equal payable minus deducted plus added.");
        }

        $status = strtolower(trim($raw['status']));

        if (strlen($status) > 100) {
            $this->fail("CSV row {$line}: status is too long.");
        }

        return [
            'payout_date' => $date,
            'recipient' => mb_substr(trim($raw['recipient']), 0, 255),
            'currency' => $currency,
            'gross_amount' => $this->formatMinor($gross),
            'transaction_fee' => $this->formatMinor($fee),
            'payable_amount' => $this->formatMinor($payable),
            'deducted_amount' => $this->formatMinor($deducted),
            'added_amount' => $this->formatMinor($added),
            'settled_amount' => $this->formatMinor($settled),
            'provider_status' => $status,
            'gross_minor' => $gross,
            'fee_minor' => $fee,
            'settled_minor' => $settled,
            'raw_data' => $raw,
        ];
    }

    private function toMinor(string $value, int $line, string $field): int
    {
        $value = trim(str_replace(["₦", ',', ' '], '', $value));

        if (!preg_match('/\A(?:0|[1-9][0-9]{0,15})(?:\.[0-9]{1,2})?\z/', $value)) {
            $this->fail("CSV row {$line}: invalid {$field} amount.");
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
        $fraction = str_pad($fraction, 2, '0');

        return ((int) $whole * 100) + (int) $fraction;
    }

    private function sumMinor(array $rows, string $field): int
    {
        $total = 0;

        foreach ($rows as $row) {
            $amount = $row[$field] ?? null;

            if (!is_int($amount) || $amount < 0 || $amount > PHP_INT_MAX - $total) {
                $this->fail('The settlement batch total exceeds the safe calculation range.');
            }

            $total += $amount;
        }

        return $total;
    }
    private function formatMinor(int $minor): string
    {
        return intdiv($minor, 100) . '.' . str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    private function singleCurrency(array $rows): string
    {
        $currencies = array_unique(array_column($rows, 'currency'));

        if (count($currencies) !== 1) {
            $this->fail('A settlement batch cannot contain multiple currencies.');
        }

        return array_values($currencies)[0];
    }

    private function isBlankRow(array $values): bool
    {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'file' => $message,
        ]);
    }
}
