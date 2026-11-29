<x-filament-widgets::widget>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Left Box: Tugas Online Menunggu Dinilai Mentor --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/10 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">
                        📋 Antrean Tugas Menunggu Penilaian Mentor
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-300">Kiriman tugas online terbaru dari peserta MIQANS yang berstatus <em>submitted</em>.</p>
                </div>
                <a href="{{ url('/admin/exams') }}" class="text-xs font-bold text-[#C89B2B] hover:underline">
                    Kelola Ujian →
                </a>
            </div>

            @if ($pendingSubmissions->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500">
                    Tidak ada antrean tugas yang menunggu penilaian saat ini.
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($pendingSubmissions as $sub)
                        <div class="rounded-xl border border-slate-200 dark:border-white/10 p-3.5 flex items-center justify-between gap-3 bg-slate-50/50 dark:bg-white/5">
                            <div>
                                <div class="text-sm font-bold text-[#061E3A] dark:text-white">
                                    {{ $sub->user?->name ?? 'Peserta' }}
                                    @if ($sub->user?->nim)
                                        <span class="font-mono text-xs text-[#C89B2B]">({{ $sub->user->nim }})</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-300">
                                    Tugas: <strong>{{ $sub->exam?->title ?? '-' }}</strong>
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    Dikirim: {{ $sub->submitted_at?->format('d M Y H:i') }} WIB
                                </div>
                            </div>

                            @if ($sub->exam_id)
                                <a href="{{ url('/admin/exams/' . $sub->exam_id . '/edit') }}"
                                   class="px-3.5 py-1.5 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110 shrink-0"
                                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    Beri Nilai
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Right Box: Antrean Pengiriman Merchandise General Affair (GA) --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/10 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">
                        📦 Antrean Pengiriman Merchandise (GA)
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-300">Order merchandise fisik yang berstatus <em>unfulfilled</em> atau <em>packing</em>.</p>
                </div>
                <a href="{{ url('/admin/orders') }}" class="text-xs font-bold text-[#C89B2B] hover:underline">
                    Semua Order →
                </a>
            </div>

            @if ($pendingMerchOrders->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500">
                    Tidak ada antrean pengiriman merchandise saat ini.
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($pendingMerchOrders as $ord)
                        <div class="rounded-xl border border-slate-200 dark:border-white/10 p-3.5 flex items-center justify-between gap-3 bg-slate-50/50 dark:bg-white/5">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B]">{{ $ord->order_number }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-100 text-amber-900">
                                        {{ strtoupper($ord->fulfillment_status) }}
                                    </span>
                                </div>
                                <div class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                                    Penerima: <strong>{{ $ord->user?->name ?? 'Pembeli' }}</strong> • Kurir: {{ $ord->courier ?? '-' }}
                                </div>
                            </div>

                            <a href="{{ url('/admin/orders/' . $ord->id . '/edit') }}"
                               class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-slate-200/80 dark:bg-white/10 text-slate-800 dark:text-white hover:bg-slate-300 transition shrink-0">
                                Input Resi
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-widgets::widget>
