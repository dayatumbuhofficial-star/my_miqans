<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Http\Middleware\AdminAuthenticate;
use App\Services\SiteSettingService;
use App\Support\AdminDateFilter;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path((string) config('app.admin_panel_path', 'miqa-console-9x72'))
            ->brandName(fn (): string => (string) app(SiteSettingService::class)->get('admin_brand_name', 'MIQA Internal ERP'))
            ->brandLogo(fn (): string => app(SiteSettingService::class)->logoUrl())
            ->brandLogoHeight('2.5rem')
            ->favicon(fn (): string => app(SiteSettingService::class)->faviconUrl())
            ->font('Plus Jakarta Sans')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login(\App\Filament\Pages\Auth\AdminLogin::class)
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
            ->widgets([])
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): string => view('filament.admin.custom-theme-styles')->render()
            )
            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE,
                function (): string {
                    if (! Auth::check() || ! AdminDateFilter::shouldRenderHeaderPicker()) {
                        return '';
                    }

                    $pk = AdminDateFilter::resolvePageKey();

                    return Blade::render(
                        '<div wire:key="miqa-hdr-tools-{{ $pk }}" class="inline-flex items-center me-1">@livewire(\'page-date-range-picker\', [\'pageKey\' => $pk], key(\'miqa-drp-\' . $pk))</div>',
                        ['pk' => $pk]
                    );
                }
            )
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
                AdminAuthenticate::class,
            ]);
    }
}
