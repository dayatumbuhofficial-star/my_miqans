<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
use Illuminate\Support\Str;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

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
                    ->description('Kelola katalog hybrid MIQA: Kelas Batch Reguler, Short Class, maupun Merchandise.')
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
                            ->label('Tipe Produk')
                            ->options([
                                'batch_class' => 'Kelas Batch (Reguler)',
                                'short_class' => 'Short Class',
                                'merchandise' => 'Merchandise Fisik',
                            ])
                            ->default('batch_class')
                            ->required()
                            ->live(),

                        TextInput::make('price')
                            ->label('Harga Dasar / Pendaftaran (Rp)')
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

                Section::make('Pengaturan Tagihan Bulanan (SPP)')
                    ->description('Khusus Kelas Batch: atur skema tagihan SPP bulanan otomatis untuk peserta.')
                    ->visible(fn (Get $get): bool => $get('type') === 'batch_class')
                    ->schema([
                        Toggle::make('has_monthly_billing')
                            ->label('Aktifkan Tagihan SPP Bulanan')
                            ->default(false)
                            ->live()
                            ->columnSpanFull(),

                        TextInput::make('monthly_fee')
                            ->label('Nominal SPP per Bulan (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->visible(fn (Get $get): bool => (bool) $get('has_monthly_billing'))
                            ->required(fn (Get $get): bool => (bool) $get('has_monthly_billing')),

                        TextInput::make('billing_months')
                            ->label('Durasi Tagihan (Jumlah Bulan)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(36)
                            ->suffix('Bulan')
                            ->visible(fn (Get $get): bool => (bool) $get('has_monthly_billing'))
                            ->required(fn (Get $get): bool => (bool) $get('has_monthly_billing')),
                    ])
                    ->columns(2)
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
                    ->description(fn (Product $record): string => $record->slug),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'batch_class' => 'Kelas Batch',
                        'short_class' => 'Short Class',
                        'merchandise' => 'Merchandise',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'batch_class' => 'primary',
                        'short_class' => 'info',
                        'merchandise' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('price')
                    ->label('Harga')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('billing_or_stock_info')
                    ->label('Status SPP / Stok')
                    ->state(function (Product $record): string {
                        if ($record->type === 'batch_class') {
                            return $record->has_monthly_billing
                                ? 'SPP: Rp ' . number_format((float) $record->monthly_fee, 0, ',', '.') . ' × ' . $record->billing_months . ' bln'
                                : 'Non-SPP (Sekali Bayar)';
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
                        'batch_class' => $record->has_monthly_billing ? 'warning' : 'gray',
                        'merchandise' => 'success',
                        default => 'gray',
                    }),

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
                    ->label('Filter Tipe Produk')
                    ->options([
                        'batch_class' => 'Kelas Batch',
                        'short_class' => 'Short Class',
                        'merchandise' => 'Merchandise',
                    ]),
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

    public static function getRelations(): array
    {
        return [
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
