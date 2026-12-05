<?php

namespace App\Providers\Filament;

use App\Filament\Miqans\Pages\Auth\Register;
use App\Services\SiteSettingService;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class MiqansPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('miqans')
            ->path('miqans')
            ->brandName(fn (): string => (string) app(SiteSettingService::class)->get('brand_name', 'My MIQANS'))
            ->brandLogo(fn (): string => app(SiteSettingService::class)->logoUrl())
            ->brandLogoHeight('2.5rem')
            ->favicon(fn (): string => app(SiteSettingService::class)->faviconUrl())
            ->font('Plus Jakarta Sans')
            ->viteTheme('resources/css/filament/miqans/theme.css')
            ->topNavigation()
            ->globalSearch(false)
            ->navigationGroups([
                NavigationGroup::make('Akademi'),
                NavigationGroup::make('Transaksi'),
            ])
            ->login()
            ->registration(Register::class)
            ->colors([
                'primary' => Color::hex('#D4AF37'),
            ])
            ->discoverResources(in: app_path('Filament/Miqans/Resources'), for: 'App\Filament\Miqans\Resources')
            ->discoverPages(in: app_path('Filament/Miqans/Pages'), for: 'App\Filament\Miqans\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Miqans/Widgets'), for: 'App\Filament\Miqans\Widgets')
            ->widgets([
                \App\Filament\Miqans\Widgets\MiqansWelcomeBannerWidget::class,
                \App\Filament\Miqans\Widgets\MiqansStatsOverviewWidget::class,
                \App\Filament\Miqans\Widgets\MiqansElearningWidget::class,
                \App\Filament\Miqans\Widgets\MiqansAnnouncementsWidget::class,
                \App\Filament\Miqans\Widgets\MiqansUpcomingSessionsWidget::class,
                \App\Filament\Miqans\Widgets\MiqansActiveExamsWidget::class,
            ])
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => view('filament.miqans.social-login-buttons')->render()
            )
            ->renderHook(
                PanelsRenderHook::AUTH_REGISTER_FORM_AFTER,
                fn (): string => view('filament.miqans.social-login-buttons')->render()
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
