@php
    $settings = $widget->settings ?? [];
    $badge = $settings['badge'] ?? null;
    $title = $settings['title'] ?? 'Muslim Qur\'anic Academy Aqsyanna';
    $subtitle = $settings['subtitle'] ?? '';
    $ctaPrimaryText = $settings['cta_primary_text'] ?? null;
    $ctaPrimaryUrl = \App\Services\InternalLinkOptionsService::resolveUrl(
        $settings['cta_primary_link_type'] ?? null,
        $settings['cta_primary_internal_url'] ?? null,
        $settings['cta_primary_external_url'] ?? null,
        $settings['cta_primary_url'] ?? null,
        '',
        $settings['cta_primary_product_url'] ?? null,
    );
    $ctaPrimaryExternal = \App\Services\InternalLinkOptionsService::isExternalUrl($ctaPrimaryUrl);

    $ctaSecondaryText = $settings['cta_secondary_text'] ?? null;
    $ctaSecondaryUrl = \App\Services\InternalLinkOptionsService::resolveUrl(
        $settings['cta_secondary_link_type'] ?? null,
        $settings['cta_secondary_internal_url'] ?? null,
        $settings['cta_secondary_external_url'] ?? null,
        $settings['cta_secondary_url'] ?? null,
        '',
        $settings['cta_secondary_product_url'] ?? null,
    );
    $ctaSecondaryExternal = \App\Services\InternalLinkOptionsService::isExternalUrl($ctaSecondaryUrl);

    $rawImage = $settings['image'] ?? null;
    $image = is_string($rawImage) ? $rawImage : null;
    $imageUrl = $image ? (str_starts_with($image, 'http') ? $image : asset('storage/' . $image)) : null;
@endphp

<div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-7 space-y-6 text-left">
            @if(filled($badge))
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold tracking-wide uppercase bg-[#D4AF37]/20 text-[#D4AF37] border border-[#D4AF37]/40 shadow-sm">
                    <span class="inline-block w-2 h-2 rounded-full bg-[#D4AF37] animate-pulse"></span>
                    {{ $badge }}
                </div>
            @endif

            <h1 class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight">
                {!! nl2br(e($title)) !!}
            </h1>

            @if(filled($subtitle))
                <p class="text-base sm:text-lg md:text-xl font-normal opacity-90 max-w-2xl leading-relaxed">
                    {{ $subtitle }}
                </p>
            @endif

            <div class="flex flex-wrap items-center gap-4 pt-4">
                @if(filled($ctaPrimaryText) && filled($ctaPrimaryUrl))
                    <a href="{{ $ctaPrimaryExternal ? $ctaPrimaryUrl : url($ctaPrimaryUrl) }}"
                       @if($ctaPrimaryExternal) target="_blank" rel="noopener noreferrer" @endif
                       class="inline-flex items-center justify-center px-6 py-3.5 rounded-xl font-bold text-sm bg-gradient-to-r from-[#F4D57B] via-[#D4AF37] to-[#C89B2B] text-[#041428] shadow-lg hover:brightness-110 transition duration-200 hover:scale-[1.02] active:scale-[0.98]">
                        {{ $ctaPrimaryText }}
                        <svg class="ml-2 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                @endif

                @if(filled($ctaSecondaryText) && filled($ctaSecondaryUrl))
                    <a href="{{ $ctaSecondaryExternal ? $ctaSecondaryUrl : url($ctaSecondaryUrl) }}"
                       @if($ctaSecondaryExternal) target="_blank" rel="noopener noreferrer" @endif
                       class="inline-flex items-center justify-center px-6 py-3.5 rounded-xl font-bold text-sm border-2 border-[#D4AF37]/50 hover:border-[#D4AF37] hover:bg-[#D4AF37]/10 transition duration-200">
                        {{ $ctaSecondaryText }}
                    </a>
                @endif
            </div>
        </div>

        @if($imageUrl)
            <div class="lg:col-span-5 flex justify-center">
                <div class="relative w-full max-w-md rounded-3xl overflow-hidden shadow-2xl border border-white/20">
                    <img src="{{ $imageUrl }}" alt="{{ $title }}" class="w-full h-auto object-cover transform hover:scale-105 transition duration-500">
                </div>
            </div>
        @endif
    </div>
</div>
