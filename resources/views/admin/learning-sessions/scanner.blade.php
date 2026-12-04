@php
    /** @var \App\Services\SiteSettingService $siteSettings */
    $siteSettings = app(\App\Services\SiteSettingService::class);
    $brandName = (string) $siteSettings->get('brand_name', 'My MIQANS');
    $logoUrl = $siteSettings->logoWhiteUrl();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Scanner Absensi QR — {{ $session->title }} ({{ $brandName }})</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
</head>
<body class="min-h-screen bg-[#041428] text-white antialiased">
    {{-- Top Header --}}
    <header class="border-b border-[#D4AF37]/30 bg-[#061E3A] shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-11 w-auto">
                <div>
                    <div class="text-xs font-bold uppercase tracking-widest text-[#F4D57B]">Scanner Absensi QR Protokoler</div>
                    <h1 class="text-base sm:text-lg font-extrabold text-white truncate max-w-xl">{{ $session->title }}</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ url('/admin/learning-sessions') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-bold text-white transition">
                    ← Kembali ke Sesi Belajar
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if (session('success'))
            <div class="mb-6 rounded-2xl bg-emerald-500/20 border border-emerald-400/50 p-4 text-emerald-200 text-sm font-bold">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-2xl bg-rose-500/20 border border-rose-400/50 p-4 text-rose-200 text-sm font-bold">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Left Column: Camera QR Scanner + Manual NIM/QR Input --}}
            <div class="lg:col-span-7 space-y-6">
                {{-- Status Notification Banner --}}
                <div id="scan-feedback-banner" class="hidden rounded-2xl p-4 border text-sm font-bold transition-all"></div>

                {{-- Camera Box --}}
                <div class="rounded-3xl border-2 border-[#D4AF37]/40 bg-[#061E3A] p-6 shadow-2xl space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-extrabold text-white">Kamera Pemindai Kartu Digital MIQANS</h2>
                            <p class="text-xs text-slate-300">Arahkan QR Code pada Kartu MIQANS peserta ke kamera di bawah ini.</p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-[#D4AF37]/20 text-[#F4D57B] border border-[#D4AF37]/40">
                            {{ $session->batch?->name ?? ($session->product?->name ?? 'Sesi Aktif') }}
                        </span>
                    </div>

                    <div id="qr-reader" class="w-full overflow-hidden rounded-2xl bg-slate-950 border border-white/10 min-h-[280px] flex items-center justify-center text-xs text-slate-400">
                        Memuat kamera pemindai QR...
                    </div>
                </div>

                {{-- Fallback Manual NIM / QR Token Form --}}
                <div class="rounded-3xl border border-white/15 bg-[#061E3A]/90 p-6 shadow-xl">
                    <h3 class="text-sm font-extrabold text-[#F4D57B] uppercase tracking-wider mb-1">Input Manual NIM / Kode QR</h3>
                    <p class="text-xs text-slate-300 mb-4">Gunakan kolom ini jika menggunakan barcode scanner USB atau ketik Nomor Induk MIQANS (contoh: <code class="text-[#F4D57B]">MQ-2026-0001</code>).</p>

                    <form id="manual-scan-form" method="POST" action="{{ route('admin.learning-sessions.scan.checkin', $session) }}" class="space-y-3">
                        @csrf
                        @if (($session->attendance_mode ?? 'per_meeting') === 'per_material' && $session->materials->isNotEmpty())
                            <div>
                                <label class="block text-xs font-bold text-[#F4D57B] mb-1">Pilih Materi / Pelajaran yang Sedang Berlangsung:</label>
                                <select name="learning_material_id" id="scanner-material-select"
                                        class="w-full rounded-xl bg-slate-900/90 border border-[#D4AF37]/40 px-4 py-2.5 text-sm text-white focus:outline-none focus:border-[#D4AF37]">
                                    @foreach ($session->materials as $mat)
                                        <option value="{{ $mat->id }}" {{ ($selectedMaterialId ?? null) === $mat->id ? 'selected' : '' }}>
                                            {{ $mat->title }} {{ $mat->mentor ? '— Mentor: ' . $mat->mentor->name : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="flex flex-col sm:flex-row gap-3">
                            <input type="text"
                                   id="manual-identifier-input"
                                   name="identifier"
                                   placeholder="Ketik NIM (MQ-2026-0001) atau scan token QR..."
                                   required
                                   autofocus
                                   class="flex-1 rounded-xl bg-slate-900/90 border border-white/20 px-4 py-3 text-sm text-white placeholder-slate-400 focus:outline-none focus:border-[#D4AF37]">
                            <button type="submit"
                                    class="px-6 py-3 rounded-xl font-extrabold text-sm text-[#041428] shadow-lg transition hover:brightness-110"
                                    style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%);">
                                Catat Hadir
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Right Column: Live Recently Checked-In List --}}
            <div class="lg:col-span-5 rounded-3xl border border-white/15 bg-[#061E3A] p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-white/10 pb-3">
                    <div>
                        <h2 class="text-base font-extrabold text-white">Baru Saja Hadir</h2>
                        <p class="text-xs text-slate-400">Daftar kehadiran real-time pada sesi ini</p>
                    </div>
                    <span id="attendance-counter" class="px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-400/40">
                        {{ $recentAttendances->count() }} Hadir
                    </span>
                </div>

                <div id="recent-attendances-list" class="space-y-2.5 max-h-[540px] overflow-y-auto pr-1">
                    @forelse ($recentAttendances as $att)
                        <div class="flex items-center justify-between p-3.5 rounded-2xl bg-white/5 border border-white/10" data-student-id="{{ $att->user_id }}">
                            <div>
                                <div class="text-sm font-bold text-white">{{ $att->user?->name ?? 'Peserta' }}</div>
                                <div class="text-xs font-mono text-[#F4D57B]">{{ $att->user?->nim ?? '-' }}</div>
                            </div>
                            <div class="text-right">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                    HADIR
                                </span>
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ ($att->checked_in_at ?? $att->updated_at)?->format('H:i') }} WIB</div>
                            </div>
                        </div>
                    @empty
                        <div id="empty-attendance-placeholder" class="py-12 text-center text-xs text-slate-400">
                            Belum ada peserta yang di-scan pada sesi ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const endpoint = @json(route('admin.learning-sessions.scan.checkin', $session));
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const banner = document.getElementById('scan-feedback-banner');
            const listEl = document.getElementById('recent-attendances-list');
            const counterEl = document.getElementById('attendance-counter');
            const manualForm = document.getElementById('manual-scan-form');
            const manualInput = document.getElementById('manual-identifier-input');
            let isProcessing = false;
            let lastScannedCode = null;
            let lastScannedAt = 0;

            function showFeedback(ok, message, isDuplicate) {
                banner.classList.remove('hidden', 'bg-emerald-500/20', 'border-emerald-400/50', 'text-emerald-200', 'bg-amber-500/20', 'border-amber-400/50', 'text-amber-200', 'bg-rose-500/20', 'border-rose-400/50', 'text-rose-200');
                if (!ok) {
                    banner.classList.add('bg-rose-500/20', 'border-rose-400/50', 'text-rose-200');
                } else if (isDuplicate) {
                    banner.classList.add('bg-amber-500/20', 'border-amber-400/50', 'text-amber-200');
                } else {
                    banner.classList.add('bg-emerald-500/20', 'border-emerald-400/50', 'text-emerald-200');
                }
                banner.textContent = message;
            }

            function prependStudentRow(student) {
                const emptyEl = document.getElementById('empty-attendance-placeholder');
                if (emptyEl) {
                    emptyEl.remove();
                }

                const existingRow = listEl.querySelector(`[data-student-id="${student.id}"]`);
                if (existingRow) {
                    listEl.prepend(existingRow);
                    return;
                }

                const row = document.createElement('div');
                row.className = 'flex items-center justify-between p-3.5 rounded-2xl bg-emerald-500/15 border border-emerald-400/40 transition';
                row.setAttribute('data-student-id', student.id);
                row.innerHTML = `
                    <div>
                        <div class="text-sm font-bold text-white">${student.name}</div>
                        <div class="text-xs font-mono text-[#F4D57B]">${student.nim || '-'}</div>
                    </div>
                    <div class="text-right">
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                            HADIR
                        </span>
                        <div class="text-[11px] text-slate-300 mt-0.5">${student.checked_in_at} WIB</div>
                    </div>
                `;
                listEl.prepend(row);

                const totalRows = listEl.querySelectorAll('[data-student-id]').length;
                counterEl.textContent = `${totalRows} Hadir`;
            }

            async function submitIdentifier(identifier) {
                if (!identifier || isProcessing) return;
                isProcessing = true;

                try {
                    const response = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ identifier: identifier }),
                    });

                    const data = await response.json();
                    showFeedback(Boolean(data.ok), data.message || 'Selesai', Boolean(data.duplicate));

                    if (data.ok && data.student) {
                        prependStudentRow(data.student);
                    }
                } catch (err) {
                    showFeedback(false, 'Terjadi kesalahan koneksi saat memproses absensi.', false);
                } finally {
                    isProcessing = false;
                }
            }

            manualForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const val = manualInput.value.trim();
                if (val) {
                    submitIdentifier(val);
                    manualInput.value = '';
                    manualInput.focus();
                }
            });

            // Initialize html5-qrcode if camera is available in browser
            window.addEventListener('load', function () {
                if (typeof Html5QrcodeScanner !== 'undefined') {
                    try {
                        const scanner = new Html5QrcodeScanner('qr-reader', {
                            fps: 10,
                            qrbox: { width: 240, height: 240 },
                            rememberLastUsedCamera: true,
                        }, false);

                        scanner.render(function (decodedText) {
                            const now = Date.now();
                            if (decodedText === lastScannedCode && (now - lastScannedAt) < 3500) {
                                return;
                            }
                            lastScannedCode = decodedText;
                            lastScannedAt = now;
                            submitIdentifier(decodedText);
                        }, function () {});
                    } catch (e) {}
                }
            });
        });
    </script>
</body>
</html>
