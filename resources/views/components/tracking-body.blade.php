@php
    /** @var \App\Services\SiteSettingService $settings */
    $settings = app(\App\Services\SiteSettingService::class);

    $gtmEnabled = $settings->bool('gtm_enabled') && filled($settings->get('gtm_container_id'));
    $gtmId = trim((string) $settings->get('gtm_container_id', ''));
    $customBody = $settings->get('custom_body_script');
@endphp

@if ($gtmEnabled)
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ e($gtmId) }}"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
@endif

@if (filled($customBody))
{!! $customBody !!}
@endif
