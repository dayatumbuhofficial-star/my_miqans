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
class BrandSettingsPage extends Page
{
    protected static ?string $slug = 'brand-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Web Setup & Akses';

    protected static ?string $navigationLabel = 'Pengaturan Brand';

    protected static ?string $title = 'Pengaturan Identitas Brand & Kontak MIQA';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.brand-settings-page';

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
        $all['creator_require_ktp'] = $settingService->bool('creator_require_ktp', false);

        $this->form->fill($all);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Pengaturan Brand & Kontak')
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

                                Section::make('Pengaturan Portal Kreator / Tutor (/creator)')
                                    ->description('Atur kebijakan verifikasi identitas (KTP) bagi Kreator / Tutor di MIQA Creator Center.')
                                    ->schema([
                                        Toggle::make('creator_require_ktp')
                                            ->label('Wajibkan KTP / Identitas untuk Kreator')
                                            ->helperText('Jika aktif, Kreator wajib melengkapi Nomor KTP & Upload Foto KTP pada halaman Profil Creator Center. Jika nonaktif, KTP bersifat opsional.')
                                            ->default(false),
                                    ]),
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
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function save(SiteSettingService $settingService): void
    {
        $state = $this->form->getState();
        $state['creator_require_ktp'] = ! empty($state['creator_require_ktp']) ? '1' : '0';
        $settingService->setMany($state);

        Notification::make()
            ->title('Pengaturan Identitas Brand & Kontak berhasil disimpan!')
            ->success()
            ->send();
    }
}
