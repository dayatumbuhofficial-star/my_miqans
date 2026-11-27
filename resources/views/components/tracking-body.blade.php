@php
    /** @var \App\Services\SiteSettingService $settings */
    $settings = app(\App\Services\SiteSettingService::class);
    $activePixels = \App\Models\TrackingPixel::activePixels();

    $gtmIds = $activePixels
        ->where('platform', 'google_tag_manager')
        ->pluck('pixel_id')
        ->filter(fn ($id) => filled($id))
        ->map(fn ($id) => trim((string) $id))
        ->unique()
        ->values()
        ->all();

    $legacyGtmEnabled = $settings->bool('gtm_enabled') && filled($settings->get('gtm_container_id'));
    $legacyGtmId = trim((string) $settings->get('gtm_container_id', ''));
    if ($legacyGtmEnabled && ! in_array($legacyGtmId, $gtmIds, true)) {
        $gtmIds[] = $legacyGtmId;
    }

    $customBody = $settings->get('custom_body_script');
@endphp

@foreach ($gtmIds as $gtmId)
<!-- Google Tag Manager (noscript: {{ e($gtmId) }}) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ e($gtmId) }}"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
@endforeach

@if (filled($customBody))
{!! $customBody !!}
@endif
