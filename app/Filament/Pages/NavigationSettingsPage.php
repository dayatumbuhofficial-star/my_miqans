<?php

namespace App\Filament\Pages;

use App\Services\SiteSettingService;
use BackedEnum;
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
class NavigationSettingsPage extends Page
{
    protected static ?string $slug = 'navigation-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3BottomLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Web Setup';

    protected static ?string $navigationLabel = 'Navbar & Footer';

    protected static ?string $title = 'Pengaturan Menu Navbar & Footer Storefront';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.navigation-settings-page';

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
        $this->form->fill([
            'navbar_items' => $settingService->array('navbar_items', SiteSettingService::defaultNavbarItems()),
            'navbar_cta_label' => (string) $settingService->get('navbar_cta_label', 'Masuk / Panel MIQANS'),
            'navbar_cta_url' => (string) $settingService->get('navbar_cta_url', '/miqans'),
            'navbar_cta_visible' => $settingService->bool('navbar_cta_visible', true),
            'footer_description' => (string) $settingService->get('footer_description', 'Platform Akademi, Kelas Batch, Short Class & Official Merchandise MIQANS'),
            'footer_links' => $settingService->array('footer_links', SiteSettingService::defaultFooterLinks()),
            'footer_copyright' => (string) $settingService->get('footer_copyright', '© ' . date('Y') . " Muslim Qur'anic Academy Aqsyanna (MIQA). All rights reserved."),
            'footer_show_socials' => $settingService->bool('footer_show_socials', true),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Pengaturan Navigasi Storefront')
                    ->tabs([
                        Tab::make('Pengaturan Navbar Header')
                            ->icon(Heroicon::OutlinedBars3)
                            ->schema([
                                Section::make('Daftar Menu Navigasi Atas (Navbar)')
                                    ->description('Tambahkan, ubah urutan (drag-and-drop), atau nonaktifkan menu navigasi header Storefront publik.')
                                    ->schema([
                                        Repeater::make('navbar_items')
                                            ->label('Item Menu Navbar')
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? 'Menu Baru')
                                            ->schema([
                                                TextInput::make('label')
                                                    ->label('Label Menu')
                                                    ->placeholder('Misal: Kelas Batch')
                                                    ->required()
                                                    ->maxLength(100),

                                                TextInput::make('url')
                                                    ->label('URL / Link Tujuan')
                                                    ->placeholder('Misal: /?type=batch_class atau https://...')
                                                    ->required()
                                                    ->maxLength(255),

                                                Toggle::make('open_in_new_tab')
                                                    ->label('Buka di Tab Baru')
                                                    ->default(false),

                                                Toggle::make('is_active')
                                                    ->label('Tampilkan (Aktif)')
                                                    ->default(true),
                                            ])
                                            ->columns(4)
                                            ->defaultItems(4)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Tombol CTA Kanan Navbar')
                                    ->description('Konfigurasi tombol aksi utama di sebelah kanan keranjang belanja pada header Storefront.')
                                    ->schema([
                                        Toggle::make('navbar_cta_visible')
                                            ->label('Tampilkan Tombol CTA Navbar')
                                            ->default(true)
                                            ->columnSpanFull(),

                                        TextInput::make('navbar_cta_label')
                                            ->label('Teks Tombol CTA')
                                            ->placeholder('Masuk / Panel MIQANS')
                                            ->required()
                                            ->maxLength(100),

                                        TextInput::make('navbar_cta_url')
                                            ->label('URL Tujuan CTA')
                                            ->placeholder('/miqans')
                                            ->required()
                                            ->maxLength(255),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('Pengaturan Footer')
                            ->icon(Heroicon::OutlinedRectangleGroup)
                            ->schema([
                                Section::make('Konten & Link Cepat Footer')
                                    ->description('Atur teks deskripsi singkat, daftar tautan cepat (Quick Links), copyright, dan visibilitas ikon sosial media pada Footer.')
                                    ->schema([
                                        Textarea::make('footer_description')
                                            ->label('Teks Deskripsi Singkat Footer')
                                            ->rows(2)
                                            ->maxLength(500)
                                            ->columnSpanFull(),

                                        Repeater::make('footer_links')
                                            ->label('Kolom Link Cepat Footer')
                                            ->reorderable()
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? 'Link Footer')
                                            ->schema([
                                                TextInput::make('label')
                                                    ->label('Label Link')
                                                    ->placeholder('Misal: Portal Peserta (/miqans)')
                                                    ->required()
                                                    ->maxLength(120),

                                                TextInput::make('url')
                                                    ->label('URL Tujuan')
                                                    ->placeholder('Misal: /miqans')
                                                    ->required()
                                                    ->maxLength(255),
                                            ])
                                            ->columns(2)
                                            ->columnSpanFull(),

                                        TextInput::make('footer_copyright')
                                            ->label('Teks Copyright Bawah')
                                            ->placeholder('© 2026 Muslim Qur\'anic Academy Aqsyanna (MIQA). All rights reserved.')
                                            ->maxLength(255),

                                        Toggle::make('footer_show_socials')
                                            ->label('Tampilkan Tautan Sosial Media di Footer')
                                            ->default(true),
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
        $settingService->setMany($state, 'navigation');

        Notification::make()
            ->title('Pengaturan Navbar & Footer berhasil disimpan dan diperbarui!')
            ->success()
            ->send();
    }
}
