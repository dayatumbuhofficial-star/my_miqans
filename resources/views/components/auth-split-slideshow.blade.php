@php
    $settings = app(\App\Services\SiteSettingService::class);
    $rawSlides = $settings->array('admin_login_slides', \App\Services\SiteSettingService::defaultAdminLoginSlides());
    if ($rawSlides === []) {
        $rawSlides = \App\Services\SiteSettingService::defaultAdminLoginSlides();
    }

    $fallbackGradients = [
        'radial-gradient(circle at 20% 20%, rgba(212, 175, 55, 0.28) 0%, transparent 50%), linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E57 100%)',
        'radial-gradient(circle at 80% 25%, rgba(16, 185, 129, 0.22) 0%, transparent 50%), linear-gradient(135deg, #041428 0%, #08264A 60%, #061E3A 100%)',
        'radial-gradient(circle at 50% 80%, rgba(212, 175, 55, 0.24) 0%, transparent 55%), linear-gradient(135deg, #030F1F 0%, #061E3A 50%, #0D3564 100%)',
    ];

    $activePanelId = $panelContext ?? \Filament\Facades\Filament::getCurrentPanel()?->getId() ?? 'admin';
    $isPublicPortal = in_array($activePanelId, ['miqans', 'creator'], true);

    $normalizeSppCopy = static function (string $text): string {
        $text = str_ireplace('tagihan SPP', 'tagihan Biaya Pendidikan', $text);

        return preg_replace('/\bSPP\b/', 'Biaya Pendidikan', $text) ?? $text;
    };

    $adaptSlideCopyForPortal = static function (array $slide, int $idx) use ($activePanelId, $isPublicPortal, $normalizeSppCopy): array {
        $badge = $normalizeSppCopy((string) ($slide['badge'] ?? ''));
        $title = $normalizeSppCopy((string) ($slide['title'] ?? ''));
        $description = $normalizeSppCopy((string) ($slide['description'] ?? ''));

        if (! $isPublicPortal) {
            return [$badge, $title, $description];
        }

        $isInternalErpSlide = stripos($badge, 'INTERNAL ERP') !== false
            || stripos($title, 'Executive Command Center') !== false
            || stripos($description, 'operasional akademik, keuangan') !== false;

        $isInternalFinanceSlide = stripos($badge, 'FINANCE & ANALYTICS') !== false
            || stripos($description, 'Verifikasi pembayaran, arus kas') !== false;

        if ($activePanelId === 'creator') {
            if ($isInternalErpSlide) {
                return [
                    'PORTAL KREATOR MIQA',
                    'Bagikan Ilmu & Karya Kebaikan',
                    'Terbitkan kelas e-learning, e-book, landing page kreator, dan kelola kupon promo dalam satu ekosistem My MIQANS.',
                ];
            }
            if ($isInternalFinanceSlide) {
                return [
                    'BAGI HASIL & ANALITIK',
                    'Transparansi Penjualan & Pencairan',
                    'Pantau performa produk digital, pertumbuhan pembeli, serta pencairan bagi hasil kreator secara transparan & real-time.',
                ];
            }
        } else {
            if ($isInternalErpSlide) {
                return [
                    'PORTAL MY MIQANS',
                    'Bangun Karakter & Retorika Dakwah',
                    'Akses Intensive Class, Short Class, materi e-learning, grup komunitas eksklusif, dan sertifikat digital Anda dalam satu portal.',
                ];
            }
            if ($isInternalFinanceSlide) {
                return [
                    'TRANSAKSI & BIAYA PENDIDIKAN',
                    'Kemudahan Pembayaran & Riwayat Kelas',
                    'Pantau status pendaftaran program, jadwal Biaya Pendidikan bulanan, dan unduh invoice resmi secara praktis kapan saja.',
                ];
            }
        }

        return [$badge, $title, $description];
    };

    $slides = [];
    foreach (array_values($rawSlides) as $idx => $slide) {
        if (! is_array($slide)) {
            continue;
        }
        $imgPath = $slide['image'] ?? null;
        if (is_array($imgPath)) {
            $imgPath = reset($imgPath) ?: null;
        }

        $imageUrl = null;
        if (is_string($imgPath) && filled($imgPath)) {
            $imageUrl = (str_starts_with($imgPath, 'http://') || str_starts_with($imgPath, 'https://'))
                ? $imgPath
                : \Illuminate\Support\Facades\Storage::disk('public')->url(ltrim($imgPath, '/'));
        }

        [$resolvedBadge, $resolvedTitle, $resolvedDesc] = $adaptSlideCopyForPortal($slide, $idx);

        $slides[] = [
            'image_url' => $imageUrl,
            'badge' => $resolvedBadge,
            'title' => $resolvedTitle,
            'description' => $resolvedDesc,
            'gradient' => $fallbackGradients[$idx % count($fallbackGradients)],
        ];
    }

    if ($slides === []) {
        $slides = array_map(
            function (array $s, int $i) use ($fallbackGradients, $adaptSlideCopyForPortal): array {
                [$resolvedBadge, $resolvedTitle, $resolvedDesc] = $adaptSlideCopyForPortal($s, $i);

                return [
                    'image_url' => null,
                    'badge' => $resolvedBadge,
                    'title' => $resolvedTitle,
                    'description' => $resolvedDesc,
                    'gradient' => $fallbackGradients[$i % count($fallbackGradients)],
                ];
            },
            \App\Services\SiteSettingService::defaultAdminLoginSlides(),
            array_keys(\App\Services\SiteSettingService::defaultAdminLoginSlides())
        );
    }

    $intervalMs = max(3, min(15, (int) $settings->get('admin_login_slide_interval', 6))) * 1000;
    if ($activePanelId === 'miqans') {
        $defaultTitle = (string) $settings->get('brand_name', 'My MIQANS');
        $defaultSubtitle = (string) $settings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna");
    } elseif ($activePanelId === 'creator') {
        $defaultTitle = 'Portal Kreator MIQA';
        $defaultSubtitle = 'Ekosistem Kreator & Tutor ' . (string) $settings->get('brand_name', 'My MIQANS');
    } else {
        $defaultTitle = (string) ($settings->get('admin_login_brand_title') ?: 'MIQA Internal ERP');
        $defaultSubtitle = (string) ($settings->get('admin_login_brand_subtitle') ?: 'Integrated Management Console');
    }
    $brandName = filled($leftBrandTitle ?? null) ? (string) $leftBrandTitle : $defaultTitle;
    $brandSubtitle = filled($leftBrandSubtitle ?? null) ? (string) $leftBrandSubtitle : $defaultSubtitle;
    $logoUrl = $settings->logoUrl();
@endphp

<div class="miqa-admin-slideshow"
     x-data="{
        active: 0,
        total: {{ count($slides) }},
        init() {
            if (this.total > 1) {
                setInterval(() => {
                    this.active = (this.active + 1) % this.total;
                }, {{ $intervalMs }});
            }
        }
     }">
    @foreach ($slides as $idx => $slide)
        <div x-show="active === {{ $idx }}"
             x-transition.opacity.duration.1000ms
             class="miqa-kenburns-layer"
             style="background: {{ $slide['gradient'] }};">
            @if (! empty($slide['image_url']))
                <img src="{{ $slide['image_url'] }}"
                     alt="{{ $slide['title'] ?: $brandName }}"
                     class="miqa-kenburns-img">
            @endif
        </div>
    @endforeach

    {{-- Executive Navy Gradient Overlay for Sharp Text Contrast --}}
    <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(4, 20, 40, 0.58) 0%, rgba(6, 30, 58, 0.35) 45%, rgba(4, 20, 40, 0.86) 100%); pointer-events: none;"></div>
    <div style="position: absolute; inset: 0; background-image: radial-gradient(rgba(244, 213, 123, 0.1) 1px, transparent 1px); background-size: 28px 28px; pointer-events: none;"></div>

    {{-- Top Brand Pill --}}
    <div style="position: relative; z-index: 10; display: flex; align-items: center; gap: 12px;">
        <a href="{{ url('/') }}" style="display: inline-flex; align-items: center; gap: 12px; text-decoration: none;">
            <img src="{{ $logoUrl }}" alt="{{ $brandName }}" style="height: 44px; width: auto; filter: drop-shadow(0 4px 10px rgba(0,0,0,0.45));">
            <div>
                <div style="font-size: 15px; font-weight: 800; letter-spacing: 0.02em; color: #F4D57B;">{{ $brandName }}</div>
                @if (filled($brandSubtitle))
                    <div style="font-size: 11px; color: rgba(255,255,255,0.78);">{{ $brandSubtitle }}</div>
                @endif
            </div>
        </a>
    </div>

    {{-- Bottom Slide Caption & Indicators --}}
    <div style="position: relative; z-index: 10; max-width: 580px;">
        @foreach ($slides as $idx => $slide)
            <div x-show="active === {{ $idx }}" x-transition.opacity.duration.700ms>
                @if (filled($slide['badge']))
                    <span style="display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 10px; font-weight: 800; letter-spacing: 0.08em; background: rgba(212, 175, 55, 0.22); border: 1px solid rgba(212, 175, 55, 0.5); color: #F4D57B; margin-bottom: 14px;">
                        {{ $slide['badge'] }}
                    </span>
                @endif
                @if (filled($slide['title']))
                    <h1 style="font-size: 32px; line-height: 1.2; font-weight: 800; color: #FFFFFF; margin: 0 0 12px; text-shadow: 0 2px 12px rgba(0,0,0,0.45);">
                        {{ $slide['title'] }}
                    </h1>
                @endif
                @if (filled($slide['description']))
                    <p style="font-size: 14.5px; line-height: 1.6; color: rgba(226, 232, 240, 0.94); margin: 0; text-shadow: 0 1px 6px rgba(0,0,0,0.4);">
                        {{ $slide['description'] }}
                    </p>
                @endif
            </div>
        @endforeach

        @if (count($slides) > 1)
            <style>
                .miqa-slide-dot {
                    height: 6px;
                    min-height: 6px;
                    border-radius: 9999px;
                    border: 0;
                    padding: 0;
                    cursor: pointer;
                    display: inline-block;
                    flex-shrink: 0;
                    transition: all 0.25s ease;
                }
            </style>
            <div style="display: flex; align-items: center; gap: 8px; margin-top: 24px;">
                @foreach ($slides as $idx => $slide)
                    <button type="button"
                            class="miqa-slide-dot"
                            data-slide-dot="{{ $idx }}"
                            aria-label="Slide {{ $idx + 1 }}"
                            @click="active = {{ $idx }}"
                            :style="{ width: active === {{ $idx }} ? '28px' : '10px', background: active === {{ $idx }} ? '#D4AF37' : 'rgba(255, 255, 255, 0.38)' }"></button>
                @endforeach
            </div>
        @endif
    </div>
</div>
