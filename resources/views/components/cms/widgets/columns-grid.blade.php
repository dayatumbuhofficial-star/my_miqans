@php
    $settings = $widget->settings ?? [];
    $title = $settings['title'] ?? null;
    $subtitle = $settings['subtitle'] ?? null;
    $columns = (string) ($settings['columns'] ?? '3');
    $items = is_array($settings['items'] ?? null)
        ? array_values(array_filter($settings['items'], 'is_array'))
        : [];

    $gridClass = $columns === '2'
        ? 'grid-cols-1 md:grid-cols-2'
        : 'grid-cols-1 md:grid-cols-3';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @if(filled($title) || filled($subtitle))
        <div class="text-center max-w-3xl mx-auto mb-10">
            @if(filled($title))
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">{{ $title }}</h2>
            @endif
            @if(filled($subtitle))
                <p class="mt-3 text-base sm:text-lg opacity-80 leading-relaxed">{{ $subtitle }}</p>
            @endif
        </div>
    @endif

    @if($items !== [])
        <div class="grid {{ $gridClass }} gap-6">
            @foreach($items as $item)
                @php
                    $rawImage = $item['image'] ?? null;
                    $imageUrl = is_string($rawImage) && $rawImage !== ''
                        ? (str_starts_with($rawImage, 'http') ? $rawImage : asset('storage/' . $rawImage))
                        : null;
                    $ctaText = $item['cta_text'] ?? null;
                    $ctaUrl = \App\Services\InternalLinkOptionsService::resolveFromSettings($item, '', 'url', '');
                    $ctaExternal = \App\Services\InternalLinkOptionsService::isExternalUrl($ctaUrl);
                @endphp

                <div class="flex flex-col rounded-2xl overflow-hidden border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 text-slate-900 dark:text-white shadow-sm hover:shadow-xl transition">
                    @if($imageUrl)
                        <div class="aspect-video w-full overflow-hidden bg-slate-100 dark:bg-slate-800">
                            <img src="{{ $imageUrl }}" alt="{{ $item['title'] ?? '' }}" class="w-full h-full object-cover">
                        </div>
                    @endif

                    <div class="p-6 flex-1 flex flex-col">
                        @if(filled($item['icon'] ?? null))
                            <div class="w-11 h-11 rounded-xl bg-[#D4AF37]/15 text-xl flex items-center justify-center mb-4">
                                {{ $item['icon'] }}
                            </div>
                        @endif

                        <h3 class="text-lg font-extrabold">{{ $item['title'] ?? 'Judul Kolom' }}</h3>

                        @if(filled($item['description'] ?? null))
                            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300 leading-relaxed flex-1">
                                {{ $item['description'] }}
                            </p>
                        @endif

                        @if(filled($ctaText) && filled($ctaUrl))
                            <div class="mt-5 pt-3 border-t border-slate-100 dark:border-white/10">
                                <a href="{{ $ctaExternal ? $ctaUrl : url($ctaUrl) }}"
                                   @if($ctaExternal) target="_blank" rel="noopener noreferrer" @endif
                                   class="inline-flex items-center gap-1.5 text-sm font-bold text-[#9A7412] dark:text-[#F4D57B] hover:underline">
                                    <span>{{ $ctaText }}</span>
                                    <span>→</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
