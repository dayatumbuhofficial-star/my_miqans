<?php

namespace App\Filament\Pages;

use App\Services\SiteSettingService;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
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
        $settingService->clearCache();
        $all = $settingService->all();
        $all['creator_require_ktp'] = $settingService->bool('creator_require_ktp', false);
        $all['web_intro_enabled'] = filter_var($all['web_intro_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN);
        $all['web_intro_duration'] = (int) ($all['web_intro_duration'] ?? 5);
        $all['web_intro_images'] = $settingService->array('web_intro_images', []);
        $all['admin_login_slide_interval'] = (int) ($all['admin_login_slide_interval'] ?? 6);
        $all['admin_login_slides'] = $settingService->array('admin_login_slides', SiteSettingService::defaultAdminLoginSlides());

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

                        Tab::make('Intro Animasi Website')
                            ->icon(Heroicon::OutlinedFilm)
                            ->schema([
                                Section::make('Intro Animasi Pembuka Website (Storefront)')
                                    ->description('Atur animasi rapid photo zoom pembuka saat pengunjung pertama kali membuka website publik.')
                                    ->schema([
                                        Toggle::make('web_intro_enabled')
                                            ->label('Aktifkan Animasi Opening Saat Masuk Website')
                                            ->helperText('Hidupkan untuk menampilkan animasi opening foto saat pengunjung pertama kali membuka website; matikan agar pengunjung langsung masuk ke beranda.')
                                            ->default(true)
                                            ->columnSpanFull(),

                                        TextInput::make('web_intro_duration')
                                            ->label('Durasi Total Intro (Detik)')
                                            ->numeric()
                                            ->minValue(2)
                                            ->maxValue(15)
                                            ->default(5)
                                            ->suffix('detik')
                                            ->required(),

                                        TextInput::make('web_intro_subtitle')
                                            ->label('Teks Subjudul di Bawah Logo')
                                            ->placeholder("MUSLIM QUR'ANIC ACADEMY AQSYANNA")
                                            ->maxLength(150),

                                        FileUpload::make('web_intro_images')
                                            ->label('Daftar Foto Intro Animasi')
                                            ->helperText('Unggah beberapa foto suasana/program MIQA (bisa diurutkan). Jika kosong, sistem otomatis memakai aset banner/logo default.')
                                            ->image()
                                            ->multiple()
                                            ->reorderable()
                                            ->disk('public')
                                            ->directory('cms/web-intro')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('Login Admin Console')
                            ->icon(Heroicon::OutlinedLockClosed)
                            ->schema([
                                Section::make('Teks & Branding Halaman Login Admin')
                                    ->description('Sesuaikan judul brand, keterangan, dan teks form pada halaman /miqa-console-9x72/login.')
                                    ->schema([
                                        TextInput::make('admin_login_brand_title')
                                            ->label('Judul Brand Kiri Atas')
                                            ->default('MIQA Internal ERP')
                                            ->required()
                                            ->maxLength(120),

                                        TextInput::make('admin_login_brand_subtitle')
                                            ->label('Subjudul Brand Kiri Atas')
                                            ->default('Integrated Management Console')
                                            ->maxLength(150),

                                        TextInput::make('admin_login_form_title')
                                            ->label('Judul Form Login')
                                            ->default('Panel Internal MIQA')
                                            ->required()
                                            ->maxLength(120),

                                        TextInput::make('admin_login_form_subtitle')
                                            ->label('Subjudul Form Login')
                                            ->default('Masuk menggunakan akun staf internal yang terdaftar.')
                                            ->maxLength(200),

                                        TextInput::make('admin_login_slide_interval')
                                            ->label('Interval Ganti Slide (Detik)')
                                            ->numeric()
                                            ->minValue(3)
                                            ->maxValue(15)
                                            ->default(6)
                                            ->suffix('detik')
                                            ->required(),
                                    ])
                                    ->columns(2),

                                Section::make('Slideshow Halaman Login & Daftar (Admin, MIQANS & Kreator)')
                                    ->description('1 pengaturan foto dan teks slide ini otomatis berlaku untuk semua halaman Login & Pendaftaran (Admin Console, Portal MIQANS, dan Creator Center).')
                                    ->schema([
                                        Repeater::make('admin_login_slides')
                                            ->label('Daftar Slide Login & Daftar')
                                            ->schema([
                                                FileUpload::make('image')
                                                    ->label('Foto Latar Slide (Opsional)')
                                                    ->image()
                                                    ->disk('public')
                                                    ->directory('cms/admin-login-slides')
                                                    ->columnSpanFull(),

                                                TextInput::make('badge')
                                                    ->label('Label Badge Gold (Opsional)')
                                                    ->placeholder('Contoh: AKADEMIK & LMS')
                                                    ->maxLength(60),

                                                TextInput::make('title')
                                                    ->label('Judul Slide (Opsional)')
                                                    ->placeholder('Contoh: Akademik & Pembinaan MIQANS')
                                                    ->maxLength(120),

                                                Textarea::make('description')
                                                    ->label('Deskripsi Slide (Opsional)')
                                                    ->rows(2)
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->reorderable()
                                            ->collapsible()
                                            ->defaultItems(3)
                                            ->addActionLabel('+ Tambah Slide Login'),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function save(SiteSettingService $settingService): void
    {
        $state = $this->form->getState();
        $state['creator_require_ktp'] = ! empty($state['creator_require_ktp']) ? '1' : '0';
        $state['web_intro_enabled'] = ! empty($state['web_intro_enabled']) ? '1' : '0';
        $state['web_intro_duration'] = (string) max(2, min(15, (int) ($state['web_intro_duration'] ?? 5)));
        $state['web_intro_images'] = json_encode(array_values(array_filter((array) ($state['web_intro_images'] ?? []))));
        $state['admin_login_slide_interval'] = (string) max(3, min(15, (int) ($state['admin_login_slide_interval'] ?? 6)));
        $state['admin_login_slides'] = json_encode(array_values((array) ($state['admin_login_slides'] ?? [])));

        $settingService->setMany($state);
        $settingService->clearCache();

        Notification::make()
            ->title('Pengaturan Identitas Brand & Kontak berhasil disimpan!')
            ->success()
            ->send();
    }
}
