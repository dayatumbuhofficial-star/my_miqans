@php
    $activePixels = \App\Models\TrackingPixel::activePixels();
@endphp

@foreach ($activePixels as $pixel)
@if (filled($pixel->footer_script))
<!-- Custom Footer Script: {{ e($pixel->name) }} -->
{!! $pixel->footer_script !!}
@endif
@endforeach
