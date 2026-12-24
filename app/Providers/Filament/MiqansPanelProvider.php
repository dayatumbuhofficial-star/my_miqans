<?php

namespace App\Providers\Filament;

use App\Filament\Miqans\Pages\Auth\EditProfile;
use App\Filament\Miqans\Pages\Auth\Login;
use App\Filament\Miqans\Pages\Auth\Register;
use App\Services\SiteSettingService;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;
use Filament\Widgets\AccountWidget;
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
            ->brandLogoHeight('2.15rem')
            ->favicon(fn (): string => app(SiteSettingService::class)->faviconUrl())
            ->font('Plus Jakarta Sans')
            ->viteTheme('resources/css/filament/miqans/theme.css')
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString('<link rel="manifest" href="/manifest.json"><meta name="theme-color" content="#061E3A">')
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => \Illuminate\Support\Facades\Blade::render('@livewire(\App\Livewire\MiqansNavBadgePoller::class)')
            )
            ->topNavigation()
            ->databaseNotifications()
            ->databaseNotificationsPolling('10s')
            ->globalSearch(false)
            ->navigationGroups([
                NavigationGroup::make('Akademi'),
                NavigationGroup::make('Transaksi'),
            ])
            ->navigationItems([
                NavigationItem::make('Beranda / Katalog')
                    ->url('/')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->sort(-10),
            ])
            ->login(Login::class)
            ->registration(Register::class)
            ->profile(EditProfile::class, isSimple: false)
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
                \App\Filament\Miqans\Widgets\MiqansWebPushPromptWidget::class,
                \App\Filament\Miqans\Widgets\MiqansSppReminderWidget::class,
                \App\Filament\Miqans\Widgets\MiqansRecentNotificationsWidget::class,
                \App\Filament\Miqans\Widgets\MiqansStatsOverviewWidget::class,
                \App\Filament\Miqans\Widgets\MiqansElearningWidget::class,
                \App\Filament\Miqans\Widgets\MiqansAnnouncementsWidget::class,
                \App\Filament\Miqans\Widgets\MiqansUpcomingSessionsWidget::class,
                \App\Filament\Miqans\Widgets\MiqansActiveExamsWidget::class,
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
