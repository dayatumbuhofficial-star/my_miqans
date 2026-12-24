<x-filament-panels::page>
    <div
        class="space-y-6"
        x-data="{
            activeTab: 'ringkasan',
            charts: [],
            cashflowData: @js($chartCashflow),
            revenueSourceData: @js($chartRevenueSource),
            pillarsData: @js($pillars),
            funnelData: @js($funnel),
            channelsData: @js($marketingChannels),
            paymentMethodsData: @js($paymentMethods),
            init() {
                this.$watch('activeTab', () => {
                    this.$nextTick(() => {
                        this.charts.forEach(c => {
                            try { c.resize(); } catch (e) {}
                        });
                    });
                });

                const renderAll = () => {
                    if (typeof Chart === 'undefined') return;
                    this.charts.forEach(c => { try { c.destroy(); } catch (e) {} });
                    this.charts = [];

                    const makeCashflow = (el) => {
                        if (!el) return;
                        this.charts.push(new Chart(el, {
                            type: 'line',
                            data: {
                                labels: this.cashflowData.labels,
                                datasets: [
                                    {
                                        label: 'Pemasukan Kas',
                                        data: this.cashflowData.income,
                                        borderColor: '#10B981',
                                        backgroundColor: 'rgba(16, 185, 129, 0.14)',
                                        borderWidth: 2.5,
                                        fill: true,
                                        tension: 0.35
                                    },
                                    {
                                        label: 'Pengeluaran Kas',
                                        data: this.cashflowData.expense,
                                        borderColor: '#EF4444',
                                        backgroundColor: 'rgba(239, 68, 68, 0.10)',
                                        borderWidth: 2.5,
                                        fill: true,
                                        tension: 0.35
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                                scales: {
                                    y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)' } },
                                    x: { grid: { display: false } }
                                }
                            }
                        }));
                    };

                    const makePillar = (el) => {
                        if (!el) return;
                        const vals = this.pillarsData.map(p => p.revenue);
                        const sum = vals.reduce((a, b) => a + b, 0);
                        this.charts.push(new Chart(el, {
                            type: 'doughnut',
                            data: {
                                labels: this.pillarsData.map(p => p.label),
                                datasets: [{
                                    data: sum > 0 ? vals : [1, 1, 1, 1],
                                    backgroundColor: ['#061E3A', '#D4AF37', '#0EA5E9', '#10B981'],
                                    borderWidth: 2,
                                    borderColor: '#FFFFFF'
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '64%',
                                plugins: { legend: { display: false } }
                            }
                        }));
                    };

                    makeCashflow(this.$refs.cashflowSummary);
                    makeCashflow(this.$refs.cashflowFinance);
                    makePillar(this.$refs.pillarSummary);
                    makePillar(this.$refs.pillarAcademic);

                    if (this.$refs.revenueSourceChart) {
                        this.charts.push(new Chart(this.$refs.revenueSourceChart, {
                            type: 'bar',
                            data: {
                                labels: this.revenueSourceData.labels,
                                datasets: [
                                    { label: 'Omzet Order', data: this.revenueSourceData.orders, backgroundColor: '#D4AF37', borderRadius: 6 },
                                    { label: 'Pemasukan Biaya Pendidikan', data: this.revenueSourceData.spp, backgroundColor: '#061E3A', borderRadius: 6 }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                                scales: {
                                    y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)' } },
                                    x: { grid: { display: false } }
                                }
                            }
                        }));
                    }

                    if (this.$refs.paymentMethodsChart) {
                        const pmTop = this.paymentMethodsData.slice(0, 6);
                        const pmVals = pmTop.map(m => m.count);
                        const pmSum = pmVals.reduce((a, b) => a + b, 0);
                        this.charts.push(new Chart(this.$refs.paymentMethodsChart, {
                            type: 'doughnut',
                            data: {
                                labels: pmTop.length ? pmTop.map(m => m.method) : ['Belum Ada Transaksi'],
                                datasets: [{
                                    data: pmSum > 0 ? pmVals : [1],
                                    backgroundColor: ['#061E3A', '#D4AF37', '#0EA5E9', '#10B981', '#6366F1', '#F59E0B'],
                                    borderWidth: 2,
                                    borderColor: '#FFFFFF'
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '60%',
                                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
                            }
                        }));
                    }

                    if (this.$refs.channelChart) {
                        const chTop = this.channelsData.slice(0, 7);
                        this.charts.push(new Chart(this.$refs.channelChart, {
                            type: 'bar',
                            data: {
                                labels: chTop.length ? chTop.map(c => c.channel) : ['Direct / Organik'],
                                datasets: [{
                                    label: 'Omzet (Rp)',
                                    data: chTop.length ? chTop.map(c => c.revenue) : [0],
                                    backgroundColor: '#061E3A',
                                    borderRadius: 8
                                }]
                            },
                            options: {
                                indexAxis: 'y',
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)' } },
                                    y: { grid: { display: false } }
                                }
                            }
                        }));
                    }

                    if (this.$refs.funnelChart) {
                        this.charts.push(new Chart(this.$refs.funnelChart, {
                            type: 'bar',
                            data: {
                                labels: this.funnelData.labels,
                                datasets: [{
                                    label: 'Jumlah',
                                    data: this.funnelData.values,
                                    backgroundColor: ['#6366F1', '#0EA5E9', '#D4AF37', '#10B981', '#061E3A'],
                                    borderRadius: 8
                                }]
                            },
                            options: {
                                indexAxis: 'y',
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)' } },
                                    y: { grid: { display: false } }
                                }
                            }
                        }));
                    }
                };

                if (typeof Chart === 'undefined') {
                    const s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
                    s.onload = renderAll;
                    document.head.appendChild(s);
                } else {
                    renderAll();
                }
            }
        }"
    >
        {{-- A. EXECUTIVE HEADER BANNER --}}
        <section class="rounded-3xl p-6 sm:p-8 shadow-xl border border-[#D4AF37]/35 relative z-20"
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
                        Pantau ringkasan eksekutif, keuangan &amp; metode pembayaran, performa channel marketing, serta progres akademik secara rapi per divisi.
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

            {{-- Page Date Range Picker & Operational Status --}}
            <div class="relative z-20 mt-5 pt-3.5 border-t border-white/10 flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex items-center">
                    @livewire('page-date-range-picker', ['pageKey' => 'dashboard'])
                </div>
                <span class="text-[11px] font-semibold text-slate-300">
                    Status Sistem: <strong class="text-emerald-300">● Operasional Normal</strong>
                </span>
            </div>
        </section>

        {{-- B. 4 DIVISION TABS BAR (ALPINE.JS — INSTANT WITHOUT RELOAD) --}}
        <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-white/10 p-1.5 shadow-sm flex flex-wrap items-center gap-1.5">
            @foreach([
                'ringkasan' => '📊 Ringkasan Eksekutif',
                'keuangan' => '💰 Keuangan & Pembayaran',
                'marketing' => '📣 Marketing & Channel',
                'akademik' => '🎓 Akademik, MIQANS & Alumni',
            ] as $tKey => $tLabel)
                <button
                    type="button"
                    @click="activeTab = '{{ $tKey }}'"
                    :class="activeTab === '{{ $tKey }}'
                        ? 'bg-[#061E3A] text-[#F4D57B] dark:bg-[#D4AF37] dark:text-[#041428] shadow-sm'
                        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10'"
                    class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition cursor-pointer"
                >
                    {{ $tLabel }}
                </button>
            @endforeach
        </div>

        {{-- ================================================================= --}}
        {{-- TAB 1: RINGKASAN EKSEKUTIF (DEFAULT)                              --}}
        {{-- ================================================================= --}}
        <div x-show="activeTab === 'ringkasan'" class="space-y-6">
            {{-- 6 Separated Key Metric Cards in 1 Clean Row --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Omzet Order Lunas</span>
                    <div class="mt-1.5 text-lg font-black text-[#061E3A] dark:text-white">Rp {{ number_format($kpi['order_revenue'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[10px] text-slate-400">{{ number_format($kpi['paid_orders'], 0, ',', '.') }} order paid</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Biaya Pendidikan Lunas</span>
                    <div class="mt-1.5 text-lg font-black text-sky-700 dark:text-sky-300">Rp {{ number_format($kpi['spp_revenue'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[10px] text-slate-400">Biaya Pendidikan terverifikasi</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Arus Kas Bersih</span>
                    <div class="mt-1.5 text-lg font-black {{ $kpi['net_cashflow'] >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600' }}">Rp {{ number_format($kpi['net_cashflow'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[10px] text-slate-400">Masuk minus Keluar</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-amber-200 dark:border-amber-500/30 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700 dark:text-amber-300">Order Menunggu Verifikasi</span>
                    <div class="mt-1.5 text-lg font-black text-amber-700 dark:text-amber-300">{{ number_format($kpi['pending_orders'], 0, ',', '.') }} Order</div>
                    <div class="mt-1 text-[10px] text-slate-400">Rp {{ number_format($kpi['pending_orders_amount'], 0, ',', '.') }}</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">MIQANS Aktif</span>
                    <div class="mt-1.5 text-lg font-black text-[#061E3A] dark:text-white">{{ number_format($kpi['active_batch_students'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[10px] text-slate-400">Dari {{ number_format($kpi['total_miqans'], 0, ',', '.') }} terdaftar</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Leads Baru</span>
                    <div class="mt-1.5 text-lg font-black text-indigo-700 dark:text-indigo-300">{{ number_format($kpi['new_leads'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[10px] text-slate-400">Total {{ number_format($kpi['total_leads'], 0, ',', '.') }} leads</div>
                </div>
            </section>

            {{-- 2 Main Charts --}}
            <section class="grid grid-cols-1 xl:grid-cols-2 gap-6" wire:ignore>
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm">
                    <div class="mb-4">
                        <h3 class="text-sm font-black text-[#061E3A] dark:text-white">📈 Arus Kas: Pemasukan vs Pengeluaran</h3>
                        <p class="text-[11px] text-slate-400">Tren pemasukan dan pengeluaran Buku Kas 6 bulan terakhir</p>
                    </div>
                    <div class="h-64"><canvas x-ref="cashflowSummary"></canvas></div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-black text-[#061E3A] dark:text-white">🧭 Breakdown 4 Pilar Produk</h3>
                        <p class="text-[11px] text-slate-400">Kontribusi omzet &amp; pembeli per pilar layanan</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <div class="h-48"><canvas x-ref="pillarSummary"></canvas></div>
                        <div class="space-y-2 text-xs">
                            @php $pillarColors = ['#061E3A', '#D4AF37', '#0EA5E9', '#10B981']; @endphp
                            @foreach($pillars as $idx => $pl)
                                <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-slate-50 dark:bg-[#041428]">
                                    <span class="inline-flex items-center gap-2 font-bold text-slate-700 dark:text-slate-200">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $pillarColors[$idx] ?? '#64748B' }};"></span>
                                        {{ $pl['label'] }}
                                    </span>
                                    <span class="text-right">
                                        <strong class="block text-[#061E3A] dark:text-[#F4D57B]">Rp {{ number_format($pl['revenue'], 0, ',', '.') }}</strong>
                                        <span class="text-[10px] text-slate-400">{{ $pl['buyers'] }} pembeli</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- 2 Visual Ranking Cards: Top Channel Marketing & Payment Methods --}}
            <section class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                {{-- Top Channel Marketing --}}
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-black text-[#061E3A] dark:text-white">📣 Top Channel Marketing</h3>
                            <p class="text-[11px] text-slate-400">Diurutkan dari performa omzet &amp; konversi tertinggi</p>
                        </div>
                        <button type="button" @click="activeTab = 'marketing'" class="text-xs font-bold text-[#061E3A] dark:text-[#F4D57B] hover:underline cursor-pointer">Detail →</button>
                    </div>
                    <div class="space-y-3">
                        @forelse(array_slice($marketingChannels, 0, 5) as $ch)
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-[#061E3A] dark:text-white">{{ $ch['channel'] }}</span>
                                    <span class="text-slate-500 dark:text-slate-300">
                                        <strong>Rp {{ number_format($ch['revenue'], 0, ',', '.') }}</strong> • {{ $ch['orders'] }} order • {{ $ch['leads'] }} leads ({{ $ch['share_pct'] }}%)
                                    </span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                    <div class="h-full rounded-full bg-[#061E3A] dark:bg-[#D4AF37]" style="width: {{ max(4, min(100, $ch['share_pct'])) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic">Belum ada data channel marketing pada periode ini.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Metode Pembayaran Terbanyak -> Paling Sedikit --}}
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-black text-[#061E3A] dark:text-white">💳 Metode Pembayaran (Terbanyak → Paling Sedikit)</h3>
                            <p class="text-[11px] text-slate-400">Urutan channel pembayaran yang paling sering dipakai pembeli</p>
                        </div>
                        <button type="button" @click="activeTab = 'keuangan'" class="text-xs font-bold text-[#061E3A] dark:text-[#F4D57B] hover:underline cursor-pointer">Detail →</button>
                    </div>
                    <div class="space-y-3">
                        @forelse(array_slice($paymentMethods, 0, 5) as $pm)
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-[#061E3A] dark:text-white">{{ $pm['method'] }}</span>
                                    <span class="text-slate-500 dark:text-slate-300">
                                        <strong>{{ $pm['count'] }}x</strong> • Rp {{ number_format($pm['amount'], 0, ',', '.') }} ({{ $pm['share_pct'] }}%)
                                    </span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                    <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-400" style="width: {{ max(4, min(100, $pm['share_pct'])) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic">Belum ada transaksi pembayaran lunas pada periode ini.</p>
                        @endforelse
                    </div>
                </div>
            </section>

            {{-- Action Center --}}
            <section class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-black text-[#061E3A] dark:text-white">🚨 Action Center (Perlu Tindak Lanjut)</h3>
                        <p class="text-[11px] text-slate-400">Order menunggu verifikasi, pencairan pending, dan leads baru</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-700 text-[11px] font-extrabold">
                        {{ $actionCenter['pending_orders']->count() + $actionCenter['pending_creator_payouts'] + $actionCenter['pending_affiliate_payouts'] + $actionCenter['new_leads']->count() }} Item
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <a href="{{ url($adminPrefix . '/creator-payouts') }}" class="rounded-xl border border-slate-200 dark:border-white/10 p-3 hover:border-[#D4AF37] transition flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Withdraw Kreator Pending</span>
                        <span class="px-2 py-0.5 rounded-full text-xs font-extrabold {{ $actionCenter['pending_creator_payouts'] > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }}">
                            {{ $actionCenter['pending_creator_payouts'] }}
                        </span>
                    </a>
                    <a href="{{ url($adminPrefix . '/affiliate-payouts') }}" class="rounded-xl border border-slate-200 dark:border-white/10 p-3 hover:border-[#D4AF37] transition flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Withdraw Affiliate Pending</span>
                        <span class="px-2 py-0.5 rounded-full text-xs font-extrabold {{ $actionCenter['pending_affiliate_payouts'] > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }}">
                            {{ $actionCenter['pending_affiliate_payouts'] }}
                        </span>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-extrabold uppercase text-slate-400">Pesanan Menunggu Verifikasi</span>
                            <a href="{{ url($adminPrefix . '/orders') }}" class="text-[11px] font-bold text-sky-600 hover:underline">Lihat →</a>
                        </div>
                        @forelse($actionCenter['pending_orders'] as $po)
                            <a href="{{ url($adminPrefix . '/orders/' . $po->id . '/edit') }}"
                               class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 dark:border-white/10 px-3 py-2 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-[#061E3A] dark:text-white truncate">{{ $po->order_number }}</div>
                                    <div class="text-[11px] text-slate-400 truncate">{{ $po->user?->name ?? 'Guest' }}</div>
                                </div>
                                <span class="text-xs font-black text-amber-700 dark:text-[#F4D57B] shrink-0">Rp {{ number_format($po->grand_total, 0, ',', '.') }}</span>
                            </a>
                        @empty
                            <div class="text-xs text-slate-400 italic py-2">Tidak ada order pending.</div>
                        @endforelse
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-extrabold uppercase text-slate-400">Leads Baru Belum Dihubungi</span>
                            <a href="{{ url($adminPrefix . '/leads') }}" class="text-[11px] font-bold text-sky-600 hover:underline">Lihat →</a>
                        </div>
                        @forelse($actionCenter['new_leads'] as $lead)
                            <a href="{{ url($adminPrefix . '/leads') }}"
                               class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 dark:border-white/10 px-3 py-2 hover:bg-slate-50 dark:hover:bg-white/5 transition">
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-[#061E3A] dark:text-white truncate">{{ $lead->name }}</div>
                                    <div class="text-[11px] text-slate-400 truncate">{{ $lead->form_name ?: ($lead->source_page_slug ?: 'Form CMS') }}</div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-bold shrink-0">Baru</span>
                            </a>
                        @empty
                            <div class="text-xs text-slate-400 italic py-2">Semua leads sudah ditindaklanjuti.</div>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>

        {{-- ================================================================= --}}
        {{-- TAB 2: KEUANGAN & PEMBAYARAN                                      --}}
        {{-- ================================================================= --}}
        <div x-show="activeTab === 'keuangan'" x-cloak class="space-y-6">
            {{-- 6 Separated Finance KPI Cards --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Omzet Order Lunas</span>
                    <div class="mt-2 text-2xl font-black text-[#061E3A] dark:text-white">Rp {{ number_format($kpi['order_revenue'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Total pembayaran order berstatus Paid</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Pemasukan Biaya Pendidikan Lunas</span>
                    <div class="mt-2 text-2xl font-black text-[#061E3A] dark:text-white">Rp {{ number_format($kpi['spp_revenue'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Tagihan Biaya Pendidikan bulanan berstatus Lunas</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-emerald-200/80 dark:border-emerald-500/30 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-600 dark:text-emerald-300">Total Pemasukan Kas</span>
                    <div class="mt-2 text-2xl font-black text-emerald-700 dark:text-emerald-300">Rp {{ number_format($kpi['cash_income'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Tercatat di Buku Kas (Income)</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-rose-200/80 dark:border-rose-500/30 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-600 dark:text-rose-300">Total Pengeluaran Kas</span>
                    <div class="mt-2 text-2xl font-black text-rose-700 dark:text-rose-300">Rp {{ number_format($kpi['cash_expense'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Tercatat di Buku Kas (Expense)</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Arus Kas Bersih (Net Cashflow)</span>
                    <div class="mt-2 text-2xl font-black {{ $kpi['net_cashflow'] >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-300' }}">Rp {{ number_format($kpi['net_cashflow'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Pemasukan Kas minus Pengeluaran Kas</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-[#D4AF37]/40 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700 dark:text-[#F4D57B]">Saldo Total Kas &amp; Bank</span>
                    <div class="mt-2 text-2xl font-black text-[#061E3A] dark:text-[#F4D57B]">Rp {{ number_format($kpi['bank_balance'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Saldo aktual seluruh akun kas &amp; bank aktif</div>
                </div>
            </section>

            {{-- 4 Separated Transaction, Billing & Payout Cards --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Order Lunas</span>
                    <div class="mt-2 text-2xl font-black text-emerald-700 dark:text-emerald-300">{{ number_format($kpi['paid_orders'], 0, ',', '.') }} <span class="text-xs font-bold text-slate-400">Order</span></div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Transaksi terverifikasi lunas</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-amber-200 dark:border-amber-500/30 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700 dark:text-amber-300">Order Menunggu Verifikasi</span>
                    <div class="mt-2 text-2xl font-black text-amber-700 dark:text-amber-300">{{ number_format($kpi['pending_orders'], 0, ',', '.') }} <span class="text-xs font-bold text-slate-400">Order</span></div>
                    <div class="mt-1 text-[11px] font-semibold text-slate-600 dark:text-slate-300">Nominal: Rp {{ number_format($kpi['pending_orders_amount'], 0, ',', '.') }}</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-rose-200 dark:border-rose-500/30 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-600 dark:text-rose-300">Biaya Pendidikan Belum Lunas</span>
                    <div class="mt-2 text-2xl font-black text-rose-700 dark:text-rose-300">{{ number_format($kpi['unpaid_spp_count'], 0, ',', '.') }} <span class="text-xs font-bold text-slate-400">Tagihan</span></div>
                    <div class="mt-1 text-[11px] font-semibold text-slate-600 dark:text-slate-300">Nominal: Rp {{ number_format($kpi['unpaid_spp_amount'], 0, ',', '.') }}</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Pengajuan Pencairan Pending</span>
                    <div class="mt-2 text-2xl font-black text-[#061E3A] dark:text-white">{{ number_format($kpi['pending_payouts_count'], 0, ',', '.') }} <span class="text-xs font-bold text-slate-400">Pengajuan</span></div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">
                        Total Rp {{ number_format($kpi['pending_payouts_amount'], 0, ',', '.') }}
                        <span class="block text-[10px] text-slate-400 mt-0.5">
                            Kreator: {{ $kpi['pending_creator_payouts'] }} (Rp {{ number_format($kpi['pending_creator_payouts_amount'], 0, ',', '.') }}) • Affiliate: {{ $kpi['pending_affiliate_payouts'] }} (Rp {{ number_format($kpi['pending_affiliate_payouts_amount'], 0, ',', '.') }})
                        </span>
                    </div>
                </div>
            </section>

            {{-- Finance Charts --}}
            <section class="grid grid-cols-1 xl:grid-cols-2 gap-6" wire:ignore>
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm">
                    <h3 class="text-sm font-black text-[#061E3A] dark:text-white mb-1">📈 Grafik Arus Kas: Pemasukan vs Pengeluaran</h3>
                    <p class="text-[11px] text-slate-400 mb-4">Perbandingan arus kas masuk dan keluar 6 bulan terakhir</p>
                    <div class="h-64"><canvas x-ref="cashflowFinance"></canvas></div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm">
                    <h3 class="text-sm font-black text-[#061E3A] dark:text-white mb-1">📊 Grafik Sumber Pendapatan: Omzet Order vs Biaya Pendidikan</h3>
                    <p class="text-[11px] text-slate-400 mb-4">Kontribusi bulanan pembayaran order katalog vs Biaya Pendidikan</p>
                    <div class="h-64"><canvas x-ref="revenueSourceChart"></canvas></div>
                </div>
            </section>

            {{-- Full Payment Methods Ranking Panel --}}
            <section class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                <div>
                    <h3 class="text-sm font-black text-[#061E3A] dark:text-white">💳 Ranking Metode Pembayaran (Paling Banyak → Paling Sedikit)</h3>
                    <p class="text-[11px] text-slate-400">Distribusi transaksi lunas per metode/channel pembayaran</p>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                    <div class="lg:col-span-4 h-56" wire:ignore>
                        <canvas x-ref="paymentMethodsChart"></canvas>
                    </div>
                    <div class="lg:col-span-8 overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 dark:border-white/10 text-[10px] uppercase tracking-wider text-slate-400">
                                    <th class="py-2 pr-3">Metode Pembayaran</th>
                                    <th class="py-2 px-2 text-center">Transaksi</th>
                                    <th class="py-2 px-2 text-right">Total Nominal</th>
                                    <th class="py-2 pl-2 text-right">Porsi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                @forelse($paymentMethods as $pm)
                                    <tr>
                                        <td class="py-2.5 pr-3 font-bold text-[#061E3A] dark:text-white">{{ $pm['method'] }}</td>
                                        <td class="py-2.5 px-2 text-center font-semibold">{{ number_format($pm['count'], 0, ',', '.') }}x</td>
                                        <td class="py-2.5 px-2 text-right font-extrabold text-emerald-700 dark:text-emerald-300">Rp {{ number_format($pm['amount'], 0, ',', '.') }}</td>
                                        <td class="py-2.5 pl-2 text-right font-bold text-slate-500">{{ $pm['share_pct'] }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada transaksi pembayaran lunas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>

        {{-- ================================================================= --}}
        {{-- TAB 3: MARKETING & CHANNEL                                        --}}
        {{-- ================================================================= --}}
        <div x-show="activeTab === 'marketing'" x-cloak class="space-y-6">
            {{-- 6 Separated Marketing KPI Cards --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Total Kreator / Tutor</span>
                    <div class="mt-1.5 text-2xl font-black text-[#061E3A] dark:text-white">{{ number_format($kpi['total_creators'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[10px] text-slate-400">{{ number_format($kpi['active_digital_products'], 0, ',', '.') }} produk digital</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Total Affiliate Aktif</span>
                    <div class="mt-1.5 text-2xl font-black text-indigo-700 dark:text-indigo-300">{{ number_format($kpi['active_affiliates'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[10px] text-slate-400">Mitra referral aktif</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Leads Umum Masuk</span>
                    <div class="mt-1.5 text-2xl font-black text-[#061E3A] dark:text-white">{{ number_format($kpi['total_leads'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[10px] text-amber-600 font-semibold">{{ number_format($kpi['new_leads'], 0, ',', '.') }} baru</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-emerald-200 dark:border-emerald-500/30 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-600 dark:text-emerald-300">Konversi Leads (%)</span>
                    <div class="mt-1.5 text-2xl font-black text-emerald-700 dark:text-emerald-300">{{ number_format($kpi['lead_conversion_rate'], 1) }}%</div>
                    <div class="mt-1 text-[10px] text-slate-400">{{ number_format($kpi['converted_leads'], 0, ',', '.') }} converted</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Total Komisi Affiliate</span>
                    <div class="mt-1.5 text-lg font-black text-[#061E3A] dark:text-[#F4D57B]">Rp {{ number_format($kpi['affiliate_commission'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[10px] text-slate-400">Akumulasi komisi</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-4 shadow-sm">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Kupon Terpakai</span>
                    <div class="mt-1.5 text-2xl font-black text-[#061E3A] dark:text-white">{{ number_format($marketing['coupons_used'], 0, ',', '.') }}x</div>
                    <div class="mt-1 text-[10px] text-slate-400">Penggunaan promo</div>
                </div>
            </section>

            {{-- Full Performa Channel Marketing Panel --}}
            <section class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                <div>
                    <h3 class="text-sm font-black text-[#061E3A] dark:text-white">📣 Performa Channel Marketing (Paling Perform → Terendah)</h3>
                    <p class="text-[11px] text-slate-400">Agregasi sumber akuisisi Leads &amp; Order Lunas (UTM, Affiliate, Direct/Organik)</p>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                    <div class="lg:col-span-5 h-60" wire:ignore>
                        <canvas x-ref="channelChart"></canvas>
                    </div>
                    <div class="lg:col-span-7 overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 dark:border-white/10 text-[10px] uppercase tracking-wider text-slate-400">
                                    <th class="py-2 pr-3">Channel</th>
                                    <th class="py-2 px-2 text-center">Leads</th>
                                    <th class="py-2 px-2 text-center">Order Lunas</th>
                                    <th class="py-2 px-2 text-right">Total Omzet</th>
                                    <th class="py-2 pl-2 text-right">Kontribusi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                @forelse($marketingChannels as $ch)
                                    <tr>
                                        <td class="py-2.5 pr-3 font-bold text-[#061E3A] dark:text-white">{{ $ch['channel'] }}</td>
                                        <td class="py-2.5 px-2 text-center">{{ number_format($ch['leads'], 0, ',', '.') }}</td>
                                        <td class="py-2.5 px-2 text-center font-semibold">{{ number_format($ch['orders'], 0, ',', '.') }}</td>
                                        <td class="py-2.5 px-2 text-right font-extrabold text-emerald-700 dark:text-emerald-300">Rp {{ number_format($ch['revenue'], 0, ',', '.') }}</td>
                                        <td class="py-2.5 pl-2 text-right font-bold text-slate-500">{{ $ch['share_pct'] }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada data channel marketing.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- Funnel & Push Notification / Content Planner Summary --}}
            <section class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4" wire:ignore>
                    <div>
                        <h3 class="text-sm font-black text-[#061E3A] dark:text-white">🚀 Funnel Bisnis &amp; Performa Ekosistem</h3>
                        <p class="text-[11px] text-slate-400">Perjalanan Leads → Order → Lunas → Peserta Aktif → Alumni</p>
                    </div>
                    <div class="h-56"><canvas x-ref="funnelChart"></canvas></div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-black text-[#061E3A] dark:text-white">📡 Ringkasan Push Notification &amp; Content Planner</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="rounded-xl bg-slate-50 dark:bg-[#041428] p-4 space-y-1">
                            <div class="text-[11px] font-bold uppercase text-slate-400">Push Notification Terakhir</div>
                            @if($marketing['latest_campaign'])
                                @php
                                    $lc = $marketing['latest_campaign'];
                                    $oRate = $lc->sent_count > 0 ? round(($lc->read_count / $lc->sent_count) * 100, 1) : 0;
                                    $cRate = $lc->sent_count > 0 ? round(($lc->click_count / $lc->sent_count) * 100, 1) : 0;
                                @endphp
                                <div class="text-xs font-extrabold text-[#061E3A] dark:text-white truncate">{{ $lc->title }}</div>
                                <div class="text-lg font-black text-emerald-600 dark:text-emerald-300">Open {{ $oRate }}% • CTR {{ $cRate }}%</div>
                            @else
                                <div class="text-sm font-bold text-slate-400">Belum ada campaign</div>
                            @endif
                        </div>

                        <div class="rounded-xl bg-slate-50 dark:bg-[#041428] p-4 space-y-1">
                            <div class="text-[11px] font-bold uppercase text-slate-400">Status Content Planner</div>
                            <div class="text-sm font-black text-[#061E3A] dark:text-white">
                                {{ $marketing['content_planner']['draft_prod'] }} Draft/Produksi
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $marketing['content_planner']['review'] }} Review • {{ $marketing['content_planner']['live'] }} Approved/Live
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- ================================================================= --}}
        {{-- TAB 4: AKADEMIK, MIQANS & ALUMNI                                  --}}
        {{-- ================================================================= --}}
        <div x-show="activeTab === 'akademik'" x-cloak class="space-y-6">
            {{-- 5 Separated Academic KPI Cards --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Total MIQANS Terdaftar</span>
                    <div class="mt-2 text-2xl font-black text-[#061E3A] dark:text-white">{{ number_format($kpi['total_miqans'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Akun peserta &amp; member</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-sky-200 dark:border-sky-500/30 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-sky-600 dark:text-sky-300">Peserta Intensive Aktif</span>
                    <div class="mt-2 text-2xl font-black text-sky-700 dark:text-sky-300">{{ number_format($kpi['active_batch_students'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Enrollment batch berjalan</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-emerald-200 dark:border-emerald-500/30 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-600 dark:text-emerald-300">Alumni Terverifikasi</span>
                    <div class="mt-2 text-2xl font-black text-emerald-700 dark:text-emerald-300">{{ number_format($kpi['total_alumni'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Database Alumni MIQA</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-amber-200 dark:border-[#D4AF37]/30 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700 dark:text-[#F4D57B]">E-Sertifikat Diterbitkan</span>
                    <div class="mt-2 text-2xl font-black text-[#061E3A] dark:text-[#F4D57B]">{{ number_format($kpi['total_certificates'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Sertifikat kelulusan resmi</div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-5 shadow-sm">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Rata-rata Kehadiran</span>
                    <div class="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-300">{{ $academic['avg_attendance'] }}%</div>
                    <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">{{ $academic['pending_grading'] }} tugas menunggu nilai</div>
                </div>
            </section>

            <section class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                {{-- Breakdown 4 Pilar Produk --}}
                <div class="xl:col-span-5 rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4" wire:ignore>
                    <div>
                        <h3 class="text-sm font-black text-[#061E3A] dark:text-white">🧭 Breakdown 4 Pilar Produk</h3>
                        <p class="text-[11px] text-slate-400">Distribusi omzet &amp; pembeli per tipe produk</p>
                    </div>
                    <div class="h-48"><canvas x-ref="pillarAcademic"></canvas></div>
                </div>

                {{-- Agenda Kalender Akademik Terdekat --}}
                <div class="xl:col-span-7 rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-black text-[#061E3A] dark:text-white">📅 Agenda Kalender Akademik Terdekat</h3>
                            <p class="text-[11px] text-slate-400">3 jadwal akademik &amp; pengingat Biaya Pendidikan mendatang</p>
                        </div>
                        <a href="{{ url($adminPrefix . '/academic-calendar') }}" class="text-xs font-bold text-[#061E3A] dark:text-[#F4D57B] hover:underline">Buka Kalender →</a>
                    </div>
                    <div class="space-y-2.5">
                        @forelse($academic['upcoming_events'] as $ev)
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 dark:border-white/10 px-3.5 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <div class="font-bold text-[#061E3A] dark:text-white truncate">{{ $ev->title }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $ev->batch?->name ?? 'Semua Batch Aktif' }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold shrink-0">
                                    {{ $ev->event_date->format('d M Y') }}
                                </span>
                            </div>
                        @empty
                            <div class="text-xs text-slate-400 italic py-4">Belum ada agenda akademik terjadwal.</div>
                        @endforelse
                    </div>
                </div>
            </section>

            {{-- Top Performing Products Table --}}
            <section class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200/90 dark:border-white/10 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-black text-[#061E3A] dark:text-white">🏆 Analitik Produk Terlaris &amp; Performa Layanan</h3>
                        <p class="text-[11px] text-slate-400">Top 5 produk berdasarkan akumulasi omzet order &amp; Biaya Pendidikan</p>
                    </div>
                    <a href="{{ url($adminPrefix . '/products') }}" class="text-xs font-bold text-[#061E3A] dark:text-[#F4D57B] hover:underline">Katalog →</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-white/10 text-[10px] uppercase tracking-wider text-slate-400">
                                <th class="py-2 pr-3">Produk / Layanan</th>
                                <th class="py-2 px-2 text-right">Omzet</th>
                                <th class="py-2 px-2 text-center">Pembeli</th>
                                <th class="py-2 pl-2 text-center">Aktif</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @forelse($topProducts as $tp)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5">
                                    <td class="py-2.5 pr-3">
                                        <div class="font-bold text-[#061E3A] dark:text-white">{{ $tp['name'] }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $tp['type'] }}</div>
                                    </td>
                                    <td class="py-2.5 px-2 text-right font-extrabold text-emerald-700 dark:text-emerald-300 whitespace-nowrap">
                                        Rp {{ number_format($tp['revenue'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-2.5 px-2 text-center font-semibold text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                        {{ $tp['buyers'] }} Orang
                                    </td>
                                    <td class="py-2.5 pl-2 text-center whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-bold">{{ $tp['active'] }} Aktif</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-slate-400">Belum ada produk aktif.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>
