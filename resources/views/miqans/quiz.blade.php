@php
    /** @var \App\Services\SiteSettingService $siteSettings */
    $siteSettings = app(\App\Services\SiteSettingService::class);
    $brandName = (string) $siteSettings->get('brand_name', 'My MIQANS');
    $logoUrl = $siteSettings->logoWhiteUrl();

    $durationMinutes = max(1, (int) ($exam->duration_minutes ?? 15));
    $durationSeconds = $durationMinutes * 60;
    $passingScore = (float) ($exam->passing_score ?? 70);
    $maxScore = (float) ($exam->max_score ?? 100);

    $summary = $submission?->answers_json ?? [];
    $correctCount = (int) ($summary['correct_count'] ?? 0);
    $wrongCount = (int) ($summary['wrong_count'] ?? 0);
    $totalQuestions = $questions->count();
    $finalScore = (float) ($submission?->auto_score ?? $grade?->score ?? 0);
    $isPassed = $finalScore >= $passingScore;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $exam->title }} — Kuis Interaktif {{ $brandName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-[#041428] text-white antialiased">
    {{-- Top Navbar --}}
    <header class="sticky top-0 z-40 border-b border-[#D4AF37]/30 bg-[#061E3A]/95 backdrop-blur shadow-lg">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-11 w-auto">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-widest text-[#F4D57B]">
                        {{ $exam->batch?->name ?? ($exam->product?->name ?? 'Evaluasi Kuis MIQANS') }}
                    </span>
                    <h1 class="text-base sm:text-lg font-extrabold text-white truncate max-w-lg">{{ $exam->title }}</h1>
                </div>
            </div>

            <a href="{{ url('/miqans/enrollments/' . $enrollment->id) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-bold text-white transition">
                ← Kembali ke Ruang Belajar
            </a>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        @if (session('success'))
            <div class="rounded-2xl bg-emerald-500/20 border border-emerald-400/50 p-4 text-emerald-200 text-sm font-bold">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-2xl bg-amber-500/20 border border-amber-400/50 p-4 text-amber-200 text-sm font-bold">
                {{ session('error') }}
            </div>
        @endif

        @if ($submission)
            {{-- QUIZ RESULT SUMMARY CARD --}}
            <div class="rounded-3xl border-2 p-6 sm:p-8 shadow-2xl space-y-6"
                 style="background: linear-gradient(135deg, #061E3A 0%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.6);">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-white/15 pb-6">
                    <div class="space-y-1">
                        <span class="inline-block px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider {{ $isPassed ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/40' : 'bg-rose-500/20 text-rose-300 border border-rose-400/40' }}">
                            {{ $isPassed ? '✓ LULUS KKM' : '✕ BELUM LULUS KKM' }}
                        </span>
                        <h2 class="text-2xl font-extrabold text-white">Hasil Pengerjaan Kuis Anda</h2>
                        <p class="text-xs text-slate-300">Dikumpulkan pada {{ $submission->submitted_at?->format('d M Y • H:i') }} WIB</p>
                    </div>

                    <div class="text-left sm:text-right">
                        <span class="block text-xs uppercase tracking-widest text-slate-300">Skor Akhir</span>
                        <span class="text-4xl font-extrabold text-[#F4D57B]">
                            {{ number_format($finalScore, 1) }}
                        </span>
                        <span class="text-sm text-slate-300">/ {{ number_format($maxScore, 0) }} (KKM: {{ number_format($passingScore, 0) }})</span>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-4 text-center">
                    <div class="rounded-2xl bg-white/5 border border-white/10 p-4">
                        <span class="block text-xs text-slate-400 uppercase">Total Soal</span>
                        <span class="text-2xl font-extrabold text-white">{{ $totalQuestions }}</span>
                    </div>
                    <div class="rounded-2xl bg-emerald-500/15 border border-emerald-400/30 p-4">
                        <span class="block text-xs text-emerald-300 uppercase">Jawaban Benar</span>
                        <span class="text-2xl font-extrabold text-emerald-300">{{ $correctCount }}</span>
                    </div>
                    <div class="rounded-2xl bg-rose-500/15 border border-rose-400/30 p-4">
                        <span class="block text-xs text-rose-300 uppercase">Jawaban Salah</span>
                        <span class="text-2xl font-extrabold text-rose-300">{{ $wrongCount }}</span>
                    </div>
                </div>

                @if ($grade && $grade->feedback)
                    <div class="rounded-2xl bg-white/5 border-l-4 border-[#D4AF37] p-4 text-xs text-slate-200">
                        <strong class="text-[#F4D57B] block mb-1">Catatan Evaluasi:</strong>
                        {{ $grade->feedback }}
                    </div>
                @endif

                <div class="pt-2 flex justify-end">
                    <a href="{{ url('/miqans/enrollments/' . $enrollment->id) }}"
                       class="px-6 py-3 rounded-xl font-extrabold text-xs text-[#041428] shadow-lg transition hover:brightness-110"
                       style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%);">
                        Kembali ke Ruang Belajar
                    </a>
                </div>
            </div>
        @else
            {{-- INTERACTIVE QUIZ FORM WITH COUNTDOWN TIMER --}}
            <div x-data="{
                    remaining: {{ $durationSeconds }},
                    submitting: false,
                    formatTime(sec) {
                        const m = Math.floor(sec / 60).toString().padStart(2, '0');
                        const s = (sec % 60).toString().padStart(2, '0');
                        return `${m}:${s}`;
                    },
                    init() {
                        const timer = setInterval(() => {
                            if (this.remaining > 0) {
                                this.remaining--;
                            } else {
                                clearInterval(timer);
                                if (!this.submitting) {
                                    this.submitting = true;
                                    this.$refs.quizForm.submit();
                                }
                            }
                        }, 1000);
                    }
                 }"
                 class="space-y-6">

                {{-- Quiz Info & Countdown Bar --}}
                <div class="rounded-2xl border border-[#D4AF37]/40 bg-[#061E3A] p-5 shadow-xl flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="text-xs font-bold text-slate-300">
                            Peserta: <strong class="text-white">{{ $user->name }}</strong>
                            @if ($user->nim)
                                <span class="font-mono text-[#F4D57B]">({{ $user->nim }})</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-400">
                            Jumlah Soal: <strong>{{ $totalQuestions }} Soal</strong> • Nilai KKM: <strong>{{ number_format($passingScore, 0) }}</strong>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 px-4 py-2.5 rounded-xl bg-slate-900 border border-[#D4AF37]/50">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-300">Sisa Waktu:</span>
                        <span class="font-mono text-xl font-extrabold text-[#F4D57B]" x-text="formatTime(remaining)">{{ sprintf('%02d:00', $durationMinutes) }}</span>
                    </div>
                </div>

                @if ($exam->description)
                    <div class="rounded-2xl bg-[#061E3A]/80 border border-white/10 p-5 text-xs text-slate-200 prose prose-invert max-w-none">
                        {!! $exam->description !!}
                    </div>
                @endif

                <form x-ref="quizForm" method="POST" action="{{ route('miqans.exams.quiz.submit', $exam) }}" class="space-y-6">
                    @csrf

                    @foreach ($questions as $index => $question)
                        <div class="rounded-2xl border border-white/15 bg-[#061E3A] p-6 shadow-lg space-y-4">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex items-start gap-3">
                                    <span class="h-7 w-7 rounded-lg flex items-center justify-center font-extrabold text-xs shrink-0"
                                          style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 100%); color: #041428;">
                                        {{ $index + 1 }}
                                    </span>
                                    <p class="text-sm sm:text-base font-bold text-white leading-relaxed">
                                        {{ $question->question_text }}
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/10 text-[#F4D57B] shrink-0">
                                    {{ $question->points }} Poin
                                </span>
                            </div>

                            <div class="grid grid-cols-1 gap-2.5 pl-0 sm:pl-10">
                                @foreach (['a' => $question->option_a, 'b' => $question->option_b, 'c' => $question->option_c, 'd' => $question->option_d] as $optKey => $optText)
                                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-white/15 bg-white/5 hover:bg-white/10 hover:border-[#D4AF37]/60 cursor-pointer transition">
                                        <input type="radio"
                                               name="answers[{{ $question->id }}]"
                                               value="{{ $optKey }}"
                                               class="h-4 w-4 text-[#D4AF37] focus:ring-[#D4AF37]">
                                        <span class="text-xs sm:text-sm font-semibold text-slate-100">
                                            <strong class="uppercase text-[#F4D57B] mr-1">{{ $optKey }}.</strong> {{ $optText }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div class="flex items-center justify-end pt-2">
                        <button type="submit"
                                class="px-8 py-4 rounded-2xl font-extrabold text-sm text-[#041428] shadow-xl transition hover:brightness-110"
                                style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%);">
                            Submit Kuis & Lihat Nilai Otomatis
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </main>
</body>
</html>
