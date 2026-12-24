<?php

namespace App\Filament\Resources\CashAccounts;

use App\Filament\Concerns\AppliesGlobalDateFilter;

use App\Filament\Resources\CashAccounts\Pages\CreateCashAccount;
use App\Filament\Resources\CashAccounts\Pages\EditCashAccount;
use App\Filament\Resources\CashAccounts\Pages\ListCashAccounts;
use App\Models\CashAccount;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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

class CashAccountResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = CashAccount::class;

    protected static ?string $slug = 'cash-accounts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Akun Kas & Bank';

    protected static ?string $modelLabel = 'Akun Kas';

    protected static ?string $pluralModelLabel = 'Akun Kas & Bank';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Akun Kas / Rekening Bank')
                    ->description('Kelola akun kas, rekening operasional bank, maupun dompet payment gateway MIQA.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Akun Kas / Bank')
                            ->placeholder('Misal: Bank BSI Operasional')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('code')
                            ->label('Kode Akun')
                            ->placeholder('Misal: BSI-OPS')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),

                        TextInput::make('account_number')
                            ->label('Nomor Rekening (Opsional)')
                            ->placeholder('7123456789')
                            ->maxLength(100),

                        TextInput::make('opening_balance')
                            ->label('Saldo Awal (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required(),

                        Toggle::make('is_default')
                            ->label('Jadikan Akun Kas Default (Auto-Sync Pemasukan)')
                            ->default(false),

                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Nama Akun Kas')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (CashAccount $record): string => $record->account_number ? "No. Rek: {$record->account_number}" : 'Akun Kas Internal'),

                TextColumn::make('opening_balance')
                    ->label('Saldo Awal')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->sortable(),

                TextColumn::make('total_income')
                    ->label('Total Masuk')
                    ->state(fn (CashAccount $record): float => $record->totalIncome())
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->color('success'),

                TextColumn::make('total_expense')
                    ->label('Total Keluar')
                    ->state(fn (CashAccount $record): float => $record->totalExpense())
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->color('danger'),

                TextColumn::make('current_balance')
                    ->label('Saldo Berjalan (Real-Time)')
                    ->state(fn (CashAccount $record): float => $record->current_balance)
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->weight('bold')
                    ->color(fn (CashAccount $record): string => $record->current_balance >= 0 ? 'success' : 'danger'),

                IconColumn::make('is_default')
                    ->label('Default')
                    ->boolean(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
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
            'index' => ListCashAccounts::route('/'),
            'create' => CreateCashAccount::route('/create'),
            'edit' => EditCashAccount::route('/{record}/edit'),
        ];
    }
}
