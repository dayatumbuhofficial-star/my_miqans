<div class="space-y-6">
    <div class="miqa-ic-card shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="miqa-ic-btn-inline text-base font-extrabold text-[#061E3A] dark:text-white">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>
                    </svg>
                    <span>Rekap Jadwal &amp; Otomasi Pengingat Biaya Pendidikan</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">
                    Klik <strong>Terbitkan &amp; Ingatkan Sekarang</strong> untuk otomatis menerbitkan invoice Biaya Pendidikan bulan tersebut dan mengirim pengingat ke 3 titik Portal MIQANS (Admin MIQA DM, Lonceng Notifikasi, &amp; Halaman Tagihan).
                </p>
            </div>
            <a href="{{ \App\Filament\Resources\BillingInvoices\BillingInvoiceResource::getUrl('index') }}"
               class="miqa-ic-btn-inline px-3 py-1.5 rounded-xl text-xs font-bold border border-[#061E3A] text-[#061E3A] dark:border-[#D4AF37] dark:text-[#F4D57B] hover:bg-slate-50">
                <span>Buka Tagihan Biaya Pendidikan</span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" x2="21" y1="14" y2="3"/>
                </svg>
            </a>
        </div>

        <div class="miqa-ic-table-wrap">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 dark:border-white/10 text-[10px] uppercase text-slate-500 dark:text-slate-300 bg-slate-50/70 dark:bg-white/5">
                    <tr>
                        <th class="py-2.5 px-3">Bulan</th>
                        <th class="py-2.5 px-3">Jatuh Tempo</th>
                        <th class="py-2.5 px-3">Nominal</th>
                        <th class="py-2.5 px-3">Invoice Terbit</th>
                        <th class="py-2.5 px-3">Lunas / Belum</th>
                        <th class="py-2.5 px-3 text-right">Otomasi Tagihan &amp; Pengingat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse ($tuitionScheduleRows as $row)
                        @php
                            $m = (int) ($row['month'] ?? 1);
                            $sum = $monthBillingSummary[$m] ?? ['issued' => 0, 'paid' => 0, 'unpaid' => 0, 'target_students' => 0];
                        @endphp
                        <tr>
                            <td class="py-3 px-3 font-extrabold text-[#061E3A] dark:text-white">
                                <span class="miqa-ic-btn-inline">
                                    <span>{{ $row['label'] ?? "Bulan {$m}" }}</span>
                                    @if (! empty($row['locked']))
                                        <svg width="12" height="12" class="text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                        </svg>
                                    @endif
                                </span>
                            </td>
                            <td class="py-3 px-3 font-mono">{{ ! empty($row['due_date']) ? \Illuminate\Support\Carbon::parse($row['due_date'])->format('d M Y') : '-' }}</td>
                            <td class="py-3 px-3 font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                Rp {{ number_format((float) ($row['amount'] ?? 0), 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 font-bold">{{ $sum['issued'] }} / {{ $sum['target_students'] }} peserta</td>
                            <td class="py-3 px-3">
                                <span class="text-emerald-700 font-extrabold">{{ $sum['paid'] }} Lunas</span>
                                @if ($sum['unpaid'] > 0)
                                    <span class="ml-1 text-rose-600 font-bold">• {{ $sum['unpaid'] }} Belum</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right">
                                <button type="button" wire:click="issueAndRemindTuitionMonth({{ $m }})"
                                        class="miqa-ic-btn-inline px-3.5 py-1.5 rounded-xl text-[11px] font-extrabold shadow hover:brightness-110 cursor-pointer"
                                        style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                                    </svg>
                                    <span>Terbitkan &amp; Ingatkan Sekarang</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                Jadwal Biaya Pendidikan belum dibuat. Atur di Tab 1 terlebih dahulu.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Detail Invoice Peserta Batch --}}
    <div class="miqa-ic-card shadow-sm space-y-4">
        <h3 class="miqa-ic-btn-inline text-sm font-extrabold text-[#061E3A] dark:text-white">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/>
            </svg>
            <span>Daftar Invoice Biaya Pendidikan Peserta Batch ({{ $batchInvoices->count() }})</span>
        </h3>

        <div class="miqa-ic-table-wrap">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 dark:border-white/10 text-[10px] uppercase text-slate-500 dark:text-slate-300">
                    <tr>
                        <th class="py-2 px-3">No. Invoice</th>
                        <th class="py-2 px-3">Peserta MIQANS</th>
                        <th class="py-2 px-3">Bulan</th>
                        <th class="py-2 px-3">Nominal</th>
                        <th class="py-2 px-3">Jatuh Tempo</th>
                        <th class="py-2 px-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse ($batchInvoices as $inv)
                        <tr>
                            <td class="py-2 px-3 font-mono font-bold">{{ $inv->invoice_number }}</td>
                            <td class="py-2 px-3 font-bold">{{ $inv->user?->name ?? '-' }}</td>
                            <td class="py-2 px-3">Bulan ke-{{ $inv->month_number }}</td>
                            <td class="py-2 px-3 font-extrabold">Rp {{ number_format((float) $inv->amount, 0, ',', '.') }}</td>
                            <td class="py-2 px-3">{{ $inv->due_date?->format('d M Y') ?? '-' }}</td>
                            <td class="py-2 px-3">
                                @if ($inv->status === 'paid')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">Lunas</span>
                                @elseif ($inv->status === 'overdue')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800">Terlambat</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800">Belum Dibayar</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400">Belum ada invoice Biaya Pendidikan diterbitkan untuk batch ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
