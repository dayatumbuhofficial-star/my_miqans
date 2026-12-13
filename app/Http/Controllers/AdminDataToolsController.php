<?php

namespace App\Http\Controllers;

use App\Services\AdminImportExportService;
use Filament\Facades\Filament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
}
