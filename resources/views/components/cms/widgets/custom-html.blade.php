@props(['widget'])

@php
    $settings = $widget->settings ?? [];
    $html = (string) ($settings['html'] ?? '');
    $css = trim((string) ($settings['css'] ?? ''));
    $isFull = ($settings['width_mode'] ?? 'container') === 'full';
@endphp

<div class="{{ $isFull ? 'w-full' : 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8' }}">
    @if($css !== '')
        <style>{!! $css !!}</style>
    @endif
    {!! $html !!}
</div>
