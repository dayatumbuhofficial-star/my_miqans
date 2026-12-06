@props(['creatorIds' => []])
@php
    $activePixels = \App\Models\TrackingPixel::activePixels();
    $creatorPixels = \App\Models\CreatorPixel::activeForCreatorIds(is_array($creatorIds) ? $creatorIds : []);
    $combinedPixels = $activePixels->concat($creatorPixels);
@endphp

@foreach ($combinedPixels as $pixel)
@if (filled($pixel->footer_script))
<!-- Custom Footer Script: {{ e($pixel->name) }} -->
{!! $pixel->footer_script !!}
@endif
@endforeach
