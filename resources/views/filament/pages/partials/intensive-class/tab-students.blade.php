<div class="space-y-5">
    {{-- Ringkasan Kehadiran & Shortcut --}}
    <div class="miqa-ic-grid-4">
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-4 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Total Peserta Batch</span>
            <p class="text-2xl font-extrabold text-[#061E3A] dark:text-white mt-1">{{ $batchEnrollments->count() }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">{{ $batchEnrollments->where('status', 'active')->count() }} aktif belajar</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/60 dark:bg-emerald-950/30 p-4 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Rata-Rata Kehadiran</span>
            <p class="text-2xl font-extrabold text-emerald-800 dark:text-emerald-200 mt-1">{{ $batchAttendanceAvg }}%</p>
            <p class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-0.5">Dari {{ $totalSess }} sesi terdaftar</p>
        </div>

        <div class="rounded-2xl border border-sky-200 dark:border-sky-500/30 bg-white dark:bg-[#061E3A] p-4 shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300">Rekap Peserta MIQANS</span>
                <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">Kelola status, nilai bonus, &amp; detail enrollment peserta.</p>
            </div>
            <a href="{{ \App\Filament\Resources\Enrollments\EnrollmentResource::getUrl('index') }}"
               class="miqa-ic-btn-inline mt-2 text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B] hover:underline">
                <span>Buka Rekap MIQANS</span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
        </div>

        <div class="rounded-2xl border border-amber-200 dark:border-[#D4AF37]/40 bg-white dark:bg-[#061E3A] p-4 shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-[#F4D57B]">Analitik Kualitas Absensi</span>
                <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">Pantau kualitas hadir per pertemuan &amp; per materi.</p>
            </div>
            <a href="{{ \App\Filament\Pages\AttendanceQualityPage::getUrl() }}"
               class="miqa-ic-btn-inline mt-2 text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B] hover:underline">
                <span>Buka Kualitas Absensi MIQANS</span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>

    {{-- Tabel Peserta MIQANS & Ringkasan Absensi --}}
    <div class="miqa-ic-card shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="miqa-ic-btn-inline text-base font-extrabold text-[#061E3A] dark:text-white">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    <span>Daftar Peserta MIQANS &amp; Kualitas Absensi ({{ $batchEnrollments->count() }})</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">Tersinkronisasi dengan Customer Master Data, Absensi Pertemuan, dan Tagihan Biaya Pendidikan.</p>
            </div>
        </div>

        <div class="miqa-ic-table-wrap">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 dark:border-white/10 text-[10px] uppercase text-slate-500 dark:text-slate-300 bg-slate-50/70 dark:bg-white/5">
                    <tr>
                        <th class="py-2.5 px-3">NIM</th>
                        <th class="py-2.5 px-3">Nama Peserta</th>
                        <th class="py-2.5 px-3">No. WhatsApp</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3">H / I / S / A</th>
                        <th class="py-2.5 px-3">Kualitas Absensi</th>
                        <th class="py-2.5 px-3">Biaya Pendidikan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse ($batchEnrollments as $enr)
                        @php
                            $u = $enr->user;
                            $attStat = $attendanceStatsByUser[(int) $enr->user_id] ?? [
                                'hadir' => 0,
                                'izin' => 0,
                                'sakit' => 0,
                                'alpha' => 0,
                                'total' => 0,
                                'rate' => 0.0,
                                'quality_label' => 'Perlu Perhatian',
                                'quality_classes' => 'bg-rose-100 text-rose-800 border border-rose-300',
                            ];
                            $invForStudent = $batchInvoices->where('enrollment_id', $enr->id);
                            $paidInvCount = $invForStudent->where('status', 'paid')->count();
                            $unpaidInvCount = $invForStudent->whereIn('status', ['unpaid', 'overdue'])->count();
                        @endphp
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-[#061E3A] dark:text-[#F4D57B]">{{ $u?->nim ?: '-' }}</td>
                            <td class="py-2.5 px-3">
                                <p class="font-extrabold text-[#061E3A] dark:text-white">{{ $u?->name ?: '-' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $u?->email ?: '' }}</p>
                            </td>
                            <td class="py-2.5 px-3 font-mono">{{ $u?->phone ?: '-' }}</td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $enr->status === 'active' ? 'bg-emerald-100 text-emerald-800' : ($enr->status === 'graduated' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') }}">
                                    {{ ucfirst($enr->status) }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 font-mono text-[11px]">
                                <span class="font-bold text-emerald-700">{{ $attStat['hadir'] }}</span> /
                                <span class="font-bold text-sky-700">{{ $attStat['izin'] }}</span> /
                                <span class="font-bold text-amber-700">{{ $attStat['sakit'] }}</span> /
                                <span class="font-bold text-rose-700">{{ $attStat['alpha'] }}</span>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="miqa-ic-badge {{ $attStat['quality_classes'] }}">
                                    {{ $attStat['rate'] }}% ({{ $attStat['quality_label'] }})
                                </span>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="font-bold text-emerald-700">{{ $paidInvCount }} Lunas</span>
                                @if ($unpaidInvCount > 0)
                                    <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800">{{ $unpaidInvCount }} Belum Bayar</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">Belum ada peserta MIQANS yang terdaftar di batch ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
