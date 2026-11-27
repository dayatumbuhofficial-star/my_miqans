@php
    $bgStyle = match($section->background_style) {
        'navy' => 'bg-[#061E3A] text-white',
        'soft_gray' => 'bg-slate-50 dark:bg-slate-900/60 text-slate-800 dark:text-slate-100',
        'gold_tint' => 'bg-[#D4AF37]/10 text-slate-900 dark:text-white border-y border-[#D4AF37]/30',
        default => 'bg-white dark:bg-slate-950 text-slate-900 dark:text-white',
    };

    $padding = match($section->padding_size) {
        'compact' => 'py-6 md:py-8',
        'spacious' => 'py-16 md:py-24',
        default => 'py-10 md:py-16',
    };
@endphp

<section id="section-{{ $section->id }}" class="relative w-full {{ $bgStyle }} {{ $padding }}">
    @foreach($section->visibleWidgets as $widget)
        @switch($widget->type)
            @case('hero_banner')
                <x-cms.widgets.hero-banner :widget="$widget" />
                @break
            @case('product_catalog')
                <x-cms.widgets.product-catalog :widget="$widget" />
                @break
            @case('stats_grid')
                <x-cms.widgets.stats-grid :widget="$widget" />
                @break
            @case('feature_cards')
                <x-cms.widgets.feature-cards :widget="$widget" />
                @break
            @case('testimonials')
                <x-cms.widgets.testimonials :widget="$widget" />
                @break
            @case('faq_accordion')
                <x-cms.widgets.faq-accordion :widget="$widget" />
                @break
            @case('cta_banner')
                <x-cms.widgets.cta-banner :widget="$widget" />
                @break
            @case('rich_text')
                <x-cms.widgets.rich-text :widget="$widget" />
                @break
            @case('media')
                <x-cms.widgets.media :widget="$widget" />
                @break
        @endswitch
    @endforeach
</section>
