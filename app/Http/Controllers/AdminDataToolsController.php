<?php

namespace App\Http\Controllers;

use App\Services\AdminImportExportService;
use App\Services\AdminPageActivityLogger;
use App\Support\AdminPageExportRegistry;
use Filament\Facades\Filament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminDataToolsController extends Controller
{
    protected function authorizeAdminAccess(): void
    {
        $user = Auth::user();
        $adminPanel = Filament::getPanel('admin');

        abort_unless($user && $user->canAccessPanel($adminPanel), 403);
    }

    public function export(string $pageKey, string $format, AdminImportExportService $service): BinaryFileResponse
    {
        $this->authorizeAdminAccess();
        abort_unless(in_array(strtolower($format), ['csv', 'xlsx'], true), 404);

        app(AdminPageActivityLogger::class)->log(
            pageKey: $pageKey,
            action: 'export',
            description: 'Mengunduh data format ' . strtoupper($format) . '.',
            meta: ['format' => strtolower($format)],
        );

        return $service->generateFile($pageKey, $format, false);
    }

    public function template(string $pageKey, string $format, AdminImportExportService $service): BinaryFileResponse
    {
        $this->authorizeAdminAccess();
        abort_unless(in_array(strtolower($format), ['csv', 'xlsx'], true), 404);

        return $service->generateFile($pageKey, $format, true);
    }

    public function import(Request $request, string $pageKey, AdminImportExportService $service): JsonResponse|RedirectResponse
    {
        $this->authorizeAdminAccess();

        $request->validate([
            'import_file' => ['required', 'file', 'max:10240'],
        ], [
            'import_file.required' => 'Silakan pilih file .csv atau .xlsx terlebih dahulu.',
        ]);

        $file = $request->file('import_file');
        $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
        if (! in_array($ext, ['csv', 'xlsx'], true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Format file tidak didukung. Gunakan file .csv atau .xlsx.',
                ], 422);
            }

            return back()->with('error', 'Format file tidak didukung. Gunakan file .csv atau .xlsx.');
        }

        $result = $service->importFile($pageKey, $file, $ext);
        $summary = "{$result['imported']} baris berhasil diimport, {$result['skipped']} baris dilewati.";

        app(AdminPageActivityLogger::class)->log(
            pageKey: $pageKey,
            action: 'import',
            description: 'Import file ' . strtoupper($ext) . " ({$file->getClientOriginalName()}): {$summary}",
            meta: [
                'format' => $ext,
                'filename' => $file->getClientOriginalName(),
                'imported' => $result['imported'],
                'skipped' => $result['skipped'],
            ],
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $summary,
                'imported' => $result['imported'],
                'skipped' => $result['skipped'],
                'errors' => $result['errors'],
            ]);
        }

        return back()->with('status', $summary);
    }

    public function exportActivityLogs(
        Request $request,
        string $pageKey,
        string $format,
        AdminPageActivityLogger $logger
    ): BinaryFileResponse {
        $this->authorizeAdminAccess();
        $fmt = strtolower($format) === 'xlsx' ? 'xlsx' : 'csv';
        abort_unless(in_array(strtolower($format), ['csv', 'xlsx'], true), 404);

        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $rawUserId = $request->query('user_id');
        $userId = is_numeric($rawUserId) && (int) $rawUserId > 0 ? (int) $rawUserId : null;

        $meta = AdminPageExportRegistry::resolve($pageKey);
        $pageTitle = (string) ($meta['title'] ?? $pageKey);

        $logs = $logger->queryForPage(
            $pageKey,
            is_string($startDate) ? $startDate : null,
            is_string($endDate) ? $endDate : null,
            $userId,
        )->get();

        $tempDir = storage_path('app/temp-exports');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $tempPath = $tempDir . DIRECTORY_SEPARATOR . uniqid('miqa_audit_' . $fmt . '_', true) . '.' . $fmt;
        $writer = $fmt === 'xlsx' ? new XlsxWriter() : new CsvWriter();
        $writer->openToFile($tempPath);

        $writer->addRow(Row::fromValues([
            'Waktu',
            'Halaman',
            'Nama Admin/Staf',
            'Role',
            'Aksi',
            'Deskripsi',
            'IP Address',
        ]));

        foreach ($logs as $log) {
            $roles = $log->user?->roles
                ? $log->user->roles
                    ->pluck('name')
                    ->map(fn (string $role): string => ucwords(str_replace('_', ' ', $role)))
                    ->implode(', ')
                : '';

            $writer->addRow(Row::fromValues([
                $log->created_at?->format('Y-m-d H:i:s') ?? '-',
                $pageTitle,
                $log->user?->name ?? 'Sistem',
                $roles !== '' ? $roles : '-',
                $log->actionLabel(),
                (string) $log->description,
                (string) ($log->ip_address ?: '-'),
            ]));
        }

        $writer->close();

        $slug = Str::slug($pageKey ?: 'page');
        $downloadName = "audit-trail-{$slug}-" . now()->format('Ymd-His') . ".{$fmt}";
        $contentType = $fmt === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv; charset=UTF-8';

        return response()
            ->download($tempPath, $downloadName, ['Content-Type' => $contentType])
            ->deleteFileAfterSend(true);
    }
}
