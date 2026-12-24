<?php

namespace App\Filament\Resources\AffiliatePayouts;

use App\Filament\Concerns\AppliesGlobalDateFilter;

use App\Filament\Resources\AffiliatePayouts\Pages\CreateAffiliatePayout;
use App\Filament\Resources\AffiliatePayouts\Pages\EditAffiliatePayout;
use App\Filament\Resources\AffiliatePayouts\Pages\ListAffiliatePayouts;
use App\Models\AffiliatePayout;
use App\Models\CashAccount;
use App\Services\AffiliateCommissionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AffiliatePayoutResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = AffiliatePayout::class;

    protected static ?string $slug = 'affiliate-payouts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Pencairan Affiliate';

    protected static ?string $modelLabel = 'Pencairan Affiliate';

    protected static ?string $pluralModelLabel = 'Pencairan Komisi Affiliate';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'payout_number';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'finance']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Pengajuan Pencairan Komisi Affiliate')
                    ->schema([
                        TextInput::make('payout_number')
                            ->label('Nomor Pencairan')
                            ->default(fn () => AffiliatePayout::generatePayoutNumber())
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),

                        Select::make('user_id')
                            ->label('Mitra Affiliate')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        TextInput::make('amount')
                            ->label('Nominal Pencairan (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),

                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'pending' => 'Menunggu Proses',
                                'paid' => 'Sudah Ditransfer',
                                'rejected' => 'Ditolak',
                            ])
                            ->default('pending')
                            ->required(),

                        Select::make('cash_account_id')
                            ->label('Rekening Kas Sumber (Buku Kas)')
                            ->options(fn (): array => CashAccount::where('is_active', true)->orderBy('id')->pluck('name', 'id')->all())
                            ->default(fn () => CashAccount::where('is_default', true)->where('is_active', true)->value('id'))
                            ->dehydrated(false)
                            ->helperText('Otomatis mencatat pengeluaran di Buku Kas saat status Sudah Ditransfer.')
                            ->nullable(),

                        TextInput::make('bank_name')
                            ->label('Bank / E-Wallet')
                            ->required()
                            ->maxLength(100),

                        TextInput::make('bank_account_number')
                            ->label('Nomor Rekening')
                            ->required()
                            ->maxLength(60),

                        TextInput::make('bank_account_name')
                            ->label('Atas Nama Rekening')
                            ->required()
                            ->maxLength(120),

                        FileUpload::make('transfer_proof_path')
                            ->label('Bukti Transfer (Opsional)')
                            ->disk('public')
                            ->directory('affiliate/payout-proofs')
                            ->image()
                            ->nullable(),

                        Textarea::make('notes')
                            ->label('Catatan / Alasan Penolakan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('payout_number')
                    ->label('No. Pengajuan')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('user.name')
                    ->label('Affiliate')
                    ->searchable()
                    ->sortable()
                    ->description(fn (AffiliatePayout $record): string => $record->user?->affiliate_code ?? ($record->user?->email ?? '-')),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('bank_name')
                    ->label('Rekening Tujuan')
                    ->description(fn (AffiliatePayout $record): string => "{$record->bank_account_number} a.n. {$record->bank_account_name}")
                    ->searchable(),

                TextColumn::make('commissions_count')
                    ->label('Jumlah Komisi')
                    ->counts('commissions')
                    ->badge()
                    ->color('info'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'paid' => 'Sudah Ditransfer',
                        'rejected' => 'Ditolak',
                        default => 'Menunggu Proses',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),

                TextColumn::make('processed_at')
                    ->label('Diproses')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Pencairan')
                    ->options([
                        'pending' => 'Menunggu Proses',
                        'paid' => 'Sudah Ditransfer',
                        'rejected' => 'Ditolak',
                    ]),
            ])
            ->emptyStateHeading('Belum Ada Pengajuan Pencairan Affiliate')
            ->emptyStateDescription('Pengajuan pencairan komisi dari mitra Affiliate akan tampil di sini untuk diproses Tim Keuangan.')
            ->recordActions([
                Action::make('approve_and_pay')
                    ->label('Setujui & Tandai Sudah Ditransfer')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (AffiliatePayout $record): bool => $record->status === 'pending')
                    ->form([
                        Select::make('cash_account_id')
                            ->label('Rekening Kas Sumber (Buku Kas)')
                            ->options(fn (): array => CashAccount::where('is_active', true)->orderBy('id')->pluck('name', 'id')->all())
                            ->default(fn () => CashAccount::where('is_default', true)->where('is_active', true)->value('id'))
                            ->nullable(),

                        FileUpload::make('transfer_proof_path')
                            ->label('Upload Bukti Transfer (Opsional)')
                            ->disk('public')
                            ->directory('affiliate/payout-proofs')
                            ->image()
                            ->nullable(),

                        Textarea::make('notes')
                            ->label('Catatan Transfer (Opsional)')
                            ->rows(2)
                            ->nullable(),
                    ])
                    ->action(function (AffiliatePayout $record, array $data): void {
                        $processor = Auth::user();
                        if (! $processor) {
                            return;
                        }

                        app(AffiliateCommissionService::class)->approvePayout(
                            payout: $record,
                            processor: $processor,
                            transferProofPath: $data['transfer_proof_path'] ?? null,
                            notes: $data['notes'] ?? null,
                            cashAccountId: isset($data['cash_account_id']) ? (int) $data['cash_account_id'] : null,
                        );

                        Notification::make()
                            ->title('Pencairan Disetujui & Dicatat di Buku Kas')
                            ->body("Payout {$record->payout_number} berhasil ditandai lunas dan otomatis tercatat sebagai pengeluaran Komisi Affiliate.")
                            ->success()
                            ->send();
                    }),

                Action::make('reject_payout')
                    ->label('Tolak Pengajuan')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (AffiliatePayout $record): bool => $record->status === 'pending')
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (AffiliatePayout $record, array $data): void {
                        $processor = Auth::user();
                        if (! $processor) {
                            return;
                        }

                        app(AffiliateCommissionService::class)->rejectPayout(
                            payout: $record,
                            processor: $processor,
                            reason: (string) $data['reason'],
                        );

                        Notification::make()
                            ->title('Pengajuan Pencairan Ditolak')
                            ->body("Payout {$record->payout_number} ditolak dan saldo komisi dikembalikan ke akun affiliate.")
                            ->warning()
                            ->send();
                    }),

                EditAction::make(),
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
            'index' => ListAffiliatePayouts::route('/'),
            'create' => CreateAffiliatePayout::route('/create'),
            'edit' => EditAffiliatePayout::route('/{record}/edit'),
        ];
    }
}
