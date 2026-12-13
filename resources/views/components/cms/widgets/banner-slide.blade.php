@props(['widget'])

@php
    $settings = $widget->settings ?? [];
    $rawSlides = is_array($settings['slides'] ?? null) ? array_values($settings['slides']) : [];

    $resolveImgUrl = static function (mixed $rawField): string {
        $rawImg = is_array($rawField) ? (string) collect($rawField)->flatten()->first() : (string) $rawField;
        if ($rawImg === '') {
            return '';
        }

        return str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://') || str_starts_with($rawImg, '/')
            ? $rawImg
            : asset('storage/' . ltrim($rawImg, '/'));
    };

    $slides = collect($rawSlides)->map(function (array $slide) use ($resolveImgUrl): array {
        $desktopUrl = $resolveImgUrl($slide['image'] ?? '');
        $mobileUrl = $resolveImgUrl($slide['mobile_image'] ?? '');

        $title = trim((string) ($slide['title'] ?? ''));
        $subtitle = trim((string) ($slide['subtitle'] ?? ''));

        $secondaryCtaText = trim((string) ($slide['secondary_cta_text'] ?? ''));
        $secondaryCtaUrl = \App\Services\InternalLinkOptionsService::resolveFromSettings($slide, 'secondary_cta_', '/products', 'secondary_cta_url');

        $ctaText = trim((string) ($slide['cta_text'] ?? ''));
        $ctaUrl = \App\Services\InternalLinkOptionsService::resolveFromSettings($slide, 'cta_', '/products', 'cta_url');

        return [
            'image_url' => $desktopUrl,
            'mobile_image_url' => $mobileUrl !== '' ? $mobileUrl : null,
            'title' => $title,
            'subtitle' => $subtitle,
            'secondary_cta_text' => $secondaryCtaText,
            'secondary_cta_url' => $secondaryCtaUrl,
            'cta_text' => $ctaText,
            'cta_url' => $ctaUrl,
            'has_text_overlay' => $title !== '' || $subtitle !== '',
            'has_ctas' => $secondaryCtaText !== '' || $ctaText !== '',
        ];
    })->filter(fn (array $s): bool => $s['image_url'] !== '')->values()->all();

    $autoSlide = (bool) ($settings['auto_slide'] ?? true);
    $intervalSec = max(2, min(30, (int) ($settings['interval_seconds'] ?? 5)));
    $showArrows = (bool) ($settings['show_arrows'] ?? true);
    $showDots = (bool) ($settings['show_dots'] ?? true);

    $aspectClass = match ($settings['height'] ?? 'wide_modern') {
        'compact' => 'aspect-[16/9] md:aspect-[3/1]',
        'hero' => 'aspect-[4/3] md:aspect-[21/9]',
        default => 'aspect-[16/9] md:aspect-[8/3]',
    };
@endphp

@if(count($slides) > 0)
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div
            class="relative rounded-2xl md:rounded-3xl overflow-hidden shadow-xl border border-slate-200/80 dark:border-white/10 bg-[#061E3A]"
            x-data="{
                active: 0,
                total: {{ count($slides) }},
                autoSlide: @js($autoSlide),
                intervalMs: {{ $intervalSec * 1000 }},
                timer: null,
                init() {
                    if (this.autoSlide && this.total > 1) {
                        this.startTimer();
                    }
                },
                startTimer() {
                    this.stopTimer();
                    this.timer = setInterval(() => { this.next(); }, this.intervalMs);
                },
                stopTimer() {
                    if (this.timer) {
                        clearInterval(this.timer);
                        this.timer = null;
                    }
                },
                next() {
                    this.active = (this.active + 1) % this.total;
                },
                prev() {
                    this.active = (this.active - 1 + this.total) % this.total;
                },
                go(idx) {
                    this.active = idx;
                }
            }"
            @mouseenter="stopTimer()"
            @mouseleave="if (autoSlide && total > 1) startTimer()"
        >
            <div class="relative w-full {{ $aspectClass }}">
                @foreach($slides as $idx => $slide)
                    <div
                        x-show="active === {{ $idx }}"
                        x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="opacity-0 scale-[1.01]"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-300"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="absolute inset-0 w-full h-full"
                    >
                        {{-- Desktop Image --}}
                        <img src="{{ $slide['image_url'] }}"
                             alt="{{ $slide['title'] !== '' ? $slide['title'] : 'Banner Slide ' . ($idx + 1) }}"
                             class="w-full h-full object-cover {{ $slide['mobile_image_url'] ? 'hidden md:block' : '' }}">

                        {{-- Optional Dedicated Mobile Image (1080 x 600 px / 16:9) --}}
                        @if($slide['mobile_image_url'])
                            <img src="{{ $slide['mobile_image_url'] }}"
                                 alt="{{ $slide['title'] !== '' ? $slide['title'] : 'Banner Slide Mobile ' . ($idx + 1) }}"
                                 class="w-full h-full object-cover md:hidden">
                        @endif

                        {{-- Optional Dark Gradient Overlay ONLY when title/subtitle exists --}}
                        @if($slide['has_text_overlay'])
                            <div class="absolute inset-0 bg-gradient-to-t from-[#041428]/85 via-[#041428]/35 to-transparent flex items-end">
                                <div class="p-5 sm:p-8 lg:p-10 {{ $slide['has_ctas'] ? 'pb-16 md:pb-20' : '' }} max-w-2xl space-y-2 text-white">
                                    @if($slide['title'] !== '')
                                        <h2 class="text-xl sm:text-3xl lg:text-4xl font-black leading-tight tracking-tight">
                                            {{ $slide['title'] }}
                                        </h2>
                                    @endif
                                    @if($slide['subtitle'] !== '')
                                        <p class="text-xs sm:text-sm lg:text-base text-slate-200 leading-relaxed">
                                            {{ $slide['subtitle'] }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- Up to 2 Pill CTA Buttons at Bottom-Left --}}
                        @if($slide['has_ctas'])
                            <div class="absolute bottom-4 left-4 md:bottom-7 md:left-8 z-20 flex flex-wrap items-center gap-2.5">
                                @if($slide['secondary_cta_text'] !== '')
                                    <a href="{{ $slide['secondary_cta_url'] }}"
                                       class="inline-flex items-center justify-center rounded-full bg-white text-[#061E3A] hover:bg-slate-100 px-4 py-2 md:px-5 md:py-2.5 text-xs md:text-sm font-bold shadow-lg transition">
                                        {{ $slide['secondary_cta_text'] }}
                                    </a>
                                @endif

                                @if($slide['cta_text'] !== '')
                                    <a href="{{ $slide['cta_url'] }}"
                                       class="inline-flex items-center justify-center gap-1.5 rounded-full px-4 py-2 md:px-5 md:py-2.5 text-xs md:text-sm font-extrabold shadow-lg transition hover:brightness-110"
                                       style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                        <span>{{ $slide['cta_text'] }}</span>
                                        <span>→</span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Prev / Next Circular Frosted Arrows Side-by-Side at Bottom-Right --}}
            @if($showArrows && count($slides) > 1)
                <div class="absolute bottom-4 right-4 md:bottom-7 md:right-8 z-20 flex items-center gap-2">
                    <button
                        type="button"
                        @click="prev()"
                        aria-label="Slide Sebelumnya"
                        class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md border border-white/35 text-white hover:bg-white/35 flex items-center justify-center transition cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        @click="next()"
                        aria-label="Slide Berikutnya"
                        class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md border border-white/35 text-white hover:bg-white/35 flex items-center justify-center transition cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            @endif

            {{-- Subtle Dot Indicators --}}
            @if($showDots && count($slides) > 1)
                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 hidden sm:flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-black/30 backdrop-blur-xs">
                    @foreach($slides as $idx => $slide)
                        <button
                            type="button"
                            @click="go({{ $idx }})"
                            aria-label="Slide {{ $idx + 1 }}"
                            :class="active === {{ $idx }} ? 'w-5 bg-[#D4AF37]' : 'w-2 bg-white/60 hover:bg-white'"
                            class="h-1.5 rounded-full transition-all duration-200 cursor-pointer"
                        ></button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
