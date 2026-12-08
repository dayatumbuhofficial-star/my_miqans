@php
    $settings = $widget->settings ?? [];
    $alignment = $settings['alignment'] ?? 'center';
    $buttons = is_array($settings['buttons'] ?? null)
        ? array_values(array_filter($settings['buttons'], 'is_array'))
        : [];

    $alignClass = match ($alignment) {
        'left' => 'justify-start',
        'right' => 'justify-end',
        default => 'justify-center',
    };
@endphp

@if($buttons !== [])
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <div class="flex flex-wrap items-center gap-3 sm:gap-4 {{ $alignClass }}">
            @foreach($buttons as $btn)
                @php
                    $text = $btn['text'] ?? 'Klik di Sini';
                    $style = $btn['style'] ?? 'gold_primary';
                    $size = $btn['size'] ?? 'md';
                    $icon = $btn['icon'] ?? 'none';

                    $href = \App\Services\InternalLinkOptionsService::resolveFromSettings(
                        $btn,
                        '',
                        'url',
                        '/miqans/login'
                    );
                    $isExternal = \App\Services\InternalLinkOptionsService::isExternalUrl($href);

                    $styleClass = match ($style) {
                        'navy_solid' => 'bg-[#061E3A] text-white border border-[#D4AF37]/40 hover:bg-[#0b2f59] shadow-md',
                        'outline' => 'bg-transparent border-2 border-[#D4AF37] text-[#D4AF37] hover:bg-[#D4AF37] hover:text-[#041428]',
                        default => 'bg-gradient-to-r from-[#F4D57B] via-[#D4AF37] to-[#C89B2B] text-[#041428] shadow-lg hover:brightness-110',
                    };

                    $sizeClass = match ($size) {
                        'sm' => 'px-4 py-2 text-xs rounded-lg',
                        'lg' => 'px-8 py-4 text-base rounded-2xl',
                        default => 'px-6 py-3 text-sm rounded-xl',
                    };
                @endphp

                <a href="{{ $isExternal ? $href : url($href) }}"
                   @if($isExternal) target="_blank" rel="noopener noreferrer" @endif
                   class="inline-flex items-center justify-center gap-2 font-bold transition duration-200 hover:scale-[1.02] active:scale-[0.98] {{ $styleClass }} {{ $sizeClass }}">
                    @if($icon === 'sparkles')
                        <span>✨</span>
                    @elseif($icon === 'shopping_bag')
                        <span>🛍️</span>
                    @elseif($icon === 'whatsapp')
                        <span>💬</span>
                    @elseif($icon === 'check')
                        <span>✓</span>
                    @endif

                    <span>{{ $text }}</span>

                    @if($icon === 'arrow_right')
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
@endif
