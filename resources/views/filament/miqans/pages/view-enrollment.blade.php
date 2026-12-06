<x-filament-panels::page>
    @if ($isIntensiveBatch)
    <div class="space-y-6"
         x-data="{
            activeTab: 'sessions',
            events: @js($calendarEvents),
            currentYear: {{ now()->year }},
            currentMonth: {{ now()->month - 1 }},
            selectedDate: '{{ now()->format('Y-m-d') }}',
            monthNames: ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'],
            get monthLabel() {
                return this.monthNames[this.currentMonth] + ' ' + this.currentYear;
            },
            get calendarDays() {
                const firstDay = new Date(this.currentYear, this.currentMonth, 1).getDay();
                const daysInMonth = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
                const cells = [];
                for (let i = 0; i < firstDay; i++) {
                    cells.push({ empty: true });
                }
                for (let d = 1; d <= daysInMonth; d++) {
                    const mm = String(this.currentMonth + 1).padStart(2, '0');
                    const dd = String(d).padStart(2, '0');
                    const iso = this.currentYear + '-' + mm + '-' + dd;
                    const dayEvents = this.events.filter(e => e.date === iso);
                    cells.push({
                        empty: false,
                        day: d,
                        iso,
                        hasSession: dayEvents.some(e => e.type === 'session'),
                        hasExam: dayEvents.some(e => e.type === 'exam'),
                        count: dayEvents.length,
                    });
                }
                return cells;
            },
            get selectedDayEvents() {
                return this.events.filter(e => e.date === this.selectedDate);
            },
            prevMonth() {
                if (this.currentMonth === 0) {
                    this.currentMonth = 11;
                    this.currentYear--;
                } else {
                    this.currentMonth--;
                }
            },
            nextMonth() {
                if (this.currentMonth === 11) {
                    this.currentMonth = 0;
                    this.currentYear++;
                } else {
                    this.currentMonth++;
                }
            },
            goToday() {
                const now = new Date();
                this.currentYear = now.getFullYear();
                this.currentMonth = now.getMonth();
                const mm = String(now.getMonth() + 1).padStart(2, '0');
                const dd = String(now.getDate()).padStart(2, '0');
                this.selectedDate = now.getFullYear() + '-' + mm + '-' + dd;
            },
            jumpToAnchor(tab, anchor) {
                this.activeTab = tab;
                this.$nextTick(() => {
                    const el = document.getElementById(anchor);
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
            }
         }">

        <!-- 1. Modern Intensive Header & 4 Metric Cards -->
        <div class="rounded-3xl overflow-hidden border border-[#D4AF37]/45 shadow-lg"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%); color: #FFFFFF;">
            <div class="p-6 sm:p-8 space-y-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider"
                                  style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                {{ $enrollment->batch ? $enrollment->batch->name . ' (' . $enrollment->batch->code . ')' : 'Kelas Intensive / Full Stack' }}
                            </span>
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                Status: {{ strtoupper($enrollment->status) }}
                            </span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                            {{ $enrollment->product?->name }}
                        </h2>
                        @if ($enrollment->batch?->ketuaProtokoler)
                            <p class="text-xs sm:text-sm text-slate-300">
                                Wali Kelas (Ketua Protokoler): <strong class="text-[#F4D57B]">{{ $enrollment->batch->ketuaProtokoler->name }}</strong>
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($enrollment->certificate)
                            <a href="{{ route('miqans.certificates.download', $enrollment->certificate) }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                <span>🏆 Unduh E-Sertifikat (PDF)</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- 4 Executive Metric Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-4">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-300">Kehadiran</span>
                        <span class="mt-1 block text-2xl font-extrabold text-emerald-400">
                            {{ number_format((float) ($attendanceSummary['percentage'] ?? 0), 0) }}%
                        </span>
                        <span class="text-[11px] text-slate-300">
                            Hadir {{ $attendanceSummary['hadir'] ?? 0 }} • Izin {{ $attendanceSummary['izin'] ?? 0 }} • Sakit {{ $attendanceSummary['sakit'] ?? 0 }} • Alpha {{ $attendanceSummary['alpha'] ?? 0 }}
                        </span>
                    </div>

                    <div class="rounded-2xl bg-white/10 border border-white/15 p-4">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-300">Sesi Selesai</span>
                        <span class="mt-1 block text-2xl font-extrabold text-white">
                            {{ $completedSessionsCount }} <span class="text-sm font-semibold text-slate-300">/ {{ $sessions->count() }} Sesi</span>
                        </span>
                        <span class="text-[11px] text-slate-300">Total pertemuan terjadwal</span>
                    </div>

                    <div class="rounded-2xl bg-[#D4AF37]/20 border border-[#D4AF37]/50 p-4">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-[#F4D57B]">Nilai Rata-rata</span>
                        <span class="mt-1 block text-2xl font-extrabold text-[#F4D57B]">
                            {{ $averageScore !== null ? number_format($averageScore, 1) : '-' }}
                        </span>
                        <span class="text-[11px] text-slate-200">Akumulasi ujian &amp; tugas</span>
                    </div>

                    <div class="rounded-2xl bg-white/10 border border-white/15 p-4 flex flex-col justify-between gap-2">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-300">Rapor &amp; Transkrip</span>
                        <a href="{{ route('miqans.enrollments.transcript', $enrollment) }}"
                           class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl font-extrabold text-xs bg-white text-[#061E3A] hover:bg-[#F4D57B] transition shadow">
                            <span>📄 Unduh Transkrip (PDF)</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Quick Action Banner: Absensi Sedang Dibuka -->
        @if ($openAttendanceSessions->isNotEmpty())
            @php $firstOpen = $openAttendanceSessions->first(); @endphp
            <div class="rounded-2xl border-2 border-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 p-5 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white text-lg font-extrabold shadow">✓</span>
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Absensi Sedang Dibuka</p>
                        <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">{{ $firstOpen->title }}</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-300">
                            Segera lakukan presensi kehadiran sebelum ditutup oleh Protokoler.
                        </p>
                    </div>
                </div>

                <button type="button"
                        @click="jumpToAnchor('sessions', 'session-{{ $firstOpen->id }}')"
                        class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl text-xs sm:text-sm font-extrabold shadow-md transition hover:brightness-105 shrink-0"
                        style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                    <span>⚡ Isi Absen Sekarang →</span>
                </button>
            </div>
        @endif

        <!-- 3. 3-Tab Navigation Bar -->
        <div class="flex flex-wrap items-center gap-2 rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-[#D4AF37]/25 p-2 shadow-sm">
            <button type="button"
                    @click="activeTab = 'sessions'"
                    :class="activeTab === 'sessions' ? 'bg-[#061E3A] text-[#F4D57B] shadow' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5'"
                    class="flex-1 min-w-[160px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition">
                📚 Daftar Sesi &amp; Materi ({{ $sessions->count() }})
            </button>
            <button type="button"
                    @click="activeTab = 'calendar'"
                    :class="activeTab === 'calendar' ? 'bg-[#061E3A] text-[#F4D57B] shadow' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5'"
                    class="flex-1 min-w-[160px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition">
                📅 Kalender Belajar Interaktif
            </button>
            <button type="button"
                    @click="activeTab = 'exams'"
                    :class="activeTab === 'exams' ? 'bg-[#061E3A] text-[#F4D57B] shadow' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5'"
                    class="flex-1 min-w-[160px] px-4 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold transition">
                📝 Ujian &amp; Tugas ({{ $exams->count() }})
            </button>
        </div>

        <!-- TAB 1: Daftar Sesi & Materi -->
        <div x-show="activeTab === 'sessions'" class="space-y-4">
            @if ($sessions->isEmpty())
                <div class="rounded-2xl bg-white dark:bg-[#061E3A] border border-gray-200 dark:border-white/10 p-8 text-center">
                    <p class="text-sm font-semibold text-gray-500">Belum ada sesi pembelajaran yang dijadwalkan untuk kelas ini.</p>
                </div>
            @else
                <div class="space-y-5">
                    @foreach ($sessions as $session)
                        @php
                            $myAttendance = $session->attendances->first();
                            $sessionStatus = $session->is_attendance_open
                                ? ['label' => 'Berlangsung', 'class' => 'bg-emerald-100 text-emerald-800']
                                : (($session->scheduled_at && $session->scheduled_at->isFuture())
                                    ? ['label' => 'Akan Datang', 'class' => 'bg-sky-100 text-sky-800']
                                    : ['label' => 'Selesai', 'class' => 'bg-slate-100 text-slate-700']);
                        @endphp
                        <div id="session-{{ $session->id }}"
                             class="rounded-2xl bg-white dark:bg-[#061E3A] border border-gray-200 dark:border-[#D4AF37]/25 shadow-sm overflow-hidden">
                            <div class="p-6 border-b border-gray-100 dark:border-white/10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $sessionStatus['class'] }}">
                                            {{ $sessionStatus['label'] }}
                                        </span>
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

        <!-- TAB 2: Kalender Belajar Interaktif (Alpine.js) -->
        <div x-show="activeTab === 'calendar'" style="display: none;" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-[#D4AF37]/25 p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-extrabold text-[#061E3A] dark:text-white" x-text="monthLabel">Kalender Belajar</h3>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="prevMonth()" class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-white/20 text-xs font-bold hover:border-[#D4AF37]">← Prev</button>
                        <button type="button" @click="goToday()" class="px-3 py-1.5 rounded-lg bg-[#061E3A] text-[#F4D57B] text-xs font-extrabold">Hari Ini</button>
                        <button type="button" @click="nextMonth()" class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-white/20 text-xs font-bold hover:border-[#D4AF37]">Next →</button>
                    </div>
                </div>

                <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-extrabold text-slate-400 uppercase pb-1">
                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                </div>

                <div class="grid grid-cols-7 gap-1.5">
                    <template x-for="(cell, idx) in calendarDays" :key="idx">
                        <div>
                            <template x-if="!cell.empty">
                                <button type="button"
                                        @click="selectedDate = cell.iso"
                                        :class="selectedDate === cell.iso
                                            ? 'bg-[#061E3A] text-[#F4D57B] border-[#D4AF37] shadow'
                                            : (cell.count > 0 ? 'bg-amber-50 dark:bg-white/10 text-[#061E3A] dark:text-white border-[#D4AF37]/50 font-extrabold' : 'bg-slate-50/70 dark:bg-white/5 text-slate-600 dark:text-slate-300 border-transparent hover:border-slate-300')"
                                        class="w-full aspect-square rounded-xl border flex flex-col items-center justify-center gap-1 text-xs transition">
                                    <span x-text="cell.day"></span>
                                    <div class="flex items-center gap-1">
                                        <span x-show="cell.hasSession" class="h-1.5 w-1.5 rounded-full bg-[#D4AF37]"></span>
                                        <span x-show="cell.hasExam" class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-white/10 flex flex-wrap items-center gap-4 text-[11px] text-slate-500">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-[#D4AF37]"></span> Jadwal Sesi Pertemuan</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-rose-500"></span> Tenggat Ujian / Tugas</span>
                </div>
            </div>

            <!-- Selected Day Agenda Panel -->
            <div class="lg:col-span-5 rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-[#D4AF37]/25 p-6 shadow-sm space-y-4">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wider text-[#C89B2B]">Detail Agenda Harian</p>
                    <h4 class="text-lg font-extrabold text-[#061E3A] dark:text-white" x-text="selectedDate"></h4>
                </div>

                <template x-if="selectedDayEvents.length === 0">
                    <div class="rounded-xl border border-dashed border-slate-300 dark:border-white/20 p-6 text-center text-xs text-slate-500 dark:text-slate-300">
                        Tidak ada jadwal pertemuan atau tenggat ujian pada tanggal ini. Klik tanggal bertanda titik warna untuk melihat agenda.
                    </div>
                </template>

                <div class="space-y-3">
                    <template x-for="(ev, eIdx) in selectedDayEvents" :key="eIdx">
                        <div class="rounded-xl border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-white/5 p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span :class="ev.type === 'session' ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-800'"
                                      class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase"
                                      x-text="ev.type === 'session' ? 'Sesi Kelas' : 'Ujian / Tugas'"></span>
                                <span class="text-xs font-bold text-slate-500" x-text="ev.time"></span>
                            </div>
                            <p class="text-sm font-extrabold text-[#061E3A] dark:text-white" x-text="ev.title"></p>
                            <p class="text-xs text-slate-500 dark:text-slate-300" x-text="ev.meta"></p>
                            <div class="pt-1">
                                <button type="button"
                                        @click="jumpToAnchor(ev.type === 'session' ? 'sessions' : 'exams', ev.anchor)"
                                        class="text-xs font-extrabold text-[#C89B2B] hover:underline">
                                    Buka Detail Agenda →
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- TAB 3: Ujian & Tugas -->
        <div x-show="activeTab === 'exams'" style="display: none;" class="space-y-4">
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
                        <div id="exam-{{ $exam->id }}" class="rounded-2xl bg-white dark:bg-[#061E3A] border border-gray-200 dark:border-[#D4AF37]/25 p-6 shadow-sm flex flex-col justify-between gap-4">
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
                                                        <a href="{{ $mySubmission->submission_url }}" target="_blank" class="font-bold text-[#C89B2B] hover:underline">Buka Link Tugas ↗</a>
                                                    @endif
                                                    @if ($mySubmission->attachment_path)
                                                        <a href="{{ asset('storage/' . ltrim($mySubmission->attachment_path, '/')) }}" target="_blank" class="font-bold text-sky-600 hover:underline">
                                                            📎 {{ basename($mySubmission->attachment_path) }} (Unduh ↗)
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif

                                        @php $isPastDue = $exam->due_at && $exam->due_at->isPast(); @endphp
                                        @if ((! $mySubmission || $mySubmission->status !== 'graded') && ! $isPastDue)
                                            <form action="{{ route('miqans.exams.assignment.submit', $exam) }}" method="POST" enctype="multipart/form-data"
                                                  class="rounded-xl bg-gray-50/80 dark:bg-white/5 border border-gray-200 dark:border-white/15 p-4 space-y-3">
                                                @csrf
                                                <div class="text-xs font-extrabold text-[#061E3A] dark:text-white">
                                                    {{ $mySubmission ? 'Perbarui Kiriman Tugas (Sebelum Batas Waktu)' : 'Form Kumpulkan Tugas Online' }}
                                                </div>
                                                <textarea name="submission_text" rows="2" placeholder="Tuliskan jawaban atau catatan tugas Anda di sini..."
                                                          class="w-full rounded-xl border border-gray-300 dark:border-white/20 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-gray-800 dark:text-white focus:outline-none">{{ old('submission_text', $mySubmission?->submission_text) }}</textarea>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                    <input type="url" name="submission_url" value="{{ old('submission_url', $mySubmission?->submission_url) }}" placeholder="Link Video / Google Drive (Opsional)"
                                                           class="w-full rounded-xl border border-gray-300 dark:border-white/20 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-gray-800 dark:text-white focus:outline-none">
                                                    <input type="file" name="attachment" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp,.zip,.mp4,.webm,.mov"
                                                           class="w-full rounded-xl border border-gray-300 dark:border-white/20 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-gray-700 dark:text-gray-200">
                                                </div>
                                                <div class="flex justify-end">
                                                    <button type="submit" class="px-4 py-2 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                                                            style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                                        Kumpulkan Tugas
                                                    </button>
                                                </div>
                                            </form>
                                        @elseif ($isPastDue && (! $mySubmission || $mySubmission->status !== 'graded'))
                                            <p class="text-xs font-semibold text-rose-600">Batas waktu pengumpulan tugas telah berakhir.</p>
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
    @elseif ($isEbookProduct)
    {{-- Dedicated Digital E-Book Library & Reader View (NO 0% Complete, NO 0 Modul, NO empty certificate badge) --}}
    @php
        $ebook = $enrollment->product;
        $ebookAuthor = $ebook?->creator?->name ?? 'Tim Akademi MIQA';
        $ebookFilePath = (string) ($ebook?->digital_file_path ?? '');
        $isPdfEbook = filled($ebookFilePath) && str_ends_with(strtolower($ebookFilePath), '.pdf');
        $ebookPdfUrl = $isPdfEbook ? asset('storage/' . ltrim($ebookFilePath, '/')) : null;
    @endphp
    <div class="space-y-6" x-data="{ showReader: false }">
        <div class="rounded-3xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-[#D4AF37]/30 shadow-lg overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12">
                <!-- E-Book Cover -->
                <div class="lg:col-span-4 p-8 flex items-center justify-center"
                     style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%);">
                    @if ($ebook?->thumbnail)
                        <img src="{{ asset('storage/' . ltrim($ebook->thumbnail, '/')) }}"
                             alt="{{ $ebook->name }}"
                             class="max-h-80 w-auto object-contain rounded-xl shadow-2xl border border-[#D4AF37]/40">
                    @else
                        <img src="{{ asset('images/logo-miqa.png') }}"
                             alt="{{ $ebook?->name }}"
                             class="h-40 w-auto drop-shadow-xl">
                    @endif
                </div>

                <!-- E-Book Details & Actions -->
                <div class="lg:col-span-8 p-6 sm:p-8 flex flex-col justify-between space-y-6">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3.5 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                📖 E-Book Digital • Akses Selamanya
                            </span>
                            @if ($ebook?->category)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-[#F4D57B]">
                                    {{ $ebook->category->name }}
                                </span>
                            @endif
                        </div>

                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#061E3A] dark:text-white tracking-tight">
                            {{ $ebook?->name }}
                        </h2>

                        <p class="text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-300">
                            Penulis / Kreator: <strong class="text-[#061E3A] dark:text-[#F4D57B]">{{ $ebookAuthor }}</strong>
                        </p>

                        @if ($ebook?->description)
                            <div class="pt-2 prose prose-sm max-w-none text-slate-600 dark:text-slate-300 leading-relaxed">
                                {!! $ebook->description !!}
                            </div>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-white/10 flex flex-wrap items-center gap-3">
                        @if (filled($ebookFilePath))
                            <a href="{{ route('miqans.enrollments.digital-download', $enrollment) }}"
                               class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-extrabold text-sm shadow-md transition hover:brightness-105"
                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                <span>📥 Unduh File E-Book / Produk Digital</span>
                            </a>
                        @endif

                        @if ($isPdfEbook)
                            <button type="button"
                                    @click="showReader = !showReader"
                                    class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-extrabold text-sm bg-[#061E3A] text-[#F4D57B] hover:bg-[#08264A] border border-[#D4AF37]/40 transition">
                                <span x-text="showReader ? '✕ Tutup Pembaca PDF' : '📖 Baca Langsung (PDF Reader)'">📖 Baca Langsung (PDF Reader)</span>
                            </button>
                        @endif

                        @if ($ebook?->digital_access_url)
                            <a href="{{ $ebook->digital_access_url }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-bold text-sm border border-slate-300 dark:border-white/20 text-[#061E3A] dark:text-white hover:border-[#D4AF37] transition">
                                <span>🔗 Buka Tautan Tambahan ↗</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if ($isPdfEbook && $ebookPdfUrl)
            <div x-show="showReader" x-transition style="display: none;"
                 class="rounded-2xl bg-white dark:bg-[#061E3A] border border-slate-200 dark:border-[#D4AF37]/30 shadow-lg overflow-hidden">
                <div class="px-5 py-3.5 bg-[#061E3A] text-white flex items-center justify-between">
                    <span class="text-xs sm:text-sm font-extrabold text-[#F4D57B]">📖 Pembaca E-Book Digital — {{ $ebook->name }}</span>
                    <a href="{{ route('miqans.enrollments.digital-download', $enrollment) }}"
                       class="text-xs font-bold text-white hover:text-[#F4D57B] underline">
                        Unduh PDF ↗
                    </a>
                </div>
                <iframe src="{{ $ebookPdfUrl }}#toolbar=1"
                        title="Pembaca E-Book {{ $ebook->name }}"
                        class="w-full h-[75vh] min-h-[540px] border-0 bg-slate-100"></iframe>
            </div>
        @endif
    </div>
    @else
    {{-- Modern Habiskerja/Udemy-Style E-Learning Course Overview (NO Attendance UI) --}}
    @php
        $product = $enrollment->product;
        $instructorName = $product?->creator?->name ?? 'Tim Akademi MIQA';
        $categoryLabel = $product?->category?->name ?? ($product?->type === 'digital_product' ? 'E-LEARNING MANDIRI' : 'SHORT CLASS');
        $statusLabel = $progressPercentage >= 100
            ? 'Selesai 100%'
            : ($progressPercentage > 0 ? 'Sedang Dipelajari' : 'Belum Dimulai');
        $statusColor = $progressPercentage >= 100
            ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
            : ($progressPercentage > 0 ? 'bg-amber-100 text-amber-900 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200');
        $learnUrl = $nextMaterial
            ? route('miqans.learn', ['enrollment' => $enrollment, 'material' => $nextMaterial->id])
            : null;
    @endphp

    <div class="space-y-8" x-data="{ showDetail: false }">
        {{-- Full-Width Executive Navy Hero Banner + Floating White Card --}}
        <div class="relative rounded-3xl overflow-visible shadow-xl border border-[#D4AF37]/40"
             style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%);">
            @if ($product?->thumbnail)
                <div class="absolute inset-0 rounded-3xl overflow-hidden opacity-15 pointer-events-none">
                    <img src="{{ asset('storage/' . $product->thumbnail) }}" alt="" class="w-full h-full object-cover blur-sm scale-105">
                </div>
            @endif

            <div class="relative z-10 p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                {{-- Left Column: Course Info --}}
                <div class="lg:col-span-8 space-y-4 text-white">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider shadow"
                              style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            {{ $categoryLabel }}
                        </span>
                        @if ($enrollment->certificate)
                            <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-400/40">
                                🏆 E-Sertifikat Tersedia
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-4xl font-extrabold text-white leading-tight">
                        {{ $product?->name }}
                    </h1>

                    <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm text-slate-300">
                        <span>Instruktur: <strong class="text-[#F4D57B]">{{ $instructorName }}</strong></span>
                        <span>•</span>
                        <span>Terakhir diperbarui {{ ($product?->updated_at ?? now())->format('d M Y') }}</span>
                    </div>

                    <div class="pt-1">
                        <button type="button" @click="showDetail = !showDetail"
                                class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#F4D57B] hover:underline">
                            <span x-text="showDetail ? 'Tutup Detail Kelas ▲' : 'Lihat Detail Kelas ▼'">Lihat Detail Kelas ▼</span>
                        </button>
                        <div x-show="showDetail" x-transition class="mt-3 rounded-2xl bg-white/10 border border-white/15 p-4 text-xs sm:text-sm text-slate-200 leading-relaxed prose prose-invert max-w-none" style="display: none;">
                            {!! $product?->description ?: '<p>Program pembelajaran mandiri My MIQANS.</p>' !!}
                        </div>
                    </div>
                </div>

                {{-- Right Column: Floating White Card --}}
                <div class="lg:col-span-4 lg:-mb-20">
                    <div class="rounded-2xl bg-white dark:bg-[#041428] border border-slate-200 dark:border-[#D4AF37]/40 shadow-2xl overflow-hidden p-5 space-y-4">
                        <div class="aspect-video rounded-xl overflow-hidden bg-[#061E3A] border border-slate-200 dark:border-white/10">
                            @if ($product?->thumbnail)
                                <img src="{{ asset('storage/' . $product->thumbnail) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center" style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0A2E5C 100%);">
                                    <span class="text-2xl font-extrabold text-[#F4D57B] tracking-widest">MIQANS</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-500 dark:text-slate-300">
                                👥 +{{ max(1, $enrolledStudentsCount) }} Peserta Terdaftar
                            </span>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold border {{ $statusColor }}">
                                {{ $statusLabel }}
                            </span>
                        </div>

                        @if ($learnUrl)
                            <a href="{{ $learnUrl }}"
                               class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl text-sm font-extrabold shadow-md transition hover:brightness-110"
                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                <span>{{ $progressPercentage > 0 ? 'Lanjut Belajar →' : 'Mulai Belajar →' }}</span>
                            </a>
                        @endif

                        @if ($enrollment->certificate)
                            <a href="{{ route('miqans.certificates.download', $enrollment->certificate) }}"
                               class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] border border-[#D4AF37]/60 hover:bg-[#08264A] transition">
                                <span>🏆 Unduh E-Sertifikat (PDF)</span>
                            </a>
                        @endif

                        @if ($product?->digital_file_path)
                            <a href="{{ route('miqans.enrollments.digital-download', $enrollment) }}"
                               class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-white hover:bg-slate-200 transition">
                                <span>📥 Unduh File E-Book / Produk Digital</span>
                            </a>
                        @endif

                        <div class="pt-3 border-t border-slate-100 dark:border-white/10 space-y-2">
                            <p class="text-xs font-extrabold text-[#061E3A] dark:text-[#F4D57B] uppercase tracking-wider">Termasuk dalam Kelas</p>
                            <ul class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 font-medium">
                                <li class="flex items-center gap-2"><span>📑</span><span>{{ $sessions->count() }} Modul Pembelajaran</span></li>
                                <li class="flex items-center gap-2"><span>🎬</span><span>{{ $totalMaterialsCount }} Materi Pelajaran</span></li>
                                <li class="flex items-center gap-2"><span>🏆</span><span>E-Sertifikat Kelulusan Resmi</span></li>
                                <li class="flex items-center gap-2"><span>♾️</span><span>Akses Selamanya</span></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Left Content Below Hero (Aligned with Left 8 Columns on Desktop) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 space-y-8">
                {{-- Progress Bar Card --}}
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-lg font-extrabold {{ $progressPercentage >= 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-[#061E3A] dark:text-[#F4D57B]' }}">
                                {{ $progressPercentage }}% Complete
                            </span>
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-300">
                                ({{ $completedMaterialsCount }} dari {{ $totalMaterialsCount }} Materi)
                            </span>
                        </div>
                        @if ($lastActivityAt)
                            <span class="text-xs text-slate-400">
                                Aktivitas terakhir: {{ $lastActivityAt->format('d M Y') }}
                            </span>
                        @endif
                    </div>

                    <div class="w-full h-3 rounded-full bg-slate-200 dark:bg-white/10 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-300"
                             style="width: {{ $progressPercentage }}%; background: {{ $progressPercentage >= 100 ? '#10B981' : 'linear-gradient(90deg, #D4AF37 0%, #F4D57B 100%)' }};">
                        </div>
                    </div>
                </div>

                {{-- Course Content / Kurikulum Kelas --}}
                <div class="space-y-4">
                    <div>
                        <h2 class="text-xl font-extrabold text-[#061E3A] dark:text-white">Course Content / Kurikulum Kelas</h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-300">
                            Klik materi mana pun di bawah ini untuk langsung membuka ruang belajar fokus (Focus Lesson Player).
                        </p>
                    </div>

                    @if ($sessions->isEmpty())
                        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-8 text-center">
                            <p class="text-sm font-bold text-slate-500 dark:text-slate-300">Belum ada modul materi yang ditambahkan pada kelas ini.</p>
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach ($sessions as $sIdx => $session)
                                <div x-data="{ open: true }" class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] shadow-sm overflow-hidden">
                                    <button type="button" @click="open = !open"
                                            class="w-full px-6 py-4 flex items-center justify-between gap-4 bg-slate-50 dark:bg-[#041428]/60 border-b border-slate-100 dark:border-white/10 text-left">
                                        <div>
                                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#C89B2B] dark:text-[#F4D57B]">
                                                Modul {{ $sIdx + 1 }} • {{ $session->materials->count() }} Materi
                                            </span>
                                            <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">
                                                {{ $session->title }}
                                            </h3>
                                        </div>
                                        <span class="text-xs font-bold text-slate-400" x-text="open ? '▲' : '▼'">▲</span>
                                    </button>

                                    <div x-show="open" class="divide-y divide-slate-100 dark:divide-white/10">
                                        @forelse ($session->materials as $mat)
                                            @php
                                                $isDone = in_array($mat->id, $completedMaterialIds, true);
                                            @endphp
                                            <a href="{{ route('miqans.learn', ['enrollment' => $enrollment, 'material' => $mat->id]) }}"
                                               class="px-6 py-4 flex items-center justify-between gap-4 hover:bg-amber-50/40 dark:hover:bg-white/5 transition group">
                                                <div class="flex items-center gap-3 min-w-0">
                                                    <span class="w-9 h-9 rounded-xl flex items-center justify-center text-sm shrink-0 {{ $isDone ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 dark:bg-white/10 text-[#061E3A] dark:text-[#F4D57B]' }}">
                                                        @if ($mat->type === 'video') ▶
                                                        @elseif ($mat->type === 'pdf') 📄
                                                        @elseif ($mat->type === 'link') 🔗
                                                        @else 📝
                                                        @endif
                                                    </span>
                                                    <div class="min-w-0">
                                                        <p class="text-sm font-bold truncate group-hover:text-[#C89B2B] transition {{ $isDone ? 'text-slate-500 dark:text-slate-300' : 'text-[#061E3A] dark:text-white' }}">
                                                            {{ $mat->title }}
                                                        </p>
                                                        <span class="text-[11px] uppercase font-semibold text-slate-400">{{ $mat->type }}</span>
                                                    </div>
                                                </div>

                                                @if ($isDone)
                                                    <span class="w-6 h-6 rounded-full bg-emerald-500 text-white inline-flex items-center justify-center text-xs font-extrabold shrink-0 shadow-sm" title="Selesai">
                                                        ✓
                                                    </span>
                                                @else
                                                    <span class="w-6 h-6 rounded-full border-2 border-slate-300 dark:border-white/25 shrink-0"></span>
                                                @endif
                                            </a>
                                        @empty
                                            <div class="px-6 py-4 text-xs text-slate-400">Belum ada materi di modul ini.</div>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Optional Quiz / Evaluation Section (ONLY shown if published exams exist!) --}}
                @if ($exams->isNotEmpty())
                    <div class="space-y-4">
                        <div>
                            <h2 class="text-xl font-extrabold text-[#061E3A] dark:text-white">📝 Kuis & Evaluasi Kelas</h2>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-300">
                                Selesaikan kuis evaluasi di bawah ini (lulus KKM) untuk melengkapi syarat penerbitan E-Sertifikat kelulusan.
                            </p>
                        </div>

                        <div class="space-y-3">
                            @foreach ($exams as $exam)
                                @php
                                    $myGrade = $exam->studentGrades->first();
                                    $passingScore = (float) ($exam->passing_score ?? 70);
                                    $passed = $myGrade && (float) $myGrade->score >= $passingScore;
                                @endphp
                                <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-100 text-amber-900">
                                                Kuis Evaluasi
                                            </span>
                                            <span class="text-xs text-slate-500 dark:text-slate-300">KKM: {{ number_format($passingScore, 0) }}</span>
                                            @if ($myGrade)
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $passed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                    Skor: {{ number_format((float) $myGrade->score, 1) }} ({{ $passed ? 'Lulus' : 'Belum Lulus' }})
                                                </span>
                                            @endif
                                        </div>
                                        <h4 class="text-base font-extrabold text-[#061E3A] dark:text-white">{{ $exam->title }}</h4>
                                    </div>

                                    <a href="{{ route('miqans.exams.quiz.show', $exam) }}"
                                       class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110 shrink-0"
                                       style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                        <span>{{ $myGrade ? 'Lihat Hasil Kuis' : 'Kerjakan Kuis →' }}</span>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
    @endif
</x-filament-panels::page>
