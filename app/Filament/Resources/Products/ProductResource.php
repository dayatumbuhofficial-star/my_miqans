<?php

namespace App\Filament\Resources\Products;

use App\Filament\Concerns\AppliesGlobalDateFilter;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\RelationManagers\ExamsRelationManager;
use App\Filament\Resources\Products\RelationManagers\LearningSessionsRelationManager;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\CreatorMarketplaceService;
use BackedEnum;
use Filament\Actions\Action;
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
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class ProductResource extends Resource
{
    use AppliesGlobalDateFilter {
        getEloquentQuery as protected applyDateFilterEloquentQuery;
    }

    protected static ?string $model = Product::class;

    public static function getEloquentQuery(): Builder
    {
        return static::applyDateFilterEloquentQuery()
            ->where('type', '!=', 'batch_class');
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Produk & Program';

    protected static ?string $navigationLabel = 'Katalog Produk';

    protected static ?string $modelLabel = 'Produk';

    protected static ?string $pluralModelLabel = 'Katalog Produk Hybrid';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Utama Produk')
                    ->description('Kelola Produk Retail MIQANS: Short Class, Produk Digital, dan Produk Fisik. (Program Intensive Class dikelola terpusat di Akademik & LMS → Intensive Class).')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Produk')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('slug', Str::slug((string) $state))),

                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Select::make('type')
                            ->label('Induk Produk')
                            ->options(Product::retailTypeOptions())
                            ->default('short_class')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('product_category_id', null)),

                        Select::make('product_category_id')
                            ->label('Sub-Kategori')
                            ->options(function (Get $get): array {
                                $parentType = $get('type');
                                if (blank($parentType)) {
                                    return [];
                                }

                                return ProductCategory::active()
                                    ->where('parent_type', $parentType)
                                    ->orderBy('sort_order')
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('Otomatis memfilter sub-kategori sesuai Induk Produk yang dipilih.'),

                        TextInput::make('price')
                            ->label('Harga Dasar / Pendaftaran / Lunas (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Status Aktif Ditampilkan')
                            ->default(true)
                            ->required(),

                        Toggle::make('is_alumni_only')
                            ->label('Khusus Alumni (Alumni Only)')
                            ->helperText('Jika aktif, produk ini menampilkan badge Eksklusif Alumni dan hanya dapat dibeli oleh Alumni MIQANS.')
                            ->default(false),

                        FileUpload::make('thumbnail')
                            ->label('Thumbnail Produk')
                            ->image()
                            ->disk('public')
                            ->directory('products/thumbnails')
                            ->columnSpanFull(),

                        RichEditor::make('description')
                            ->label('Deskripsi Produk')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Pengaturan Komisi Affiliate')
                    ->description('Atur besaran komisi bagi Mitra Affiliate MIQANS per penjualan lunas. Isi 0 jika produk ini non-affiliate.')
                    ->schema([
                        Select::make('affiliate_commission_type')
                            ->label('Tipe Komisi Affiliate')
                            ->options([
                                'percent' => 'Persentase (%)',
                                'fixed' => 'Nominal Tetap (Rp)',
                            ])
                            ->default('percent')
                            ->required()
                            ->live(),

                        TextInput::make('affiliate_commission_value')
                            ->label('Nilai Komisi')
                            ->numeric()
                            ->minValue(0)
                            ->default(10)
                            ->required()
                            ->prefix(fn (Get $get): ?string => $get('affiliate_commission_type') === 'fixed' ? 'Rp' : null)
                            ->suffix(fn (Get $get): ?string => $get('affiliate_commission_type') === 'percent' ? '%' : null),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Durasi Program & Opsi Pembayaran (Lunas / Biaya Pendidikan)')
                    ->description('Atur durasi program (bulan) serta fleksibilitas pembayaran Lunas Sekaligus dan/atau Biaya Pendidikan Bulanan.')
                    ->visible(fn (Get $get): bool => in_array($get('type'), ['batch_class', 'short_class'], true))
                    ->schema([
                        TextInput::make('duration_months')
                            ->label('Durasi Program (Bulan)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(36)
                            ->suffix('Bulan')
                            ->placeholder('Contoh: 1, 2, 3, 4, 6'),

                        Toggle::make('allow_full_payment')
                            ->label('Izinkan Bayar Lunas Sekaligus')
                            ->default(true),

                        Toggle::make('allow_installment')
                            ->label('Izinkan Opsi Cicilan / Biaya Pendidikan Bulanan')
                            ->default(false)
                            ->live()
                            ->afterStateUpdated(function (Set $set, $state): void {
                                $set('has_monthly_billing', (bool) $state);
                            }),

                        Toggle::make('has_monthly_billing')
                            ->label('Aktifkan Jadwal Tagihan Biaya Pendidikan Bulanan')
                            ->default(false)
                            ->live()
                            ->afterStateUpdated(function (Set $set, $state): void {
                                if ($state) {
                                    $set('allow_installment', true);
                                }
                            }),

                        TextInput::make('monthly_fee')
                            ->label('Nominal Cicilan / Biaya Pendidikan per Bulan (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->visible(fn (Get $get): bool => (bool) $get('allow_installment') || (bool) $get('has_monthly_billing'))
                            ->required(fn (Get $get): bool => (bool) $get('allow_installment') || (bool) $get('has_monthly_billing')),

                        TextInput::make('billing_months')
                            ->label('Jumlah Bulan Tagihan')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(36)
                            ->suffix('Bulan')
                            ->visible(fn (Get $get): bool => (bool) $get('allow_installment') || (bool) $get('has_monthly_billing'))
                            ->required(fn (Get $get): bool => (bool) $get('allow_installment') || (bool) $get('has_monthly_billing')),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('File & Akses Produk Digital')
                    ->description('Unggah file e-book/materi (PDF/ZIP) dan/atau tautan akses e-learning mandiri yang otomatis terbuka di Panel MIQANS setelah pembayaran lunas.')
                    ->visible(fn (Get $get): bool => $get('type') === 'digital_product')
                    ->schema([
                        FileUpload::make('digital_file_path')
                            ->label('File Produk Digital (PDF / ZIP)')
                            ->disk('public')
                            ->directory('products/digital')
                            ->acceptedFileTypes(['application/pdf', 'application/zip', 'application/x-zip-compressed'])
                            ->maxSize(51200)
                            ->helperText('Maksimal 50MB. Hanya bisa diunduh oleh pembeli yang sudah lunas melalui Panel MIQANS.'),

                        TextInput::make('digital_access_url')
                            ->label('Tautan Akses E-Learning / Materi Tambahan (Opsional)')
                            ->url()
                            ->placeholder('https://...')
                            ->maxLength(500),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Varian / Paket Produk (Opsional)')
                    ->description('Tambahkan opsi paket harga (misal: Paket Basic, Paket VIP + Mentoring) atau varian ukuran/warna untuk produk fisik. Kosongkan jika produk hanya memiliki 1 harga standar.')
                    ->collapsible()
                    ->schema([
                        Repeater::make('variants')
                            ->relationship('variants')
                            ->label('Daftar Varian / Paket')
                            ->defaultItems(0)
                            ->orderColumn('sort_order')
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => filled($state['name'] ?? null)
                                ? ($state['name'] . (filled($state['price'] ?? null) ? ' — Rp ' . number_format((float) $state['price'], 0, ',', '.') : ''))
                                : 'Varian / Paket Baru')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama Paket / Varian')
                                    ->placeholder('Contoh: Paket Basic / Paket VIP + Mentoring / Ukuran L')
                                    ->required()
                                    ->maxLength(160),

                                TextInput::make('price')
                                    ->label('Harga Paket (Rp)')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->minValue(0)
                                    ->required(),

                                TextInput::make('compare_at_price')
                                    ->label('Harga Coret / Normal (Opsional)')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->minValue(0)
                                    ->nullable(),

                                TextInput::make('stock')
                                    ->label('Stok / Kuota (Opsional)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->nullable(),

                                TextInput::make('weight_grams')
                                    ->label('Berat (gram, Opsional Produk Fisik)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->suffix('gr')
                                    ->nullable(),

                                Toggle::make('is_active')
                                    ->label('Aktif')
                                    ->default(true)
                                    ->inline(false),

                                Textarea::make('description')
                                    ->label('Deskripsi / Benefit Paket (Opsional)')
                                    ->placeholder('Tuliskan rincian benefit atau fasilitas yang didapat pada paket ini...')
                                    ->rows(2)
                                    ->nullable()
                                    ->columnSpanFull(),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Thumbnail')
                    ->disk('public')
                    ->square(),

                TextColumn::make('name')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Product $record): string => $record->category?->name
                        ? "{$record->category->name} • {$record->slug}"
                        : $record->slug),

                TextColumn::make('type')
                    ->label('Induk Produk')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Product::parentTypeLabel($state))
                    ->color(fn (string $state): string => match ($state) {
                        'batch_class' => 'primary',
                        'short_class' => 'warning',
                        'digital_product' => 'info',
                        'merchandise' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->sortable(),

                TextColumn::make('billing_or_stock_info')
                    ->label('Skema / Akses / Stok')
                    ->state(function (Product $record): string {
                        if (in_array($record->type, ['batch_class', 'short_class'], true)) {
                            $dur = $record->duration_months ? "{$record->duration_months} bln" : null;
                            if ($record->supportsInstallment()) {
                                $months = $record->effectiveBillingMonths();
                                $prefix = $record->allow_full_payment ? 'Lunas / Cicilan' : 'Biaya Pendidikan';

                                return "{$prefix}: Rp " . number_format((float) $record->monthly_fee, 0, ',', '.') . " × {$months} bln";
                            }

                            return $dur ? "Lunas ({$dur})" : 'Sekali Bayar';
                        }

                        if ($record->type === 'digital_product') {
                            return $record->digital_file_path ? 'File Digital + Akses Instan' : 'Link E-Learning Instan';
                        }

                        if ($record->type === 'merchandise') {
                            $totalStock = (int) $record->variants()->sum('stock');
                            $variantCount = $record->variants()->count();

                            return "Stok: {$totalStock} ({$variantCount} varian)";
                        }

                        return 'Sekali Bayar';
                    })
                    ->badge()
                    ->color(fn (Product $record): string => match ($record->type) {
                        'batch_class', 'short_class' => $record->supportsInstallment() ? 'warning' : 'gray',
                        'digital_product' => 'info',
                        'merchandise' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('creator.name')
                    ->label('Instructor / Kreator')
                    ->placeholder('Resmi MIQA')
                    ->badge()
                    ->color(fn (Product $record): string => $record->creator_id ? 'info' : 'primary')
                    ->searchable(),

                TextColumn::make('approval_status')
                    ->label('Approval')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pending_review' => 'Menunggu Review',
                        'rejected' => 'Ditolak',
                        'draft' => 'Draft',
                        default => 'Disetujui',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'pending_review' => 'warning',
                        'rejected' => 'danger',
                        'draft' => 'gray',
                        default => 'success',
                    })
                    ->sortable(),

                TextColumn::make('platform_fee_percent')
                    ->label('Platform Fee')
                    ->suffix('%')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? number_format((float) $state, 0, ',', '.') : '0')
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->sortable(),

                TextColumn::make('is_alumni_only')
                    ->label('Akses')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Eksklusif Alumni' : 'Umum')
                    ->color(fn (bool $state): string => $state ? 'warning' : 'gray')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Filter Induk Produk')
                    ->options(Product::retailTypeOptions()),
                SelectFilter::make('product_category_id')
                    ->label('Filter Sub-Kategori')
                    ->relationship('category', 'name'),
            ])
            ->recordActions([
                Action::make('approve_creator_course')
                    ->label('Setujui & Tayangkan')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Product $record): bool => $record->creator_id !== null && $record->approval_status !== 'approved')
                    ->form([
                        TextInput::make('platform_fee_percent')
                            ->label('Platform Fee MIQA (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(fn (Product $record): float => (float) ($record->platform_fee_percent ?? 20))
                            ->suffix('%')
                            ->helperText('Default 20% untuk Platform MIQA, 80% bagi hasil untuk Kreator.')
                            ->required(),
                    ])
                    ->action(function (Product $record, array $data): void {
                        app(CreatorMarketplaceService::class)->approveCourse(
                            product: $record,
                            platformFeePercent: (float) ($data['platform_fee_percent'] ?? 20),
                        );

                        Notification::make()
                            ->title('Kelas Kreator Disetujui & Tayang!')
                            ->body("Kelas \"{$record->name}\" kini aktif di Storefront publik dan grup komunitasnya otomatis dibuat.")
                            ->success()
                            ->send();
                    }),

                Action::make('reject_creator_course')
                    ->label('Tolak Kelas')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Product $record): bool => $record->creator_id !== null && in_array($record->approval_status, ['pending_review', 'approved'], true))
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label('Alasan Penolakan / Catatan Revisi')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Product $record, array $data): void {
                        app(CreatorMarketplaceService::class)->rejectCourse(
                            product: $record,
                            reason: (string) $data['rejection_reason'],
                        );

                        Notification::make()
                            ->title('Kelas Kreator Ditolak')
                            ->body("Catatan revisi telah dikirim ke kreator kelas \"{$record->name}\".")
                            ->warning()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LearningSessionsRelationManager::class,
            ExamsRelationManager::class,
            VariantsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
