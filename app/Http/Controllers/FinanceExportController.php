<?php

namespace App\Http\Controllers;

use App\Models\CashTransaction;
use App\Models\User;
use App\Services\FinanceLedgerService;
use App\Services\SiteSettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceExportController extends Controller
{
    protected function authorizeFinanceAccess(): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || ! $user->hasAnyRole(['super_admin', 'admin_internal', 'finance'])) {
            abort(403, 'Anda tidak memiliki izin mengakses laporan keuangan.');
        }
    }

    /**
     * Download official Profit & Loss (Laba Rugi) PDF report.
     */
    public function profitAndLossPdf(Request $request, FinanceLedgerService $ledgerService, SiteSettingService $settings): Response
    {
        $this->authorizeFinanceAccess();

        $startDate = $request->filled('start') ? Carbon::parse((string) $request->query('start'))->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end') ? Carbon::parse((string) $request->query('end'))->endOfDay() : now()->endOfMonth();

        $report = $ledgerService->buildProfitAndLossReport($startDate, $endDate);
        $brandName = (string) $settings->get('brand_name', 'My MIQANS');
        $brandTagline = (string) $settings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna (MIQA)");

        $pdf = Pdf::loadView('pdf.profit-and-loss', [
            'report' => $report,
            'brandName' => $brandName,
            'brandTagline' => $brandTagline,
            'generatedAt' => now()->format('d M Y H:i') . ' WIB',
            'generatedBy' => Auth::user()?->name ?? 'Admin',
        ])->setPaper('a4', 'portrait');

        $filename = sprintf('Laporan-Laba-Rugi-MIQA-%s-sd-%s.pdf', $startDate->format('Ymd'), $endDate->format('Ymd'));

        return $pdf->download($filename);
    }

    /**
     * Download Profit & Loss (Laba Rugi) summary as CSV.
     */
    public function profitAndLossCsv(Request $request, FinanceLedgerService $ledgerService): StreamedResponse
    {
        $this->authorizeFinanceAccess();

        $startDate = $request->filled('start') ? Carbon::parse((string) $request->query('start'))->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end') ? Carbon::parse((string) $request->query('end'))->endOfDay() : now()->endOfMonth();

        $report = $ledgerService->buildProfitAndLossReport($startDate, $endDate);
        $filename = sprintf('Laporan-Laba-Rugi-MIQA-%s-sd-%s.csv', $startDate->format('Ymd'), $endDate->format('Ymd'));

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            if (! $out) {
                return;
            }

            fputcsv($out, ['LAPORAN LABA RUGI (PROFIT & LOSS) - MY MIQANS']);
            fputcsv($out, ['Periode', $report['start_date']->format('Y-m-d') . ' s/d ' . $report['end_date']->format('Y-m-d')]);
            fputcsv($out, []);
            fputcsv($out, ['Kelompok', 'Kategori', 'Jumlah Transaksi', 'Nominal (Rp)']);

            foreach ($report['income_by_category'] as $row) {
                fputcsv($out, ['Pemasukan', $row['category_name'], $row['count'], $row['total']]);
            }
            fputcsv($out, ['Subtotal Pemasukan', '', '', $report['total_income']]);

            foreach ($report['expense_by_category'] as $row) {
                fputcsv($out, ['Pengeluaran', $row['category_name'], $row['count'], $row['total']]);
            }
            fputcsv($out, ['Subtotal Pengeluaran', '', '', $report['total_expense']]);
            fputcsv($out, ['Laba / Rugi Bersih', '', '', $report['net_profit']]);
            fputcsv($out, ['Margin (%)', '', '', $report['profit_margin_percent'] . '%']);

            fputcsv($out, []);
            fputcsv($out, ['RINGKASAN ARUS KAS PER AKUN']);
            fputcsv($out, ['Kode', 'Nama Akun Kas', 'Saldo Awal', 'Masuk (Periode)', 'Keluar (Periode)', 'Saldo Akhir']);

            foreach ($report['account_summaries'] as $acc) {
                fputcsv($out, [
                    $acc['code'],
                    $acc['name'],
                    $acc['opening_balance'],
                    $acc['period_income'],
                    $acc['period_expense'],
                    $acc['ending_balance'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Download Cash Ledger (Buku Kas & Arus Kas) as CSV matching active filters.
     */
    public function cashLedgerCsv(Request $request): StreamedResponse
    {
        $this->authorizeFinanceAccess();

        $query = CashTransaction::with(['cashAccount', 'category', 'creator'])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('from')) {
            $query->whereDate('transaction_date', '>=', (string) $request->query('from'));
        }
        if ($request->filled('until')) {
            $query->whereDate('transaction_date', '<=', (string) $request->query('until'));
        }
        if ($request->filled('type')) {
            $query->where('type', (string) $request->query('type'));
        }
        if ($request->filled('cash_account_id')) {
            $query->where('cash_account_id', (int) $request->query('cash_account_id'));
        }
        if ($request->filled('financial_category_id')) {
            $query->where('financial_category_id', (int) $request->query('financial_category_id'));
        }

        $transactions = $query->get();
        $filename = 'Buku-Kas-MIQA-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($transactions): void {
            $out = fopen('php://output', 'w');
            if (! $out) {
                return;
            }

            fputcsv($out, [
                'Tanggal',
                'No. Transaksi',
                'Tipe',
                'Akun Kas',
                'Kategori',
                'Nominal (Rp)',
                'Keterangan',
                'Dicatat Oleh',
            ]);

            foreach ($transactions as $tx) {
                fputcsv($out, [
                    $tx->transaction_date?->format('Y-m-d'),
                    $tx->transaction_number,
                    $tx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                    $tx->cashAccount?->name ?? '-',
                    $tx->category?->name ?? '-',
                    (float) $tx->amount,
                    $tx->description,
                    $tx->creator?->name ?? 'Sistem (Auto-Sync)',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
