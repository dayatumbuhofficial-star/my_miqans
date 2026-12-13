<?php

namespace App\Services;

use App\Support\AdminPageExportRegistry;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminImportExportService
{
    /**
     * Generate a temporary CSV or XLSX file for Export or Template download.
     */
    public function generateFile(string $pageKey, string $format, bool $isTemplate = false): BinaryFileResponse
    {
        $fmt = strtolower($format) === 'xlsx' ? 'xlsx' : 'csv';
        $meta = AdminPageExportRegistry::resolve($pageKey);

        $headers = $meta['headers'];
        $rows = $isTemplate
            ? [$meta['sample']]
            : ($meta['export'])();

        $tempDir = storage_path('app/temp-exports');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $tempPath = $tempDir . DIRECTORY_SEPARATOR . uniqid('miqa_' . $fmt . '_', true) . '.' . $fmt;

        $writer = $fmt === 'xlsx' ? new XlsxWriter() : new CsvWriter();
        $writer->openToFile($tempPath);
        $writer->addRow(Row::fromValues($headers));

        foreach ($rows as $row) {
            $normalized = array_map(static function (mixed $val): string|int|float {
                if ($val === null) {
                    return '';
                }
                if (is_bool($val)) {
                    return $val ? 'Ya' : 'Tidak';
                }
                if (is_int($val) || is_float($val)) {
                    return $val;
                }

                return (string) $val;
            }, $row);

            $writer->addRow(Row::fromValues(array_values($normalized)));
        }

        $writer->close();

        $suffix = $isTemplate ? 'template' : now()->format('Ymd-His');
        $downloadName = "{$meta['filename']}-{$suffix}.{$fmt}";
        $contentType = $fmt === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv; charset=UTF-8';

        return response()
            ->download($tempPath, $downloadName, ['Content-Type' => $contentType])
            ->deleteFileAfterSend(true);
    }

    /**
     * Import uploaded CSV or XLSX file for the given pageKey.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importFile(string $pageKey, UploadedFile|string $file, ?string $extensionOverride = null): array
    {
        $meta = AdminPageExportRegistry::resolve($pageKey);
        $handler = $meta['import'];

        if ($file instanceof UploadedFile) {
            $path = $file->getRealPath();
            $ext = strtolower($extensionOverride ?: ($file->getClientOriginalExtension() ?: pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION)));
        } else {
            $path = $file;
            $ext = strtolower($extensionOverride ?: pathinfo($file, PATHINFO_EXTENSION));
        }

        if (! $path || ! is_file($path)) {
            throw new \InvalidArgumentException('File unggahan tidak ditemukan atau tidak valid.');
        }

        if (! in_array($ext, ['csv', 'xlsx'], true)) {
            throw new \InvalidArgumentException('Format file harus .csv atau .xlsx.');
        }

        $reader = $ext === 'xlsx' ? new XlsxReader() : new CsvReader();
        $reader->open($path);

        $headerMap = null;
        $imported = 0;
        $skipped = 0;
        $errors = [];
        $lineNumber = 0;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $lineNumber++;
                $cells = array_map(static function (mixed $v): string {
                    if ($v instanceof \DateTimeInterface) {
                        return $v->format('Y-m-d H:i:s');
                    }

                    return trim((string) ($v ?? ''));
                }, $row->toArray());

                // Strip UTF-8 BOM from first header cell if present
                if ($lineNumber === 1 && isset($cells[0])) {
                    $cells[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cells[0]) ?? $cells[0];
                }

                // Skip completely blank lines
                if (implode('', $cells) === '') {
                    continue;
                }

                if ($headerMap === null) {
                    $headerMap = $cells;
                    continue;
                }

                $assoc = [];
                foreach ($headerMap as $idx => $colName) {
                    if ($colName !== '') {
                        $assoc[$colName] = $cells[$idx] ?? '';
                    }
                }

                try {
                    $ok = $handler($assoc);
                    if ($ok) {
                        $imported++;
                    } else {
                        $skipped++;
                    }
                } catch (\Throwable $e) {
                    $skipped++;
                    if (count($errors) < 8) {
                        $errors[] = "Baris {$lineNumber}: " . $e->getMessage();
                    }
                }
            }
            break; // First sheet only
        }

        $reader->close();

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }
}
