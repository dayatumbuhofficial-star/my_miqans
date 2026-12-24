<x-filament-widgets::widget>
    @if (! empty($shouldDisplay))
        <div class="rounded-2xl border-2 border-[#D4AF37]/60 bg-gradient-to-br from-[#FFFDF7] via-amber-50/70 to-white dark:from-[#041428] dark:via-[#061E3A] dark:to-[#08264A] p-5 sm:p-6 shadow-md">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-2 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-[#061E3A] text-[#F4D57B] dark:bg-[#D4AF37] dark:text-[#041428]">
                            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            <span>PENGINGAT TAGIHAN BIAYA PENDIDIKAN</span>
                        </span>
                        @if ($unpaidCount > 0)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white">
                                {{ $unpaidCount }} Tagihan Menunggu Pembayaran
                            </span>
                        @endif
                        @if ($batchLabel)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200">
                                {{ $programLabel }} • {{ $batchLabel }}
                            </span>
                        @endif
                    </div>

                    <h3 class="text-base sm:text-lg font-extrabold text-[#061E3A] dark:text-white leading-snug">
                        {{ $title }}
                    </h3>

                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed max-w-3xl">
                        {{ $subtitle }}
                    </p>

                    <div class="flex flex-wrap items-center gap-4 pt-1">
                        @if ($resolvedAmount > 0)
                            <div class="inline-flex items-center gap-2 rounded-xl border border-[#D4AF37]/40 bg-white dark:bg-white/5 px-3.5 py-2">
                                <span class="text-[11px] font-bold uppercase text-slate-500 dark:text-slate-300">Nominal Biaya Pendidikan:</span>
                                <span class="text-base font-black text-[#061E3A] dark:text-[#F4D57B]">
                                    Rp {{ number_format((float) $resolvedAmount, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif

                        @if ($dueDateLabel)
                            <div class="text-xs text-slate-600 dark:text-slate-300">
                                Jatuh Tempo: <strong class="text-rose-600 dark:text-rose-300">{{ $dueDateLabel }}</strong>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="shrink-0 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    @if ($primaryInvoice)
                        <a href="{{ route('billing.pay', $primaryInvoice) }}"
                           class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl text-sm font-extrabold shadow-lg transition hover:brightness-105"
                           style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                            <span>Bayar Biaya Pendidikan</span>
                            <span>→</span>
                        </a>
                    @elseif ($hasActiveEnrollment)
                        <button type="button"
                                wire:click="createAndPayCurrentSpp"
                                wire:loading.attr="disabled"
                                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl text-sm font-extrabold shadow-lg transition hover:brightness-105"
                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                            <span>Buat &amp; Bayar Biaya Pendidikan Sekarang</span>
                            <span>→</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</x-filament-widgets::widget>
