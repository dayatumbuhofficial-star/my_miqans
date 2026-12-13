<?php

namespace App\Filament\Resources\CashTransactions;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;

use App\Filament\Resources\CashTransactions\Pages\CreateCashTransaction;
use App\Filament\Resources\CashTransactions\Pages\EditCashTransaction;
use App\Filament\Resources\CashTransactions\Pages\ListCashTransactions;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\FinancialCategory;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CashTransactionResource extends Resource
{
    use AppliesGlobalDateFilter;

    protected static function globalDateFilterColumn(): string
    {
        return 'transaction_date';
    }

    protected static function globalDateFilterIsDateOnly(): bool
    {
        return true;
    }
    protected static ?string $model = CashTransaction::class;

    protected static ?string $slug = 'cash-transactions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Buku Kas & Arus Kas';

    protected static ?string $modelLabel = 'Transaksi Kas';

    protected static ?string $pluralModelLabel = 'Buku Kas & Arus Kas';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'transaction_number';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Catat Transaksi Kas (Pengeluaran Operasional / Pemasukan Manual)')
                    ->description('Catat pengeluaran operasional (Honor Mentor, Iklan/Marketing, HPP Merchandise, Server/Domain, dll.) beserta nota/struk, atau pemasukan manual.')
                    ->schema([
                        DatePicker::make('transaction_date')
                            ->label('Tanggal Transaksi')
                            ->default(today()->toDateString())
                            ->required(),

                        Select::make('type')
                            ->label('Jenis Transaksi')
                            ->options([
                                'expense' => 'Pengeluaran (Kas Keluar)',
                                'income' => 'Pemasukan (Kas Masuk)',
                            ])
                            ->default('expense')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('financial_category_id', null)),

                        Select::make('cash_account_id')
                            ->label('Akun Kas / Bank')
                            ->options(fn (): array => CashAccount::active()->orderBy('id')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('financial_category_id')
                            ->label('Kategori Keuangan')
                            ->options(function (Get $get): array {
                                $type = $get('type') ?? 'expense';

                                return FinancialCategory::active()
                                    ->where('type', $type)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->searchable()
                            ->preload()
                            ->required(),

                        TextInput::make('amount')
                            ->label('Nominal (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(1)
                            ->required(),

                        TextInput::make('transaction_number')
                            ->label('Nomor Transaksi (Otomatis)')
                            ->placeholder('Otomatis digenerate (KAS-YYYYMM-XXXX)')
                            ->disabledOn('create')
                            ->dehydrated(fn (?string $state): bool => filled($state)),

                        Textarea::make('description')
                            ->label('Keterangan / Uraian Transaksi')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),

                        FileUpload::make('receipt_path')
                            ->label('Bukti / Nota / Struk (Opsional)')
                            ->disk('public')
                            ->directory('finance/receipts')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                            ->maxSize(10240)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('transaction_date', 'desc')
            ->columns([
                TextColumn::make('transaction_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('transaction_number')
                    ->label('No. Kas')
                    ->searchable()
                    ->fontFamily('mono')
                    ->weight('bold'),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'income' ? 'Pemasukan' : 'Pengeluaran')
                    ->color(fn (string $state): string => $state === 'income' ? 'success' : 'danger'),

                TextColumn::make('cashAccount.name')
                    ->label('Akun Kas')
                    ->sortable(),

                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR')
                    ->weight('bold')
                    ->color(fn (CashTransaction $record): string => $record->type === 'income' ? 'success' : 'danger')
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Keterangan')
                    ->limit(50)
                    ->searchable(),
            ])
            ->filters([
                DatePeriodFilter::make('transaction_date', 'Periode Transaksi Kas', isDateOnly: true),
                SelectFilter::make('type')
                    ->label('Tipe Transaksi')
                    ->options([
                        'income' => 'Pemasukan',
                        'expense' => 'Pengeluaran',
                    ]),

                SelectFilter::make('cash_account_id')
                    ->label('Akun Kas')
                    ->relationship('cashAccount', 'name'),

                SelectFilter::make('financial_category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),

                Filter::make('date_range')
                    ->label('Rentang Tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari Tanggal'),
                        DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('transaction_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('transaction_date', '<=', $date));
                    }),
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
            'index' => ListCashTransactions::route('/'),
            'create' => CreateCashTransaction::route('/create'),
            'edit' => EditCashTransaction::route('/{record}/edit'),
        ];
    }
}
