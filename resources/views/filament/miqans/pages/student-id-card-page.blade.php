@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    /** @var \App\Services\NimGeneratorService $nimService */
    $nimService = app(\App\Services\NimGeneratorService::class);
    $nimService->ensureAssigned($user);

    /** @var \App\Services\SiteSettingService $siteSettings */
    $siteSettings = app(\App\Services\SiteSettingService::class);
    $brandName = (string) $siteSettings->get('brand_name', 'My MIQANS');
    $brandTagline = (string) $siteSettings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna");
    $logoUrl = $siteSettings->logoWhiteUrl();

    $activeEnrollment = $user->enrollments()->with(['batch', 'product'])->latest('enrolled_at')->first();
    $batchLabel = $activeEnrollment?->batch?->name ?? ($activeEnrollment?->product?->name ?? 'Member MIQANS');
    $memberStatus = ($activeEnrollment && $activeEnrollment->status === 'graduated') ? 'Alumni MIQANS' : 'MIQANS Aktif';

    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');

    $qrSvg = $nimService->renderSvgQr((string) $user->member_qr_token);
@endphp

<x-filament-panels::page>
    <style>
        @media print {
            body * {
                visibility: hidden !important;
            }
            #miqans-printable-card,
            #miqans-printable-card * {
                visibility: visible !important;
            }
            #miqans-printable-card {
                position: fixed !important;
                left: 50% !important;
                top: 25mm !important;
                transform: translateX(-50%) !important;
                width: 105mm !important;
                box-shadow: none !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>

    <div class="space-y-8">
        {{-- Top Action Bar --}}
        <div class="no-print flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4 shadow-sm">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Kartu Identitas Digital Resmi MIQANS</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Tunjukkan QR Code pada kartu ini kepada Protokoler saat menghadiri kelas atau event offline MIQA.</p>
            </div>
            <div class="flex items-center gap-3">
                <button type="button"
                        onclick="window.print()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-xs shadow-md transition hover:brightness-110"
                        style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak / Simpan Kartu (Print/PDF)</span>
                </button>
            </div>
        </div>

        {{-- Digital Student ID Card Preview --}}
        <div class="flex justify-center">
            <div id="miqans-printable-card"
                 class="relative w-full max-w-xl overflow-hidden rounded-3xl border-2 shadow-2xl text-white"
                 style="background: linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E5C 100%); border-color: rgba(212, 175, 55, 0.65);">

                {{-- Decorative Gold Header Bar --}}
                <div class="h-2.5 w-full" style="background: linear-gradient(90deg, #C89B2B 0%, #F4D57B 50%, #D4AF37 100%);"></div>

                <div class="p-6 sm:p-8 space-y-6">
                    {{-- Header: Brand Logo + Status Badge --}}
                    <div class="flex items-center justify-between gap-4 border-b border-white/15 pb-4">
                        <div class="flex items-center gap-3">
                            <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-11 w-auto drop-shadow">
                            <div>
                                <div class="text-base font-extrabold tracking-tight text-white">{{ $brandName }}</div>
                                <div class="text-[11px] font-medium uppercase tracking-widest" style="color: #F4D57B;">{{ $brandTagline }}</div>
                            </div>
                        </div>

                        <span class="px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider border"
                              style="background-color: rgba(212, 175, 55, 0.18); color: #F4D57B; border-color: rgba(212, 175, 55, 0.5);">
                            {{ $memberStatus }}
                        </span>
                    </div>

                    {{-- Body: Avatar, Student Details, and QR Code --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 items-center">
                        {{-- Left: Photo & Identity --}}
                        <div class="sm:col-span-8 flex items-center gap-4">
                            @if ($user->avatarUrl())
                                <img src="{{ $user->avatarUrl() }}"
                                     alt="{{ $user->name }}"
                                     class="h-20 w-20 sm:h-24 sm:w-24 rounded-2xl object-cover border-2 shadow-lg shrink-0"
                                     style="border-color: #D4AF37;">
                            @else
                                <div class="h-20 w-20 sm:h-24 sm:w-24 rounded-2xl flex items-center justify-center text-2xl font-extrabold border-2 shadow-lg shrink-0"
                                     style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 100%); color: #041428; border-color: #F4D57B;">
                                    {{ $initials ?: 'MQ' }}
                                </div>
                            @endif

                            <div class="space-y-1.5 min-w-0">
                                <div class="text-[11px] uppercase tracking-widest text-slate-300 font-semibold">Nama Peserta / Murid</div>
                                <div class="text-lg sm:text-xl font-extrabold text-white truncate">{{ $user->name }}</div>

                                <div class="pt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                                    <div>
                                        <span class="text-slate-400">NIM:</span>
                                        <span class="font-mono font-extrabold tracking-wider" style="color: #F4D57B;">{{ $user->nim }}</span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400">Program:</span>
                                        <span class="font-bold text-white">{{ $batchLabel }}</span>
                                    </div>
                                </div>

                                @if ($user->phone)
                                    <div class="text-xs text-slate-300">
                                        <span class="text-slate-400">Kontak:</span> {{ $user->phone }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Right: Pure SVG QR Code --}}
                        <div class="sm:col-span-4 flex flex-col items-center justify-center">
                            <div class="p-2.5 bg-white rounded-2xl shadow-lg border-2" style="border-color: #D4AF37;">
                                <div class="w-28 h-28 flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                                    {!! $qrSvg !!}
                                </div>
                            </div>
                            <span class="mt-1.5 font-mono text-[10px] tracking-widest text-slate-300">{{ $user->nim }}</span>
                        </div>
                    </div>

                    {{-- Footer Strip --}}
                    <div class="pt-4 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-300">
                        <span>Kartu Identitas Digital Resmi — {{ $brandName }}</span>
                        <span class="font-mono text-[10px] opacity-80">ID: {{ $user->member_qr_token }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Profile & Photo Update Form --}}
        <div class="no-print">
            <form wire:submit="saveProfile" class="space-y-4">
                {{ $this->form }}

                <div class="flex justify-end">
                    <x-filament::button type="submit" color="primary">
                        Simpan Foto & Profil Kartu
                    </x-filament::button>
                </div>
            </form>
        </div>
    </div>
</x-filament-panels::page>
