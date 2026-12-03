<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Laba Rugi — {{ $brandName }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #061E3A; font-size: 11px; margin: 0; padding: 24px; }
        .header { background-color: #061E3A; color: #FFFFFF; padding: 18px 22px; border-bottom: 4px solid #D4AF37; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 18px; color: #F4D57B; letter-spacing: 0.5px; }
        .header p { margin: 4px 0 0 0; font-size: 11px; color: #E2E8F0; }
        .meta { margin-bottom: 16px; font-size: 10px; color: #475569; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .kpi-table td { width: 25%; border: 1px solid #CBD5E1; padding: 10px; background: #F8FAFC; }
        .kpi-label { font-size: 9px; text-transform: uppercase; color: #64748B; font-weight: bold; }
        .kpi-value { font-size: 13px; font-weight: bold; margin-top: 4px; color: #061E3A; }
        .text-green { color: #047857; }
        .text-red { color: #BE123C; }
        h2 { font-size: 13px; margin: 16px 0 8px 0; color: #061E3A; border-bottom: 2px solid #D4AF37; padding-bottom: 4px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.data th { background-color: #061E3A; color: #F4D57B; text-align: left; padding: 7px 8px; font-size: 10px; }
        table.data td { border-bottom: 1px solid #E2E8F0; padding: 6px 8px; }
        .right { text-align: right; }
        .section-row { background-color: #F1F5F9; font-weight: bold; }
        .total-row { background-color: #FEF3C7; font-weight: bold; font-size: 12px; border-top: 2px solid #D4AF37; }
        .footer { margin-top: 24px; font-size: 9px; color: #64748B; border-top: 1px solid #CBD5E1; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $brandName }} — LAPORAN LABA RUGI &amp; ARUS KAS</h1>
        <p>{{ $brandTagline }} • Periode {{ $report['start_date']->format('d M Y') }} s/d {{ $report['end_date']->format('d M Y') }}</p>
    </div>

    <div class="meta">
        Dicetak pada: <strong>{{ $generatedAt }}</strong> oleh <strong>{{ $generatedBy }}</strong>
    </div>

    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-label">Total Pemasukan</div>
                <div class="kpi-value text-green">Rp {{ number_format($report['total_income'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Total Pengeluaran</div>
                <div class="kpi-value text-red">Rp {{ number_format($report['total_expense'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Laba / Rugi Bersih</div>
                <div class="kpi-value {{ $report['net_profit'] >= 0 ? 'text-green' : 'text-red' }}">
                    Rp {{ number_format($report['net_profit'], 0, ',', '.') }}
                    ({{ number_format($report['profit_margin_percent'], 1) }}%)
                </div>
            </td>
            <td>
                <div class="kpi-label">Total Saldo Kas</div>
                <div class="kpi-value">Rp {{ number_format($report['total_cash_balance'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <h2>A. Rincian Laporan Laba Rugi (Profit &amp; Loss)</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Pos / Kategori Keuangan</th>
                <th class="right">Transaksi</th>
                <th class="right">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr class="section-row"><td colspan="3">PEMASUKAN</td></tr>
            @forelse ($report['income_by_category'] as $row)
                <tr>
                    <td>{{ $row['category_name'] }}</td>
                    <td class="right">{{ $row['count'] }}</td>
                    <td class="right text-green">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Tidak ada pemasukan pada periode ini.</td></tr>
            @endforelse
            <tr class="section-row">
                <td colspan="2">Subtotal Pemasukan</td>
                <td class="right text-green">Rp {{ number_format($report['total_income'], 0, ',', '.') }}</td>
            </tr>

            <tr class="section-row"><td colspan="3">PENGELUARAN OPERASIONAL</td></tr>
            @forelse ($report['expense_by_category'] as $row)
                <tr>
                    <td>{{ $row['category_name'] }}</td>
                    <td class="right">{{ $row['count'] }}</td>
                    <td class="right text-red">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Tidak ada pengeluaran pada periode ini.</td></tr>
            @endforelse
            <tr class="section-row">
                <td colspan="2">Subtotal Pengeluaran</td>
                <td class="right text-red">Rp {{ number_format($report['total_expense'], 0, ',', '.') }}</td>
            </tr>

            <tr class="total-row">
                <td colspan="2">LABA / RUGI BERSIH</td>
                <td class="right {{ $report['net_profit'] >= 0 ? 'text-green' : 'text-red' }}">
                    Rp {{ number_format($report['net_profit'], 0, ',', '.') }}
                </td>
            </tr>
        </tbody>
    </table>

    <h2>B. Ringkasan Arus Kas per Akun Kas</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Akun Kas / Bank</th>
                <th class="right">Saldo Awal</th>
                <th class="right">Masuk (Periode)</th>
                <th class="right">Keluar (Periode)</th>
                <th class="right">Saldo Akhir</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['account_summaries'] as $acc)
                <tr>
                    <td>{{ $acc['name'] }} ({{ $acc['code'] }})</td>
                    <td class="right">Rp {{ number_format($acc['opening_balance'], 0, ',', '.') }}</td>
                    <td class="right text-green">Rp {{ number_format($acc['period_income'], 0, ',', '.') }}</td>
                    <td class="right text-red">Rp {{ number_format($acc['period_expense'], 0, ',', '.') }}</td>
                    <td class="right"><strong>Rp {{ number_format($acc['ending_balance'], 0, ',', '.') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini digenerate otomatis oleh Sistem Internal ERP {{ $brandName }}.
    </div>
</body>
</html>
