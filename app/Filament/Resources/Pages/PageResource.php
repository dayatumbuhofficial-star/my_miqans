<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Concerns\AppliesGlobalDateFilter;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Batch;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\InternalLinkOptionsService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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
    use AppliesGlobalDateFilter;

    protected static function globalDateFilterColumn(): string
    {
        return 'updated_at';
    }
    protected static ?string $model = Page::class;

    protected static ?string $slug = 'pages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Web Setup & Akses';

    protected static ?string $navigationLabel = 'Halaman CMS';

    protected static ?string $modelLabel = 'Halaman';

    protected static ?string $pluralModelLabel = 'Halaman CMS';

    protected static ?int $navigationSort = 3;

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
                                        'banner_slide' => '🖼️ Banner Slide (Carousel)',
                                        'product_catalog' => '🛍️ Katalog Produk & Program',
                                        'cta_button' => '🔘 Tombol CTA',
                                        'lead_form' => '📩 Form / Lead Capture',
                                        'affiliate_registration_form' => '🤝 Form Pendaftaran Affiliate',
                                        'spp_reregistration' => '💳 Bayar Biaya Pendidikan & Daftar Ulang',
                                        'pricing_table' => '💳 Tabel Harga / Paket',
                                        'countdown_timer' => '⏳ Countdown Promo',
                                        'mentor_showcase' => '👨‍🏫 Showcase Mentor & Kreator',
                                        'columns_grid' => '🧱 Grid Multi-Kolom',
                                        'spacer_divider' => '➖ Spacer & Divider',
                                        'stats_grid' => '📊 Statistik Komunitas',
                                        'feature_cards' => '💎 Keunggulan / Feature Cards',
                                        'testimonials' => '💬 Testimoni Alumni',
                                        'faq_accordion' => '❓ FAQ Accordion',
                                        'cta_banner' => '📢 CTA Banner',
                                        'rich_text' => '📝 Rich Text / Artikel',
                                        'custom_html' => '💻 Custom HTML & CSS',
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
                                                        'banner_slide' => 'Banner Slide (Carousel)',
                                                        'product_catalog' => 'Katalog Program & Merchandise',
                                                        'cta_button' => 'Tombol CTA (Smart Link)',
                                                        'lead_form' => 'Form / Lead Capture (Leads Umum)',
                                                        'affiliate_registration_form' => 'Form Pendaftaran Affiliate',
                                                        'spp_reregistration' => 'Bayar Biaya Pendidikan & Pendaftaran Ulang',
                                                        'pricing_table' => 'Tabel Harga / Paket',
                                                        'countdown_timer' => 'Countdown Promo (Real-Time)',
                                                        'mentor_showcase' => 'Showcase Mentor & Kreator',
                                                        'columns_grid' => 'Grid Multi-Kolom (2 / 3 Kolom)',
                                                        'spacer_divider' => 'Spacer & Divider',
                                                        'stats_grid' => 'Statistik / Angka Pencapaian',
                                                        'feature_cards' => 'Kartu Keunggulan (Feature Cards)',
                                                        'testimonials' => 'Testimoni Alumni & Peserta',
                                                        'faq_accordion' => 'FAQ Accordion',
                                                        'cta_banner' => 'CTA Banner',
                                                        'rich_text' => 'Rich Text (Artikel)',
                                                        'custom_html' => 'Custom HTML & CSS',
                                                        'media' => 'Media (Gambar / Video YouTube)',
                                                    ])
                                                    ->searchable()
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
                                                        ...InternalLinkOptionsService::smartLinkFields(
                                                            fieldPrefix: 'settings.cta_primary_',
                                                            labelPrefix: 'Utama',
                                                            defaultInternal: '/miqans/login',
                                                            required: false,
                                                            legacyField: 'settings.cta_primary_url',
                                                        ),
                                                    ]),
                                                    Grid::make(3)->schema([
                                                        TextInput::make('settings.cta_secondary_text')->label('Teks Tombol Kedua')->placeholder('Pelajari Kurikulum'),
                                                        ...InternalLinkOptionsService::smartLinkFields(
                                                            fieldPrefix: 'settings.cta_secondary_',
                                                            labelPrefix: 'Kedua',
                                                            defaultInternal: '/products',
                                                            required: false,
                                                            legacyField: 'settings.cta_secondary_url',
                                                        ),
                                                    ]),
                                                    FileUpload::make('settings.image')->label('Gambar Hero (Opsional)')->image()->disk('public')->directory('cms'),
                                                ],

                                                'product_catalog' => [
                                                    TextInput::make('settings.title')->label('Judul Section')->default('Katalog Program & Merchandise'),
                                                    TextInput::make('settings.subtitle')->label('Subjudul')->default('Pilihan kelas batch, short class, e-learning, e-book, dan official merchandise MIQA'),
                                                    Grid::make(2)->schema([
                                                        Select::make('settings.source_mode')
                                                            ->label('Sumber Produk')
                                                            ->options([
                                                                'all' => 'Semua Produk Aktif',
                                                                'parent_types' => 'Berdasarkan Induk Produk',
                                                                'category' => 'Berdasarkan Sub-Kategori',
                                                                'specific' => 'Pilih Produk Tertentu',
                                                            ])
                                                            ->default('all')
                                                            ->live()
                                                            ->required()
                                                            ->afterStateHydrated(function ($component, $state, $get): void {
                                                                if (blank($state)) {
                                                                    $legacy = $get('settings.filter_type');
                                                                    $component->state(filled($legacy) && $legacy !== 'all' ? 'parent_types' : 'all');
                                                                }
                                                            }),
                                                        Select::make('settings.columns')
                                                            ->label('Jumlah Kolom Desktop')
                                                            ->options([
                                                                '2' => '2 Kolom',
                                                                '3' => '3 Kolom',
                                                                '4' => '4 Kolom',
                                                            ])
                                                            ->default('4')
                                                            ->required(),
                                                    ]),
                                                    Select::make('settings.parent_types')
                                                        ->label('Pilih Induk Produk')
                                                        ->multiple()
                                                        ->options([
                                                            'batch_class' => 'Program Intensive / Full Stack (batch_class)',
                                                            'short_class' => 'Short Class (short_class)',
                                                            'digital_product' => 'Produk Digital: E-Learning & E-Book (digital_product)',
                                                            'merchandise' => 'Merchandise & Produk Fisik (merchandise)',
                                                        ])
                                                        ->visible(fn ($get): bool => ($get('settings.source_mode') ?? 'all') === 'parent_types')
                                                        ->afterStateHydrated(function ($component, $state, $get): void {
                                                            if (empty($state)) {
                                                                $legacy = $get('settings.filter_type');
                                                                if (filled($legacy) && $legacy !== 'all') {
                                                                    $component->state([$legacy]);
                                                                }
                                                            }
                                                        }),
                                                    Select::make('settings.category_ids')
                                                        ->label('Pilih Sub-Kategori Produk')
                                                        ->multiple()
                                                        ->searchable()
                                                        ->preload()
                                                        ->options(fn (): array => ProductCategory::active()
                                                            ->orderBy('sort_order')
                                                            ->orderBy('name')
                                                            ->get()
                                                            ->mapWithKeys(fn (ProductCategory $cat): array => [
                                                                $cat->id => "{$cat->name} ({$cat->parent_type_label})",
                                                            ])
                                                            ->all())
                                                        ->visible(fn ($get): bool => ($get('settings.source_mode') ?? 'all') === 'category'),
                                                    Select::make('settings.product_ids')
                                                        ->label('Pilih Produk Tertentu')
                                                        ->multiple()
                                                        ->searchable()
                                                        ->preload()
                                                        ->options(fn (): array => Product::active()
                                                            ->where('approval_status', 'approved')
                                                            ->orderBy('name')
                                                            ->pluck('name', 'id')
                                                            ->all())
                                                        ->visible(fn ($get): bool => ($get('settings.source_mode') ?? 'all') === 'specific'),
                                                    Grid::make(2)->schema([
                                                        TextInput::make('settings.limit')
                                                            ->label('Batas Jumlah Produk')
                                                            ->numeric()
                                                            ->minValue(1)
                                                            ->maxValue(48)
                                                            ->default(8),
                                                        Toggle::make('settings.show_category_tabs')
                                                            ->label('Tampilkan Tab Filter Kategori di Halaman Depan')
                                                            ->default(false)
                                                            ->inline(false),
                                                    ]),
                                                ],

                                                'cta_button' => [
                                                    Select::make('settings.alignment')
                                                        ->label('Perataan Baris Tombol')
                                                        ->options([
                                                            'left' => 'Rata Kiri',
                                                            'center' => 'Rata Tengah',
                                                            'right' => 'Rata Kanan',
                                                        ])
                                                        ->default('center')
                                                        ->required(),
                                                    Repeater::make('settings.buttons')
                                                        ->label('Daftar Tombol CTA (1 atau Lebih dalam Satu Baris)')
                                                        ->schema([
                                                            Grid::make(4)->schema([
                                                                TextInput::make('text')
                                                                    ->label('Teks Tombol')
                                                                    ->placeholder('Daftar Sekarang')
                                                                    ->required(),
                                                                Select::make('style')
                                                                    ->label('Gaya Tombol')
                                                                    ->options([
                                                                        'gold_primary' => 'Gold Primary',
                                                                        'navy_solid' => 'Navy Solid',
                                                                        'outline' => 'Outline',
                                                                    ])
                                                                    ->default('gold_primary')
                                                                    ->required(),
                                                                Select::make('size')
                                                                    ->label('Ukuran')
                                                                    ->options([
                                                                        'sm' => 'Kecil',
                                                                        'md' => 'Sedang',
                                                                        'lg' => 'Besar',
                                                                    ])
                                                                    ->default('md')
                                                                    ->required(),
                                                                Select::make('icon')
                                                                    ->label('Ikon Opsional')
                                                                    ->options([
                                                                        'none' => 'Tanpa Ikon',
                                                                        'arrow_right' => 'Panah Kanan (→)',
                                                                        'sparkles' => 'Bintang / Sparkles',
                                                                        'shopping_bag' => 'Tas Belanja',
                                                                        'whatsapp' => 'WhatsApp / Chat',
                                                                        'check' => 'Centang',
                                                                    ])
                                                                    ->default('arrow_right'),
                                                            ]),
                                                            Grid::make(2)->schema(
                                                                InternalLinkOptionsService::smartLinkFields(
                                                                    fieldPrefix: '',
                                                                    labelPrefix: 'Tombol',
                                                                    defaultInternal: '/miqans/login',
                                                                    required: true,
                                                                    legacyField: 'url',
                                                                )
                                                            ),
                                                        ])
                                                        ->defaultItems(1)
                                                        ->reorderable()
                                                        ->collapsible(),
                                                ],

                                                'lead_form' => [
                                                    Grid::make(2)->schema([
                                                        TextInput::make('settings.form_name')
                                                            ->label('Nama Form (Tercatat di Leads Umum)')
                                                            ->placeholder('Form Konsultasi Program Batch')
                                                            ->default('Form Informasi Program')
                                                            ->required(),
                                                        TextInput::make('settings.submit_text')
                                                            ->label('Teks Tombol Kirim')
                                                            ->default('Kirim Data Sekarang')
                                                            ->required(),
                                                    ]),
                                                    TextInput::make('settings.title')
                                                        ->label('Judul Form')
                                                        ->default('Dapatkan Informasi Lengkap & Penawaran Spesial')
                                                        ->required(),
                                                    Textarea::make('settings.subtitle')
                                                        ->label('Subjudul / Keterangan')
                                                        ->rows(2)
                                                        ->default('Isi data singkat di bawah ini, tim MIQA akan segera menghubungi Anda.'),
                                                    TextInput::make('settings.success_message')
                                                        ->label('Pesan Sukses Setelah Kirim')
                                                        ->default('Terima kasih! Data Anda telah kami terima dan tim MIQA akan segera menghubungi Anda.'),
                                                    Repeater::make('settings.custom_fields')
                                                        ->label('Field Kustom Dinamis (Selain Nama, Email, No. WhatsApp Utama)')
                                                        ->schema([
                                                            Grid::make(3)->schema([
                                                                TextInput::make('label')
                                                                    ->label('Label Field')
                                                                    ->placeholder('Misal: Domisili / Program Diminati')
                                                                    ->required(),
                                                                Select::make('type')
                                                                    ->label('Tipe Input')
                                                                    ->options([
                                                                        'text' => 'Teks Singkat',
                                                                        'email' => 'Email',
                                                                        'phone' => 'No WhatsApp',
                                                                        'select' => 'Dropdown',
                                                                        'textarea' => 'Textarea (Paragraf)',
                                                                        'checkbox' => 'Checkbox (Persetujuan)',
                                                                    ])
                                                                    ->default('text')
                                                                    ->live()
                                                                    ->required(),
                                                                Toggle::make('required')
                                                                    ->label('Wajib Diisi')
                                                                    ->default(false)
                                                                    ->inline(false),
                                                            ]),
                                                            TextInput::make('placeholder')
                                                                ->label('Placeholder (Opsional)')
                                                                ->placeholder('Contoh: Jakarta Selatan'),
                                                            TextInput::make('options')
                                                                ->label('Opsi Dropdown (Pisahkan dengan Koma)')
                                                                ->placeholder('Intensive Batch, Short Class, E-Learning')
                                                                ->visible(fn ($get): bool => ($get('type') ?? 'text') === 'select'),
                                                        ])
                                                        ->defaultItems(0)
                                                        ->reorderable()
                                                        ->collapsible(),
                                                ],

                                                'affiliate_registration_form' => [
                                                    TextInput::make('settings.badge')
                                                        ->label('Badge Atas (Opsional)')
                                                        ->default('Program Kemitraan Affiliate MIQANS'),
                                                    TextInput::make('settings.title')
                                                        ->label('Judul Form Pendaftaran Affiliate')
                                                        ->default('Gabung Jadi Affiliate Resmi MIQANS')
                                                        ->required(),
                                                    Textarea::make('settings.subtitle')
                                                        ->label('Deskripsi Singkat')
                                                        ->rows(2)
                                                        ->default('Dapatkan komisi menarik dari setiap peserta yang mendaftar melalui link referral Anda. Pengajuan Anda akan diverifikasi Admin.'),
                                                    Grid::make(2)->schema([
                                                        TextInput::make('settings.submit_text')
                                                            ->label('Teks Tombol Daftar')
                                                            ->default('Ajukan Pendaftaran Affiliate')
                                                            ->required(),
                                                        TextInput::make('settings.success_message')
                                                            ->label('Pesan Sukses')
                                                            ->default('Pendaftaran Affiliate Anda berhasil dikirim (status Pending) dan sedang menunggu persetujuan Admin.'),
                                                    ]),
                                                ],

                                                'spp_reregistration' => [
                                                    Select::make('settings.mode')
                                                        ->label('Mode Widget')
                                                        ->options([
                                                            'both' => 'Bayar Biaya Pendidikan & Daftar Ulang',
                                                            'spp_only' => 'Khusus Bayar Biaya Pendidikan Bulanan',
                                                            'reregistration_only' => 'Khusus Pendaftaran Ulang',
                                                        ])
                                                        ->default('both')
                                                        ->live()
                                                        ->required(),
                                                    TextInput::make('settings.title')
                                                        ->label('Judul Section')
                                                        ->default('Layanan Biaya Pendidikan & Pendaftaran Ulang MIQANS')
                                                        ->required(),
                                                    Textarea::make('settings.subtitle')
                                                        ->label('Subjudul / Keterangan')
                                                        ->rows(2)
                                                        ->default('Cek tagihan Biaya Pendidikan bulanan secara instan menggunakan NIM, No. WhatsApp, atau Email, atau lakukan pendaftaran ulang program lanjutan.'),
                                                    Grid::make(2)->schema([
                                                        TextInput::make('settings.spp_button_text')
                                                            ->label('Teks Tombol Cek Tagihan')
                                                            ->default('Cek Tagihan Biaya Pendidikan'),
                                                        TextInput::make('settings.rereg_button_text')
                                                            ->label('Teks Tombol Daftar Ulang')
                                                            ->default('Kirim Pendaftaran Ulang'),
                                                    ]),
                                                    Grid::make(2)->schema([
                                                        Select::make('settings.target_batch_id')
                                                            ->label('Batch Tujuan Pendaftaran Ulang (Opsional)')
                                                            ->searchable()
                                                            ->preload()
                                                            ->options(fn (): array => Batch::with('product')
                                                                ->orderByDesc('id')
                                                                ->get()
                                                                ->mapWithKeys(fn (Batch $b): array => [
                                                                    $b->id => "{$b->name} — " . ($b->product?->name ?? 'Intensive'),
                                                                ])
                                                                ->all())
                                                            ->visible(fn ($get): bool => ($get('settings.mode') ?? 'both') !== 'spp_only'),
                                                        Select::make('settings.target_product_id')
                                                            ->label('Program Tujuan Pendaftaran Ulang (Opsional)')
                                                            ->searchable()
                                                            ->preload()
                                                            ->options(fn (): array => Product::active()
                                                                ->where('approval_status', 'approved')
                                                                ->orderBy('name')
                                                                ->pluck('name', 'id')
                                                                ->all())
                                                            ->visible(fn ($get): bool => ($get('settings.mode') ?? 'both') !== 'spp_only'),
                                                    ]),
                                                    Textarea::make('settings.payment_instructions')
                                                        ->label('Catatan / Instruksi Pembayaran (Opsional)')
                                                        ->rows(2)
                                                        ->placeholder('Pembayaran mendukung Virtual Account, QRIS, E-Wallet, dan Transfer Bank Manual.'),
                                                ],

                                                'pricing_table' => [
                                                    TextInput::make('settings.title')->label('Judul Tabel Harga')->default('Pilih Paket Belajar Terbaik'),
                                                    TextInput::make('settings.subtitle')->label('Subjudul')->default('Investasi pendidikan fleksibel sesuai kebutuhan Anda.'),
                                                    Repeater::make('settings.plans')
                                                        ->label('Daftar Kartu Paket')
                                                        ->schema([
                                                            Grid::make(3)->schema([
                                                                TextInput::make('name')->label('Nama Paket')->placeholder('Paket VIP Mentoring')->required(),
                                                                TextInput::make('badge_text')->label('Label Badge (Opsional)')->placeholder('Terpopuler'),
                                                                Toggle::make('is_popular')->label('Tandai "Terpopuler"')->default(false)->inline(false),
                                                            ]),
                                                            Grid::make(3)->schema([
                                                                TextInput::make('price')->label('Harga Utama')->placeholder('Rp 499.000')->required(),
                                                                TextInput::make('compare_at_price')->label('Harga Coret (Opsional)')->placeholder('Rp 750.000'),
                                                                TextInput::make('period')->label('Periode')->placeholder('/ bulan atau / sekali bayar'),
                                                            ]),
                                                            Textarea::make('features')
                                                                ->label('Daftar Fitur / Benefit (1 Baris = 1 Poin)')
                                                                ->rows(4)
                                                                ->placeholder("Akses materi selamanya\nMentoring intensif mingguan\nE-Sertifikat resmi MIQA"),
                                                            Grid::make(3)->schema([
                                                                TextInput::make('cta_text')->label('Teks Tombol CTA')->default('Pilih Paket')->required(),
                                                                ...InternalLinkOptionsService::smartLinkFields(
                                                                    fieldPrefix: '',
                                                                    labelPrefix: 'Paket',
                                                                    defaultInternal: '/products',
                                                                    required: true,
                                                                    legacyField: 'url',
                                                                ),
                                                            ]),
                                                        ])
                                                        ->defaultItems(3)
                                                        ->reorderable()
                                                        ->collapsible(),
                                                ],

                                                'countdown_timer' => [
                                                    TextInput::make('settings.badge')->label('Badge Promo (Opsional)')->default('Penawaran Terbatas'),
                                                    TextInput::make('settings.title')->label('Judul Promo')->default('Promo Early Bird Segera Berakhir!')->required(),
                                                    Textarea::make('settings.description')->label('Deskripsi Promo')->rows(2),
                                                    Grid::make(3)->schema([
                                                        DateTimePicker::make('settings.target_datetime')
                                                            ->label('Tanggal & Jam Berakhir')
                                                            ->seconds(false)
                                                            ->required(),
                                                        Select::make('settings.theme')
                                                            ->label('Tema Warna')
                                                            ->options([
                                                                'navy_gold' => 'Executive Navy & Gold',
                                                                'crimson_urgent' => 'Urgent Crimson Red',
                                                                'emerald_fresh' => 'Emerald Islamic Green',
                                                            ])
                                                            ->default('navy_gold')
                                                            ->required(),
                                                        TextInput::make('settings.expired_text')
                                                            ->label('Teks Saat Waktu Habis')
                                                            ->default('Promo telah berakhir.'),
                                                    ]),
                                                    Grid::make(3)->schema([
                                                        TextInput::make('settings.cta_text')->label('Teks Tombol CTA (Opsional)')->placeholder('Ambil Promo Sekarang'),
                                                        ...InternalLinkOptionsService::smartLinkFields(
                                                            fieldPrefix: 'settings.cta_',
                                                            labelPrefix: 'Promo',
                                                            defaultInternal: '/products',
                                                            required: false,
                                                            legacyField: 'settings.cta_url',
                                                        ),
                                                    ]),
                                                ],

                                                'mentor_showcase' => [
                                                    TextInput::make('settings.title')->label('Judul Section')->default('Mentor & Kreator Terbaik MIQA'),
                                                    TextInput::make('settings.subtitle')->label('Subjudul')->default('Belajar langsung bersama para praktisi, ustadz, dan kreator berpengalaman.'),
                                                    Grid::make(2)->schema([
                                                        Select::make('settings.source_mode')
                                                            ->label('Sumber Data Mentor & Kreator')
                                                            ->options([
                                                                'auto' => 'Otomatis dari Database (Mentor & Kreator Aktif)',
                                                                'manual' => 'Input Manual (Repeater)',
                                                            ])
                                                            ->default('auto')
                                                            ->live()
                                                            ->required(),
                                                        TextInput::make('settings.limit')
                                                            ->label('Batas Jumlah (Mode Otomatis)')
                                                            ->numeric()
                                                            ->minValue(1)
                                                            ->maxValue(24)
                                                            ->default(6)
                                                            ->visible(fn ($get): bool => ($get('settings.source_mode') ?? 'auto') === 'auto'),
                                                    ]),
                                                    Repeater::make('settings.mentors')
                                                        ->label('Daftar Mentor / Kreator (Mode Manual)')
                                                        ->schema([
                                                            FileUpload::make('photo')->label('Foto Profil')->image()->disk('public')->directory('cms/mentors'),
                                                            Grid::make(2)->schema([
                                                                TextInput::make('name')->label('Nama Lengkap')->required(),
                                                                TextInput::make('role')->label('Keahlian / Jabatan')->placeholder('Lead Mentor Tahsin & Tadabbur')->required(),
                                                            ]),
                                                            Textarea::make('bio')->label('Bio Singkat')->rows(2),
                                                        ])
                                                        ->visible(fn ($get): bool => ($get('settings.source_mode') ?? 'auto') === 'manual')
                                                        ->defaultItems(3)
                                                        ->reorderable()
                                                        ->collapsible(),
                                                ],

                                                'columns_grid' => [
                                                    TextInput::make('settings.title')->label('Judul Section (Opsional)'),
                                                    TextInput::make('settings.subtitle')->label('Subjudul (Opsional)'),
                                                    Select::make('settings.columns')
                                                        ->label('Jumlah Kolom')
                                                        ->options([
                                                            '2' => '2 Kolom',
                                                            '3' => '3 Kolom',
                                                        ])
                                                        ->default('3')
                                                        ->required(),
                                                    Repeater::make('settings.items')
                                                        ->label('Daftar Item Kolom')
                                                        ->schema([
                                                            Grid::make(2)->schema([
                                                                FileUpload::make('image')->label('Gambar Opsional')->image()->disk('public')->directory('cms/columns'),
                                                                TextInput::make('icon')->label('Ikon / Emoji Opsional')->placeholder('✨ atau 📚'),
                                                            ]),
                                                            TextInput::make('title')->label('Judul Kolom')->required(),
                                                            Textarea::make('description')->label('Teks Ringkas')->rows(3),
                                                            Grid::make(3)->schema([
                                                                TextInput::make('cta_text')->label('Teks Tombol CTA (Opsional)')->placeholder('Selengkapnya'),
                                                                ...InternalLinkOptionsService::smartLinkFields(
                                                                    fieldPrefix: '',
                                                                    labelPrefix: 'Kolom',
                                                                    defaultInternal: '/products',
                                                                    required: false,
                                                                    legacyField: 'url',
                                                                ),
                                                            ]),
                                                        ])
                                                        ->defaultItems(3)
                                                        ->reorderable()
                                                        ->collapsible(),
                                                ],

                                                'spacer_divider' => [
                                                    Grid::make(3)->schema([
                                                        Select::make('settings.height')
                                                            ->label('Tinggi Spasi Vertikal')
                                                            ->options([
                                                                'sm' => 'Kecil (sm)',
                                                                'md' => 'Sedang (md)',
                                                                'lg' => 'Besar (lg)',
                                                            ])
                                                            ->default('md')
                                                            ->required(),
                                                        Toggle::make('settings.show_divider')
                                                            ->label('Tampilkan Garis Pemisah Tipis')
                                                            ->default(true)
                                                            ->live()
                                                            ->inline(false),
                                                        Select::make('settings.divider_style')
                                                            ->label('Gaya Garis Pemisah')
                                                            ->options([
                                                                'solid' => 'Garis Tipis Solid',
                                                                'dashed' => 'Garis Putus-Putus (Dashed)',
                                                                'gold' => 'Aksen Garis Emas MIQA',
                                                            ])
                                                            ->default('solid')
                                                            ->visible(fn ($get): bool => (bool) ($get('settings.show_divider') ?? true)),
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
                                                        ...InternalLinkOptionsService::smartLinkFields(
                                                            fieldPrefix: 'settings.button_',
                                                            labelPrefix: 'Tombol',
                                                            defaultInternal: '/miqans/register',
                                                            required: true,
                                                            legacyField: 'settings.button_url',
                                                        ),
                                                    ]),
                                                ],

                                                'rich_text' => [
                                                    RichEditor::make('settings.content')->label('Konten Bebas')->required(),
                                                ],

                                                'banner_slide' => [
                                                    Grid::make(3)->schema([
                                                        Toggle::make('settings.auto_slide')
                                                            ->label('Auto-Slide')
                                                            ->default(true),
                                                        TextInput::make('settings.interval_seconds')
                                                            ->label('Interval Slide (detik)')
                                                            ->numeric()
                                                            ->default(5)
                                                            ->minValue(2)
                                                            ->maxValue(30),
                                                        Select::make('settings.height')
                                                            ->label('Rasio / Ukuran Banner')
                                                            ->options([
                                                                'wide_modern' => 'Wide Modern (Desktop 8:3 / Mobile 16:9)',
                                                                'compact' => 'Kompak (Desktop 3:1 / Mobile 16:9)',
                                                                'hero' => 'Hero Besar (Desktop 21:9 / Mobile 4:3)',
                                                            ])
                                                            ->default('wide_modern'),
                                                    ]),
                                                    Grid::make(2)->schema([
                                                        Toggle::make('settings.show_arrows')
                                                            ->label('Tampilkan Panah Kiri/Kanan')
                                                            ->default(true),
                                                        Toggle::make('settings.show_dots')
                                                            ->label('Tampilkan Indikator Titik (Dots)')
                                                            ->default(true),
                                                    ]),
                                                    Repeater::make('settings.slides')
                                                        ->label('Daftar Slide Banner')
                                                        ->minItems(1)
                                                        ->defaultItems(1)
                                                        ->collapsible()
                                                        ->schema([
                                                            FileUpload::make('image')
                                                                ->label('Gambar Banner Desktop (Wajib)')
                                                                ->helperText('Rekomendasi resolusi: 1920 x 720 px (rasio lebar ~2.65:1 / 8:3).')
                                                                ->image()
                                                                ->disk('public')
                                                                ->directory('cms/banners')
                                                                ->required(),
                                                            FileUpload::make('mobile_image')
                                                                ->label('Gambar Banner Mobile (Opsional)')
                                                                ->helperText('Rekomendasi resolusi: 1080 x 600 px (rasio 16:9). Jika kosong, otomatis menggunakan Gambar Desktop.')
                                                                ->image()
                                                                ->disk('public')
                                                                ->directory('cms/banners')
                                                                ->nullable(),
                                                            TextInput::make('title')
                                                                ->label('Judul / Headline (Opsional)')
                                                                ->placeholder('Kosongkan jika ingin menampilkan gambar murni tanpa overlay'),
                                                            TextInput::make('subtitle')
                                                                ->label('Subjudul (Opsional)'),
                                                            TextInput::make('secondary_cta_text')
                                                                ->label('Teks Tombol Sekunder (Pill Putih, Opsional)')
                                                                ->placeholder('Selengkapnya / Jelajahi Program'),
                                                            ...InternalLinkOptionsService::smartLinkFields(
                                                                fieldPrefix: 'secondary_cta_',
                                                                labelPrefix: 'Link Tombol Sekunder',
                                                                defaultInternal: '/products',
                                                                required: false,
                                                                legacyField: 'secondary_cta_url',
                                                            ),
                                                            TextInput::make('cta_text')
                                                                ->label('Teks Tombol Utama (Pill Aksen + →, Opsional)')
                                                                ->placeholder('Daftar Sekarang'),
                                                            ...InternalLinkOptionsService::smartLinkFields(
                                                                fieldPrefix: 'cta_',
                                                                labelPrefix: 'Link Tombol Utama',
                                                                defaultInternal: '/miqans/register',
                                                                required: false,
                                                                legacyField: 'cta_url',
                                                            ),
                                                        ])
                                                        ->columns(2),
                                                ],

                                                'custom_html' => [
                                                    Select::make('settings.width_mode')
                                                        ->label('Lebar Tampilan')
                                                        ->options([
                                                            'container' => 'Mengikuti Container Halaman',
                                                            'full' => 'Full Width (100% Layar)',
                                                        ])
                                                        ->default('container'),
                                                    Textarea::make('settings.html')
                                                        ->label('Kode HTML')
                                                        ->rows(10)
                                                        ->required()
                                                        ->placeholder('<div class="miqa-custom-box">...</div>')
                                                        ->extraAttributes(['style' => 'font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 12.5px;']),
                                                    Textarea::make('settings.css')
                                                        ->label('Kode CSS Kustom (Opsional)')
                                                        ->rows(6)
                                                        ->placeholder('.miqa-custom-box { padding: 24px; border-radius: 16px; }')
                                                        ->extraAttributes(['style' => 'font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 12.5px;']),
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
