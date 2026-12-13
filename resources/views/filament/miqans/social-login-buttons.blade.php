@php
    /** @var \App\Services\SiteSettingService $settings */
    $settings = app(\App\Services\SiteSettingService::class);
    $masterEnabled = $settings->bool('social_login_enabled', true);
    $googleEnabled = $masterEnabled && $settings->bool('social_login_google_enabled', true);
    $appleEnabled = $masterEnabled && $settings->bool('social_login_apple_enabled', true);
    $facebookEnabled = $masterEnabled && $settings->bool('social_login_facebook_enabled', true);
    $activeSocialCount = ($googleEnabled ? 1 : 0) + ($appleEnabled ? 1 : 0) + ($facebookEnabled ? 1 : 0);
    $panel = ($panel ?? 'miqans') === 'creator' ? 'creator' : 'miqans';
    $redirectTarget = $redirect ?? null;
    $routeExtra = $redirectTarget ? ['redirect' => $redirectTarget] : [];
@endphp

@if ($googleEnabled || $appleEnabled || $facebookEnabled)
<div class="mt-6 space-y-4">
    <div class="relative flex items-center justify-center">
        <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-slate-200 dark:border-white/10"></div>
        </div>
        <div class="relative px-3 bg-white dark:bg-gray-900 text-xs text-slate-500 dark:text-slate-400 font-medium">
            Atau lanjutkan dengan
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat({{ max(1, $activeSocialCount) }}, minmax(0, 1fr)); gap: 10px;">
        @if ($googleEnabled)
        <a href="{{ route('auth.social.redirect', array_merge(['provider' => 'google', 'panel' => $panel], $routeExtra)) }}"
           class="w-full inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-white/5 hover:bg-slate-50 dark:hover:bg-white/10 text-slate-700 dark:text-slate-200 text-xs font-semibold shadow-sm transition hover:scale-[1.01] active:scale-[0.99]">
            <svg class="h-4 w-4" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
            </svg>
            <span>Google</span>
        </a>
        @endif

        @if ($appleEnabled)
        <a href="{{ route('auth.social.redirect', array_merge(['provider' => 'apple', 'panel' => $panel], $routeExtra)) }}"
           class="w-full inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-white/5 hover:bg-slate-50 dark:hover:bg-white/10 text-slate-800 dark:text-white text-xs font-semibold shadow-sm transition hover:scale-[1.01] active:scale-[0.99]">
            <svg class="h-4 w-4 fill-current" viewBox="0 0 170 170">
                <path d="M150.37 130.25c-2.45 5.66-5.35 10.87-8.71 15.66-4.58 6.53-8.33 11.05-11.22 13.56-4.48 4.12-9.28 6.23-14.42 6.35-3.69 0-8.14-1.05-13.32-3.18-5.19-2.12-9.97-3.17-14.34-3.17-4.58 0-9.49 1.05-14.75 3.17-5.26 2.13-9.5 3.24-12.74 3.35-4.35.13-9.16-1.9-14.42-6.08-3.69-3.08-7.7-7.85-12.04-14.3-6.41-9.5-11.41-20.2-15-32.09-3.59-11.9-5.38-23.3-5.38-34.22 0-14.38 3.63-26.4 10.89-36.08 7.26-9.68 16.48-14.61 27.67-14.79 4.93 0 10.42 1.34 16.48 4.03 6.06 2.68 10.15 4.09 12.28 4.22 1.79 0 6.07-1.46 12.83-4.38 6.76-2.92 12.58-4.25 17.47-3.99 13.37.81 23.96 5.69 31.78 14.64-11.66 7.07-17.38 16.74-17.15 29.01.23 9.68 3.92 17.85 11.08 24.51 7.15 6.66 15.66 10.46 25.53 11.39-2.23 6.75-4.8 13.32-7.71 19.71zm-32.61-105.74c.11-6.19-2.07-12.11-6.53-17.76-4.46-5.65-9.98-9.4-16.57-11.25-.11 1.01-.16 1.83-.16 2.47 0 6.07 2.37 12.07 7.1 18 4.73 5.93 10.47 9.44 17.22 10.54-.36-.67-.84-1.29-1.06-2z"/>
            </svg>
            <span>Apple</span>
        </a>
        @endif

        @if ($facebookEnabled)
        <a href="{{ route('auth.social.redirect', array_merge(['provider' => 'facebook', 'panel' => $panel], $routeExtra)) }}"
           class="w-full inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-white/5 hover:bg-slate-50 dark:hover:bg-white/10 text-[#1877F2] dark:text-[#4793f5] text-xs font-semibold shadow-sm transition hover:scale-[1.01] active:scale-[0.99]">
            <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24">
                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
            </svg>
            <span>Facebook</span>
        </a>
        @endif
    </div>
</div>
@endif
