<?php

namespace App\Filament\Resources\StockMovements;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;

use App\Filament\Resources\StockMovements\Pages\CreateStockMovement;
use App\Filament\Resources\StockMovements\Pages\EditStockMovement;
use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class StockMovementResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = StockMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional (GA & HRD)';

    protected static ?string $navigationLabel = 'Mutasi Stok (GA)';

    protected static ?string $modelLabel = 'Mutasi Stok';

    protected static ?string $pluralModelLabel = 'Mutasi Stok Merchandise (General Affair)';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pencatatan Mutasi Stok Merchandise (GA)')
                    ->description('Catat penambahan stok masuk (restock), pengeluaran barang, atau penyesuaian stok opname.')
                    ->schema([
                        Hidden::make('created_by')
                            ->default(fn (): ?int => Auth::id()),

                        Select::make('product_variant_id')
                            ->label('Varian Merchandise')
                            ->relationship('productVariant', 'name')
                            ->getOptionLabelFromRecordUsing(fn (ProductVariant $record): string => ($record->product?->name ?? 'Merchandise') . " — {$record->name} (SKU: {$record->sku} | Stok Saat Ini: {$record->stock})")
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),

                        Select::make('type')
                            ->label('Tipe Mutasi')
                            ->options([
                                'in' => 'Stok Masuk (+ Restock)',
                                'out' => 'Stok Keluar (- Pengurangan)',
                                'adjustment' => 'Penyesuaian / Stok Opname',
                            ])
                            ->default('in')
                            ->required(),

                        TextInput::make('quantity')
                            ->label('Jumlah (Qty)')
                            ->numeric()
                            ->required()
                            ->helperText('Stok varian akan otomatis bertambah (In) atau berkurang (Out) saat mutasi baru disimpan.'),

                        TextInput::make('notes')
                            ->label('Catatan / Keterangan Mutasi')
                            ->placeholder('Misal: Restock produksi kaos batch ke-2 dari vendor')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('productVariant.name')
                    ->label('Varian Merchandise')
                    ->searchable()
                    ->description(fn (StockMovement $record): string => ($record->productVariant?->product?->name ?? '-') . ' • SKU: ' . ($record->productVariant?->sku ?? '-')),

                TextColumn::make('type')
                    ->label('Tipe Mutasi')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'in' => 'Stok Masuk (IN)',
                        'out' => 'Stok Keluar (OUT)',
                        'adjustment' => 'Penyesuaian (ADJ)',
                        default => strtoupper($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'in' => 'success',
                        'out' => 'danger',
                        'adjustment' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('quantity')
                    ->label('Qty Mutasi')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "+{$state}" : (string) $state)
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger')
                    ->sortable(),

                TextColumn::make('order.order_number')
                    ->label('Ref. Order')
                    ->placeholder('Manual GA')
                    ->badge()
                    ->color('info'),

                TextColumn::make('notes')
                    ->label('Keterangan')
                    ->placeholder('-')
                    ->limit(45),

                TextColumn::make('creator.name')
                    ->label('Dicatat Oleh')
                    ->placeholder('-'),
            ])
            ->filters([
                DatePeriodFilter::make('created_at', 'Periode Mutasi Stok'),
                SelectFilter::make('type')
                    ->label('Tipe Mutasi')
                    ->options([
                        'in' => 'Stok Masuk (IN)',
                        'out' => 'Stok Keluar (OUT)',
                        'adjustment' => 'Penyesuaian (ADJ)',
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

    public static function getPages(): array
    {
        return [
            'index' => ListStockMovements::route('/'),
            'create' => CreateStockMovement::route('/create'),
            'edit' => EditStockMovement::route('/{record}/edit'),
        ];
    }
}
