<x-filament-panels::page>
    <div class="space-y-8">
        <!-- 1. Executive Header Card & Personal Attendance / Grade Summary -->
        <div class="rounded-2xl overflow-hidden border border-[#D4AF37]/40 shadow-md"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #08264A 100%); color: #FFFFFF;">
            <div class="p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider"
                              style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            @if ($enrollment->batch)
                                {{ $enrollment->batch->name }} ({{ $enrollment->batch->code }})
                            @elseif ($enrollment->product?->type === 'digital_product')
                                Produk Digital{{ $enrollment->product?->category ? ' • ' . $enrollment->product->category->name : '' }}
                            @else
                                Program Short Class
                            @endif
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                            Status: {{ strtoupper($enrollment->status) }}
                        </span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white">
                        {{ $enrollment->product?->name }}
                    </h2>
                    @if ($enrollment->batch?->ketuaProtokoler)
                        <p class="text-xs sm:text-sm text-slate-300">
                            Wali Kelas (Ketua Protokoler): <strong class="text-[#F4D57B]">{{ $enrollment->batch->ketuaProtokoler->name }}</strong>
                        </p>
                    @endif

                    <div class="pt-2 flex flex-wrap items-center gap-2.5">
                        @if ($enrollment->product?->type === 'digital_product')
                            @if ($enrollment->product->digital_file_path)
                                <a href="{{ route('miqans.enrollments.digital-download', $enrollment) }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    <span>📥 Unduh File E-Book / Produk Digital</span>
                                </a>
                            @endif
                            @if ($enrollment->product->digital_access_url)
                                <a href="{{ $enrollment->product->digital_access_url }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl font-bold text-xs bg-sky-500/20 hover:bg-sky-500/30 text-sky-200 border border-sky-400/40 transition">
                                    <span>🚀 Buka Akses E-Learning →</span>
                                </a>
                            @endif
                        @endif
                        @if ($enrollment->certificate)
                            <a href="{{ route('miqans.certificates.download', $enrollment->certificate) }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                <span>🏆 Unduh E-Sertifikat (PDF)</span>
                            </a>
                        @endif
                        <a href="{{ route('miqans.enrollments.transcript', $enrollment) }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl font-bold text-xs bg-white/10 hover:bg-white/20 text-white border border-white/20 transition">
                            <span>📄 Unduh Rapor / Transkrip (PDF)</span>
                        </a>
                    </div>
                </div>

                <!-- Summary Metrics -->
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-center">
                    <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-3">
                        <span class="block text-[11px] uppercase tracking-wider text-slate-300">Hadir</span>
                        <span class="text-xl font-extrabold text-emerald-400">{{ $attendanceSummary['hadir'] }}</span>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-3">
                        <span class="block text-[11px] uppercase tracking-wider text-slate-300">Izin</span>
                        <span class="text-xl font-extrabold text-sky-300">{{ $attendanceSummary['izin'] }}</span>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-3">
                        <span class="block text-[11px] uppercase tracking-wider text-slate-300">Sakit</span>
                        <span class="text-xl font-extrabold text-amber-300">{{ $attendanceSummary['sakit'] }}</span>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-4 py-3">
                        <span class="block text-[11px] uppercase tracking-wider text-slate-300">Alpha</span>
                        <span class="text-xl font-extrabold text-rose-400">{{ $attendanceSummary['alpha'] }}</span>
                    </div>
                    <div class="col-span-2 sm:col-span-1 rounded-xl bg-[#D4AF37]/20 border border-[#D4AF37]/50 px-4 py-3">
                        <span class="block text-[11px] uppercase tracking-wider text-[#F4D57B]">Nilai Rata2</span>
                        <span class="text-xl font-extrabold text-[#F4D57B]">
                            {{ $averageScore !== null ? number_format($averageScore, 1) : '-' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Daftar Sesi Pembelajaran, Materi Mentor & Absensi Mandiri -->
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-extrabold text-[#061E3A] dark:text-white">Daftar Sesi Pembelajaran & Materi</h3>
                    <p class="text-sm text-gray-500">Ikuti update materi dari Mentor dan lakukan absensi mandiri saat sesi dibuka oleh Protokoler.</p>
                </div>
            </div>

            @if ($sessions->isEmpty())
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-gray-200 dark:border-white/10 p-8 text-center">
                    <p class="text-sm font-semibold text-gray-500">Belum ada sesi pembelajaran yang dijadwalkan untuk kelas ini.</p>
                </div>
            @else
                <div class="space-y-6">
                    @foreach ($sessions as $session)
                        @php
                            $myAttendance = $session->attendances->first();
                        @endphp
                        <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-gray-200 dark:border-[#D4AF37]/25 shadow-sm overflow-hidden">
                            <!-- Session Header -->
                            <div class="p-6 border-b border-gray-100 dark:border-white/10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-md bg-amber-100 text-amber-900">
                                            {{ $session->scheduled_at ? $session->scheduled_at->format('d M Y • H:i') . ' WIB' : 'Jadwal Fleksibel' }}
                                        </span>
                                        @if ($session->mentor)
                                            <span class="text-xs font-semibold text-gray-500 dark:text-gray-300">
                                                Mentor: <strong>{{ $session->mentor->name }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                    <h4 class="text-lg font-extrabold text-[#061E3A] dark:text-white">
                                        {{ $session->title }}
                                    </h4>
                                    @if (is_array($session->duty_roster) && count($session->duty_roster) > 0)
                                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                            <span class="text-[11px] font-bold text-slate-500 dark:text-slate-300">Petugas Sesi:</span>
                                            @foreach ($session->duty_roster as $duty)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#061E3A]/10 dark:bg-white/10 text-[#061E3A] dark:text-[#F4D57B]">
                                                    <span>{{ $duty['role'] ?? 'Petugas' }}:</span>
                                                    <span>{{ $duty['assignee_name'] ?? '-' }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <!-- Attendance Action / Badge -->
                                <div>
                                    @if ($myAttendance)
                                        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-extrabold">
                                            <span>✓ Status Kehadiran: {{ strtoupper($myAttendance->status) }}</span>
                                            @if ($myAttendance->checked_in_at)
                                                <span class="text-emerald-600 font-normal">({{ $myAttendance->checked_in_at->format('H:i') }})</span>
                                            @endif
                                        </div>
                                    @elseif ($session->is_attendance_open)
                                        <form action="{{ route('miqans.sessions.checkin', $session) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <input type="text"
                                                   name="attendance_token"
                                                   maxlength="16"
                                                   required
                                                   placeholder="Kode Token Absen"
                                                   class="rounded-xl border border-amber-400 bg-amber-50/40 px-3.5 py-2 text-xs font-extrabold uppercase text-[#061E3A] focus:outline-none">
                                            <button type="submit"
                                                    class="px-4 py-2 rounded-xl text-xs font-extrabold shadow transition"
                                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                                Isi Absen Hadir
                                            </button>
                                        </form>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-xl bg-gray-100 text-gray-600 text-xs font-semibold">
                                            Absensi Ditutup
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Session Body & Materials -->
                            <div class="p-6 space-y-4">
                                @if ($session->description)
                                    <div class="prose prose-sm max-w-none text-gray-600 dark:text-gray-300">
                                        {!! $session->description !!}
                                    </div>
                                @endif

                                @if ($session->materials->isNotEmpty())
                                    <div class="pt-3 border-t border-gray-100 dark:border-white/10">
                                        <p class="text-xs font-extrabold uppercase tracking-wider text-gray-500 mb-3">
                                            Materi Pembelajaran ({{ $session->materials->count() }})
                                        </p>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            @foreach ($session->materials as $material)
                                                @php
                                                    $materialAttendance = $session->attendances->firstWhere('learning_material_id', $material->id);
                                                @endphp
                                                <div class="rounded-xl border border-gray-200 dark:border-white/15 p-4 flex flex-col justify-between gap-3 bg-gray-50/60 dark:bg-white/5">
                                                    <div>
                                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                                            <span class="px-2.5 py-0.5 rounded text-[11px] font-extrabold uppercase {{ $material->type === 'video' ? 'bg-rose-100 text-rose-800' : ($material->type === 'pdf' ? 'bg-amber-100 text-amber-900' : 'bg-sky-100 text-sky-900') }}">
                                                                {{ strtoupper($material->type) }}
                                                            </span>
                                                            @if ($material->mentor)
                                                                <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-300">
                                                                    Mentor: <strong>{{ $material->mentor->name }}</strong>
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <h5 class="text-sm font-extrabold text-[#061E3A] dark:text-white">{{ $material->title }}</h5>
                                                        @if ($material->body)
                                                            <div class="mt-2 text-xs text-gray-600 dark:text-gray-300 prose prose-xs max-w-none">
                                                                {!! $material->body !!}
                                                            </div>
                                                        @endif

                                                        @if (($session->attendance_mode ?? 'per_meeting') === 'per_material')
                                                            <div class="mt-3 pt-2.5 border-t border-gray-200/70 dark:border-white/10">
                                                                @if ($materialAttendance)
                                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-[11px] font-extrabold">
                                                                        ✓ Absen Materi: {{ strtoupper($materialAttendance->status) }}
                                                                    </span>
                                                                @elseif ($material->is_attendance_open)
                                                                    <form action="{{ route('miqans.sessions.checkin', $session) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                                                        @csrf
                                                                        <input type="hidden" name="learning_material_id" value="{{ $material->id }}">
                                                                        <input type="text"
                                                                               name="attendance_token"
                                                                               required
                                                                               maxlength="16"
                                                                               placeholder="Token Materi"
                                                                               class="w-28 rounded-lg border border-amber-400 bg-amber-50/40 px-2.5 py-1 text-xs font-extrabold uppercase text-[#061E3A]">
                                                                        <button type="submit"
                                                                                class="px-3 py-1 rounded-lg text-[11px] font-extrabold shadow"
                                                                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                                                            Absen Materi
                                                                        </button>
                                                                    </form>
                                                                @else
                                                                    <span class="text-[11px] text-gray-400">Absensi materi belum dibuka</span>
                                                                @endif
                                                            </div>
                                                        @endif
                                                    </div>

                                                    @if ($material->content_url)
                                                        @php
                                                            $href = ($material->type === 'pdf' && ! str_starts_with($material->content_url, 'http'))
                                                                ? asset('storage/' . $material->content_url)
                                                                : $material->content_url;
                                                        @endphp
                                                        <div class="pt-2">
                                                            <a href="{{ $href }}" target="_blank"
                                                               class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#C89B2B] hover:underline">
                                                                <span>{{ $material->type === 'pdf' ? 'Unduh Modul PDF ↗' : ($material->type === 'video' ? 'Tonton Video Pembelajaran ↗' : 'Buka Tautan Materi ↗') }}</span>
                                                            </a>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- 3. Ujian, Tugas Online (Assignment), Kuis Pilihan Ganda & Feedback Mentor -->
        <div class="space-y-4">
            <div>
                <h3 class="text-xl font-extrabold text-[#061E3A] dark:text-white">Ujian, Tugas Online, Kuis & Penilaian Mentor</h3>
                <p class="text-sm text-gray-500">Kumpulkan tugas praktik, kerjakan kuis pilihan ganda interaktif, dan simak catatan evaluasi dari Mentor pengajar.</p>
            </div>

            @if ($exams->isEmpty())
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-gray-200 dark:border-white/10 p-8 text-center">
                    <p class="text-sm font-semibold text-gray-500">Belum ada ujian, kuis, atau tugas untuk kelas ini.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach ($exams as $exam)
                        @php
                            $myGrade = $exam->studentGrades->first();
                            $mySubmission = $exam->submissions->first();
                            $examType = $exam->type ?? 'offline';
                        @endphp
                        <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-gray-200 dark:border-[#D4AF37]/25 p-6 shadow-sm flex flex-col justify-between gap-4">
                            <div class="space-y-3">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider {{ $examType === 'quiz' ? 'bg-indigo-100 text-indigo-900' : ($examType === 'assignment' ? 'bg-sky-100 text-sky-900' : 'bg-amber-100 text-amber-900') }}">
                                                {{ $examType === 'quiz' ? 'Kuis Pilihan Ganda' : ($examType === 'assignment' ? 'Tugas Online' : 'Ujian Tatap Muka') }}
                                            </span>
                                            <span class="text-xs font-bold text-gray-500">
                                                Batas Waktu: {{ $exam->due_at ? $exam->due_at->format('d M Y H:i') : 'Fleksibel' }}
                                            </span>
                                        </div>
                                        <h4 class="text-base font-extrabold text-[#061E3A] dark:text-white">
                                            {{ $exam->title }}
                                        </h4>
                                    </div>

                                    @if ($myGrade)
                                        <div class="text-right shrink-0">
                                            <span class="block text-[11px] font-bold uppercase text-gray-400">Nilai Anda</span>
                                            <span class="inline-block px-3 py-1 rounded-xl text-base font-extrabold {{ (float) $myGrade->score >= (float) ($exam->passing_score ?? 70) ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                                                {{ number_format((float) $myGrade->score, 1) }} / {{ number_format((float) $exam->max_score, 0) }}
                                            </span>
                                        </div>
                                    @elseif ($mySubmission)
                                        <span class="px-3 py-1 rounded-xl text-xs font-bold bg-amber-100 text-amber-900 shrink-0">
                                            Menunggu Penilaian
                                        </span>
                                    @else
                                        <span class="px-3 py-1 rounded-xl text-xs font-bold bg-gray-100 text-gray-600 shrink-0">
                                            Belum Dikerjakan
                                        </span>
                                    @endif
                                </div>

                                @if ($exam->description)
                                    <div class="text-xs text-gray-600 dark:text-gray-300 prose prose-xs max-w-none">
                                        {!! $exam->description !!}
                                    </div>
                                @endif

                                {{-- Action Area Based on Exam Type --}}
                                @if ($examType === 'quiz')
                                    <div class="pt-3 border-t border-gray-100 dark:border-white/10 flex items-center justify-between gap-3">
                                        <div class="text-xs text-gray-500 dark:text-gray-300">
                                            <span>{{ $exam->questions->count() }} Soal Pilihan Ganda</span>
                                            @if ($exam->duration_minutes)
                                                <span>• Durasi {{ $exam->duration_minutes }} Menit</span>
                                            @endif
                                            <span>• KKM {{ number_format((float) ($exam->passing_score ?? 70), 0) }}</span>
                                        </div>

                                        <a href="{{ route('miqans.exams.quiz.show', $exam) }}"
                                           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                                           style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                            <span>{{ $mySubmission ? 'Lihat Hasil Kuis' : 'Mulai Kuis →' }}</span>
                                        </a>
                                    </div>
                                @elseif ($examType === 'assignment')
                                    <div class="pt-3 border-t border-gray-100 dark:border-white/10 space-y-3">
                                        @if ($mySubmission)
                                            <div class="rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-3.5 text-xs space-y-1.5">
                                                <div class="flex items-center justify-between">
                                                    <span class="font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                                        Status Kiriman: {{ $mySubmission->status === 'graded' ? 'Sudah Dinilai Mentor' : 'Menunggu Penilaian Mentor' }}
                                                    </span>
                                                    <span class="text-[11px] text-gray-500">{{ $mySubmission->submitted_at?->format('d M Y H:i') }}</span>
                                                </div>
                                                @if ($mySubmission->submission_text)
                                                    <p class="text-gray-700 dark:text-gray-200">{{ $mySubmission->submission_text }}</p>
                                                @endif
                                                <div class="flex flex-wrap items-center gap-3 pt-1">
                                                    @if ($mySubmission->submission_url)
                                                        <a href="{{ $mySubmission->submission_url }}" target="_blank" class="font-bold text-[#C89B2B] hover:underline">
                                                            Buka Link Tugas ↗
                                                        </a>
                                                    @endif
                                                    @if ($mySubmission->attachment_path)
                                                        <a href="{{ asset('storage/' . ltrim($mySubmission->attachment_path, '/')) }}" target="_blank" class="font-bold text-sky-600 hover:underline">
                                                            Unduh Lampiran File ↗
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif

                                        @if (! $mySubmission || $mySubmission->status !== 'graded')
                                            <form action="{{ route('miqans.exams.assignment.submit', $exam) }}"
                                                  method="POST"
                                                  enctype="multipart/form-data"
                                                  class="rounded-xl bg-gray-50/80 dark:bg-white/5 border border-gray-200 dark:border-white/15 p-4 space-y-3">
                                                @csrf
                                                <div class="text-xs font-extrabold text-[#061E3A] dark:text-white">
                                                    {{ $mySubmission ? 'Perbarui Kiriman Tugas' : 'Form Kumpulkan Tugas Online' }}
                                                </div>

                                                <div>
                                                    <textarea name="submission_text"
                                                              rows="2"
                                                              placeholder="Tuliskan jawaban atau catatan tugas Anda di sini..."
                                                              class="w-full rounded-xl border border-gray-300 dark:border-white/20 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-gray-800 dark:text-white focus:outline-none">{{ old('submission_text', $mySubmission?->submission_text) }}</textarea>
                                                </div>

                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                    <input type="url"
                                                           name="submission_url"
                                                           value="{{ old('submission_url', $mySubmission?->submission_url) }}"
                                                           placeholder="Link Video / Google Drive (Opsional)"
                                                           class="w-full rounded-xl border border-gray-300 dark:border-white/20 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-gray-800 dark:text-white focus:outline-none">

                                                    <input type="file"
                                                           name="attachment"
                                                           accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp,.zip"
                                                           class="w-full rounded-xl border border-gray-300 dark:border-white/20 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-gray-700 dark:text-gray-200">
                                                </div>

                                                <div class="flex justify-end">
                                                    <button type="submit"
                                                            class="px-4 py-2 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                                                            style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                                        Kumpulkan Tugas
                                                    </button>
                                                </div>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            @if ($myGrade && $myGrade->feedback)
                                <div class="rounded-xl bg-amber-50/70 dark:bg-white/5 border-l-4 border-[#D4AF37] p-4">
                                    <p class="text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B]">
                                        Feedback Mentor ({{ $myGrade->grader?->name ?? 'Mentor MIQA' }}):
                                    </p>
                                    <p class="text-xs text-gray-700 dark:text-gray-200 mt-1 italic">
                                        "{{ $myGrade->feedback }}"
                                    </p>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
