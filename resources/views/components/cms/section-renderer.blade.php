@props(['section', 'page' => null])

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
            @case('banner_slide')
                <x-cms.widgets.banner-slide :widget="$widget" />
                @break
            @case('product_catalog')
                <x-cms.widgets.product-catalog :widget="$widget" />
                @break
            @case('cta_button')
                <x-cms.widgets.cta-button :widget="$widget" />
                @break
            @case('lead_form')
                <x-cms.widgets.lead-form :widget="$widget" :page="$page" />
                @break
            @case('affiliate_registration_form')
                <x-cms.widgets.affiliate-registration-form :widget="$widget" :page="$page" />
                @break
            @case('spp_reregistration')
                <x-cms.widgets.spp-reregistration :widget="$widget" :page="$page" />
                @break
            @case('pricing_table')
                <x-cms.widgets.pricing-table :widget="$widget" />
                @break
            @case('countdown_timer')
                <x-cms.widgets.countdown-timer :widget="$widget" />
                @break
            @case('mentor_showcase')
                <x-cms.widgets.mentor-showcase :widget="$widget" />
                @break
            @case('columns_grid')
                <x-cms.widgets.columns-grid :widget="$widget" />
                @break
            @case('spacer_divider')
                <x-cms.widgets.spacer-divider :widget="$widget" />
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
            @case('custom_html')
                <x-cms.widgets.custom-html :widget="$widget" />
                @break
            @case('media')
                <x-cms.widgets.media :widget="$widget" />
                @break
        @endswitch
    @endforeach
</section>
