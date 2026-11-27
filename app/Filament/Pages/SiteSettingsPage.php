<?php

namespace App\Filament\Pages;

use App\Services\SiteSettingService;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class SiteSettingsPage extends Page
{
    protected static ?string $slug = 'site-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'CMS & Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan Brand & Pixel';

    protected static ?string $title = 'CMS Pengaturan Brand & Tracking Pixel';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.site-settings-page';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin_internal', 'marketing']);
    }

    public function mount(SiteSettingService $settingService): void
    {
        $all = $settingService->all();

        foreach (['gtm_enabled', 'meta_pixel_enabled', 'tiktok_pixel_enabled', 'snackvideo_pixel_enabled'] as $boolKey) {
            $all[$boolKey] = $settingService->bool($boolKey);
        }

        $this->form->fill($all);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Pengaturan CMS & Tracking')
                    ->tabs([
                        Tab::make('Identitas Brand')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                Section::make('Identitas Utama & SEO')
                                    ->description('Atur nama brand, tagline, dan deskripsi meta SEO untuk Storefront serta Panel MIQANS.')
                                    ->schema([
                                        TextInput::make('brand_name')
                                            ->label('Nama Brand / Portal (My MIQANS)')
                                            ->placeholder('My MIQANS')
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('admin_brand_name')
                                            ->label('Nama Panel Internal ERP')
                                            ->placeholder('MIQA Internal ERP')
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('brand_tagline')
                                            ->label('Tagline Brand')
                                            ->placeholder("Muslim Qur'anic Academy Aqsyanna")
                                            ->maxLength(255)
                                            ->columnSpanFull(),

                                        Textarea::make('meta_description')
                                            ->label('Meta Description (SEO)')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),

                                Section::make('Logo, Favicon & Palet Warna Brand')
                                    ->description('Unggah logo utama, logo alternatif/putih, favicon, serta warna identitas MIQA.')
                                    ->schema([
                                        FileUpload::make('brand_logo')
                                            ->label('Logo Utama')
                                            ->image()
                                            ->disk('public')
                                            ->directory('branding'),

                                        FileUpload::make('brand_logo_white')
                                            ->label('Logo Putih / Alternatif (Opsional)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('branding'),

                                        FileUpload::make('brand_favicon')
                                            ->label('Favicon (.png / .ico)')
                                            ->disk('public')
                                            ->directory('branding')
                                            ->acceptedFileTypes(['image/png', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/webp']),

                                        ColorPicker::make('primary_color')
                                            ->label('Warna Primary / Gold Accent')
                                            ->default('#D4AF37')
                                            ->required(),

                                        ColorPicker::make('navy_color')
                                            ->label('Warna Surface Navy')
                                            ->default('#061E3A')
                                            ->required(),
                                    ])
                                    ->columns(3),
                            ]),

                        Tab::make('Kontak & Sosial Media')
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->schema([
                                Section::make('Kontak Resmi & Tautan Sosial Media MIQA')
                                    ->description('Informasi ini otomatis ditampilkan pada bagian Footer dan kontak Storefront publik.')
                                    ->schema([
                                        TextInput::make('contact_whatsapp')
                                            ->label('Nomor WhatsApp Admin')
                                            ->placeholder('6281234567890')
                                            ->maxLength(30),

                                        TextInput::make('contact_email')
                                            ->label('Email Resmi')
                                            ->email()
                                            ->placeholder('info@miqa.web.id')
                                            ->maxLength(255),

                                        TextInput::make('website_url')
                                            ->label('Link Website Utama')
                                            ->placeholder('https://miqa.web.id')
                                            ->maxLength(255),

                                        TextInput::make('social_instagram')
                                            ->label('Link Instagram')
                                            ->placeholder('https://instagram.com/miqa.official')
                                            ->maxLength(255),

                                        TextInput::make('social_tiktok')
                                            ->label('Link TikTok')
                                            ->placeholder('https://tiktok.com/@miqa.official')
                                            ->maxLength(255),

                                        TextInput::make('social_youtube')
                                            ->label('Link YouTube')
                                            ->placeholder('https://youtube.com/@miqaofficial')
                                            ->maxLength(255),

                                        TextInput::make('social_facebook')
                                            ->label('Link Facebook')
                                            ->placeholder('https://facebook.com/miqaofficial')
                                            ->maxLength(255),

                                        Textarea::make('contact_address')
                                            ->label('Alamat Sekretariat MIQA')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('Tracking Pixel & Tag Manager')
                            ->icon(Heroicon::OutlinedChartBarSquare)
                            ->schema([
                                Section::make('Google Tag Manager & Advertising Pixels')
                                    ->description('Aktifkan dan masukkan ID Pixel untuk melacak event PageView, ViewContent, AddToCart, InitiateCheckout, dan Purchase secara otomatis.')
                                    ->schema([
                                        Toggle::make('gtm_enabled')
                                            ->label('Aktifkan Google Tag Manager (GTM)')
                                            ->default(false),

                                        TextInput::make('gtm_container_id')
                                            ->label('GTM Container ID')
                                            ->placeholder('GTM-XXXXXXX')
                                            ->maxLength(64),

                                        Toggle::make('meta_pixel_enabled')
                                            ->label('Aktifkan Meta Pixel (Facebook / Instagram)')
                                            ->default(false),

                                        TextInput::make('meta_pixel_id')
                                            ->label('Meta Pixel ID')
                                            ->placeholder('123456789012345')
                                            ->maxLength(64),

                                        Toggle::make('tiktok_pixel_enabled')
                                            ->label('Aktifkan TikTok Pixel')
                                            ->default(false),

                                        TextInput::make('tiktok_pixel_id')
                                            ->label('TikTok Pixel ID')
                                            ->placeholder('CXXXXXXXXXXXXXXX')
                                            ->maxLength(64),

                                        Toggle::make('snackvideo_pixel_enabled')
                                            ->label('Aktifkan SnackVideo Pixel')
                                            ->default(false),

                                        TextInput::make('snackvideo_pixel_id')
                                            ->label('SnackVideo Pixel ID')
                                            ->placeholder('SV-XXXXXXXXXXXX')
                                            ->maxLength(64),
                                    ])
                                    ->columns(2),

                                Section::make('Custom Scripts (Opsional)')
                                    ->description('Script HTML/JS tambahan untuk verifikasi domain atau analytics kustom.')
                                    ->schema([
                                        Textarea::make('custom_head_script')
                                            ->label('Custom Head Script (Di dalam <head>)')
                                            ->rows(4),

                                        Textarea::make('custom_body_script')
                                            ->label('Custom Body Script (Setelah <body>)')
                                            ->rows(4),
                                    ])
                                    ->columns(2),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function save(SiteSettingService $settingService): void
    {
        $state = $this->form->getState();
        $settingService->setMany($state);

        Notification::make()
            ->title('Pengaturan Brand & Tracking Pixel berhasil disimpan dan cache telah diperbarui!')
            ->success()
            ->send();
    }
}
