@php
    $settingService = app(\App\Services\SiteSettingService::class);
    $rawIntro = $settingService->get('web_intro_enabled', '1');
    $introEnabled = filter_var($rawIntro, FILTER_VALIDATE_BOOLEAN);
@endphp

@if ($introEnabled)
    @php
        $totalDuration = max(2.0, min(15.0, (float) $settingService->get('web_intro_duration', 5)));
        $revealAt = max(1.2, $totalDuration - 0.45);
        $revealMs = (int) round($revealAt * 1000);
        $introSubtitle = trim((string) ($settingService->get('web_intro_subtitle') ?: "MUSLIM QUR'ANIC ACADEMY AQSYANNA"));
        $logoUrl = $settingService->logoUrl();

        $configuredImages = $settingService->array('web_intro_images', []);
        $introPhotos = [];

        foreach ($configuredImages as $item) {
            $path = is_array($item) ? ($item['path'] ?? ($item['image'] ?? reset($item))) : $item;
            if (is_string($path) && filled($path)) {
                if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                    $introPhotos[] = $path;
                } else {
                    $introPhotos[] = \Illuminate\Support\Facades\Storage::disk('public')->url(ltrim($path, '/'));
                }
            }
        }

        if ($introPhotos === []) {
            $candidateDirs = [
                'cms/banners' => storage_path('app/public/cms/banners'),
                'creator/banners' => storage_path('app/public/creator/banners'),
            ];

            foreach ($candidateDirs as $relDir => $absDir) {
                if (! is_dir($absDir)) {
                    continue;
                }
                $files = @scandir($absDir) ?: [];
                foreach ($files as $file) {
                    if (in_array($file, ['.', '..'], true)) {
                        continue;
                    }
                    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        $introPhotos[] = \Illuminate\Support\Facades\Storage::disk('public')->url($relDir . '/' . $file);
                    }
                    if (count($introPhotos) >= 4) {
                        break 2;
                    }
                }
            }
        }

        if ($introPhotos === []) {
            $introPhotos = [$logoUrl];
        }

        if (count($introPhotos) === 1) {
            $introPhotos = [$introPhotos[0], $introPhotos[0], $introPhotos[0]];
        }

        $photoCount = count($introPhotos);
        $staggerSec = max(0.35, ($totalDuration - 0.5) / $photoCount);
        $photoAnimDuration = $staggerSec + 0.25;
    @endphp

    <div id="miqa-entrance-intro"
         aria-hidden="true"
         style="position: fixed; inset: 0; z-index: 999999; background: #061E3A; overflow: hidden; display: flex; align-items: center; justify-content: center; transition: opacity 0.45s cubic-bezier(0.22, 1, 0.36, 1), transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);">
        <style>
            @keyframes miqaRapidZoomPhoto {
                0% {
                    opacity: 0;
                    transform: scale(1.0);
                }
                18% {
                    opacity: 0.92;
                }
                82% {
                    opacity: 0.92;
                }
                100% {
                    opacity: 0;
                    transform: scale(1.16);
                }
            }

            @keyframes miqaLogoReveal {
                0% {
                    opacity: 0;
                    transform: scale(0.88);
                }
                100% {
                    opacity: 1;
                    transform: scale(1.0);
                }
            }

            @keyframes miqaProgressFill {
                0% {
                    width: 0%;
                }
                100% {
                    width: 100%;
                }
            }

            .miqa-intro-photo {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                object-fit: cover;
                opacity: 0;
                will-change: transform, opacity;
                animation: miqaRapidZoomPhoto {{ number_format($photoAnimDuration, 2, '.', '') }}s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            }

            .miqa-intro-center {
                position: relative;
                z-index: 20;
                display: flex;
                flex-direction: column;
                align-items: center;
                text-align: center;
                padding: 0 24px;
                animation: miqaLogoReveal 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            }

            .miqa-intro-progress-fill {
                height: 100%;
                width: 0%;
                border-radius: 9999px;
                background: linear-gradient(90deg, #D4AF37 0%, #F4D57B 60%, #FFFFFF 100%);
                box-shadow: 0 0 12px rgba(212, 175, 55, 0.75);
                animation: miqaProgressFill {{ number_format($revealAt, 2, '.', '') }}s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            }

            #miqa-entrance-intro.miqa-intro-exit {
                opacity: 0 !important;
                transform: scale(1.06) !important;
                pointer-events: none !important;
            }
        </style>

        {{-- Dynamic Rapid Photo Zoom Layers --}}
        @foreach ($introPhotos as $idx => $photoUrl)
            <img src="{{ $photoUrl }}"
                 alt=""
                 class="miqa-intro-photo"
                 style="animation-delay: {{ number_format($idx * $staggerSec, 2, '.', '') }}s;">
        @endforeach

        {{-- Executive Navy Gradient Overlay --}}
        <div style="position: absolute; inset: 0; z-index: 10; background: radial-gradient(circle at center, rgba(6, 30, 58, 0.42) 0%, rgba(4, 20, 40, 0.78) 100%); pointer-events: none;"></div>

        {{-- Center Brand Reveal --}}
        <div class="miqa-intro-center">
            <img src="{{ $logoUrl }}"
                 alt="MIQA Logo"
                 style="height: 76px; width: auto; filter: drop-shadow(0 0 24px rgba(212, 175, 55, 0.55)); margin-bottom: 16px;">

            <div style="font-size: 11px; font-weight: 800; letter-spacing: 0.24em; text-transform: uppercase; color: #F4D57B; text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);">
                {{ $introSubtitle }}
            </div>

            <div style="width: 190px; height: 3px; border-radius: 9999px; background: rgba(255, 255, 255, 0.16); overflow: hidden; margin-top: 16px;">
                <div class="miqa-intro-progress-fill"></div>
            </div>
        </div>

        {{-- Skip Button --}}
        <button type="button"
                id="miqa-intro-skip"
                style="position: absolute; right: 20px; bottom: 20px; z-index: 30; padding: 7px 14px; border-radius: 9999px; border: 1px solid rgba(255, 255, 255, 0.28); background: rgba(4, 20, 40, 0.45); backdrop-filter: blur(6px); color: rgba(255, 255, 255, 0.9); font-size: 12px; font-weight: 600; cursor: pointer;">
            Lewati →
        </button>

        <script>
            (function () {
                var el = document.getElementById('miqa-entrance-intro');
                if (!el) return;

                var STORAGE_KEY = 'miqa_web_intro_seen';
                try {
                    if (sessionStorage.getItem(STORAGE_KEY) === '1') {
                        el.style.display = 'none';
                        if (el.parentNode) el.parentNode.removeChild(el);
                        return;
                    }
                } catch (e) {}

                var finished = false;
                var onKeyDown = null;
                function closeIntro() {
                    if (finished) return;
                    finished = true;
                    if (onKeyDown) {
                        document.removeEventListener('keydown', onKeyDown);
                    }
                    try {
                        sessionStorage.setItem(STORAGE_KEY, '1');
                    } catch (e) {}
                    el.classList.add('miqa-intro-exit');
                    setTimeout(function () {
                        if (el && el.parentNode) {
                            el.parentNode.removeChild(el);
                        }
                    }, 460);
                }

                onKeyDown = function (event) {
                    if (event.key === 'Escape' || event.key === 'Esc') {
                        closeIntro();
                    }
                };
                document.addEventListener('keydown', onKeyDown);

                var skipBtn = document.getElementById('miqa-intro-skip');
                if (skipBtn) {
                    skipBtn.addEventListener('click', closeIntro);
                }

                setTimeout(closeIntro, {{ $revealMs }});
            })();
        </script>
    </div>
@endif
