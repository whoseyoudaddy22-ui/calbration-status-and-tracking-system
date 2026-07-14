<?php

use PhpOffice\PhpSpreadsheet\IOFactory;

class ExcelImportService
{
    private const ALLOWED_EXTENSIONS = ['xlsx', 'xls', 'csv'];

    /**
     * Reads an uploaded spreadsheet and returns raw rows keyed by the header row.
     * No mapping to equipment/calibration_records fields happens here — column
     * mapping has not been decided yet, so every column is passed through as-is.
     *
     * @return array{headers: string[], rows: array<int, array<string, string|null>>}
     */
    public function readRawRows(string $filePath, string $originalName): array
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Unsupported file type: .' . $extension . ' (allowed: ' . implode(', ', self::ALLOWED_EXTENSIONS) . ')');
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray(null, true, true, false);

        if (count($data) === 0) {
            return ['headers' => [], 'rows' => []];
        }

        $headerRow = array_shift($data);
        $headers = array_map(
            static fn ($value, $index) => trim((string) $value) !== '' ? trim((string) $value) : "column_{$index}",
            $headerRow,
            array_keys($headerRow)
        );

        $rows = [];
        foreach ($data as $line) {
            $isBlank = true;
            foreach ($line as $cell) {
                if (trim((string) $cell) !== '') {
                    $isBlank = false;
                    break;
                }
            }
            if ($isBlank) {
                continue;
            }

            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $line[$index] ?? null;
            }
            $rows[] = $row;
        }

        return ['headers' => $headers, 'rows' => $rows];
    }
}
