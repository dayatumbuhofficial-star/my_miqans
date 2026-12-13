@props(['widget'])

@php
    $settings = $widget->settings ?? [];
    $rawSlides = is_array($settings['slides'] ?? null) ? array_values($settings['slides']) : [];
    $slides = collect($rawSlides)->map(function (array $slide): array {
        $rawField = $slide['image'] ?? '';
        $rawImg = is_array($rawField) ? (string) collect($rawField)->flatten()->first() : (string) $rawField;
        $imageUrl = '';
        if ($rawImg !== '') {
            $imageUrl = str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://') || str_starts_with($rawImg, '/')
                ? $rawImg
                : asset('storage/' . ltrim($rawImg, '/'));
        }

        $title = trim((string) ($slide['title'] ?? ''));
        $subtitle = trim((string) ($slide['subtitle'] ?? ''));
        $ctaText = trim((string) ($slide['cta_text'] ?? ''));
        $ctaUrl = \App\Services\InternalLinkOptionsService::resolveFromSettings($slide, 'cta_', '/products', 'cta_url');

        return [
            'image_url' => $imageUrl,
            'title' => $title,
            'subtitle' => $subtitle,
            'cta_text' => $ctaText,
            'cta_url' => $ctaUrl,
            'has_overlay' => $title !== '' || $subtitle !== '' || $ctaText !== '',
        ];
    })->filter(fn (array $s): bool => $s['image_url'] !== '')->values()->all();

    $autoSlide = (bool) ($settings['auto_slide'] ?? true);
    $intervalSec = max(2, min(30, (int) ($settings['interval_seconds'] ?? 5)));
    $showArrows = (bool) ($settings['show_arrows'] ?? true);
    $showDots = (bool) ($settings['show_dots'] ?? true);
    $heightClass = match ($settings['height'] ?? 'standard') {
        'compact' => 'h-[240px] sm:h-[300px] lg:h-[340px]',
        'hero' => 'h-[360px] sm:h-[460px] lg:h-[560px]',
        default => 'h-[300px] sm:h-[380px] lg:h-[460px]',
    };
@endphp

@if(count($slides) > 0)
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div
            class="relative rounded-3xl overflow-hidden shadow-xl border border-slate-200/80 dark:border-white/10 bg-[#061E3A]"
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
            <div class="relative w-full {{ $heightClass }}">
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
                        <img src="{{ $slide['image_url'] }}"
                             alt="{{ $slide['title'] !== '' ? $slide['title'] : 'Banner Slide ' . ($idx + 1) }}"
                             class="w-full h-full object-cover">

                        @if($slide['has_overlay'])
                            <div class="absolute inset-0 bg-gradient-to-t from-[#041428]/90 via-[#041428]/45 to-transparent flex items-end">
                                <div class="p-6 sm:p-10 lg:p-12 max-w-2xl space-y-3 text-white">
                                    @if($slide['title'] !== '')
                                        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black leading-tight tracking-tight">
                                            {{ $slide['title'] }}
                                        </h2>
                                    @endif
                                    @if($slide['subtitle'] !== '')
                                        <p class="text-xs sm:text-sm lg:text-base text-slate-200 leading-relaxed">
                                            {{ $slide['subtitle'] }}
                                        </p>
                                    @endif
                                    @if($slide['cta_text'] !== '')
                                        <div class="pt-1">
                                            <a href="{{ $slide['cta_url'] }}"
                                               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold shadow-lg transition hover:brightness-110"
                                               style="background: linear-gradient(135deg, #F4D57B 0%, #D4AF37 55%, #C89B2B 100%); color: #041428;">
                                                <span>{{ $slide['cta_text'] }}</span>
                                                <span>→</span>
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Prev / Next Arrows --}}
            @if($showArrows && count($slides) > 1)
                <button
                    type="button"
                    @click="prev()"
                    aria-label="Slide Sebelumnya"
                    class="absolute left-3 sm:left-4 top-1/2 -translate-y-1/2 z-20 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-black/45 hover:bg-black/70 text-white flex items-center justify-center backdrop-blur-xs transition cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="next()"
                    aria-label="Slide Berikutnya"
                    class="absolute right-3 sm:right-4 top-1/2 -translate-y-1/2 z-20 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-black/45 hover:bg-black/70 text-white flex items-center justify-center backdrop-blur-xs transition cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            @endif

            {{-- Dot Indicators --}}
            @if($showDots && count($slides) > 1)
                <div class="absolute bottom-3.5 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2 px-3 py-1.5 rounded-full bg-black/35 backdrop-blur-xs">
                    @foreach($slides as $idx => $slide)
                        <button
                            type="button"
                            @click="go({{ $idx }})"
                            aria-label="Slide {{ $idx + 1 }}"
                            :class="active === {{ $idx }} ? 'w-6 bg-[#D4AF37]' : 'w-2 bg-white/60 hover:bg-white'"
                            class="h-2 rounded-full transition-all duration-200 cursor-pointer"
                        ></button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
