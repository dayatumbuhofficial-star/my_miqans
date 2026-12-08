@php
    $settings = $widget->settings ?? [];
    $height = $settings['height'] ?? 'md';
    $showDivider = (bool) ($settings['show_divider'] ?? true);
    $dividerStyle = $settings['divider_style'] ?? 'solid';

    $spaceClass = match ($height) {
        'sm' => 'py-4',
        'lg' => 'py-12',
        default => 'py-8',
    };

    $lineClass = match ($dividerStyle) {
        'dashed' => 'border-t border-dashed border-slate-300 dark:border-white/20',
        'gold' => 'border-t-2 border-[#D4AF37]/50',
        default => 'border-t border-slate-200 dark:border-white/15',
    };
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 {{ $spaceClass }}">
    @if($showDivider)
        <hr class="{{ $lineClass }}">
    @endif
</div>
