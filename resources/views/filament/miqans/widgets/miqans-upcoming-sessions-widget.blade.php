<x-filament-widgets::widget>
    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4 h-full">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/10 pb-3">
            <div>
                <h3 class="inline-flex items-center gap-2 text-base font-extrabold text-[#061E3A] dark:text-white">
                    <svg class="w-4 h-4 shrink-0 text-[#D4AF37]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Jadwal Sesi &amp; Absen Cepat</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">Jadwal pertemuan kelas dan status kehadiran Anda.</p>
            </div>
            <a href="{{ url('/miqans/enrollments') }}" class="text-xs font-bold text-[#C89B2B] hover:underline">
                Semua Kelas →
            </a>
        </div>

        @if ($sessions->isEmpty())
            <div class="py-8 text-center text-xs text-slate-500">
                Belum ada sesi pembelajaran terjadwal untuk kelas Anda.
            </div>
        @else
            <div class="space-y-3">
                @foreach ($sessions as $session)
                    @php
                        $myAtt = $session->attendances->first();
                        $matchingEnrollment = $enrollments->first(fn ($e) => ($session->batch_id && $e->batch_id === $session->batch_id) || (! $session->batch_id && $e->product_id === $session->product_id)) ?? $enrollments->first();
                        $enrollmentUrl = $matchingEnrollment ? url("/miqans/enrollments/{$matchingEnrollment->id}") : url('/miqans/enrollments');
                    @endphp
                    <div class="rounded-xl border border-slate-200 dark:border-white/10 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50 dark:bg-white/5">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-900">
                                    {{ $session->scheduled_at ? $session->scheduled_at->format('d M Y • H:i') . ' WIB' : 'Jadwal Fleksibel' }}
                                </span>
                                <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-300">
                                    {{ $session->batch?->name ?? $session->product?->name }}
                                </span>
                            </div>
                            <h4 class="text-sm font-extrabold text-[#061E3A] dark:text-white">
                                {{ $session->title }}
                            </h4>
                            @if ($session->mentor)
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Mentor: <strong>{{ $session->mentor->name }}</strong>
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if ($myAtt)
                                <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-extrabold bg-emerald-100 text-emerald-900">
                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    <span>{{ strtoupper($myAtt->status) }}</span>
                                </span>
                            @elseif ($session->is_attendance_open)
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-400/40">
                                    Absensi Dibuka
                                </span>
                                <a href="{{ $enrollmentUrl }}"
                                   class="px-3.5 py-1.5 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    Absen Sekarang
                                </a>
                            @else
                                <a href="{{ $enrollmentUrl }}"
                                   class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-200/80 dark:bg-white/10 text-slate-700 dark:text-slate-200 hover:bg-slate-300 transition">
                                    Buka Materi
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
