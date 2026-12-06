@props(['creatorIds' => []])
@php
    /** @var \App\Services\SiteSettingService $settings */
    $settings = app(\App\Services\SiteSettingService::class);
    $activePixels = \App\Models\TrackingPixel::activePixels();
    $creatorPixels = \App\Models\CreatorPixel::activeForCreatorIds(is_array($creatorIds) ? $creatorIds : []);
    $combinedPixels = $activePixels->concat($creatorPixels);

    // Multi-Pixel collections by platform (Global MIQA + Active Creator Pixels)
    $gtmPixels = $combinedPixels->where('platform', 'google_tag_manager');
    $metaPixels = $combinedPixels->where('platform', 'meta_pixel');
    $tiktokPixels = $combinedPixels->where('platform', 'tiktok_pixel');
    $snackPixels = $combinedPixels->where('platform', 'snackvideo_pixel');
    $gaPixels = $combinedPixels->where('platform', 'google_analytics');

    // Legacy fallback from site_settings if enabled
    $legacyGtmEnabled = $settings->bool('gtm_enabled') && filled($settings->get('gtm_container_id'));
    $legacyGtmId = trim((string) $settings->get('gtm_container_id', ''));

    $legacyMetaEnabled = $settings->bool('meta_pixel_enabled') && filled($settings->get('meta_pixel_id'));
    $legacyMetaId = trim((string) $settings->get('meta_pixel_id', ''));

    $legacyTiktokEnabled = $settings->bool('tiktok_pixel_enabled') && filled($settings->get('tiktok_pixel_id'));
    $legacyTiktokId = trim((string) $settings->get('tiktok_pixel_id', ''));

    $legacySnackEnabled = $settings->bool('snackvideo_pixel_enabled') && filled($settings->get('snackvideo_pixel_id'));
    $legacySnackId = trim((string) $settings->get('snackvideo_pixel_id', ''));

    $customHead = $settings->get('custom_head_script');

    // Merge unique IDs for base scripts
    $gtmIds = $gtmPixels->pluck('pixel_id')->filter(fn ($id) => filled($id))->map(fn ($id) => trim((string) $id))->unique()->values()->all();
    if ($legacyGtmEnabled && ! in_array($legacyGtmId, $gtmIds, true)) {
        $gtmIds[] = $legacyGtmId;
    }

    $metaIds = $metaPixels->pluck('pixel_id')->filter(fn ($id) => filled($id))->map(fn ($id) => trim((string) $id))->unique()->values()->all();
    if ($legacyMetaEnabled && ! in_array($legacyMetaId, $metaIds, true)) {
        $metaIds[] = $legacyMetaId;
    }

    $tiktokIds = $tiktokPixels->pluck('pixel_id')->filter(fn ($id) => filled($id))->map(fn ($id) => trim((string) $id))->unique()->values()->all();
    if ($legacyTiktokEnabled && ! in_array($legacyTiktokId, $tiktokIds, true)) {
        $tiktokIds[] = $legacyTiktokId;
    }

    $snackIds = $snackPixels->pluck('pixel_id')->filter(fn ($id) => filled($id))->map(fn ($id) => trim((string) $id))->unique()->values()->all();
    if ($legacySnackEnabled && ! in_array($legacySnackId, $snackIds, true)) {
        $snackIds[] = $legacySnackId;
    }

    $gaIds = $gaPixels->pluck('pixel_id')->filter(fn ($id) => filled($id))->map(fn ($id) => trim((string) $id))->unique()->values()->all();
@endphp

@foreach ($gtmIds as $gtmId)
<!-- Google Tag Manager ({{ e($gtmId) }}) -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','{{ e($gtmId) }}');</script>
<!-- End Google Tag Manager -->
@endforeach

@if (! empty($gaIds))
<!-- Google Analytics 4 (GA4) -->
<script async src="https://www.googletagmanager.com/gtag/js?id={{ e($gaIds[0]) }}"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
@foreach ($gaIds as $gaId)
gtag('config', '{{ e($gaId) }}');
@endforeach
</script>
<!-- End Google Analytics 4 -->
@endif

@if (! empty($metaIds))
<!-- Meta Pixel Code (Multi-Pixel Support) -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
@foreach ($metaIds as $metaId)
fbq('init', '{{ e($metaId) }}');
@endforeach
fbq('track', 'PageView');
</script>
@foreach ($metaIds as $metaId)
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id={{ e($metaId) }}&ev=PageView&noscript=1"
/></noscript>
@endforeach
<!-- End Meta Pixel Code -->
@endif

@if (! empty($tiktokIds))
<!-- TikTok Pixel Code (Multi-Pixel Support) -->
<script>
!function (w, d, t) {
  w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};
@foreach ($tiktokIds as $tiktokId)
  ttq.load('{{ e($tiktokId) }}');
@endforeach
  ttq.page();
}(window, document, 'ttq');
</script>
<!-- End TikTok Pixel Code -->
@endif

@if (! empty($snackIds))
<!-- SnackVideo Pixel Code (Multi-Pixel Support) -->
<script>
!function(e,t){"object"==typeof exports&&"object"==typeof module?module.exports=t():"function"==typeof define&&define.amd?define([],t):"object"==typeof exports?exports.install=t():e.kwaiq=t()}(window,(function(){return function(e){var t={};function n(r){if(t[r])return t[r].exports;var o=t[r]={i:r,l:!1,exports:{}};return e[r].call(o.exports,o,o.exports,n),o.l=!0,o.exports}return n.m=e,n.c=t,n.d=function(e,t,r){n.o(e,t)||Object.defineProperty(e,t,{enumerable:!0,get:r})},n.r=function(e){"undefined"!=typeof Symbol&&Symbol.toStringTag&&Object.defineProperty(e,Symbol.toStringTag,{value:"Module"}),Object.defineProperty(e,"__esModule",{value:!0})},n.t=function(e,t){if(1&t&&(e=n(e)),8&t)return e;if(4&t&&"object"==typeof e&&e&&e.__esModule)return e;var r=Object.create(null);if(n.r(r),Object.defineProperty(r,"default",{enumerable:!0,value:e}),2&t&&"string"!=typeof e)for(var o in e)n.d(r,o,function(t){return e[t]}.bind(null,o));return r},n.n=function(e){var t=e&&e.__esModule?function(){return e.default}:function(){return e};return n.d(t,"a",t),t},n.o=function(e,t){return Object.prototype.hasOwnProperty.call(e,t)},n.p="",n(n.s=0)}([function(e,t){var n=[];window.kwaiq=window.kwaiq||n;window.kwaiq.load=function(id){window.kwaiq._id=id};window.kwaiq.page=function(){window.kwaiq.push(["page"])};window.kwaiq.track=function(ev,pl){window.kwaiq.push(["track",ev,pl])};return window.kwaiq}])})));
@foreach ($snackIds as $snackId)
kwaiq.load('{{ e($snackId) }}');
@endforeach
kwaiq.page();
</script>
<!-- End SnackVideo Pixel Code -->
@endif

@foreach ($combinedPixels as $pixel)
@if (filled($pixel->header_script))
<!-- Custom Header Script: {{ e($pixel->name) }} -->
{!! $pixel->header_script !!}
@endif
@endforeach

@if (filled($customHead))
{!! $customHead !!}
@endif

<!-- MIQA Unified E-Commerce Event Dispatcher -->
<script>
window.dataLayer = window.dataLayer || [];
window.miqaTrackEvent = function (eventName, payload) {
    payload = payload || {};
    try {
        window.dataLayer.push(Object.assign({ event: eventName }, payload));
        if (typeof window.fbq === 'function') {
            window.fbq('track', eventName, payload);
        }
        if (typeof window.ttq === 'object' && typeof window.ttq.track === 'function') {
            window.ttq.track(eventName, payload);
        }
        if (typeof window.kwaiq === 'object' && typeof window.kwaiq.track === 'function') {
            window.kwaiq.track(eventName, payload);
        }
        if (typeof window.gtag === 'function') {
            window.gtag('event', eventName, payload);
        }
    } catch (e) {}
};
</script>
