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
    <title>{{ $title }} — {{ $brandName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#041428] text-white flex flex-col justify-center items-center p-4 antialiased">
    <div class="w-full max-w-lg rounded-3xl border-2 p-6 sm:p-8 shadow-2xl text-center space-y-6"
         style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.6);">

        <div class="flex flex-col items-center gap-2">
            <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-12 w-auto">
            <span class="text-xs font-bold uppercase tracking-widest text-[#F4D57B]">Sistem Absensi Digital {{ $brandName }}</span>
        </div>

        @if ($success)
            <div class="mx-auto h-16 w-16 rounded-full bg-emerald-500/20 border-2 border-emerald-400 flex items-center justify-center text-3xl text-emerald-300 font-extrabold">
                ✓
            </div>
        @else
            <div class="mx-auto h-16 w-16 rounded-full bg-rose-500/20 border-2 border-rose-400 flex items-center justify-center text-3xl text-rose-300 font-extrabold">
                !
            </div>
        @endif

        <div class="space-y-2">
            <h1 class="text-2xl font-extrabold text-white">{{ $title }}</h1>
            <p class="text-sm text-slate-300 leading-relaxed">{{ $message }}</p>
        </div>

        @if ($user)
            <div class="rounded-2xl bg-white/5 border border-white/10 p-4 text-left text-xs space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-slate-400">Nama Peserta:</span>
                    <span class="font-bold text-white">{{ $user->name }}</span>
                </div>
                @if ($user->nim)
                    <div class="flex justify-between">
                        <span class="text-slate-400">NIM:</span>
                        <span class="font-mono font-bold text-[#F4D57B]">{{ $user->nim }}</span>
                    </div>
                @endif
                @if ($session)
                    <div class="flex justify-between">
                        <span class="text-slate-400">Sesi Kelas:</span>
                        <span class="font-bold text-white text-right">{{ $session->title }}</span>
                    </div>
                @endif
            </div>
        @endif

        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ url('/miqans') }}"
               class="inline-flex items-center justify-center px-6 py-3 rounded-xl font-extrabold text-xs text-[#041428] shadow-lg transition hover:brightness-110"
               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%);">
                Kembali ke Portal MIQANS
            </a>
            <a href="{{ url('/miqans/student-id-card') }}"
               class="inline-flex items-center justify-center px-5 py-3 rounded-xl font-bold text-xs bg-white/10 hover:bg-white/20 text-white border border-white/15 transition">
                Lihat Kartu MIQANS
            </a>
        </div>
    </div>
</body>
</html>
