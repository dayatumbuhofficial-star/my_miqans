<x-filament-widgets::widget>
    <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#061E3A] p-6 shadow-sm space-y-4 h-full">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/10 pb-3">
            <div>
                <h3 class="text-base font-extrabold text-[#061E3A] dark:text-white">📝 Tugas & Kuis Aktif</h3>
                <p class="text-xs text-slate-500 dark:text-slate-300">Evaluasi kuis pilihan ganda, tugas online, dan nilai Anda.</p>
            </div>
        </div>

        @if ($exams->isEmpty())
            <div class="py-8 text-center text-xs text-slate-500">
                Belum ada tugas atau kuis aktif untuk kelas Anda.
            </div>
        @else
            <div class="space-y-3">
                @foreach ($exams as $exam)
                    @php
                        $myGrade = $exam->studentGrades->first();
                        $mySubmission = $exam->submissions->first();
                        $type = $exam->type ?? 'offline';
                        $matchingEnrollment = $enrollments->first(fn ($e) => ($exam->batch_id && $e->batch_id === $exam->batch_id) || (! $exam->batch_id && $e->product_id === $exam->product_id)) ?? $enrollments->first();
                        $enrollmentUrl = $matchingEnrollment ? url("/miqans/enrollments/{$matchingEnrollment->id}") : url('/miqans/enrollments');
                    @endphp
                    <div class="rounded-xl border border-slate-200 dark:border-white/10 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50 dark:bg-white/5">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $type === 'quiz' ? 'bg-indigo-100 text-indigo-900' : ($type === 'assignment' ? 'bg-sky-100 text-sky-900' : 'bg-amber-100 text-amber-900') }}">
                                    {{ $type === 'quiz' ? 'Kuis Pilihan Ganda' : ($type === 'assignment' ? 'Tugas Online' : 'Ujian Evaluasi') }}
                                </span>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Tenggat: {{ $exam->due_at ? $exam->due_at->format('d M Y H:i') : 'Fleksibel' }}
                                </span>
                            </div>
                            <h4 class="text-sm font-extrabold text-[#061E3A] dark:text-white">
                                {{ $exam->title }}
                            </h4>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if ($myGrade)
                                <span class="px-3 py-1 rounded-xl text-xs font-extrabold bg-emerald-100 text-emerald-900">
                                    Nilai: {{ number_format((float) $myGrade->score, 1) }}
                                </span>
                            @elseif ($mySubmission)
                                <span class="px-3 py-1 rounded-xl text-xs font-bold bg-amber-100 text-amber-900">
                                    Menunggu Nilai
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-xl text-[11px] font-semibold bg-slate-200/70 dark:bg-white/10 text-slate-600 dark:text-slate-300">
                                    Belum Dikerjakan
                                </span>
                            @endif

                            @if ($type === 'quiz')
                                <a href="{{ route('miqans.exams.quiz.show', $exam) }}"
                                   class="px-3.5 py-1.5 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    {{ $mySubmission ? 'Hasil Kuis' : 'Mulai Kuis' }}
                                </a>
                            @elseif ($type === 'assignment')
                                <a href="{{ $enrollmentUrl }}"
                                   class="px-3.5 py-1.5 rounded-xl font-extrabold text-xs shadow transition hover:brightness-110"
                                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    {{ $mySubmission ? 'Lihat Tugas' : 'Kumpulkan Tugas' }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
