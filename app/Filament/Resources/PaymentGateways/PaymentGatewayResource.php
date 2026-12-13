<?php

namespace App\Filament\Resources\PaymentGateways;

use App\Filament\Concerns\AppliesGlobalDateFilter;

use App\Filament\Resources\PaymentGateways\Pages\CreatePaymentGateway;
use App\Filament\Resources\PaymentGateways\Pages\EditPaymentGateway;
use App\Filament\Resources\PaymentGateways\Pages\ListPaymentGateways;
use App\Filament\Resources\PaymentGateways\RelationManagers\ChannelsRelationManager;
use App\Models\PaymentGateway;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PaymentGatewayResource extends Resource
{
    use AppliesGlobalDateFilter;

    protected static ?string $model = PaymentGateway::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Web Setup & Akses';

    protected static ?string $navigationLabel = 'Payment Gateways';

    protected static ?string $modelLabel = 'Payment Gateway';

    protected static ?string $pluralModelLabel = 'Payment Gateways';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Konfigurasi Payment Gateway Modular')
                    ->description('Atur driver payment gateway (Midtrans, iPaymu, dll.) dan mode environment.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Gateway')
                            ->placeholder('Midtrans Payment Gateway')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('code')
                            ->label('Kode Gateway')
                            ->placeholder('midtrans / ipaymu')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        TextInput::make('driver_class')
                            ->label('Driver Class')
                            ->placeholder('App\\Services\\Payments\\Drivers\\MidtransDriver')
                            ->required()
                            ->maxLength(255),

                        Select::make('mode')
                            ->label('Mode Environment')
                            ->options([
                                'sandbox' => 'Sandbox (Testing)',
                                'production' => 'Production (Live)',
                            ])
                            ->default('sandbox')
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Gateway Aktif')
                            ->default(true)
                            ->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Kredensial API (Terenkripsi Otomatis)')
                    ->description('Masukkan pasangan Key & Value kredensial API (misal: server_key, client_key, merchant_id, api_key, va_number). Data dienkripsi dengan AES-256-CBC di database.')
                    ->schema([
                        KeyValue::make('credentials')
                            ->label('Parameter Kredensial')
                            ->keyLabel('Nama Parameter (Key)')
                            ->valueLabel('Nilai Kredensial (Secret / Value)')
                            ->addActionLabel('Tambah Parameter Kredensial')
                            ->reorderable()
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
                TextColumn::make('name')
                    ->label('Nama Gateway')
                    ->searchable()
                    ->sortable()
                    ->description(fn (PaymentGateway $record): string => $record->driver_class),

                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('primary')
                    ->searchable(),

                TextColumn::make('mode')
                    ->label('Mode')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->color(fn (string $state): string => $state === 'production' ? 'success' : 'warning'),

                TextColumn::make('channels_count')
                    ->label('Jumlah Channel')
                    ->counts('channels')
                    ->badge()
                    ->color('info'),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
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
            ChannelsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentGateways::route('/'),
            'create' => CreatePaymentGateway::route('/create'),
            'edit' => EditPaymentGateway::route('/{record}/edit'),
        ];
    }
}
