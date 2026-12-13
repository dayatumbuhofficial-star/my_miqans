<x-filament-panels::page>
    <div class="space-y-6">
        {{-- A. EXECUTIVE HEADER BANNER --}}
        <section class="rounded-3xl p-6 sm:p-8 shadow-xl border border-[#D4AF37]/35 relative overflow-hidden"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0c315e 100%); color: #FFFFFF;">
            <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-[#D4AF37]/20 text-[#F4D57B] border border-[#D4AF37]/40">
                        <span>⚡ Executive Command Center</span>
                        <span>•</span>
                        <span>{{ now()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y') }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                        {{ $greeting }}, {{ $user?->name ?? 'Admin MIQA' }}!
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-2xl leading-relaxed">
                        Pantau arus kas, performa 4 pilar produk, aktivitas akademik, kampanye broadcast, dan tindak lanjut prioritas dalam satu tampilan terpadu.
                    </p>
                </div>

                {{-- Quick Action Buttons --}}
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ url($adminPrefix . '/orders') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                       style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                        <span>🧾 Pesanan Pending</span>
                        @if($kpi['pending_orders'] > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-[#041428] text-[#F4D57B] text-[10px]">{{ $kpi['pending_orders'] }}</span>
                        @endif
                    </a>
                    <a href="{{ url($adminPrefix . '/billing-countdown') }}"
                       class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white/10 hover:bg-white/20 text-white border border-white/15 transition">
                        📣 Push Notification
                    </a>
                    <a href="{{ url($adminPrefix . '/academic-calendar') }}"
                       class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white/10 hover:bg-white/20 text-white border border-white/15 transition">
                        📅 Kalender Akademik
                    </a>
                    <a href="{{ url($adminPrefix . '/financial-report') }}"
                       class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white/10 hover:bg-white/20 text-white border border-white/15 transition">
                        📈 Laporan Laba Rugi
                    </a>
                </div>
            </div>

            {{-- Flexible Period Filter Bar (Date-to-Date, Month-to-Date, Month-to-Month & Presets) --}}
            <div class="relative z-10 mt-6 pt-4 border-t border-white/10">
                <x-filament::section :contained="false" class="!p-0 !bg-transparent !border-0 !shadow-none">
                    @include('filament.components.admin-date-filter-bar', [
                        'preset' => $period,
                        'fromMonth' => $fromMonth,
                        'fromYear' => $fromYear,
                        'toMonth' => $toMonth,
                        'toYear' => $toYear,
                        'dateFrom' => $dateFrom,
                        'dateUntil' => $dateUntil,
                        'activeLabel' => $activePeriodLabel,
                        'presetModel' => 'period',
                        'fromMonthModel' => 'fromMonth',
                        'fromYearModel' => 'fromYear',
                        'toMonthModel' => 'toMonth',
                        'toYearModel' => 'toYear',
                        'dateFromModel' => 'dateFrom',
                        'dateUntilModel' => 'dateUntil',
                        'dark' => true,
                    ])
                </x-filament::section>
            </div>
        </section>

        {{-- B. 4 MAIN BUSINESS METRIC CARDS (WITH CONTEXT & COMPARISON) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            {{-- Card 1: Total Pendapatan & Arus Kas --}}
            <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm hover:shadow-md transition space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Pendapatan &amp; Arus Kas</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-base">💰</span>
                </div>
                <div>
                    <div class="text-2xl font-black text-[#061E3A] dark:text-white">
                        Rp {{ number_format($kpi['total_omzet'], 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5">
                        Order: Rp {{ number_format($kpi['order_revenue'], 0, ',', '.') }} • SPP: Rp {{ number_format($kpi['spp_revenue'], 0, ',', '.') }}
                    </div>
                </div>
                <div class="pt-2.5 border-t border-slate-100 dark:border-white/10 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500 dark:text-slate-300">Saldo Kas &amp; Bank</span>
                    <strong class="text-emerald-600 dark:text-emerald-300">Rp {{ number_format($kpi['bank_balance'], 0, ',', '.') }}</strong>
                </div>
            </div>

            {{-- Card 2: Ekosistem MIQANS & Alumni --}}
            <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm hover:shadow-md transition space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Ekosistem MIQANS &amp; Alumni</span>
                    <span class="w-9 h-9 rounded-xl bg-sky-100 text-sky-800 flex items-center justify-center text-base">🎓</span>
                </div>
                <div>
                    <div class="text-2xl font-black text-[#061E3A] dark:text-white">
                        {{ number_format($kpi['total_miqans']) }} <span class="text-xs font-bold text-slate-400">MIQANS</span>
                    </div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5">
                        {{ number_format($kpi['active_batch_students']) }} peserta Batch Intensive berjalan
                    </div>
                </div>
                <div class="pt-2.5 border-t border-slate-100 dark:border-white/10 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500 dark:text-slate-300">Alumni Terverifikasi</span>
                    <strong class="text-sky-600 dark:text-sky-300">{{ number_format($kpi['total_alumni']) }} Alumni</strong>
                </div>
            </div>

            {{-- Card 3: Transaksi & Verifikasi --}}
            <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm hover:shadow-md transition space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Transaksi &amp; Verifikasi</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-base">🧾</span>
                </div>
                <div>
                    <div class="text-2xl font-black text-[#061E3A] dark:text-white">
                        {{ number_format($kpi['paid_orders']) }} <span class="text-xs font-bold text-slate-400">Order Lunas</span>
                    </div>
                    <div class="text-[11px] text-amber-600 dark:text-amber-300 font-semibold mt-0.5">
                        {{ number_format($kpi['pending_orders']) }} order menunggu verifikasi
                    </div>
                </div>
                <div class="pt-2.5 border-t border-slate-100 dark:border-white/10 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500 dark:text-slate-300">SPP Belum Lunas ({{ $kpi['unpaid_spp_count'] }})</span>
                    <strong class="text-rose-600 dark:text-rose-300">Rp {{ number_format($kpi['unpaid_spp_amount'], 0, ',', '.') }}</strong>
                </div>
            </div>

            {{-- Card 4: Kreator, Affiliate & Leads --}}
            <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm hover:shadow-md transition space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Kreator, Affiliate &amp; Leads</span>
                    <span class="w-9 h-9 rounded-xl bg-purple-100 text-purple-800 flex items-center justify-center text-base">🚀</span>
                </div>
                <div>
                    <div class="text-2xl font-black text-[#061E3A] dark:text-white">
                        {{ number_format($kpi['total_creators']) }} <span class="text-xs font-bold text-slate-400">Kreator</span>
                    </div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-300 mt-0.5">
                        {{ number_format($kpi['active_digital_products']) }} Produk Digital tayang • {{ number_format($kpi['new_leads']) }} Leads baru
                    </div>
                </div>
                <div class="pt-2.5 border-t border-slate-100 dark:border-white/10 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500 dark:text-slate-300">Konversi Leads ({{ $kpi['total_leads'] }})</span>
                    <strong class="text-purple-600 dark:text-purple-300">{{ $kpi['lead_conversion_rate'] }}%</strong>
                </div>
            </div>
        </section>

        {{-- C. INTERACTIVE VISUAL ANALYTICS CHARTS (CHART.JS) --}}
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-6"
                 wire:ignore
                 x-data="{
                    init() {
                        const bootCharts = () => {
                            if (typeof window.Chart === 'undefined') return;
                            const trendCtx = document.getElementById('miqaTrendChart');
                            if (trendCtx) {
                                new window.Chart(trendCtx, {
                                    type: 'line',
                                    data: {
                                        labels: @js($chartTrend['labels']),
                                        datasets: [
                                            { label: 'Omzet Order (Rp)', data: @js($chartTrend['orders']), borderColor: '#D4AF37', backgroundColor: 'rgba(212,175,55,0.16)', fill: true, tension: 0.35, borderWidth: 2.5 },
                                            { label: 'Pemasukan Kas (Rp)', data: @js($chartTrend['income']), borderColor: '#10B981', backgroundColor: 'rgba(16,185,129,0.08)', fill: true, tension: 0.35, borderWidth: 2 },
                                            { label: 'Pengeluaran Kas (Rp)', data: @js($chartTrend['expense']), borderColor: '#EF4444', backgroundColor: 'rgba(239,68,68,0.06)', fill: false, tension: 0.35, borderWidth: 2, borderDash: [4, 4] }
                                        ]
                                    },
                                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
                                });
                            }
                            const pillarCtx = document.getElementById('miqaPillarChart');
                            if (pillarCtx) {
                                new window.Chart(pillarCtx, {
                                    type: 'doughnut',
                                    data: {
                                        labels: @js(collect($pillars)->pluck('label')->all()),
                                        datasets: [{
                                            data: @js(collect($pillars)->pluck('revenue')->all()),
                                            backgroundColor: ['#061E3A', '#D4AF37', '#0EA5E9', '#10B981'],
                                            borderWidth: 2,
                                            borderColor: '#FFFFFF'
                                        }]
                                    },
                                    options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
                                });
                            }
                        };
                        if (typeof window.Chart !== 'undefined') {
                            bootCharts();
                        } else {
                            const s = document.createElement('script');
                            s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js';
                            s.onload = bootCharts;
                            document.head.appendChild(s);
                        }
                    }
                 }">
            <div class="xl:col-span-8 rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-sm sm:text-base font-extrabold text-[#061E3A] dark:text-white">📊 Tren Pendapatan &amp; Arus Kas (6 Bulan)</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-300">Perbandingan Omzet Order, Pemasukan Kas, dan Pengeluaran Kas.</p>
                    </div>
                </div>
                <div class="h-64">
                    <canvas id="miqaTrendChart"></canvas>
                </div>
            </div>

            <div class="xl:col-span-4 rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-[#061E3A] dark:text-white">🎯 Breakdown 4 Pilar Produk</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-300 mb-3">Kontribusi omzet per pilar bisnis MIQA.</p>
                </div>
                <div class="h-52">
                    <canvas id="miqaPillarChart"></canvas>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 text-[11px]">
                    @foreach($pillars as $pl)
                        <div class="rounded-xl bg-slate-50 dark:bg-white/5 px-2.5 py-1.5">
                            <div class="font-bold text-slate-600 dark:text-slate-300 truncate">{{ $pl['label'] }}</div>
                            <div class="font-black text-[#061E3A] dark:text-[#F4D57B]">Rp {{ number_format($pl['revenue'], 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- D. CROSS-MODULE DIVISION ANALYTICS (MARKETING & ACADEMIC PULSE) --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Marketing, Funnel & Broadcast --}}
            <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm sm:text-base font-extrabold text-[#061E3A] dark:text-white">📣 Marketing, Funnel &amp; Broadcast</h2>
                    <a href="{{ url($adminPrefix . '/billing-countdown') }}" class="text-xs font-extrabold text-[#C89B2B] hover:underline">Push Notif →</a>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3.5">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Kupon Terpakai</div>
                        <div class="mt-1 text-xl font-black text-[#061E3A] dark:text-white">{{ number_format($marketing['coupons_used']) }}x</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3.5">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Total Komisi Affiliate</div>
                        <div class="mt-1 text-lg font-black text-emerald-600 dark:text-emerald-300">Rp {{ number_format($marketing['affiliate_commission'], 0, ',', '.') }}</div>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200/80 dark:border-white/10 p-3.5 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Push Notification Terakhir</div>
                        <div class="text-xs font-extrabold text-[#061E3A] dark:text-white truncate">
                            {{ $marketing['latest_campaign']?->title ?? 'Belum ada campaign terkirim' }}
                        </div>
                    </div>
                    @if($marketing['latest_campaign'])
                        <div class="flex items-center gap-2 text-[11px] font-extrabold shrink-0">
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Open {{ $marketing['latest_campaign']->readRate() }}%</span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">CTR {{ $marketing['latest_campaign']->clickRate() }}%</span>
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <span class="font-bold text-slate-500 dark:text-slate-300">Content Planner:</span>
                    <div class="flex items-center gap-2 font-extrabold text-[11px]">
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">Draft/Prod: {{ $marketing['content_planner']['draft_prod'] }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Review: {{ $marketing['content_planner']['review'] }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Tayang: {{ $marketing['content_planner']['live'] }}</span>
                    </div>
                </div>
            </div>

            {{-- Akademik & LMS Pulse --}}
            <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm sm:text-base font-extrabold text-[#061E3A] dark:text-white">🎓 Akademik &amp; LMS Pulse</h2>
                    <a href="{{ url($adminPrefix . '/academic-calendar') }}" class="text-xs font-extrabold text-[#C89B2B] hover:underline">Kalender →</a>
                </div>

                <div class="grid grid-cols-3 gap-2.5 text-center">
                    <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3">
                        <div class="text-lg font-black text-emerald-600 dark:text-emerald-300">{{ $academic['avg_attendance'] }}%</div>
                        <div class="text-[10px] font-bold uppercase text-slate-400">Kehadiran</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3">
                        <div class="text-lg font-black text-amber-600 dark:text-amber-300">{{ $academic['pending_grading'] }}</div>
                        <div class="text-[10px] font-bold uppercase text-slate-400">Perlu Dinilai</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3">
                        <div class="text-lg font-black text-sky-600 dark:text-sky-300">{{ $academic['total_certificates'] }}</div>
                        <div class="text-[10px] font-bold uppercase text-slate-400">E-Sertifikat</div>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">3 Agenda Kalender Akademik Terdekat</div>
                    @forelse($academic['upcoming_events'] as $ev)
                        <div class="rounded-xl border border-slate-100 dark:border-white/10 px-3.5 py-2 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <div class="font-bold text-[#061E3A] dark:text-white truncate">{{ $ev->title }}</div>
                                <div class="text-[10px] text-slate-400">{{ $ev->batch?->name ?? 'Semua Batch' }}</div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-900 shrink-0">
                                {{ $ev->event_date?->format('d M Y') }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada agenda kalender akademik mendatang.</p>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- E. ACTION CENTER & TOP PERFORMING PRODUCTS --}}
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            {{-- Action Center --}}
            <div class="xl:col-span-5 rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                <h2 class="text-sm sm:text-base font-extrabold text-[#061E3A] dark:text-white">🚨 Action Center (Perlu Tindak Lanjut)</h2>

                <div class="space-y-2.5 text-xs">
                    <a href="{{ url($adminPrefix . '/orders') }}" class="flex items-center justify-between rounded-xl border border-amber-200/80 bg-amber-50/70 dark:bg-amber-500/10 px-4 py-3 hover:brightness-95 transition">
                        <div>
                            <div class="font-extrabold text-[#061E3A] dark:text-white">Order Menunggu Verifikasi</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-300">Verifikasi bukti transfer manual &amp; pembayaran</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-black bg-amber-500 text-white">{{ $kpi['pending_orders'] }}</span>
                    </a>

                    <a href="{{ url($adminPrefix . '/creator-payouts') }}" class="flex items-center justify-between rounded-xl border border-purple-200/80 bg-purple-50/70 dark:bg-purple-500/10 px-4 py-3 hover:brightness-95 transition">
                        <div>
                            <div class="font-extrabold text-[#061E3A] dark:text-white">Pengajuan Withdraw Kreator &amp; Affiliate</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-300">Kreator: {{ $actionCenter['pending_creator_payouts'] }} • Affiliate: {{ $actionCenter['pending_affiliate_payouts'] }}</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-black bg-purple-600 text-white">{{ $actionCenter['pending_creator_payouts'] + $actionCenter['pending_affiliate_payouts'] }}</span>
                    </a>

                    <a href="{{ url($adminPrefix . '/leads') }}" class="flex items-center justify-between rounded-xl border border-sky-200/80 bg-sky-50/70 dark:bg-sky-500/10 px-4 py-3 hover:brightness-95 transition">
                        <div>
                            <div class="font-extrabold text-[#061E3A] dark:text-white">Leads Umum Baru (Belum Dihubungi)</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-300">Segera follow-up prospek via WhatsApp</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-black bg-sky-600 text-white">{{ $kpi['new_leads'] }}</span>
                    </a>
                </div>
            </div>

            {{-- Top Performing Products --}}
            <div class="xl:col-span-7 rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm sm:text-base font-extrabold text-[#061E3A] dark:text-white">🏆 Analitik Produk Terlaris &amp; Performa Layanan</h2>
                    <a href="{{ url($adminPrefix . '/products') }}" class="text-xs font-extrabold text-[#C89B2B] hover:underline">Kelola Katalog →</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-[#041428] text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-300">
                            <tr>
                                <th class="px-3.5 py-2.5 font-extrabold">Produk / Program</th>
                                <th class="px-3 py-2.5 font-extrabold">Pembeli</th>
                                <th class="px-3 py-2.5 font-extrabold">Aktif</th>
                                <th class="px-3.5 py-2.5 text-right font-extrabold">Total Omzet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse($topProducts as $tp)
                                <tr>
                                    <td class="px-3.5 py-2.5">
                                        <div class="font-extrabold text-[#061E3A] dark:text-white">{{ $tp['name'] }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $tp['type'] }}</div>
                                    </td>
                                    <td class="px-3 py-2.5 font-bold">{{ $tp['buyers'] }} Orang</td>
                                    <td class="px-3 py-2.5 font-bold text-emerald-600 dark:text-emerald-300">{{ $tp['active'] }} Aktif</td>
                                    <td class="px-3.5 py-2.5 text-right font-black text-[#C89B2B]">Rp {{ number_format($tp['revenue'], 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada data penjualan produk.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>
