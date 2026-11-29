<x-filament-panels::page>
    <div class="space-y-8" x-data="{ copiedNumber: null }">
        {{-- Section 1: E-Sertifikat Kelulusan yang Telah Terbit --}}
        <div class="space-y-4">
            <div>
                <h2 class="text-xl font-extrabold text-[#061E3A] dark:text-white">🏆 E-Sertifikat Kelulusan Resmi</h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-300">
                    Unduh E-Sertifikat resmi ber-QR Code verifikasi atau bagikan tautan verifikasi publik ke CV / LinkedIn Anda.
                </p>
            </div>

            @if ($certificates->isEmpty())
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-8 text-center">
                    <p class="text-sm font-bold text-slate-600 dark:text-slate-300">Belum ada E-Sertifikat kelulusan yang diterbitkan untuk akun Anda.</p>
                    <p class="text-xs text-slate-400 mt-1">Sertifikat akan otomatis muncul di halaman ini setelah Anda dinyatakan lulus (Graduated) oleh Wali Kelas / Ketua Protokoler.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach ($certificates as $cert)
                        @php
                            $verifyUrl = route('certificates.verify', $cert->certificate_number);
                        @endphp
                        <div class="rounded-3xl border-2 p-6 shadow-xl text-white flex flex-col justify-between gap-5"
                             style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-extrabold px-3 py-1 rounded-full bg-white/10 text-[#F4D57B] border border-[#D4AF37]/40">
                                        {{ $cert->certificate_number }}
                                    </span>
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase bg-[#D4AF37] text-[#041428]">
                                        Predikat: {{ $cert->predicate }}
                                    </span>
                                </div>

                                <div>
                                    <h3 class="text-lg font-extrabold text-white">
                                        {{ $cert->product?->name }}
                                    </h3>
                                    <p class="text-xs text-slate-300">
                                        {{ $cert->batch ? $cert->batch->name . ' (' . $cert->batch->code . ')' : 'Program Short Class' }}
                                        • Terbit: {{ $cert->issued_at?->format('d M Y') }}
                                    </p>
                                </div>

                                <div class="grid grid-cols-2 gap-3 pt-1">
                                    <div class="rounded-xl bg-white/5 border border-white/10 p-3">
                                        <span class="block text-[10px] uppercase text-slate-400">Nilai Akhir Rata-Rata</span>
                                        <span class="text-base font-extrabold text-[#F4D57B]">{{ number_format((float) $cert->final_score, 2) }} / 100</span>
                                    </div>
                                    <div class="rounded-xl bg-white/5 border border-white/10 p-3">
                                        <span class="block text-[10px] uppercase text-slate-400">Persentase Kehadiran</span>
                                        <span class="text-base font-extrabold text-emerald-300">{{ number_format((float) $cert->attendance_rate, 1) }}%</span>
                                    </div>
                                </div>

                                @if ($cert->notes)
                                    <p class="text-xs italic text-slate-300 border-l-2 border-[#D4AF37] pl-3">
                                        "{{ $cert->notes }}"
                                    </p>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-white/10 flex flex-wrap items-center gap-2.5">
                                <a href="{{ route('miqans.certificates.download', $cert) }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    <span>⬇ Unduh E-Sertifikat (PDF)</span>
                                </a>

                                <a href="{{ route('miqans.enrollments.transcript', $cert->enrollment_id) }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl font-bold text-xs bg-white/10 hover:bg-white/20 text-white border border-white/20 transition">
                                    <span>📄 Unduh Rapor / Transkrip (PDF)</span>
                                </a>

                                <button type="button"
                                        @click="navigator.clipboard.writeText('{{ $verifyUrl }}'); copiedNumber = '{{ $cert->certificate_number }}'"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl font-bold text-xs bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-400/40 transition">
                                    <span x-text="copiedNumber === '{{ $cert->certificate_number }}' ? '✓ Link Disalin!' : '🔗 Salin Link Verifikasi'">🔗 Salin Link Verifikasi</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Section 2: Rapor / Transkrip Nilai Semua Kelas Saya --}}
        <div class="space-y-4">
            <div>
                <h2 class="text-xl font-extrabold text-[#061E3A] dark:text-white">📑 Rapor & Transkrip Nilai Akademik Kelas</h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-300">
                    Anda dapat mengunduh Rapor / Transkrip Nilai sementara maupun akhir untuk setiap kelas yang Anda ikuti.
                </p>
            </div>

            @if ($enrollments->isEmpty())
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-8 text-center text-xs text-slate-500">
                    Belum ada data kelas terdaftar.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($enrollments as $enr)
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $enr->status === 'graduated' ? 'bg-emerald-100 text-emerald-900' : 'bg-sky-100 text-sky-900' }}">
                                        {{ $enr->status === 'graduated' ? 'Lulus (Alumni)' : 'Aktif Belajar' }}
                                    </span>
                                    @if ($enr->batch)
                                        <span class="text-xs font-bold text-slate-500 dark:text-slate-300">{{ $enr->batch->name }}</span>
                                    @endif
                                </div>
                                <h4 class="text-base font-extrabold text-[#061E3A] dark:text-white">{{ $enr->product?->name }}</h4>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('miqans.enrollments.transcript', $enr) }}"
                                   class="px-4 py-2 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    Unduh Rapor / Transkrip (PDF)
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
