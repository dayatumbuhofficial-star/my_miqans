<x-filament-widgets::widget>
    @if ($invoices->isNotEmpty())
        <div class="rounded-2xl border-2 border-[#D4AF37]/60 bg-amber-50/70 dark:bg-[#061E3A] p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="inline-flex items-center gap-2 text-base font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                            <svg class="w-4 h-4 shrink-0 text-[#D4AF37]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            <span>Pengingat Tagihan Biaya Pendidikan Belum Lunas</span>
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-rose-600 text-white shadow-sm">
                            {{ $invoices->count() }} Menunggu Pembayaran
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        Segera selesaikan tagihan Biaya Pendidikan berikut agar akses belajar tetap lancar.
                    </p>
                </div>
                <a href="{{ url('/miqans/billing-invoices') }}"
                   class="text-xs font-extrabold text-[#C89B2B] dark:text-[#F4D57B] hover:underline">
                    Lihat Semua Tagihan →
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                @foreach ($invoices as $invoice)
                    @php $meta = $invoice->countdownMeta(); @endphp
                    <div class="rounded-xl bg-white dark:bg-white/5 border border-slate-200 dark:border-white/15 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $meta['badge_classes'] }}">
                                    {{ $meta['label'] }}
                                </span>
                                <span class="text-[11px] font-mono text-slate-400">{{ $invoice->invoice_number }}</span>
                            </div>
                            <p class="text-sm font-extrabold text-[#061E3A] dark:text-white">
                                {{ $invoice->enrollment?->product?->name ?? 'Tagihan Biaya Pendidikan' }} — Bulan ke-{{ $invoice->month_number }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-300">
                                Nominal: <strong class="text-[#061E3A] dark:text-[#F4D57B]">Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</strong>
                                • Jatuh Tempo: <strong>{{ $invoice->due_date?->format('d M Y') }}</strong>
                            </p>
                        </div>

                        <a href="{{ route('billing.pay', $invoice) }}"
                           class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-xs font-extrabold shadow transition hover:brightness-105 shrink-0"
                           style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            Bayar Sekarang →
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-filament-widgets::widget>
