@php
    $checkinUrl = route('miqans.attendance.qr-checkin', ['token' => $session->attendance_token]);
    $qrSvg = app(\App\Services\NimGeneratorService::class)->renderSvgQr($checkinUrl);
@endphp

<div class="p-4 sm:p-6 text-center space-y-6 rounded-3xl text-white"
     style="background: linear-gradient(135deg, #041428 0%, #061E3A 60%, #0A2E5C 100%);">
    <div class="space-y-1">
        <span class="inline-block px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-widest border"
              style="background-color: rgba(212, 175, 55, 0.18); color: #F4D57B; border-color: rgba(212, 175, 55, 0.45);">
            {{ $session->batch?->name ?? ($session->product?->name ?? 'Sesi Pembelajaran MIQA') }}
        </span>
        <h3 class="text-xl sm:text-2xl font-extrabold text-white">{{ $session->title }}</h3>
        <p class="text-xs text-slate-300">Scan QR Code di bawah ini menggunakan kamera HP Anda untuk mencatat kehadiran otomatis.</p>
    </div>

    <div class="flex justify-center">
        <div class="p-4 bg-white rounded-3xl shadow-2xl border-4" style="border-color: #D4AF37;">
            <div class="w-64 h-64 sm:w-72 sm:h-72 flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                {!! $qrSvg !!}
            </div>
        </div>
    </div>

    <div class="space-y-1">
        <div class="text-xs uppercase tracking-widest text-slate-300">Atau Masukkan Kode Token 6 Karakter di Portal MIQANS:</div>
        <div class="inline-block px-6 py-2.5 rounded-2xl font-mono text-2xl sm:text-3xl font-extrabold tracking-widest border-2"
             style="background-color: rgba(255, 255, 255, 0.08); color: #F4D57B; border-color: #D4AF37;">
            {{ $session->attendance_token }}
        </div>
        <div class="pt-2 text-[11px] font-mono text-slate-400 break-all">
            {{ $checkinUrl }}
        </div>
    </div>
</div>
