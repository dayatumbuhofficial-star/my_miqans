@php
    $settings = app(\App\Services\SiteSettingService::class);
    $logoUrl = $logoUrl ?? $settings->logoUrl();
    $brandName = $brandName ?? (string) $settings->get('brand_name', 'My MIQANS');

    $panelId = \Filament\Facades\Filament::getCurrentPanel()?->getId();
    $isRegisterPage = ($this instanceof \Filament\Auth\Pages\Register)
        || str_contains(request()->path(), 'register');
    $redirectParam = request()->query('redirect');
    $redirectQuery = filled($redirectParam) ? ('?redirect=' . urlencode((string) $redirectParam)) : '';

    $authTogglePrompt = null;
    $authToggleLabel = null;
    $authToggleUrl = null;

    $publicBrandName = (string) $settings->get('brand_name', 'My MIQANS');
    $publicBrandTagline = (string) $settings->get('brand_tagline', "Muslim Qur'anic Academy Aqsyanna");

    if ($panelId === 'miqans') {
        $resolvedLeftBrandTitle = $publicBrandName;
        $resolvedLeftBrandSubtitle = $publicBrandTagline;
        if ($isRegisterPage) {
            $authTogglePrompt = 'Sudah punya akun MIQANS?';
            $authToggleLabel = 'Masuk di sini';
            $authToggleUrl = url('/miqans/login') . $redirectQuery;
        } else {
            $authTogglePrompt = 'Belum punya akun MIQANS?';
            $authToggleLabel = 'Daftar Sekarang';
            $authToggleUrl = url('/miqans/register') . $redirectQuery;
        }
    } elseif ($panelId === 'creator') {
        $resolvedLeftBrandTitle = 'Portal Kreator MIQA';
        $resolvedLeftBrandSubtitle = 'Ekosistem Kreator & Tutor ' . $publicBrandName;
        if ($isRegisterPage) {
            $authTogglePrompt = 'Sudah punya akun Kreator / Tutor?';
            $authToggleLabel = 'Masuk di sini';
            $authToggleUrl = url('/creator/login') . $redirectQuery;
        } else {
            $authTogglePrompt = 'Belum punya akun Kreator / Tutor?';
            $authToggleLabel = 'Daftar Sekarang';
            $authToggleUrl = url('/creator/register') . $redirectQuery;
        }
    } else {
        $resolvedLeftBrandTitle = $leftBrandTitle ?? (string) ($settings->get('admin_login_brand_title') ?: 'MIQA Internal ERP');
        $resolvedLeftBrandSubtitle = $leftBrandSubtitle ?? (string) ($settings->get('admin_login_brand_subtitle') ?: 'Integrated Management Console');
    }
@endphp

<div>
    <style>
        .miqa-admin-split {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr;
            background-color: #ffffff;
            color-scheme: light !important;
        }

        @media (min-width: 1024px) {
            .miqa-admin-split {
                min-height: 100vh;
                grid-template-columns: minmax(0, 1.85fr) minmax(420px, 1fr);
            }
        }

        .miqa-admin-slideshow {
            display: none;
            position: relative;
            overflow: hidden;
            background-color: #041428;
            color: #ffffff;
        }

        @media (min-width: 1024px) {
            .miqa-admin-slideshow {
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                padding: 3rem 3.5rem;
                position: sticky;
                top: 0;
                height: 100vh;
            }
        }

        @keyframes miqaKenBurns {
            0% {
                transform: scale(1) translate3d(0, 0, 0);
            }
            100% {
                transform: scale(1.12) translate3d(-1.2%, -0.8%, 0);
            }
        }

        .miqa-kenburns-layer {
            position: absolute;
            inset: -4%;
            animation: miqaKenBurns 14s ease-in-out infinite alternate;
            pointer-events: none;
        }

        .miqa-kenburns-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        /* Force crisp Light Mode on Right Form Pane regardless of Chrome Dark Mode / .dark */
        .miqa-admin-form-pane,
        html.dark .miqa-admin-form-pane,
        .dark .miqa-admin-form-pane {
            color-scheme: light !important;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 2.25rem 1.5rem;
            background-color: #ffffff !important;
            color: #0f172a !important;
            overflow-y: auto;
        }

        @media (min-width: 640px) {
            .miqa-admin-form-pane {
                padding: 2.75rem 2.5rem;
            }
        }

        .miqa-admin-form-box {
            width: 100%;
            max-width: 400px;
            color-scheme: light !important;
        }

        /* Labels & Field Headings */
        .miqa-admin-form-pane label,
        .miqa-admin-form-pane .fi-fo-field-wrp-label,
        .miqa-admin-form-pane .fi-fo-field-wrp-label span,
        .miqa-admin-form-pane .fi-fo-field-label,
        .miqa-admin-form-pane .fi-fo-field-label-content,
        html.dark .miqa-admin-form-pane label,
        html.dark .miqa-admin-form-pane .fi-fo-field-wrp-label span,
        .dark .miqa-admin-form-pane label,
        .dark .miqa-admin-form-pane .fi-fo-field-wrp-label span {
            color: #0f172a !important;
            font-weight: 600 !important;
        }

        /* Filament Input Wrappers */
        .miqa-admin-form-pane .fi-input-wrp,
        html.dark .miqa-admin-form-pane .fi-input-wrp,
        .dark .miqa-admin-form-pane .fi-input-wrp {
            background-color: #ffffff !important;
            color: #0f172a !important;
            border: 1px solid #cbd5e1 !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
        }

        .miqa-admin-form-pane .fi-input-wrp:focus-within,
        html.dark .miqa-admin-form-pane .fi-input-wrp:focus-within {
            border-color: #061E3A !important;
            box-shadow: 0 0 0 2px rgba(6, 30, 58, 0.14) !important;
        }

        /* Text Inputs & Chrome Autofill Override */
        .miqa-admin-form-pane input:not([type="checkbox"]):not([type="radio"]),
        .miqa-admin-form-pane textarea,
        .miqa-admin-form-pane select,
        .miqa-admin-form-pane .fi-input,
        html.dark .miqa-admin-form-pane input:not([type="checkbox"]):not([type="radio"]),
        .dark .miqa-admin-form-pane input:not([type="checkbox"]):not([type="radio"]) {
            background-color: #ffffff !important;
            color: #0f172a !important;
            -webkit-text-fill-color: #0f172a !important;
        }

        .miqa-admin-form-pane input:-webkit-autofill,
        .miqa-admin-form-pane input:-webkit-autofill:hover,
        .miqa-admin-form-pane input:-webkit-autofill:focus,
        .miqa-admin-form-pane input:-webkit-autofill:active {
            -webkit-text-fill-color: #0f172a !important;
            -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
            box-shadow: 0 0 0 1000px #ffffff inset !important;
            caret-color: #0f172a !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        .miqa-admin-form-pane .fi-input-wrp button,
        .miqa-admin-form-pane .fi-input-wrp svg {
            color: #475569 !important;
        }

        .miqa-admin-form-pane input[type="checkbox"] {
            background-color: #ffffff !important;
            border-color: #94a3b8 !important;
            accent-color: #061E3A;
        }

        /* Primary Submit Button */
        .miqa-admin-form-box .fi-btn.fi-color-primary {
            width: 100%;
            justify-content: center;
            background: linear-gradient(135deg, #E8C558 0%, #D4AF37 50%, #C89B2B 100%) !important;
            color: #041428 !important;
            font-weight: 700 !important;
            border-radius: 0.75rem !important;
        }

        /* 2-Tab Role Switcher Override */
        .miqa-admin-form-pane .miqa-role-switcher-track,
        html.dark .miqa-admin-form-pane .miqa-role-switcher-track {
            background-color: #f1f5f9 !important;
            border: 1px solid #e2e8f0 !important;
        }

        .miqa-admin-form-pane .miqa-role-tab.is-active,
        html.dark .miqa-admin-form-pane .miqa-role-tab.is-active {
            background-color: #061E3A !important;
            color: #ffffff !important;
            border: 1px solid rgba(212, 175, 55, 0.75) !important;
        }

        .miqa-admin-form-pane .miqa-role-tab.is-active .miqa-role-title {
            color: #F4D57B !important;
        }

        .miqa-admin-form-pane .miqa-role-tab.is-active .miqa-role-sub {
            color: #e2e8f0 !important;
        }

        .miqa-admin-form-pane .miqa-role-tab:not(.is-active),
        html.dark .miqa-admin-form-pane .miqa-role-tab:not(.is-active) {
            background-color: transparent !important;
            color: #334155 !important;
            border-color: transparent !important;
        }

        .miqa-admin-form-pane .miqa-role-tab:not(.is-active) .miqa-role-title {
            color: #0f172a !important;
        }

        .miqa-admin-form-pane .miqa-role-tab:not(.is-active) .miqa-role-sub {
            color: #64748b !important;
        }

        /* Social Login Divider & Buttons Override */
        .miqa-admin-form-pane .miqa-social-divider-line,
        html.dark .miqa-admin-form-pane .miqa-social-divider-line {
            border-color: #e2e8f0 !important;
        }

        .miqa-admin-form-pane .miqa-social-divider-text,
        html.dark .miqa-admin-form-pane .miqa-social-divider-text {
            background-color: #ffffff !important;
            color: #64748b !important;
        }

        .miqa-admin-form-pane .miqa-social-btn,
        html.dark .miqa-admin-form-pane .miqa-social-btn {
            background-color: #ffffff !important;
            color: #0f172a !important;
            border: 1px solid #cbd5e1 !important;
        }

        .miqa-admin-form-pane .miqa-social-btn:hover {
            background-color: #f8fafc !important;
        }
    </style>

    <div class="miqa-admin-split">
        {{-- Left 65% Desktop: Reusable Ken Burns Slideshow --}}
        @include('components.auth-split-slideshow', [
            'panelContext' => $panelId,
            'leftBrandTitle' => $resolvedLeftBrandTitle,
            'leftBrandSubtitle' => $resolvedLeftBrandSubtitle,
        ])

        {{-- Right 35% Desktop: Scrollable Auth Form --}}
        <div class="miqa-admin-form-pane">
            <div class="miqa-admin-form-box">
                <div style="margin-bottom: 1.5rem;">
                    <a href="{{ url('/') }}" style="display: inline-block; margin-bottom: 0.85rem;">
                        <img src="{{ $logoUrl }}" alt="{{ $brandName }}" style="height: 46px; width: auto;">
                    </a>
                    <h2 style="font-size: 22px; font-weight: 800; color: #061E3A; margin: 0;">
                        {{ $this->getHeading() }}
                    </h2>
                    @if (filled($this->getSubheading()))
                        <p style="font-size: 13px; color: #64748B; margin-top: 6px;">
                            {{ $this->getSubheading() }}
                        </p>
                    @endif
                </div>

                {{ $this->content }}

                @if ($authToggleUrl)
                    <div
                        data-testid="auth-toggle-link"
                        style="margin-top: 1.35rem; padding-top: 1rem; border-top: 1px solid #e2e8f0; text-align: center; font-size: 13px; color: #475569;"
                    >
                        <span>{{ $authTogglePrompt }}</span>
                        <a
                            href="{{ $authToggleUrl }}"
                            style="margin-left: 4px; font-weight: 800; color: #061E3A; text-decoration: underline; text-decoration-color: #D4AF37; text-underline-offset: 3px;"
                        >
                            {{ $authToggleLabel }}
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
