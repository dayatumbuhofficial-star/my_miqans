<?php

namespace App\Filament\Pages;

use App\Services\Shipping\ShippingService;
use App\Services\SiteSettingService;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ShippingSettingsPage extends Page
{
    protected static ?string $slug = 'shipping-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Web Setup & Akses';

    protected static ?string $navigationLabel = 'Ekspedisi & Ongkir';

    protected static ?string $title = 'Pengaturan Ekspedisi & Integrasi Ongkir (Produk Fisik)';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.shipping-settings-page';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin_internal', 'general_affair', 'marketing']);
    }

    public function mount(SiteSettingService $settingService): void
    {
        $this->form->fill([
            'shipping_provider' => (string) $settingService->get('shipping_provider', 'fallback'),
            'shipping_api_key' => (string) $settingService->get('shipping_api_key', ''),
            'shipping_origin_city' => (string) $settingService->get('shipping_origin_city', 'Bandung'),
            'shipping_origin_city_id' => (string) $settingService->get('shipping_origin_city_id', '23'),
            'shipping_origin_postal_code' => (string) $settingService->get('shipping_origin_postal_code', '40111'),
            'shipping_enabled_couriers' => $settingService->array('shipping_enabled_couriers', ShippingService::defaultEnabledCouriers()),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Provider Ekspedisi Modular (Lokal / RajaOngkir / Biteship / KiriminAja / Komship / Instan)')
                    ->description('Pilih mode/provider pengiriman produk fisik. Jika API Key diisi untuk RajaOngkir atau Biteship, tarif diambil real-time; jika kosong atau memakai mode Lokal/Instan, sistem menghitung tarif & estimasi otomatis sesuai kurir aktif.')
                    ->schema([
                        Select::make('shipping_provider')
                            ->label('Mode / Provider Ekspedisi')
                            ->options(ShippingService::availableProviders())
                            ->default('fallback')
                            ->required(),

                        TextInput::make('shipping_api_key')
                            ->label('API Key Provider (RajaOngkir / Biteship / KiriminAja / Komship)')
                            ->password()
                            ->revealable()
                            ->placeholder('Kosongkan untuk menggunakan kalkulator berat otomatis')
                            ->maxLength(255),

                        TextInput::make('shipping_origin_city')
                            ->label('Kota Asal Pengiriman')
                            ->default('Bandung')
                            ->required()
                            ->maxLength(120),

                        TextInput::make('shipping_origin_city_id')
                            ->label('Origin City ID (RajaOngkir)')
                            ->default('23')
                            ->maxLength(30),

                        TextInput::make('shipping_origin_postal_code')
                            ->label('Kode Pos Asal (Biteship)')
                            ->default('40111')
                            ->maxLength(20),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Kurir Ekspedisi Aktif di Halaman Checkout')
                    ->description('Centang kurir Reguler/Ekonomi, Kargo, maupun Instan/Same Day yang ingin ditampilkan kepada pembeli produk fisik saat checkout.')
                    ->schema([
                        CheckboxList::make('shipping_enabled_couriers')
                            ->label('Pilih Kurir Ekspedisi Aktif')
                            ->options(ShippingService::courierChecklistOptions())
                            ->columns(3)
                            ->bulkToggleable()
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function save(SiteSettingService $settingService): void
    {
        $state = $this->form->getState();

        $apiKey = (string) ($state['shipping_api_key'] ?? '');
        unset($state['shipping_api_key']);

        $settingService->setMany($state, 'shipping');
        $settingService->set('shipping_api_key', $apiKey, 'shipping', true);

        Notification::make()
            ->title('Pengaturan Ekspedisi & Ongkir berhasil disimpan!')
            ->success()
            ->send();
    }
}
