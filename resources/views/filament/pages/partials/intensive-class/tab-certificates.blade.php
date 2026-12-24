<div class="space-y-5">
    {{-- KPI & Aksi Massal Kelulusan --}}
    <div class="miqa-ic-grid-4">
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-4 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Peserta Batch</span>
            <p class="text-2xl font-extrabold text-[#061E3A] dark:text-white mt-1">{{ $certificateStats['total_students'] }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Total terdaftar di batch ini</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/60 dark:bg-emerald-950/30 p-4 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Berstatus Lulus</span>
            <p class="text-2xl font-extrabold text-emerald-800 dark:text-emerald-200 mt-1">{{ $certificateStats['graduated_count'] }}</p>
            <p class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-0.5">Status enrollment graduated</p>
        </div>

        <div class="rounded-2xl border border-amber-200 dark:border-[#D4AF37]/40 bg-amber-50/60 dark:bg-[#061E3A] p-4 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-[#F4D57B]">E-Sertifikat Terbit</span>
            <p class="text-2xl font-extrabold text-[#061E3A] dark:text-[#F4D57B] mt-1">{{ $certificateStats['certificates_count'] }}</p>
            <p class="text-[11px] text-amber-700 dark:text-slate-300 mt-0.5">Lengkap dengan nomor &amp; QR verifikasi</p>
        </div>

        <div class="rounded-2xl border border-sky-200 dark:border-sky-500/30 bg-sky-50/60 dark:bg-sky-950/30 p-4 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300">Tercatat di Alumni</span>
            <p class="text-2xl font-extrabold text-sky-900 dark:text-sky-200 mt-1">{{ $certificateStats['alumni_count'] }}</p>
            <p class="text-[11px] text-sky-700 dark:text-sky-300 mt-0.5">Otomatis masuk Database Alumni</p>
        </div>
    </div>

    <div class="miqa-ic-card shadow-sm space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <h3 class="miqa-ic-btn-inline text-base font-extrabold text-[#061E3A] dark:text-white">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                    </svg>
                    <span>Kelulusan, E-Sertifikat &amp; Sinkronisasi Alumni Batch</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">
                    Saat peserta ditetapkan lulus, sistem otomatis menghitung kehadiran &amp; nilai ujian, menerbitkan E-Sertifikat, dan membuat profil di Database Alumni.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" wire:click="bulkIssueBatchCertificates"
                        wire:confirm="Luluskan dan terbitkan E-Sertifikat untuk seluruh peserta aktif di batch ini?"
                        class="miqa-ic-btn-inline px-4 py-2 rounded-xl text-xs font-extrabold shadow hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                    </svg>
                    <span>Luluskan &amp; Terbitkan Massal</span>
                </button>
                <a href="{{ \App\Filament\Resources\Certificates\CertificateResource::getUrl('index') }}"
                   class="px-3 py-2 rounded-xl text-xs font-bold border border-slate-300 text-slate-700 hover:bg-slate-50">
                    E-Sertifikat
                </a>
                <a href="{{ \App\Filament\Resources\AlumniProfiles\AlumniProfileResource::getUrl('index') }}"
                   class="px-3 py-2 rounded-xl text-xs font-bold border border-slate-300 text-slate-700 hover:bg-slate-50">
                    Database Alumni
                </a>
            </div>
        </div>

        <div class="miqa-ic-table-wrap">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 dark:border-white/10 text-[10px] uppercase text-slate-500 dark:text-slate-300 bg-slate-50/70 dark:bg-white/5">
                    <tr>
                        <th class="py-2.5 px-3">NIM &amp; Peserta</th>
                        <th class="py-2.5 px-3">Kehadiran</th>
                        <th class="py-2.5 px-3">Rata-Rata Nilai</th>
                        <th class="py-2.5 px-3">Status Kelulusan</th>
                        <th class="py-2.5 px-3">E-Sertifikat</th>
                        <th class="py-2.5 px-3">Alumni</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse ($batchEnrollments as $enr)
                        @php
                            $u = $enr->user;
                            $cert = $enr->certificate;
                            $attStat = $attendanceStatsByUser[(int) $enr->user_id] ?? ['rate' => 0.0];
                            $avgGrade = $avgScoreByEnrollment->get($enr->id);
                            $isAlumni = $enr->status === 'graduated' || $u?->alumniProfile !== null;
                        @endphp
                        <tr>
                            <td class="py-3 px-3">
                                <span class="block text-[10px] font-mono font-bold text-[#C89B2B]">{{ $u?->nim ?: '-' }}</span>
                                <span class="font-extrabold text-[#061E3A] dark:text-white">{{ $u?->name ?: '-' }}</span>
                            </td>
                            <td class="py-3 px-3 font-bold">{{ $attStat['rate'] }}%</td>
                            <td class="py-3 px-3 font-bold">
                                {{ $avgGrade !== null ? number_format((float) $avgGrade, 1, ',', '.') : '-' }}
                                @if ((float) ($enr->bonus_score ?? 0) > 0)
                                    <span class="block text-[10px] text-emerald-700">+{{ number_format((float) $enr->bonus_score, 1) }} bonus</span>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                @if ($enr->status === 'graduated')
                                    <span class="miqa-ic-badge bg-emerald-100 text-emerald-800">Lulus</span>
                                @else
                                    <span class="miqa-ic-badge bg-slate-100 text-slate-700">{{ ucfirst($enr->status) }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                @if ($cert)
                                    <span class="block font-mono text-[11px] font-bold text-[#061E3A] dark:text-[#F4D57B]">{{ $cert->certificate_number }}</span>
                                    <span class="text-[10px] text-emerald-700 font-semibold">{{ $cert->predicate }}</span>
                                @else
                                    <span class="text-slate-400">Belum terbit</span>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                @if ($isAlumni)
                                    <span class="miqa-ic-badge bg-sky-100 text-sky-800">Terdaftar Alumni</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                <button type="button" wire:click="graduateAndIssueCertificate({{ $enr->id }})"
                                        class="px-3 py-1.5 rounded-lg text-[11px] font-extrabold cursor-pointer {{ $cert ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-[#061E3A] text-[#F4D57B] hover:brightness-110' }}">
                                    {{ $cert ? 'Perbarui Sertifikat' : 'Tandai Lulus & Terbitkan' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">Belum ada peserta di batch ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
