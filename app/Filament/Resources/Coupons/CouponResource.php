<?php

namespace App\Filament\Resources\Coupons;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;

use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Coupons\Pages\ListCoupons;
use App\Models\Coupon;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CouponResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = Coupon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Kupon Promo';

    protected static ?string $modelLabel = 'Kupon Promo';

    protected static ?string $pluralModelLabel = 'Kupon Promo';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pengaturan Kode Kupon & Diskon')
                    ->description('Kelola voucher promo pendaftaran kelas maupun pembelian merchandise.')
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Kupon (Uppercase)')
                            ->placeholder('MIQANS10')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state): string => strtoupper(trim((string) $state))),

                        Select::make('discount_type')
                            ->label('Tipe Diskon')
                            ->options([
                                'percent' => 'Persentase (%)',
                                'fixed' => 'Nominal Tetap (Rp)',
                            ])
                            ->default('percent')
                            ->required()
                            ->live(),

                        TextInput::make('discount_value')
                            ->label('Nilai Diskon')
                            ->numeric()
                            ->required()
                            ->prefix(fn (Get $get): ?string => $get('discount_type') === 'fixed' ? 'Rp' : null)
                            ->suffix(fn (Get $get): ?string => $get('discount_type') === 'percent' ? '%' : null),

                        TextInput::make('max_uses')
                            ->label('Batas Maksimal Pemakaian')
                            ->numeric()
                            ->minValue(1)
                            ->nullable()
                            ->helperText('Kosongkan jika kupon dapat dipakai tanpa batas kuota.'),

                        DateTimePicker::make('valid_from')
                            ->label('Berlaku Mulai')
                            ->nullable(),

                        DateTimePicker::make('valid_until')
                            ->label('Berlaku Sampai')
                            ->nullable(),

                        Toggle::make('is_active')
                            ->label('Kupon Aktif')
                            ->default(true)
                            ->required(),

                        Toggle::make('is_alumni_only')
                            ->label('Khusus Alumni (Alumni Only)')
                            ->helperText('Jika aktif, kupon ini hanya dapat digunakan oleh pengguna berstatus Alumni MIQANS.')
                            ->default(false),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Kupon')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('discount_type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'percent' ? 'Persentase' : 'Nominal')
                    ->color(fn (string $state): string => $state === 'percent' ? 'info' : 'success'),

                TextColumn::make('discount_value')
                    ->label('Nilai Diskon')
                    ->formatStateUsing(fn (Coupon $record): string => $record->discount_type === 'percent'
                        ? number_format((float) $record->discount_value, 0) . '%'
                        : 'Rp ' . number_format((float) $record->discount_value, 0, ',', '.'))
                    ->sortable(),

                TextColumn::make('usage_summary')
                    ->label('Pemakaian')
                    ->state(fn (Coupon $record): string => $record->max_uses
                        ? "{$record->used_count} / {$record->max_uses}"
                        : "{$record->used_count} / ∞"),

                TextColumn::make('valid_until')
                    ->label('Berlaku Sampai')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Selamanya')
                    ->sortable(),

                TextColumn::make('is_alumni_only')
                    ->label('Target')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Khusus Alumni' : 'Umum')
                    ->color(fn (bool $state): string => $state ? 'warning' : 'gray')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                DatePeriodFilter::make('created_at', 'Periode Dibuat'),
                //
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoupons::route('/'),
            'create' => CreateCoupon::route('/create'),
            'edit' => EditCoupon::route('/{record}/edit'),
        ];
    }
}
