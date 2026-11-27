@php
    $title = $widget->settings['title'] ?? 'Keunggulan Kami';
    $subtitle = $widget->settings['subtitle'] ?? '';
    $cards = $widget->settings['cards'] ?? [];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @if(filled($title))
        <div class="text-center max-w-3xl mx-auto mb-10">
            <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
                {{ $title }}
            </h2>
            @if(filled($subtitle))
                <p class="mt-3 text-base sm:text-lg opacity-80 leading-relaxed">
                    {{ $subtitle }}
                </p>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        @foreach($cards as $card)
            <div class="p-8 rounded-3xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                @if(filled($card['badge'] ?? null))
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-[#D4AF37]/20 text-[#D4AF37] mb-4">
                        {{ $card['badge'] }}
                    </span>
                @endif
                <h3 class="text-xl font-bold tracking-tight mb-3">
                    {{ $card['title'] ?? '' }}
                </h3>
                <p class="text-sm opacity-80 leading-relaxed">
                    {{ $card['description'] ?? '' }}
                </p>
            </div>
        @endforeach
    </div>
</div>
