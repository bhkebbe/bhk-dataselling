<?php

namespace App\Services\Data;

use Generator;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class DataVoucherImportFileParser
{
    private const MAX_FILE_BYTES = 5_000_000;
    private const MAX_UNCOMPRESSED_BYTES = 12_000_000;
    private const MAX_ROWS = 20_000;

    /**
     * Stream voucher rows from CSV, TXT or XLSX.
     *
     * Each yielded row contains only: pin and serial.
     *
     * @return Generator<int, array{pin: string, serial: ?string}>
     */
    public function parse(UploadedFile $file): Generator
    {
        if (!$file->isValid()) {
            throw new RuntimeException('The uploaded import file is invalid.');
        }

        if ($file->getSize() > self::MAX_FILE_BYTES) {
            throw new RuntimeException('The import file exceeds the 5 MB limit.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        if (!$path || !is_file($path) || !is_readable($path)) {
            throw new RuntimeException('The uploaded import file cannot be read.');
        }

        if ($extension === 'csv') {
            yield from $this->parseDelimitedFile($path, true);
            return;
        }

        if ($extension === 'txt') {
            yield from $this->parseDelimitedFile($path, false);
            return;
        }

        if ($extension === 'xlsx') {
            yield from $this->parseXlsxFile($path);
            return;
        }

        throw new RuntimeException('Only CSV, TXT and XLSX import files are supported.');
    }

    private function parseDelimitedFile(string $path, bool $hasHeader): Generator
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('The import file could not be opened.');
        }

        try {
            $firstLine = fgets($handle);

            if ($firstLine === false) {
                throw new RuntimeException('The import file is empty.');
            }

            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
            $delimiter = $hasHeader
                ? $this->detectDelimiter($firstLine)
                : $this->detectTextDelimiter($firstLine);

            rewind($handle);
            $prefix = fread($handle, 3);

            if ($prefix !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            if ($hasHeader) {
                $headers = fgetcsv($handle, 0, $delimiter, '"', '\\');

                if (!is_array($headers)) {
                    throw new RuntimeException('The CSV header row is invalid.');
                }

                $headers = array_map(
                    fn ($value) => strtolower(trim((string) $value)),
                    $headers
                );

                $pinIndex = array_search('pin', $headers, true);
                $serialIndex = $this->findHeaderIndex(
                    $headers,
                    ['serial', 'serial_number', 'serial number']
                );

                if ($pinIndex === false) {
                    throw new RuntimeException('The CSV file must contain a PIN column.');
                }

                $rowNumber = 1;
                $yielded = 0;

                while (($columns = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
                    $rowNumber++;

                    if ($this->isBlankRow($columns)) {
                        continue;
                    }

                    $yielded++;

                    if ($yielded > self::MAX_ROWS) {
                        throw new RuntimeException('The import file exceeds the 20,000-row limit.');
                    }

                    yield $this->makeRow(
                        $columns[$pinIndex] ?? '',
                        $serialIndex !== null ? ($columns[$serialIndex] ?? null) : null,
                        $rowNumber
                    );
                }

                return;
            }

            $rowNumber = 0;
            $yielded = 0;

            while (($line = fgets($handle)) !== false) {
                $rowNumber++;
                $line = trim(preg_replace('/^\xEF\xBB\xBF/', '', $line));

                if ($line === '') {
                    continue;
                }

                $columns = $delimiter === null
                    ? [$line]
                    : str_getcsv($line, $delimiter, '"', '\\');

                $yielded++;

                if ($yielded > self::MAX_ROWS) {
                    throw new RuntimeException('The import file exceeds the 20,000-row limit.');
                }

                if (count($columns) > 2) {
                    yield [
                        'pin' => null,
                        'serial' => null,
                        'row_number' => $rowNumber,
                        'error_code' => 'too_many_fields',
                    ];
                    continue;
                }

                yield $this->makeRow(
                    $columns[0] ?? '',
                    $columns[1] ?? null,
                    $rowNumber
                );
            }
        } finally {
            fclose($handle);
        }
    }

    private function parseXlsxFile(string $path): Generator
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('XLSX imports are unavailable on this server.');
        }

        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException('The XLSX file is not a valid Excel workbook.');
        }

        try {
            if ($zip->numFiles > 50) {
                throw new RuntimeException('The Excel workbook contains too many archive entries.');
            }

            $totalUncompressed = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);

                if ($stat === false) {
                    throw new RuntimeException('The Excel workbook archive is invalid.');
                }

                $totalUncompressed += (int) ($stat['size'] ?? 0);

                if ($totalUncompressed > self::MAX_UNCOMPRESSED_BYTES) {
                    throw new RuntimeException('The Excel workbook exceeds the expanded-size limit.');
                }

                $entryName = str_replace(
                    '\\',
                    '/',
                    (string) ($stat['name'] ?? '')
                );

                if (
                    preg_match('#(^|/)\\.\\.(/|$)#', $entryName)
                    || str_starts_with($entryName, '/')
                    || preg_match('/^xl\/(externalLinks|embeddings)\//i', $entryName)
                    || preg_match('/\.vbaProject\.bin$/i', $entryName)
                ) {
                    throw new RuntimeException('The Excel workbook contains unsupported content.');
                }
            }

            $workbookXml = $this->readZipEntry($zip, 'xl/workbook.xml');
            $relationshipsXml = $this->readZipEntry(
                $zip,
                'xl/_rels/workbook.xml.rels'
            );

            $workbook = $this->parseXml($workbookXml);
            $relationships = $this->parseXml($relationshipsXml);

            if (!$workbook instanceof SimpleXMLElement
                || !$relationships instanceof SimpleXMLElement) {
                throw new RuntimeException('The Excel workbook structure is invalid.');
            }

            $workbookNamespaces = $workbook->getNamespaces(true);
            $relationshipNamespace = $workbookNamespaces['r'] ?? null;

            if (!$relationshipNamespace || !isset($workbook->sheets->sheet[0])) {
                throw new RuntimeException('The Excel workbook has no readable worksheet.');
            }

            $firstSheet = $workbook->sheets->sheet[0];
            $relationshipId = (string) $firstSheet->attributes(
                $relationshipNamespace
            )['id'];

            $relationshipTarget = null;

            foreach ($relationships->children(
                'http://schemas.openxmlformats.org/package/2006/relationships'
            )->Relationship as $relationship) {
                if ((string) $relationship['Id'] === $relationshipId) {
                    if ((string) $relationship['TargetMode'] === 'External') {
                        throw new RuntimeException('External worksheet links are not supported.');
                    }

                    $relationshipTarget = (string) $relationship['Target'];
                    break;
                }
            }

            if (!$relationshipTarget) {
                throw new RuntimeException('The first worksheet could not be located.');
            }

            $sheetPath = $this->resolveWorksheetPath($relationshipTarget);
            $sharedStrings = $this->readSharedStrings($zip);

            $sheetXml = $this->readZipEntry($zip, $sheetPath);
            $sheet = $this->parseXml($sheetXml);

            if (!isset($sheet->sheetData->row)) {
                throw new RuntimeException('The first worksheet contains no readable rows.');
            }

            $headers = null;
            $pinIndex = null;
            $serialIndex = null;
            $rowNumber = 0;
            $yielded = 0;

            foreach ($sheet->sheetData->row as $row) {
                $rowNumber++;
                $values = [];
                $cellTypes = [];
                $cellHasFormula = [];

                foreach ($row->c as $cell) {
                    $reference = (string) $cell['r'];

                    if (!preg_match('/^([A-Z]+)/i', $reference, $matches)) {
                        continue;
                    }

                    $columnIndex = $this->columnIndex($matches[1]);
                    $type = (string) $cell['t'];
                    $cellTypes[$columnIndex] = $type;
                    $cellHasFormula[$columnIndex] = isset($cell->f);
                    $value = '';

                    if ($type === 'inlineStr') {
                        $value = $this->extractInlineString($cell);
                    } else {
                        $rawValue = isset($cell->v) ? (string) $cell->v : '';

                        if ($type === 's') {
                            $value = $sharedStrings[(int) $rawValue] ?? '';
                        } else {
                            $value = $rawValue;
                        }
                    }

                    $values[$columnIndex] = $value;
                }

                if ($this->isBlankRow($values)) {
                    continue;
                }

                if ($headers === null) {
                    ksort($values);
                    $headers = [];

                    foreach ($values as $columnIndex => $value) {
                        $headers[$columnIndex] = strtolower(trim((string) $value));
                    }

                    $pinIndex = array_search('pin', $headers, true);
                    $serialIndex = $this->findHeaderIndex(
                        $headers,
                        ['serial', 'serial_number', 'serial number']
                    );

                    if ($pinIndex === false) {
                        throw new RuntimeException(
                            'The first Excel worksheet must contain a PIN column.'
                        );
                    }

                    continue;
                }

                $yielded++;

                if ($yielded > self::MAX_ROWS) {
                    throw new RuntimeException('The Excel workbook exceeds the 20,000-row limit.');
                }

                foreach ([$pinIndex, $serialIndex] as $columnIndex) {
                    if (
                        $columnIndex !== null
                        && array_key_exists($columnIndex, $values)
                        && (
                            !in_array(
                                $cellTypes[$columnIndex] ?? '',
                                ['s', 'inlineStr', 'str'],
                                true
                            )
                            || ($cellHasFormula[$columnIndex] ?? false)
                        )
                    ) {
                        yield [
                            'pin' => null,
                            'serial' => null,
                            'row_number' => $rowNumber,
                            'error_code' => 'invalid_excel_cell',
                        ];
                        continue 2;
                    }
                }

                yield $this->makeRow(
                    $values[$pinIndex] ?? '',
                    $serialIndex !== null ? ($values[$serialIndex] ?? null) : null,
                    $rowNumber
                );
            }

            if ($headers === null) {
                throw new RuntimeException('The first Excel worksheet is empty.');
            }
        } finally {
            $zip->close();
        }
    }

    private function readSharedStrings(ZipArchive $zip): array
    {
        $index = $zip->locateName('xl/sharedStrings.xml');

        if ($index === false) {
            return [];
        }

        $xml = $this->readZipEntry($zip, 'xl/sharedStrings.xml');
        $document = $this->parseXml($xml);

        $strings = [];

        foreach ($document->si as $item) {
            $text = '';

            foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $part) {
                $text .= (string) $part;
            }

            $strings[] = $text;

            if (count($strings) > self::MAX_ROWS * 3) {
                throw new RuntimeException('The Excel workbook contains too many shared strings.');
            }
        }

        return $strings;
    }

    private function parseXml(string $xml): SimpleXMLElement
    {
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) {
            throw new RuntimeException('Excel XML declarations are not supported.');
        }

        $document = simplexml_load_string(
            $xml,
            SimpleXMLElement::class,
            LIBXML_NONET | LIBXML_COMPACT
        );

        if (!$document instanceof SimpleXMLElement) {
            throw new RuntimeException('An Excel workbook XML component is invalid.');
        }

        return $document;
    }

    private function readZipEntry(ZipArchive $zip, string $name): string
    {
        $content = $zip->getFromName($name);

        if ($content === false) {
            throw new RuntimeException('A required Excel workbook component is missing.');
        }

        return $content;
    }

    private function resolveWorksheetPath(string $target): string
    {
        $target = str_replace('\\', '/', $target);

        if (str_starts_with($target, '/')) {
            $path = ltrim($target, '/');
        } else {
            $path = 'xl/' . $target;
        }

        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                array_pop($segments);
                continue;
            }

            $segments[] = $segment;
        }

        $resolved = implode('/', $segments);

        if (!str_starts_with($resolved, 'xl/worksheets/')) {
            throw new RuntimeException('The Excel worksheet path is not supported.');
        }

        return $resolved;
    }

    private function extractInlineString(SimpleXMLElement $cell): string
    {
        $text = '';

        foreach ($cell->xpath('.//*[local-name()="t"]') ?: [] as $part) {
            $text .= (string) $part;
        }

        return $text;
    }

    private function columnIndex(string $letters): int
    {
        $index = 0;

        foreach (str_split(strtoupper($letters)) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private function detectDelimiter(string $line): string
    {
        $candidates = [',', ';', "\t", '|'];
        $bestDelimiter = ',';
        $bestCount = 0;

        foreach ($candidates as $candidate) {
            $count = count(str_getcsv($line, $candidate, '"', '\\'));

            if ($count > $bestCount) {
                $bestCount = $count;
                $bestDelimiter = $candidate;
            }
        }

        return $bestDelimiter;
    }

    private function detectTextDelimiter(string $line): ?string
    {
        foreach (["\t", '|', ';', ','] as $delimiter) {
            if (count(str_getcsv($line, $delimiter, '"', '\\')) > 1) {
                return $delimiter;
            }
        }

        return null;
    }

    private function findHeaderIndex(array $headers, array $accepted): ?int
    {
        foreach ($accepted as $header) {
            $index = array_search($header, $headers, true);

            if ($index !== false) {
                return $index;
            }
        }

        return null;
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

    private function makeRow(mixed $pin, mixed $serial, int $rowNumber): array
    {
        $pin = trim((string) $pin);
        $serial = trim((string) ($serial ?? ''));
        $errorCode = null;

        if ($pin === '') {
            $errorCode = 'empty_pin';
        } elseif (strlen($pin) > 500) {
            $errorCode = 'pin_too_long';
        } elseif (strlen($serial) > 500) {
            $errorCode = 'serial_too_long';
        }

        return [
            'pin' => $errorCode === null ? $pin : null,
            'serial' => $errorCode === null && $serial !== '' ? $serial : null,
            'row_number' => $rowNumber,
            'error_code' => $errorCode,
        ];
    }
}
