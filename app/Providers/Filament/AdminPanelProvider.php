<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\AcademicOverviewStatsWidget;
use App\Filament\Widgets\FinancialOverviewWidget;
use App\Filament\Widgets\PendingActionsWidget;
use App\Filament\Widgets\ProductPerformanceAnalyticsWidget;
use App\Services\SiteSettingService;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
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
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName(fn (): string => (string) app(SiteSettingService::class)->get('admin_brand_name', 'MIQA Internal ERP'))
            ->brandLogo(fn (): string => app(SiteSettingService::class)->logoUrl())
            ->brandLogoHeight('2.5rem')
            ->favicon(fn (): string => app(SiteSettingService::class)->faviconUrl())
            ->font('Plus Jakarta Sans')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->sidebarCollapsibleOnDesktop()
            ->sidebarFullyCollapsibleOnDesktop()
            ->collapsibleNavigationGroups()
            ->navigationGroups([
                NavigationGroup::make('Marketing & CRM')
                    ->collapsible(),
                NavigationGroup::make('Produk & Program')
                    ->collapsible(),
                NavigationGroup::make('Akademik & LMS')
                    ->collapsible()
                    ->collapsed(),
                NavigationGroup::make('Keuangan')
                    ->collapsible()
                    ->collapsed(),
                NavigationGroup::make('Operasional (GA & HRD)')
                    ->collapsible()
                    ->collapsed(),
                NavigationGroup::make('Web Setup & Akses')
                    ->collapsible()
                    ->collapsed(),
            ])
            ->colors([
                'primary' => Color::hex('#D4AF37'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                FinancialOverviewWidget::class,
                AcademicOverviewStatsWidget::class,
                ProductPerformanceAnalyticsWidget::class,
                PendingActionsWidget::class,
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup('Web Setup & Akses')
                    ->navigationSort(10),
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
