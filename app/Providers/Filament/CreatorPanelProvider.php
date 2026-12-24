<?php

namespace App\Providers\Filament;

use App\Filament\Creator\Pages\Auth\Login;
use App\Filament\Creator\Pages\Auth\Register;
use App\Filament\Creator\Widgets\CreatorProductPerformanceWidget;
use App\Filament\Creator\Widgets\CreatorStatsOverviewWidget;
use App\Services\SiteSettingService;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class CreatorPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('creator')
            ->path('creator')
            ->brandName('MIQA Creator Center')
            ->brandLogo(fn (): string => app(SiteSettingService::class)->logoUrl())
            ->brandLogoHeight('2.5rem')
            ->favicon(fn (): string => app(SiteSettingService::class)->faviconUrl())
            ->font('Plus Jakarta Sans')
            ->viteTheme('resources/css/filament/miqans/theme.css')
            ->sidebarCollapsibleOnDesktop()
            ->globalSearch(false)
            ->login(Login::class)
            ->registration(Register::class)
            ->colors([
                'primary' => Color::hex('#D4AF37'),
            ])
            ->discoverResources(in: app_path('Filament/Creator/Resources'), for: 'App\Filament\Creator\Resources')
            ->discoverPages(in: app_path('Filament/Creator/Pages'), for: 'App\Filament\Creator\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Creator/Widgets'), for: 'App\Filament\Creator\Widgets')
            ->widgets([
                CreatorStatsOverviewWidget::class,
                CreatorProductPerformanceWidget::class,
            ])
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
