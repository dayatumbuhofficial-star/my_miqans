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
use Filament\Tables\View\TablesRenderHook;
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
        if (! app()->runningInConsole()) {
            $request = request();
            $forwardedProto = strtolower(trim(explode(',', (string) $request->header('X-Forwarded-Proto', ''))[0]));
            $forwardedHost = trim(explode(',', (string) $request->header('X-Forwarded-Host', ''))[0]);
            $host = $forwardedHost !== '' ? $forwardedHost : $request->getHttpHost();
            $isTunnelHost = str_contains($host, '.trycloudflare.com') || str_contains($host, '.ngrok');

            if ($forwardedProto === 'https' || $isTunnelHost) {
                $rootUrl = $host !== ''
                    ? 'https://' . $host
                    : (string) preg_replace('/^http:/i', 'https:', $request->getSchemeAndHttpHost());

                \Illuminate\Support\Facades\URL::forceScheme('https');
                \Illuminate\Support\Facades\URL::forceRootUrl($rootUrl);

                $publicDiskUrl = (string) config('filesystems.disks.public.url', '');
                if (
                    $publicDiskUrl === ''
                    || str_contains($publicDiskUrl, '127.0.0.1')
                    || str_contains($publicDiskUrl, 'localhost')
                ) {
                    config(['filesystems.disks.public.url' => rtrim($rootUrl, '/') . '/storage']);
                }
            }
        }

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

            if (! extension_loaded('intl')) {
                $table->selectGroupsOnly();
            }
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

        FilamentView::registerRenderHook(
            TablesRenderHook::TOOLBAR_SEARCH_BEFORE,
            static function (): string {
                return '<button type="button" x-show="$wire.excelFilters && Object.keys($wire.excelFilters).length > 0 || Boolean($wire.excelSortColumn)" x-cloak wire:click="resetExcelFilters" data-testid="reset-excel-filters-btn" style="display:inline-flex;align-items:center;gap:5px;padding:6px 11px;border-radius:8px;border:1px solid #f59e0b;background-color:#fffbeb;color:#b45309;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;"><span>✕</span><span>Reset Filter</span></button>';
            },
            scopes: [
                \App\Filament\Resources\MiqansCrm\Pages\ListMiqansCrms::class,
                \App\Filament\Resources\Orders\Pages\ListOrders::class,
            ],
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_START,
            static function (): string {
                return '<style>
                    .miqa-cp-studio-grid .fi-section {
                        background: #ffffff !important;
                        border: 1px solid #e2e8f0 !important;
                        border-radius: 16px !important;
                        box-shadow: 0 4px 16px -4px rgba(6, 30, 58, 0.06) !important;
                        overflow: hidden;
                    }
                    .miqa-cp-studio-grid .fi-section-header {
                        background: linear-gradient(180deg, #fafcff 0%, #f8fafc 100%) !important;
                        border-bottom: 1px solid #e2e8f0 !important;
                        padding: 16px 20px !important;
                    }
                    .miqa-cp-studio-grid .fi-section-header-heading {
                        color: #061E3A !important;
                        font-weight: 800 !important;
                        font-size: 14.5px !important;
                    }
                    .miqa-cp-studio-grid .fi-section-header-icon {
                        color: #D4AF37 !important;
                    }
                    .miqa-cp-studio-grid .fi-section-content {
                        padding: 20px !important;
                    }
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons {
                        display: flex !important;
                        flex-wrap: wrap !important;
                        gap: 8px !important;
                        background: transparent !important;
                        box-shadow: none !important;
                    }
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons .fi-btn,
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons label.fi-btn {
                        background: #ffffff !important;
                        color: #334155 !important;
                        border: 1px solid #cbd5e1 !important;
                        border-radius: 10px !important;
                        box-shadow: none !important;
                        font-weight: 700 !important;
                        padding: 8px 14px !important;
                        transition: all 0.15s ease !important;
                    }
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons .fi-btn svg,
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons label.fi-btn svg {
                        color: #64748b !important;
                    }
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons .fi-btn:hover,
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons label.fi-btn:hover {
                        background: #f8fafc !important;
                        border-color: #94a3b8 !important;
                        color: #061E3A !important;
                    }
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons input:checked + label.fi-btn,
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons .fi-btn[aria-checked="true"],
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons .fi-btn.fi-active {
                        background: #061E3A !important;
                        color: #ffffff !important;
                        border: 1px solid #061E3A !important;
                        box-shadow: 0 4px 12px rgba(6, 30, 58, 0.22) !important;
                    }
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons input:checked + label.fi-btn svg,
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons .fi-btn[aria-checked="true"] svg,
                    .miqa-cp-studio-grid .fi-fo-toggle-buttons .fi-btn.fi-active svg {
                        color: #ffffff !important;
                    }
                </style>';
            },
            scopes: [
                \App\Filament\Resources\ContentPlans\Pages\CreateContentPlan::class,
                \App\Filament\Resources\ContentPlans\Pages\EditContentPlan::class,
            ],
        );
    }
}
