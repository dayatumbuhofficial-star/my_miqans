<x-filament-widgets::widget>
    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
        {{-- Header & Quick Filters --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-100 dark:border-white/10 pb-4">
            <div>
                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white flex items-center gap-2">
                    <span>🏆</span>
                    <span>Analitik Produk Terlaris &amp; Performa Layanan</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-300 mt-0.5">
                    Perbandingan omzet lunas (Order + Biaya Pendidikan), jumlah pembeli unik, dan peserta aktif dari seluruh katalog produk.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select
                    wire:model.live="productType"
                    aria-label="Filter Tipe Produk"
                    class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white focus:border-[#D4AF37] focus:ring-[#D4AF37]"
                >
                    @foreach ($typeOptions as $value => $label)
                        <option value="{{ $value }}" class="text-slate-900">{{ $label }}</option>
                    @endforeach
                </select>

                <select
                    wire:model.live="dateRange"
                    aria-label="Filter Rentang Waktu"
                    class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white focus:border-[#D4AF37] focus:ring-[#D4AF37]"
                >
                    @foreach ($dateRangeOptions as $value => $label)
                        <option value="{{ $value }}" class="text-slate-900">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Summary Strip --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="rounded-xl border border-slate-100 dark:border-white/10 bg-slate-50/70 dark:bg-white/5 px-4 py-3">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                    Total Omzet Terfilter
                </div>
                <div class="text-lg font-extrabold text-[#061E3A] dark:text-[#F4D57B] mt-0.5">
                    Rp {{ number_format($grandTotalRevenue, 0, ',', '.') }}
                </div>
            </div>

            <div class="rounded-xl border border-slate-100 dark:border-white/10 bg-slate-50/70 dark:bg-white/5 px-4 py-3">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                    Produk Terlaris #1
                </div>
                <div class="text-sm font-extrabold text-[#061E3A] dark:text-white mt-1 truncate">
                    {{ ($topProduct && $topProduct['total_revenue'] > 0) ? $topProduct['name'] : 'Belum ada transaksi' }}
                </div>
            </div>

            <div class="rounded-xl border border-slate-100 dark:border-white/10 bg-slate-50/70 dark:bg-white/5 px-4 py-3">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                    Total Peserta Aktif
                </div>
                <div class="text-lg font-extrabold text-emerald-700 dark:text-emerald-300 mt-0.5">
                    {{ number_format($totalActiveParticipants, 0, ',', '.') }} Peserta
                </div>
            </div>
        </div>

        {{-- Analytics Table --}}
        @if ($rows->isEmpty())
            <div class="py-10 text-center text-xs text-slate-500 dark:text-slate-300">
                Belum ada produk yang sesuai dengan filter yang dipilih.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-white/10 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">
                            <th class="py-2.5 px-3 w-12">Rank</th>
                            <th class="py-2.5 px-3">Nama Produk & Tipe</th>
                            <th class="py-2.5 px-3 text-right">Total Omzet (Rp)</th>
                            <th class="py-2.5 px-3 text-right">Pembeli Unik</th>
                            <th class="py-2.5 px-3 text-right">Peserta Aktif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10 text-sm">
                        @foreach ($rows as $index => $row)
                            @php
                                $rank = $index + 1;
                                $sharePercent = $grandTotalRevenue > 0
                                    ? min(100, round(($row['total_revenue'] / $grandTotalRevenue) * 100, 1))
                                    : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-white/5 transition">
                                <td class="py-3 px-3 align-top">
                                    @if ($rank === 1 && $row['total_revenue'] > 0)
                                        <span class="inline-flex items-center justify-center h-6 w-6 rounded-full text-xs font-extrabold shadow-sm"
                                              style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 60%, #C89B2B 100%); color: #041428;">
                                            1
                                        </span>
                                    @elseif ($rank === 2 && $row['total_revenue'] > 0)
                                        <span class="inline-flex items-center justify-center h-6 w-6 rounded-full bg-slate-200 text-slate-800 text-xs font-extrabold">
                                            2
                                        </span>
                                    @elseif ($rank === 3 && $row['total_revenue'] > 0)
                                        <span class="inline-flex items-center justify-center h-6 w-6 rounded-full bg-amber-100 text-amber-900 text-xs font-extrabold">
                                            3
                                        </span>
                                    @else
                                        <span class="inline-flex items-center justify-center h-6 w-6 rounded-full bg-slate-100 dark:bg-white/10 text-slate-500 dark:text-slate-300 text-xs font-bold">
                                            {{ $rank }}
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3 px-3 align-top">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ url('/admin/products/' . $row['id'] . '/edit') }}"
                                           class="font-bold text-[#061E3A] dark:text-white hover:text-[#C89B2B] transition">
                                            {{ $row['name'] }}
                                        </a>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $row['type_badge_classes'] }}">
                                            {{ $row['type_label'] }}
                                        </span>
                                        @if (! $row['is_active'])
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </div>

                                    @if ($grandTotalRevenue > 0)
                                        <div class="mt-1.5 flex items-center gap-2 max-w-xs">
                                            <div class="flex-1 h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                                <div class="h-full rounded-full bg-[#D4AF37]" style="width: {{ $sharePercent }}%;"></div>
                                            </div>
                                            <span class="text-[10px] font-semibold text-slate-400">{{ $sharePercent }}%</span>
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3 px-3 text-right align-top">
                                    <div class="font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                        Rp {{ number_format($row['total_revenue'], 0, ',', '.') }}
                                    </div>
                                    @if ($row['spp_revenue'] > 0)
                                        <div class="text-[11px] text-slate-400">
                                            Order: Rp {{ number_format($row['order_revenue'], 0, ',', '.') }} • Biaya Pendidikan: Rp {{ number_format($row['spp_revenue'], 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3 px-3 text-right align-top">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-white/10 text-xs font-bold text-slate-700 dark:text-slate-200">
                                        {{ number_format($row['unique_buyers'], 0, ',', '.') }} Orang
                                    </span>
                                </td>

                                <td class="py-3 px-3 text-right align-top">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 text-xs font-bold text-emerald-700 dark:text-emerald-300">
                                        {{ number_format($row['active_enrollments'], 0, ',', '.') }} Aktif
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
