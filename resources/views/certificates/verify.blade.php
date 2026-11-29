@php
    /** @var \App\Services\SiteSettingService $siteSettings */
    $siteSettings = app(\App\Services\SiteSettingService::class);
    $brandName = (string) $siteSettings->get('brand_name', 'My MIQANS');
    $brandTagline = (string) $siteSettings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna");
    $logoUrl = $siteSettings->logoWhiteUrl();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Sertifikat {{ $searchedNumber }} — {{ $brandName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#041428] text-white flex flex-col justify-between antialiased">
    {{-- Header --}}
    <header class="border-b border-[#D4AF37]/30 bg-[#061E3A] shadow-lg">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-11 w-auto">
                <div>
                    <div class="text-sm font-extrabold text-white">{{ $brandName }}</div>
                    <div class="text-[11px] uppercase tracking-widest text-[#F4D57B]">{{ $brandTagline }}</div>
                </div>
            </a>

            <a href="{{ url('/') }}"
               class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-bold text-white transition">
                Ke Beranda Utama
            </a>
        </div>
    </header>

    {{-- Main Verification Card --}}
    <main class="max-w-2xl w-full mx-auto px-4 py-12">
        <div class="rounded-3xl border-2 p-6 sm:p-10 shadow-2xl space-y-6"
             style="background: linear-gradient(135deg, #061E3A 0%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">

            @if ($verified && $certificate)
                <div class="flex flex-col items-center text-center space-y-3 border-b border-white/15 pb-6">
                    <div class="h-16 w-16 rounded-full bg-emerald-500/20 border-2 border-emerald-400 flex items-center justify-center text-3xl text-emerald-300 font-extrabold">
                        ✓
                    </div>
                    <span class="px-4 py-1 rounded-full text-xs font-extrabold uppercase tracking-widest bg-emerald-500/20 text-emerald-300 border border-emerald-400/40">
                        Terverifikasi Asli
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white">E-Sertifikat Resmi {{ $brandName }}</h1>
                    <p class="text-xs text-slate-300">Sertifikat ini terdaftar secara sah di pangkalan data akademik {{ $brandTagline }}.</p>
                </div>

                <div class="space-y-3 text-sm">
                    <div class="flex flex-col sm:flex-row sm:justify-between p-3.5 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-slate-400 text-xs uppercase tracking-wider">Nomor Sertifikat</span>
                        <span class="font-mono font-extrabold text-[#F4D57B]">{{ $certificate->certificate_number }}</span>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:justify-between p-3.5 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-slate-400 text-xs uppercase tracking-wider">Nama Pemilik</span>
                        <span class="font-extrabold text-white">{{ $certificate->user?->name }}</span>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:justify-between p-3.5 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-slate-400 text-xs uppercase tracking-wider">Nomor Induk MIQANS (NIM)</span>
                        <span class="font-mono font-bold text-[#F4D57B]">{{ $certificate->user?->nim ?? '-' }}</span>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:justify-between p-3.5 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-slate-400 text-xs uppercase tracking-wider">Program / Batch</span>
                        <span class="font-bold text-white text-right">
                            {{ $certificate->product?->name }}
                            @if ($certificate->batch)
                                — {{ $certificate->batch->name }}
                            @endif
                        </span>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:justify-between p-3.5 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-slate-400 text-xs uppercase tracking-wider">Predikat Kelulusan</span>
                        <span class="px-3 py-0.5 rounded-full text-xs font-extrabold uppercase bg-[#D4AF37] text-[#041428]">
                            {{ $certificate->predicate }} (Nilai: {{ number_format((float) $certificate->final_score, 1) }})
                        </span>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:justify-between p-3.5 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-slate-400 text-xs uppercase tracking-wider">Tanggal Diterbitkan</span>
                        <span class="font-semibold text-slate-200">{{ $certificate->issued_at?->format('d F Y') }}</span>
                    </div>
                </div>
            @else
                <div class="flex flex-col items-center text-center space-y-4 py-6">
                    <div class="h-16 w-16 rounded-full bg-rose-500/20 border-2 border-rose-400 flex items-center justify-center text-3xl text-rose-300 font-extrabold">
                        ✕
                    </div>
                    <span class="px-4 py-1 rounded-full text-xs font-extrabold uppercase tracking-widest bg-rose-500/20 text-rose-300 border border-rose-400/40">
                        Sertifikat Tidak Ditemukan
                    </span>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-white">Nomor Sertifikat Tidak Terdaftar</h1>
                    <p class="text-xs text-slate-300 max-w-md leading-relaxed">
                        Nomor sertifikat <strong class="font-mono text-[#F4D57B]">{{ $searchedNumber }}</strong> tidak ditemukan dalam pangkalan data resmi {{ $brandName }}. Pastikan penulisan nomor sertifikat sudah benar.
                    </p>
                </div>
            @endif
        </div>
    </main>

    <footer class="py-6 text-center text-xs text-slate-400 border-t border-white/10">
        © {{ date('Y') }} {{ $brandTagline }} ({{ $brandName }}). Sistem Verifikasi Sertifikat Digital Resmi.
    </footer>
</body>
</html>
