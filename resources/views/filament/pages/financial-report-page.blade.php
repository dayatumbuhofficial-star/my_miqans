<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Period Filter & Export Actions --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <select wire:model.live="period"
                        aria-label="Periode Laporan"
                        class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3.5 py-2 text-xs font-bold text-slate-800 dark:text-white">
                    @foreach ($periodOptions as $key => $label)
                        <option value="{{ $key }}" class="text-slate-900">{{ $label }}</option>
                    @endforeach
                </select>

                @if ($period === 'custom')
                    <input type="date" wire:model.live="customStart"
                           class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                    <span class="text-xs text-slate-400">s/d</span>
                    <input type="date" wire:model.live="customEnd"
                           class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                @endif

                <span class="text-xs font-semibold text-slate-500 dark:text-slate-300">
                    Periode: <strong>{{ $report['start_date']->format('d M Y') }} – {{ $report['end_date']->format('d M Y') }}</strong>
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.finance.profit-loss.pdf', ['start' => $startStr, 'end' => $endStr]) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                    📄 Unduh Laporan Laba Rugi (PDF)
                </a>

                <a href="{{ route('admin.finance.profit-loss.csv', ['start' => $startStr, 'end' => $endStr]) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-[#061E3A] dark:bg-white/10 text-white border border-slate-300 dark:border-white/15 hover:brightness-110 transition">
                    📊 Unduh Laporan (CSV)
                </a>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Pemasukan</div>
                <div class="text-2xl font-extrabold text-emerald-700 dark:text-emerald-300 mt-1">
                    Rp {{ number_format($report['total_income'], 0, ',', '.') }}
                </div>
            </div>

            <div class="rounded-2xl border border-rose-200 dark:border-rose-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Pengeluaran</div>
                <div class="text-2xl font-extrabold text-rose-700 dark:text-rose-300 mt-1">
                    Rp {{ number_format($report['total_expense'], 0, ',', '.') }}
                </div>
            </div>

            @php
                $isProfit = $report['net_profit'] >= 0;
            @endphp
            <div class="rounded-2xl border {{ $isProfit ? 'border-emerald-300 bg-emerald-50/60 dark:bg-emerald-950/30' : 'border-rose-300 bg-rose-50/60 dark:bg-rose-950/30' }} p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider {{ $isProfit ? 'text-emerald-800 dark:text-emerald-300' : 'text-rose-800 dark:text-rose-300' }}">
                    {{ $isProfit ? 'Laba Bersih (Net Profit)' : 'Rugi Bersih (Net Loss)' }}
                </div>
                <div class="text-2xl font-extrabold {{ $isProfit ? 'text-emerald-700 dark:text-emerald-200' : 'text-rose-700 dark:text-rose-200' }} mt-1">
                    Rp {{ number_format($report['net_profit'], 0, ',', '.') }}
                </div>
                <div class="text-[11px] font-semibold mt-1 {{ $isProfit ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">
                    Margin: {{ number_format($report['profit_margin_percent'], 1) }}%
                </div>
            </div>

            <div class="rounded-2xl border border-[#D4AF37]/40 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Saldo Seluruh Kas</div>
                <div class="text-2xl font-extrabold text-[#061E3A] dark:text-[#F4D57B] mt-1">
                    Rp {{ number_format($report['total_cash_balance'], 0, ',', '.') }}
                </div>
            </div>
        </div>

        {{-- Profit & Loss Statement Table --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">📑 Laporan Laba Rugi (Profit &amp; Loss)</h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-white/10 text-xs uppercase text-slate-500">
                            <th class="py-2.5 px-3">Pos / Kategori Keuangan</th>
                            <th class="py-2.5 px-3 text-right">Jumlah Transaksi</th>
                            <th class="py-2.5 px-3 text-right">Nominal (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        <tr class="bg-emerald-50/70 dark:bg-emerald-500/10 font-extrabold text-emerald-900 dark:text-emerald-200">
                            <td class="py-2.5 px-3" colspan="3">A. PEMASUKAN (PENDAPATAN)</td>
                        </tr>
                        @forelse ($report['income_by_category'] as $row)
                            <tr>
                                <td class="py-2.5 px-6">{{ $row['category_name'] }}</td>
                                <td class="py-2.5 px-3 text-right text-xs text-slate-500">{{ $row['count'] }} transaksi</td>
                                <td class="py-2.5 px-3 text-right font-semibold text-emerald-700 dark:text-emerald-300">
                                    Rp {{ number_format($row['total'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="py-2.5 px-6 text-xs text-slate-400" colspan="3">Belum ada pemasukan pada periode ini.</td>
                            </tr>
                        @endforelse
                        <tr class="bg-slate-50 dark:bg-white/5 font-extrabold">
                            <td class="py-2.5 px-3" colspan="2">Subtotal Pemasukan</td>
                            <td class="py-2.5 px-3 text-right text-emerald-700 dark:text-emerald-300">
                                Rp {{ number_format($report['total_income'], 0, ',', '.') }}
                            </td>
                        </tr>

                        <tr class="bg-rose-50/70 dark:bg-rose-500/10 font-extrabold text-rose-900 dark:text-rose-200">
                            <td class="py-2.5 px-3" colspan="3">B. PENGELUARAN (BEBAN OPERASIONAL)</td>
                        </tr>
                        @forelse ($report['expense_by_category'] as $row)
                            <tr>
                                <td class="py-2.5 px-6">{{ $row['category_name'] }}</td>
                                <td class="py-2.5 px-3 text-right text-xs text-slate-500">{{ $row['count'] }} transaksi</td>
                                <td class="py-2.5 px-3 text-right font-semibold text-rose-700 dark:text-rose-300">
                                    Rp {{ number_format($row['total'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="py-2.5 px-6 text-xs text-slate-400" colspan="3">Belum ada pengeluaran operasional pada periode ini.</td>
                            </tr>
                        @endforelse
                        <tr class="bg-slate-50 dark:bg-white/5 font-extrabold">
                            <td class="py-2.5 px-3" colspan="2">Subtotal Pengeluaran</td>
                            <td class="py-2.5 px-3 text-right text-rose-700 dark:text-rose-300">
                                Rp {{ number_format($report['total_expense'], 0, ',', '.') }}
                            </td>
                        </tr>

                        <tr class="font-extrabold text-base {{ $isProfit ? 'bg-emerald-100/80 dark:bg-emerald-500/20 text-emerald-900 dark:text-emerald-100' : 'bg-rose-100/80 dark:bg-rose-500/20 text-rose-900 dark:text-rose-100' }}">
                            <td class="py-3.5 px-3" colspan="2">LABA / RUGI BERSIH (A - B)</td>
                            <td class="py-3.5 px-3 text-right">
                                Rp {{ number_format($report['net_profit'], 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Cash Flow Summary per Cash Account --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">🏦 Ringkasan Arus Kas per Akun Kas</h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-white/10 text-xs uppercase text-slate-500">
                            <th class="py-2.5 px-3">Akun Kas / Bank</th>
                            <th class="py-2.5 px-3 text-right">Saldo Awal</th>
                            <th class="py-2.5 px-3 text-right">Total Masuk (Periode)</th>
                            <th class="py-2.5 px-3 text-right">Total Keluar (Periode)</th>
                            <th class="py-2.5 px-3 text-right">Saldo Akhir Berjalan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @foreach ($report['account_summaries'] as $acc)
                            <tr>
                                <td class="py-3 px-3 font-bold">
                                    {{ $acc['name'] }}
                                    <span class="text-xs font-mono text-slate-400">({{ $acc['code'] }})</span>
                                </td>
                                <td class="py-3 px-3 text-right">Rp {{ number_format($acc['opening_balance'], 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-semibold text-emerald-700 dark:text-emerald-300">
                                    + Rp {{ number_format($acc['period_income'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right font-semibold text-rose-700 dark:text-rose-300">
                                    - Rp {{ number_format($acc['period_expense'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                    Rp {{ number_format($acc['ending_balance'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
