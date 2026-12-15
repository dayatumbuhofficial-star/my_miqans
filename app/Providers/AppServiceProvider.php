<?php

namespace App\Providers;

use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Order;
use App\Observers\BatchObserver;
use App\Observers\BillingInvoiceObserver;
use App\Observers\OrderObserver;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register BatchObserver for automatic Batch-to-Community group lifecycle
        Batch::observe(BatchObserver::class);

        // Register OrderObserver so any transition of orders.payment_status to 'paid' auto-fulfills idempotently
        Order::observe(OrderObserver::class);

        // Register BillingInvoiceObserver so new/paid SPP invoices automatically notify MIQANS
        BillingInvoice::observe(BillingInvoiceObserver::class);

        // Ensure super_admin always has unrestricted access to all Policies and Filament Resources
        Gate::before(function ($user, string $ability): ?bool {
            return (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) ? true : null;
        });

        // Global Modern Indonesian Empty States & CreateAction Labels across Filament Panels
        Table::configureUsing(function (Table $table): void {
            $table
                ->emptyStateIcon(Heroicon::OutlinedInboxStack)
                ->emptyStateHeading(fn (Table $t): string => 'Belum Ada ' . ($t->getPluralModelLabel() ?: 'Data'))
                ->emptyStateDescription('Data belum tersedia untuk periode atau filter yang dipilih. Ubah rentang tanggal atau tambahkan data baru.');
        });

        CreateAction::configureUsing(function (CreateAction $action): void {
            $action->label(fn (CreateAction $a): string => 'Tambah ' . ($a->getModelLabel() ?: 'Data'));
        });

        // Register Role Switcher Tabs & Social Login Buttons for MIQANS and Creator auth cards (never /admin)
        $resolvePublicAuthPanel = static function (): ?string {
            $panelId = Filament::getCurrentPanel()?->getId();

            return in_array($panelId, ['miqans', 'creator'], true) ? $panelId : null;
        };

        FilamentView::registerRenderHook(
            PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
            static fn (): string => ($panel = $resolvePublicAuthPanel()) !== null
                ? view('filament.auth.role-switcher-tabs', ['activePanel' => $panel, 'mode' => 'login'])->render()
                : ''
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::AUTH_REGISTER_FORM_BEFORE,
            static fn (): string => ($panel = $resolvePublicAuthPanel()) !== null
                ? view('filament.auth.role-switcher-tabs', ['activePanel' => $panel, 'mode' => 'register'])->render()
                : ''
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
            static fn (): string => ($panel = $resolvePublicAuthPanel()) !== null
                ? view('filament.miqans.social-login-buttons', ['panel' => $panel])->render()
                : ''
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::AUTH_REGISTER_FORM_AFTER,
            static fn (): string => ($panel = $resolvePublicAuthPanel()) !== null
                ? view('filament.miqans.social-login-buttons', ['panel' => $panel])->render()
                : ''
        );
    }
}
