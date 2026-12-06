<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $currentMaterial->title }} — {{ $enrollment->product?->name ?? 'My MIQANS' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>
<body class="h-full bg-slate-50 text-slate-900 antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Mobile Top Bar --}}
        <div class="lg:hidden sticky top-0 z-30 flex items-center justify-between gap-3 px-4 py-3 bg-[#061E3A] text-white border-b border-[#D4AF37]/40 shadow">
            <button type="button" @click="sidebarOpen = true"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-extrabold bg-white/10 text-[#F4D57B] border border-[#D4AF37]/40">
                <span>☰ Kurikulum ({{ $progressPercentage }}%)</span>
            </button>
            <a href="{{ $overviewUrl }}" class="text-xs font-bold text-slate-200 hover:text-[#F4D57B]">
                ← Ringkasan
            </a>
        </div>

        {{-- Mobile Drawer Backdrop --}}
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
             class="fixed inset-0 z-40 bg-black/60 lg:hidden" style="display: none;"></div>

        {{-- Left Sidebar: Course Outline (~300px desktop, drawer on mobile) --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 lg:z-20 h-screen w-[300px] shrink-0 bg-[#041428] text-white border-r border-[#D4AF37]/25 flex flex-col transition-transform duration-200 ease-out">
            {{-- Sidebar Header --}}
            <div class="p-5 border-b border-white/10 space-y-3"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 100%);">
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ $overviewUrl }}"
                       class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#F4D57B] hover:underline">
                        <span>← Kembali ke Ringkasan Kelas</span>
                    </a>
                    <button type="button" @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white text-sm font-bold">✕</button>
                </div>

                <h1 class="text-sm font-extrabold text-white leading-snug line-clamp-2">
                    {{ $enrollment->product?->name }}
                </h1>

                {{-- Mini Progress Bar --}}
                <div class="space-y-1.5 pt-1">
                    <div class="flex items-center justify-between text-[11px] font-bold">
                        <span class="{{ $progressPercentage >= 100 ? 'text-emerald-400' : 'text-[#F4D57B]' }}">
                            {{ $progressPercentage }}% Selesai
                        </span>
                        <span class="text-slate-400">{{ $completedCount }}/{{ $totalMaterials }} Materi</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-white/10 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-300"
                             style="width: {{ $progressPercentage }}%; background: {{ $progressPercentage >= 100 ? '#10B981' : 'linear-gradient(90deg, #D4AF37 0%, #F4D57B 100%)' }};">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Scrollable Curriculum List --}}
            <div class="flex-1 overflow-y-auto p-3 space-y-4">
                @foreach ($sessions as $sIdx => $session)
                    <div class="space-y-1.5">
                        <div class="px-2.5 py-1.5">
                            <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#D4AF37]">
                                Modul {{ $sIdx + 1 }}
                            </span>
                            <p class="text-xs font-extrabold text-slate-100 leading-snug">
                                {{ $session->title }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            @foreach ($session->materials as $mat)
                                @php
                                    $isActive = ($mat->id === $currentMaterial->id);
                                    $isDone = in_array($mat->id, $completedMaterialIds, true);
                                @endphp
                                <a href="{{ route('miqans.learn', ['enrollment' => $enrollment, 'material' => $mat->id]) }}"
                                   class="flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl text-xs transition border-l-4 {{ $isActive ? 'bg-white/15 border-[#D4AF37] text-white font-extrabold shadow-sm' : 'border-transparent text-slate-300 hover:bg-white/5 hover:text-white font-medium' }}">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="shrink-0 text-[11px] opacity-80">
                                            @if ($mat->type === 'video') ▶
                                            @elseif ($mat->type === 'pdf') 📄
                                            @elseif ($mat->type === 'link') 🔗
                                            @else 📝
                                            @endif
                                        </span>
                                        <span class="truncate">{{ $mat->title }}</span>
                                    </div>

                                    @if ($isDone)
                                        <span class="w-5 h-5 rounded-full bg-emerald-500 text-white inline-flex items-center justify-center text-[10px] font-extrabold shrink-0" title="Selesai">
                                            ✓
                                        </span>
                                    @else
                                        <span class="w-5 h-5 rounded-full border-2 {{ $isActive ? 'border-[#F4D57B]' : 'border-slate-600' }} shrink-0"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- Optional Quiz Evaluation Links --}}
                @if ($exams->isNotEmpty())
                    <div class="pt-3 border-t border-white/10 space-y-1.5">
                        <span class="block px-2.5 text-[10px] font-extrabold uppercase tracking-wider text-[#F4D57B]">
                            Kuis Evaluasi
                        </span>
                        @foreach ($exams as $exam)
                            @php
                                $grade = $exam->studentGrades->first();
                                $passed = $grade && (float) $grade->score >= (float) ($exam->passing_score ?? 70);
                            @endphp
                            <a href="{{ route('miqans.exams.quiz.show', $exam) }}"
                               class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs font-bold bg-white/5 hover:bg-white/10 text-[#F4D57B] border border-[#D4AF37]/30 transition">
                                <span class="truncate">📝 {{ $exam->title }}</span>
                                @if ($passed)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] bg-emerald-500 text-white shrink-0">Lulus</span>
                                @else
                                    <span class="text-[10px] text-slate-300 shrink-0">Mulai →</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif

                {{-- Certificate Shortcut in Sidebar if Issued --}}
                @if ($enrollment->certificate)
                    <div class="pt-3 border-t border-white/10">
                        <a href="{{ route('miqans.certificates.download', $enrollment->certificate) }}"
                           class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                           style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                            <span>🏆 Unduh E-Sertifikat (PDF)</span>
                        </a>
                    </div>
                @endif
            </div>
        </aside>

        {{-- Right Main Stage: Clean White Focus Area --}}
        <main class="flex-1 min-w-0 bg-white flex flex-col">
            {{-- Top Lesson Navigation Bar --}}
            <header class="sticky top-0 z-10 bg-white/95 backdrop-blur border-b border-slate-200 px-5 sm:px-8 py-4">
                <div class="max-w-4xl mx-auto flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <nav class="text-[11px] font-semibold text-slate-500 truncate">
                            <span>{{ $enrollment->product?->name }}</span>
                            <span class="mx-1.5 text-slate-300">›</span>
                            <span>{{ $currentSession?->title ?? 'Kurikulum' }}</span>
                            <span class="mx-1.5 text-slate-300">›</span>
                            <span class="text-[#061E3A] font-bold">{{ $currentMaterial->title }}</span>
                        </nav>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                                MATERI {{ $currentPosition }} DARI {{ $totalMaterials }}
                            </span>
                            @if ($isCurrentCompleted)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                                    ✓ Selesai
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-900">
                                    Sedang Dipelajari
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($prevMaterial)
                            <a href="{{ route('miqans.learn', ['enrollment' => $enrollment, 'material' => $prevMaterial->id]) }}"
                               class="px-3.5 py-2 rounded-xl text-xs font-bold border border-slate-200 text-slate-700 hover:border-[#061E3A] hover:text-[#061E3A] transition">
                                &lt; Sebelumnya
                            </a>
                        @endif

                        @if ($nextMaterial)
                            <a href="{{ route('miqans.learn', ['enrollment' => $enrollment, 'material' => $nextMaterial->id]) }}"
                               class="px-3.5 py-2 rounded-xl text-xs font-bold bg-[#061E3A] text-[#F4D57B] hover:bg-[#08264A] transition">
                                Selanjutnya &gt;
                            </a>
                        @endif
                    </div>
                </div>
            </header>

            {{-- Lesson Content Stage --}}
            <div class="flex-1 px-5 sm:px-8 py-8">
                <div class="max-w-4xl mx-auto space-y-6">
                    @if (session('success'))
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-bold text-emerald-800 flex flex-wrap items-center justify-between gap-3">
                            <span>✓ {{ session('success') }}</span>
                            @if ($enrollment->certificate)
                                <a href="{{ route('miqans.certificates.download', $enrollment->certificate) }}"
                                   class="px-4 py-2 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110"
                                   style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                    🏆 Unduh E-Sertifikat (PDF)
                                </a>
                            @endif
                        </div>
                    @endif

                    {{-- Celebration Banner when 100% & Certificate Issued --}}
                    @if ($progressPercentage >= 100 && $enrollment->certificate)
                        <div class="rounded-2xl border-2 p-6 text-white shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                             style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.7);">
                            <div class="space-y-1">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#D4AF37] text-[#041428]">
                                    🎉 Selamat! 100% Selesai
                                </span>
                                <h2 class="text-lg font-extrabold text-white">E-Sertifikat Kelulusan Anda Telah Terbit!</h2>
                                <p class="text-xs text-slate-300">
                                    Nomor Sertifikat: <strong class="font-mono text-[#F4D57B]">{{ $enrollment->certificate->certificate_number }}</strong>
                                </p>
                            </div>
                            <a href="{{ route('miqans.certificates.download', $enrollment->certificate) }}"
                               class="px-5 py-3 rounded-xl text-xs sm:text-sm font-extrabold shadow-md transition hover:brightness-110 shrink-0"
                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                🏆 Unduh E-Sertifikat (PDF)
                            </a>
                        </div>
                    @endif

                    {{-- Lesson Title --}}
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#061E3A] tracking-tight">
                            {{ $currentMaterial->title }}
                        </h2>
                    </div>

                    {{-- Primary Media / Content Viewer --}}
                    @if ($currentMaterial->type === 'video')
                        @if ($videoSource === 'upload' && filled($videoFileUrl))
                            <div class="relative w-full aspect-video min-h-[340px] rounded-2xl overflow-hidden shadow-lg border border-slate-200 bg-black">
                                <video controls controlsList="nodownload" class="w-full h-full object-contain bg-black">
                                    <source src="{{ $videoFileUrl }}" type="video/mp4">
                                    Browser Anda tidak mendukung pemutar video HTML5.
                                </video>
                            </div>
                        @elseif ($videoSource === 'embed' && filled($videoEmbedCode))
                            <div class="relative w-full aspect-video min-h-[340px] rounded-2xl overflow-hidden shadow-lg border border-slate-200 bg-black [&_iframe]:w-full [&_iframe]:h-full [&_iframe]:border-0">
                                {!! $videoEmbedCode !!}
                            </div>
                        @elseif ($embedUrl)
                            <div class="relative w-full aspect-video min-h-[340px] rounded-2xl overflow-hidden shadow-lg border border-slate-200 bg-black">
                                <iframe src="{{ $embedUrl }}"
                                        title="{{ $currentMaterial->title }}"
                                        class="absolute inset-0 w-full h-full"
                                        frameborder="0"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                        allowfullscreen></iframe>
                            </div>
                        @elseif (filled($currentMaterial->content_url))
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6 flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <p class="text-sm font-extrabold text-[#061E3A]">▶ Tautan Video Pembelajaran</p>
                                    <p class="text-xs text-slate-500 mt-0.5 break-all">{{ $currentMaterial->content_url }}</p>
                                </div>
                                <a href="{{ $currentMaterial->content_url }}" target="_blank" rel="noopener noreferrer"
                                   class="px-5 py-2.5 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#08264A] transition">
                                    Buka Video ↗
                                </a>
                            </div>
                        @else
                            <div class="rounded-2xl border-2 border-dashed border-amber-300 bg-amber-50/70 p-8 text-center space-y-2">
                                <p class="text-base font-extrabold text-[#061E3A]">🎬 Video Pembelajaran Belum Tersedia</p>
                                <p class="text-xs sm:text-sm text-slate-600 max-w-lg mx-auto">
                                    URL atau file video untuk materi ini belum ditambahkan oleh Instruktur/Admin. Silakan pelajari catatan materi di bawah atau hubungi Admin MIQA.
                                </p>
                            </div>
                        @endif
                    @elseif ($currentMaterial->type === 'pdf')
                        @if (filled($pdfUrl))
                            <div class="space-y-3">
                                <div class="w-full h-[540px] rounded-2xl overflow-hidden border border-slate-200 shadow-sm bg-slate-100">
                                    <iframe src="{{ $pdfUrl }}" class="w-full h-full" title="{{ $currentMaterial->title }}"></iframe>
                                </div>
                                <div class="flex justify-end">
                                    <a href="{{ $pdfUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-extrabold bg-[#061E3A] text-[#F4D57B] hover:bg-[#08264A] transition">
                                        📥 Unduh / Buka Dokumen PDF ↗
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 p-8 text-center">
                                <p class="text-sm font-bold text-slate-600">📄 File PDF untuk materi ini belum diunggah.</p>
                            </div>
                        @endif
                    @elseif ($currentMaterial->type === 'link' && filled($currentMaterial->content_url))
                        <div class="rounded-2xl border-2 border-[#D4AF37]/40 bg-amber-50/50 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#C89B2B]">🔗 Tautan Materi / Referensi</span>
                                <p class="text-sm font-bold text-[#061E3A] break-all">{{ $currentMaterial->content_url }}</p>
                            </div>
                            <a href="{{ $currentMaterial->content_url }}" target="_blank" rel="noopener noreferrer"
                               class="px-5 py-3 rounded-xl text-xs font-extrabold shadow transition hover:brightness-110 shrink-0"
                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                Buka Tautan di Tab Baru ↗
                            </a>
                        </div>
                    @endif

                    {{-- Text / Notes Body --}}
                    @if (filled($currentMaterial->body))
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm prose prose-slate max-w-none leading-relaxed">
                            {!! $currentMaterial->body !!}
                        </div>
                    @endif

                    {{-- Bottom Action Bar: Mark Complete & Continue --}}
                    <div class="pt-6 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <p class="text-xs text-slate-500">
                            Klik <strong>Tandai Selesai</strong> untuk menyimpan progres belajar Anda dan lanjut ke materi berikutnya.
                        </p>

                        <form action="{{ route('miqans.learn.complete', ['enrollment' => $enrollment, 'material' => $currentMaterial->id]) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl text-sm font-extrabold shadow-md transition hover:brightness-110"
                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                <span>✓ {{ $nextMaterial ? 'Tandai Selesai & Lanjut (Mark Complete)' : 'Tandai Selesai (Mark Complete)' }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
