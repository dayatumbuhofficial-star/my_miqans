<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Services\InternalLinkOptionsService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static ?string $slug = 'pages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Web Setup & Akses';

    protected static ?string $navigationLabel = 'Halaman CMS';

    protected static ?string $modelLabel = 'Halaman';

    protected static ?string $pluralModelLabel = 'Halaman CMS';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Halaman & SEO')
                    ->description('Atur judul, URL slug, status beranda, dan metadata SEO halaman.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Judul Halaman')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (string $operation, ?string $state, callable $set) {
                                        if ($operation === 'create' && filled($state)) {
                                            $set('slug', Str::slug($state));
                                        }
                                    }),

                                TextInput::make('slug')
                                    ->label('URL Slug')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->helperText('Akan diakses di /p/{slug} atau di / jika dijadikan Beranda Utama.'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                Toggle::make('is_homepage')
                                    ->label('Jadikan Beranda Utama (/)')
                                    ->helperText('Jika aktif, halaman ini otomatis menjadi halaman depan situs (/)')
                                    ->default(false),

                                Toggle::make('is_published')
                                    ->label('Terbitkan Halaman (Publish)')
                                    ->default(true),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('meta_title')
                                    ->label('Meta Title (SEO)')
                                    ->maxLength(255),

                                Textarea::make('meta_description')
                                    ->label('Meta Description (SEO)')
                                    ->rows(2)
                                    ->maxLength(500),
                            ]),
                    ])
                    ->collapsible()
                    ->columnSpanFull(),

                Section::make('Page Builder (Section & Widget)')
                    ->description('Bangun halaman dengan menyusun Section (Container) dan Widget (Komponen Konten).')
                    ->schema([
                        Repeater::make('sections')
                            ->relationship('sections')
                            ->label('Daftar Section Halaman')
                            ->orderColumn('sort_order')
                            ->reorderable()
                            ->collapsible()
                            ->cloneable()
                            ->itemLabel(fn (array $state): ?string => ($state['name'] ?? 'Section Baru') . ' (' . ($state['background_style'] ?? 'white') . ')')
                            ->schema([
                                Grid::make(4)
                                    ->schema([
                                        TextInput::make('name')
                                            ->label('Nama Section')
                                            ->placeholder('Misal: Hero Utama, Testimoni Alumni')
                                            ->required()
                                            ->columnSpan(2),

                                        Select::make('background_style')
                                            ->label('Warna Background')
                                            ->options([
                                                'white' => 'Clean White',
                                                'soft_gray' => 'Soft Gray',
                                                'navy' => 'Executive Navy (#061E3A)',
                                                'gold_tint' => 'Gold Tint Accent',
                                            ])
                                            ->default('white')
                                            ->required(),

                                        Select::make('padding_size')
                                            ->label('Ukuran Padding')
                                            ->options([
                                                'compact' => 'Compact (Kecil)',
                                                'normal' => 'Normal (Sedang)',
                                                'spacious' => 'Spacious (Lebar)',
                                            ])
                                            ->default('normal')
                                            ->required(),

                                        Toggle::make('is_visible')
                                            ->label('Tampilkan Section')
                                            ->default(true)
                                            ->columnSpanFull(),
                                    ]),

                                Repeater::make('widgets')
                                    ->relationship('widgets')
                                    ->label('Widget di Dalam Section Ini')
                                    ->orderColumn('sort_order')
                                    ->reorderable()
                                    ->collapsible()
                                    ->cloneable()
                                    ->itemLabel(fn (array $state): ?string => match ($state['type'] ?? '') {
                                        'hero_banner' => '🌟 Hero Banner',
                                        'product_catalog' => '🛍️ Katalog Produk & Program',
                                        'stats_grid' => '📊 Statistik Komunitas',
                                        'feature_cards' => '💎 Keunggulan / Feature Cards',
                                        'testimonials' => '💬 Testimoni Alumni',
                                        'faq_accordion' => '❓ FAQ Accordion',
                                        'cta_banner' => '📢 CTA Banner',
                                        'rich_text' => '📝 Rich Text / Artikel',
                                        'media' => '🎬 Gambar / Video YouTube',
                                        default => 'Widget Baru',
                                    })
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                Select::make('type')
                                                    ->label('Tipe Widget')
                                                    ->options([
                                                        'hero_banner' => 'Hero Banner',
                                                        'product_catalog' => 'Katalog Program & Merchandise',
                                                        'stats_grid' => 'Statistik / Angka Pencapaian',
                                                        'feature_cards' => 'Kartu Keunggulan (Feature Cards)',
                                                        'testimonials' => 'Testimoni Alumni & Peserta',
                                                        'faq_accordion' => 'FAQ Accordion',
                                                        'cta_banner' => 'CTA Banner',
                                                        'rich_text' => 'Rich Text (HTML Bebas)',
                                                        'media' => 'Media (Gambar / Video YouTube)',
                                                    ])
                                                    ->required()
                                                    ->live(),

                                                Toggle::make('is_visible')
                                                    ->label('Tampilkan Widget')
                                                    ->default(true),
                                            ]),

                                        // Form dinamis per Tipe Widget
                                        Section::make('Pengaturan Konten Widget')
                                            ->schema(fn ($get): array => match ($get('type')) {
                                                'hero_banner' => [
                                                    TextInput::make('settings.badge')->label('Badge Teks (Kecil di Atas)')->placeholder('Pendaftaran Batch 9 Dibuka'),
                                                    TextInput::make('settings.title')->label('Judul Utama')->required()->placeholder('Muslim Qur\'anic Academy Aqsyanna'),
                                                    Textarea::make('settings.subtitle')->label('Subjudul / Deskripsi')->rows(3),
                                                    Grid::make(3)->schema([
                                                        TextInput::make('settings.cta_primary_text')->label('Teks Tombol Utama')->placeholder('Daftar Batch 9'),
                                                        Select::make('settings.cta_primary_link_type')
                                                            ->label('Tipe Link Utama')
                                                            ->options([
                                                                'internal' => 'Halaman Internal',
                                                                'external' => 'Link Eksternal',
                                                            ])
                                                            ->default('internal')
                                                            ->live()
                                                            ->afterStateHydrated(function ($component, $state, $get) {
                                                                if (blank($state)) {
                                                                    $component->state(InternalLinkOptionsService::detectLinkType($get('settings.cta_primary_url')));
                                                                }
                                                            }),
                                                        Select::make('settings.cta_primary_internal_url')
                                                            ->label('Halaman Internal Utama')
                                                            ->options(fn (): array => app(InternalLinkOptionsService::class)->options())
                                                            ->searchable()
                                                            ->preload()
                                                            ->visible(fn ($get): bool => ($get('settings.cta_primary_link_type') ?? InternalLinkOptionsService::detectLinkType($get('settings.cta_primary_url'))) === 'internal')
                                                            ->afterStateHydrated(function ($component, $state, $get) {
                                                                if (blank($state) && filled($get('settings.cta_primary_url')) && ! InternalLinkOptionsService::isExternalUrl($get('settings.cta_primary_url'))) {
                                                                    $component->state($get('settings.cta_primary_url'));
                                                                }
                                                            }),
                                                        TextInput::make('settings.cta_primary_external_url')
                                                            ->label('URL Eksternal Utama')
                                                            ->placeholder('https://...')
                                                            ->visible(fn ($get): bool => ($get('settings.cta_primary_link_type') ?? InternalLinkOptionsService::detectLinkType($get('settings.cta_primary_url'))) === 'external')
                                                            ->afterStateHydrated(function ($component, $state, $get) {
                                                                if (blank($state) && filled($get('settings.cta_primary_url')) && InternalLinkOptionsService::isExternalUrl($get('settings.cta_primary_url'))) {
                                                                    $component->state($get('settings.cta_primary_url'));
                                                                }
                                                            }),
                                                    ]),
                                                    Grid::make(3)->schema([
                                                        TextInput::make('settings.cta_secondary_text')->label('Teks Tombol Kedua')->placeholder('Pelajari Kurikulum'),
                                                        Select::make('settings.cta_secondary_link_type')
                                                            ->label('Tipe Link Kedua')
                                                            ->options([
                                                                'internal' => 'Halaman Internal',
                                                                'external' => 'Link Eksternal',
                                                            ])
                                                            ->default('internal')
                                                            ->live()
                                                            ->afterStateHydrated(function ($component, $state, $get) {
                                                                if (blank($state)) {
                                                                    $component->state(InternalLinkOptionsService::detectLinkType($get('settings.cta_secondary_url')));
                                                                }
                                                            }),
                                                        Select::make('settings.cta_secondary_internal_url')
                                                            ->label('Halaman Internal Kedua')
                                                            ->options(fn (): array => app(InternalLinkOptionsService::class)->options())
                                                            ->searchable()
                                                            ->preload()
                                                            ->visible(fn ($get): bool => ($get('settings.cta_secondary_link_type') ?? InternalLinkOptionsService::detectLinkType($get('settings.cta_secondary_url'))) === 'internal')
                                                            ->afterStateHydrated(function ($component, $state, $get) {
                                                                if (blank($state) && filled($get('settings.cta_secondary_url')) && ! InternalLinkOptionsService::isExternalUrl($get('settings.cta_secondary_url'))) {
                                                                    $component->state($get('settings.cta_secondary_url'));
                                                                }
                                                            }),
                                                        TextInput::make('settings.cta_secondary_external_url')
                                                            ->label('URL Eksternal Kedua')
                                                            ->placeholder('https://...')
                                                            ->visible(fn ($get): bool => ($get('settings.cta_secondary_link_type') ?? InternalLinkOptionsService::detectLinkType($get('settings.cta_secondary_url'))) === 'external')
                                                            ->afterStateHydrated(function ($component, $state, $get) {
                                                                if (blank($state) && filled($get('settings.cta_secondary_url')) && InternalLinkOptionsService::isExternalUrl($get('settings.cta_secondary_url'))) {
                                                                    $component->state($get('settings.cta_secondary_url'));
                                                                }
                                                            }),
                                                    ]),
                                                    FileUpload::make('settings.image')->label('Gambar Hero (Opsional)')->image()->disk('public')->directory('cms'),
                                                ],

                                                'product_catalog' => [
                                                    TextInput::make('settings.title')->label('Judul Section')->default('Katalog Program & Merchandise'),
                                                    TextInput::make('settings.subtitle')->label('Subjudul')->default('Pilihan kelas batch, short class, dan official merchandise MIQA'),
                                                    Grid::make(2)->schema([
                                                        Select::make('settings.filter_type')->label('Filter Tipe Produk')->options([
                                                            'all' => 'Semua Produk Aktif',
                                                            'batch_class' => 'Khusus Kelas Batch',
                                                            'short_class' => 'Khusus Short Class',
                                                            'merchandise' => 'Khusus Merchandise',
                                                        ])->default('all')->required(),
                                                        TextInput::make('settings.limit')->label('Batas Jumlah Produk')->numeric()->default(8),
                                                    ]),
                                                ],

                                                'stats_grid' => [
                                                    Repeater::make('settings.stats')->label('Daftar Statistik')->schema([
                                                        TextInput::make('number')->label('Angka / Nilai')->placeholder('300+')->required(),
                                                        TextInput::make('label')->label('Label Keterangan')->placeholder('Alumni Pembina Qur\'an')->required(),
                                                    ])->columns(2)->defaultItems(4),
                                                ],

                                                'feature_cards' => [
                                                    TextInput::make('settings.title')->label('Judul Section')->default('Keunggulan Kami'),
                                                    TextInput::make('settings.subtitle')->label('Subjudul'),
                                                    Repeater::make('settings.cards')->label('Daftar Kartu')->schema([
                                                        TextInput::make('badge')->label('Badge (Opsional)'),
                                                        TextInput::make('title')->label('Judul Kartu')->required(),
                                                        Textarea::make('description')->label('Deskripsi')->rows(2)->required(),
                                                    ])->columns(3)->defaultItems(3),
                                                ],

                                                'testimonials' => [
                                                    TextInput::make('settings.title')->label('Judul Section')->default('Apa Kata Para Alumni & Peserta'),
                                                    TextInput::make('settings.subtitle')->label('Subjudul'),
                                                    Repeater::make('settings.testimonials')->label('Daftar Testimoni')->schema([
                                                        TextInput::make('name')->label('Nama Peserta')->required(),
                                                        TextInput::make('role')->label('Peran / Alumni Batch')->required(),
                                                        Textarea::make('quote')->label('Kutipan Testimoni')->rows(2)->required(),
                                                    ])->columns(3)->defaultItems(3),
                                                ],

                                                'faq_accordion' => [
                                                    TextInput::make('settings.title')->label('Judul FAQ')->default('Pertanyaan yang Sering Diajukan'),
                                                    TextInput::make('settings.subtitle')->label('Subjudul'),
                                                    Repeater::make('settings.faqs')->label('Daftar Pertanyaan & Jawaban')->schema([
                                                        TextInput::make('question')->label('Pertanyaan')->required(),
                                                        Textarea::make('answer')->label('Jawaban')->rows(2)->required(),
                                                    ])->columns(2)->defaultItems(3),
                                                ],

                                                'cta_banner' => [
                                                    TextInput::make('settings.title')->label('Judul CTA')->required()->default('Siap Menjadi Bagian dari MIQANS?'),
                                                    Textarea::make('settings.description')->label('Deskripsi Singkat')->rows(2),
                                                    Grid::make(3)->schema([
                                                        TextInput::make('settings.button_text')->label('Teks Tombol')->default('Daftar Sekarang')->required(),
                                                        Select::make('settings.button_link_type')
                                                            ->label('Tipe Link Tombol')
                                                            ->options([
                                                                'internal' => 'Halaman Internal',
                                                                'external' => 'Link Eksternal',
                                                            ])
                                                            ->default('internal')
                                                            ->live()
                                                            ->required()
                                                            ->afterStateHydrated(function ($component, $state, $get) {
                                                                if (blank($state)) {
                                                                    $component->state(InternalLinkOptionsService::detectLinkType($get('settings.button_url'), $get('settings.link_type')));
                                                                }
                                                            }),
                                                        Select::make('settings.button_internal_url')
                                                            ->label('Pilih Halaman Internal')
                                                            ->options(fn (): array => app(InternalLinkOptionsService::class)->options())
                                                            ->searchable()
                                                            ->preload()
                                                            ->default('/miqans/register')
                                                            ->visible(fn ($get): bool => ($get('settings.button_link_type') ?? InternalLinkOptionsService::detectLinkType($get('settings.button_url'), $get('settings.link_type'))) === 'internal')
                                                            ->required(fn ($get): bool => ($get('settings.button_link_type') ?? InternalLinkOptionsService::detectLinkType($get('settings.button_url'), $get('settings.link_type'))) === 'internal')
                                                            ->afterStateHydrated(function ($component, $state, $get) {
                                                                if (blank($state)) {
                                                                    $fallback = $get('settings.internal_url') ?? $get('settings.button_url');
                                                                    if (filled($fallback) && ! InternalLinkOptionsService::isExternalUrl($fallback)) {
                                                                        $component->state($fallback);
                                                                    }
                                                                }
                                                            }),
                                                        TextInput::make('settings.button_external_url')
                                                            ->label('URL Link Eksternal')
                                                            ->placeholder('https://...')
                                                            ->visible(fn ($get): bool => ($get('settings.button_link_type') ?? InternalLinkOptionsService::detectLinkType($get('settings.button_url'), $get('settings.link_type'))) === 'external')
                                                            ->required(fn ($get): bool => ($get('settings.button_link_type') ?? InternalLinkOptionsService::detectLinkType($get('settings.button_url'), $get('settings.link_type'))) === 'external')
                                                            ->afterStateHydrated(function ($component, $state, $get) {
                                                                if (blank($state)) {
                                                                    $fallback = $get('settings.external_url') ?? $get('settings.button_url');
                                                                    if (filled($fallback) && InternalLinkOptionsService::isExternalUrl($fallback)) {
                                                                        $component->state($fallback);
                                                                    }
                                                                }
                                                            }),
                                                    ]),
                                                ],

                                                'rich_text' => [
                                                    RichEditor::make('settings.content')->label('Konten Bebas')->required(),
                                                ],

                                                'media' => [
                                                    Select::make('settings.media_type')->label('Tipe Media')->options([
                                                        'image' => 'Unggah Gambar',
                                                        'youtube_url' => 'Video YouTube',
                                                    ])->default('image')->live(),
                                                    FileUpload::make('settings.image')->label('Unggah Gambar')->image()->disk('public')->directory('cms')->visible(fn ($get) => $get('settings.media_type') === 'image'),
                                                    TextInput::make('settings.youtube_url')->label('URL YouTube')->placeholder('https://www.youtube.com/watch?v=...')->visible(fn ($get) => $get('settings.media_type') === 'youtube_url'),
                                                    TextInput::make('settings.caption')->label('Caption Keterangan Media'),
                                                ],

                                                default => [],
                                            }),
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Halaman')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('slug')
                    ->label('Slug / URL')
                    ->searchable()
                    ->copyable()
                    ->formatStateUsing(fn (Page $record): string => $record->is_homepage ? '/ (Beranda)' : "/p/{$record->slug}"),

                IconColumn::make('is_homepage')
                    ->label('Beranda')
                    ->boolean(),

                IconColumn::make('is_published')
                    ->label('Terbit')
                    ->boolean(),

                TextColumn::make('sections_count')
                    ->label('Total Section')
                    ->counts('sections')
                    ->badge()
                    ->color('info'),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_homepage')->label('Status Beranda'),
                TernaryFilter::make('is_published')->label('Status Terbit'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
