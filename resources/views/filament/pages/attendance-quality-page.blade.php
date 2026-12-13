<x-filament-panels::page>
    <div class="space-y-6">
        @include('filament.components.admin-date-filter-bar', [
            'preset' => $datePreset,
            'fromMonth' => $dateFromMonth,
            'fromYear' => $dateFromYear,
            'toMonth' => $dateToMonth,
            'toYear' => $dateToYear,
            'dateFrom' => $dateFrom,
            'dateUntil' => $dateUntil,
            'activeLabel' => $activeDateLabel,
        ])

        @if ($report['is_mentor_scoped'])
            <div class="rounded-xl border border-indigo-200 bg-indigo-50 dark:bg-indigo-500/15 dark:border-indigo-500/30 px-4 py-3 text-xs font-bold text-indigo-900 dark:text-indigo-200">
                👨‍🏫 Mode Mentor Aktif: Data kualitas absensi di bawah ini difilter khusus untuk pertemuan &amp; materi yang Anda ampu.
            </div>
        @endif

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-[#D4AF37]/40 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Rata-Rata Kehadiran</div>
                <div class="text-3xl font-extrabold text-[#061E3A] dark:text-[#F4D57B] mt-1">
                    {{ number_format($report['kpi']['average_rate'], 1) }}%
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-300 mt-1">
                    Dari {{ number_format($report['kpi']['total_records'], 0, ',', '.') }} catatan absensi
                </div>
            </div>

            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Hadir</div>
                <div class="text-3xl font-extrabold text-emerald-700 dark:text-emerald-300 mt-1">
                    {{ number_format($report['kpi']['total_hadir'], 0, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-300 mt-1">
                    Izin: {{ $report['kpi']['total_izin'] }} • Sakit: {{ $report['kpi']['total_sakit'] }}
                </div>
            </div>

            <div class="rounded-2xl border border-rose-200 dark:border-rose-500/30 bg-white dark:bg-[#061E3A] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Alpha / Tidak Hadir</div>
                <div class="text-3xl font-extrabold text-rose-700 dark:text-rose-300 mt-1">
                    {{ number_format($report['kpi']['total_alpha'], 0, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-300 mt-1">Perlu pantauan Protokoler</div>
            </div>

            <div class="rounded-2xl border border-amber-300 dark:border-amber-500/30 bg-amber-50/70 dark:bg-amber-500/15 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-amber-800 dark:text-amber-200">MIQANS Kehadiran &lt; 75%</div>
                <div class="text-3xl font-extrabold text-amber-900 dark:text-amber-100 mt-1">
                    {{ number_format($report['kpi']['low_attendance_count'], 0, ',', '.') }} Orang
                </div>
                <div class="text-[11px] text-amber-800 dark:text-amber-200 mt-1">Peringatan dini follow-up Protokoler</div>
            </div>
        </div>

        {{-- Filters + Export Bar --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <select wire:model.live="batchFilter" class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                    <option value="" class="text-slate-900">Semua Batch</option>
                    @foreach ($batches as $bid => $bname)
                        <option value="{{ $bid }}" class="text-slate-900">{{ $bname }}</option>
                    @endforeach
                </select>

                @if (! $report['is_mentor_scoped'])
                    <select wire:model.live="mentorFilter" class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                        <option value="" class="text-slate-900">Semua Mentor / Coach</option>
                        @foreach ($mentors as $mid => $mname)
                            <option value="{{ $mid }}" class="text-slate-900">{{ $mname }}</option>
                        @endforeach
                    </select>
                @endif

                <select wire:model.live="monthFilter" class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                    <option value="" class="text-slate-900">Semua Bulan</option>
                    @for ($m = 1; $m <= 6; $m++)
                        <option value="{{ $m }}" class="text-slate-900">Bulan ke-{{ $m }}</option>
                    @endfor
                </select>

                <select wire:model.live="modeFilter" class="rounded-xl border border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-white">
                    <option value="all" class="text-slate-900">Semua Mode Absensi</option>
                    <option value="per_meeting" class="text-slate-900">Per Pertemuan</option>
                    <option value="per_material" class="text-slate-900">Per Materi / Pelajaran</option>
                </select>
            </div>

            <a href="{{ $exportUrl }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110 shrink-0"
               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                📊 Ekspor Laporan Absensi (CSV)
            </a>
        </div>

        {{-- 3 Analysis Tabs --}}
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 dark:border-white/10 pb-3">
                <button type="button" wire:click="$set('activeTab', 'meeting')"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold transition {{ $activeTab === 'meeting' ? 'bg-[#061E3A] text-[#F4D57B]' : 'bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200' }}">
                    📅 Kualitas per Pertemuan ({{ count($report['by_meeting']) }})
                </button>
                <button type="button" wire:click="$set('activeTab', 'material')"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold transition {{ $activeTab === 'material' ? 'bg-[#061E3A] text-[#F4D57B]' : 'bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200' }}">
                    📚 Kualitas per Materi / Pelajaran ({{ count($report['by_material']) }})
                </button>
                <button type="button" wire:click="$set('activeTab', 'miqans')"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold transition {{ $activeTab === 'miqans' ? 'bg-[#061E3A] text-[#F4D57B]' : 'bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200' }}">
                    👥 Detail per MIQANS ({{ count($report['by_miqans']) }})
                </button>
            </div>

            {{-- Tab 1: Per Meeting --}}
            @if ($activeTab === 'meeting')
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500">
                                <th class="py-2.5 px-3">Pertemuan / Bulan</th>
                                <th class="py-2.5 px-3">Program / Batch</th>
                                <th class="py-2.5 px-3">Mode Absensi</th>
                                <th class="py-2.5 px-3 text-center">Hadir / Izin / Sakit / Alpha</th>
                                <th class="py-2.5 px-3 text-right">Kehadiran (%)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($report['by_meeting'] as $row)
                                <tr>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-[#061E3A] dark:text-white">{{ $row['title'] }}</div>
                                        <div class="text-[11px] text-slate-400">
                                            {{ $row['meeting_number'] ? "Pertemuan #{$row['meeting_number']}" : 'Sesi' }}
                                            {{ $row['month_number'] ? " • Bulan ke-{$row['month_number']}" : '' }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 text-xs">
                                        <div class="font-semibold">{{ $row['program_name'] }}</div>
                                        <div class="text-slate-400">{{ $row['batch_name'] }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-xs">
                                        <span class="px-2.5 py-0.5 rounded-full font-bold {{ $row['attendance_mode'] === 'per_material' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $row['attendance_mode'] === 'per_material' ? 'Per Materi' : 'Per Pertemuan' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-center text-xs font-semibold">
                                        <span class="text-emerald-700">{{ $row['hadir'] }} H</span> /
                                        <span class="text-sky-700">{{ $row['izin'] }} I</span> /
                                        <span class="text-amber-700">{{ $row['sakit'] }} S</span> /
                                        <span class="text-rose-700">{{ $row['alpha'] }} A</span>
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold {{ $row['quality_classes'] }}">
                                            {{ number_format($row['rate'], 1) }}% • {{ $row['quality_label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-8 text-center text-xs text-slate-400">Belum ada data pertemuan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Tab 2: Per Material --}}
            @if ($activeTab === 'material')
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500">
                                <th class="py-2.5 px-3">Materi / Pelajaran</th>
                                <th class="py-2.5 px-3">Mentor / Coach</th>
                                <th class="py-2.5 px-3">Pertemuan &amp; Batch</th>
                                <th class="py-2.5 px-3 text-center">Hadir / Izin / Sakit / Alpha</th>
                                <th class="py-2.5 px-3 text-right">Kehadiran (%)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($report['by_material'] as $row)
                                <tr>
                                    <td class="py-3 px-3 font-bold text-[#061E3A] dark:text-white">{{ $row['title'] }}</td>
                                    <td class="py-3 px-3 text-xs font-semibold">{{ $row['mentor_name'] }}</td>
                                    <td class="py-3 px-3 text-xs">
                                        <div>{{ $row['session_title'] }}</div>
                                        <div class="text-slate-400">{{ $row['batch_name'] }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-center text-xs font-semibold">
                                        <span class="text-emerald-700">{{ $row['hadir'] }} H</span> /
                                        <span class="text-sky-700">{{ $row['izin'] }} I</span> /
                                        <span class="text-amber-700">{{ $row['sakit'] }} S</span> /
                                        <span class="text-rose-700">{{ $row['alpha'] }} A</span>
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold {{ $row['quality_classes'] }}">
                                            {{ number_format($row['rate'], 1) }}% • {{ $row['quality_label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-8 text-center text-xs text-slate-400">Belum ada data materi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Tab 3: Per MIQANS --}}
            @if ($activeTab === 'miqans')
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-white/10 text-[11px] uppercase text-slate-500">
                                <th class="py-2.5 px-3">Nama MIQANS &amp; NIM</th>
                                <th class="py-2.5 px-3">Kontak</th>
                                <th class="py-2.5 px-3 text-center">Hadir / Izin / Sakit / Alpha</th>
                                <th class="py-2.5 px-3 text-right">Tingkat Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($report['by_miqans'] as $row)
                                <tr>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-[#061E3A] dark:text-white">{{ $row['name'] }}</div>
                                        <div class="text-[11px] font-mono text-slate-400">{{ $row['nim'] }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-xs">
                                        <div>{{ $row['email'] }}</div>
                                        <div class="text-slate-400">{{ $row['phone'] }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-center text-xs font-semibold">
                                        <span class="text-emerald-700">{{ $row['hadir'] }} H</span> /
                                        <span class="text-sky-700">{{ $row['izin'] }} I</span> /
                                        <span class="text-amber-700">{{ $row['sakit'] }} S</span> /
                                        <span class="text-rose-700">{{ $row['alpha'] }} A</span>
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold {{ $row['quality_classes'] }}">
                                            {{ number_format($row['rate'], 1) }}% • {{ $row['quality_label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-8 text-center text-xs text-slate-400">Belum ada catatan kehadiran MIQANS.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
