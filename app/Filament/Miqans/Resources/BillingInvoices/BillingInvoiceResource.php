<?php

namespace App\Filament\Miqans\Resources\BillingInvoices;

use App\Filament\Miqans\Resources\BillingInvoices\Pages\ListBillingInvoices;
use App\Models\BillingInvoice;
use App\Services\Notifications\MiqansUnreadBadgeService;
use BackedEnum;
use UnitEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class BillingInvoiceResource extends Resource
{
    protected static ?string $model = BillingInvoice::class;

    protected static bool $shouldSkipAuthorization = true;

    protected static string|UnitEnum|null $navigationGroup = 'Transaksi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'Tagihan Biaya Pendidikan';

    protected static ?string $modelLabel = 'Tagihan Biaya Pendidikan';

    protected static ?string $pluralModelLabel = 'Tagihan Biaya Pendidikan Bulanan';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'invoice_number';

    public static function getNavigationBadge(): ?string
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        return MiqansUnreadBadgeService::formatBadge(
            app(MiqansUnreadBadgeService::class)->unpaidSppCount($user)
        );
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', Auth::id())
            ->with(['enrollment.product', 'enrollment.batch', 'latestPaymentTransaction']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('invoice_number')
            ->defaultSort('month_number', 'asc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. Invoice')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('enrollment.product.name')
                    ->label('Program Kelas')
                    ->description(fn (BillingInvoice $record): ?string => $record->enrollment?->batch?->name),

                TextColumn::make('month_number')
                    ->label('Periode Tagihan')
                    ->formatStateUsing(fn (int $state): string => "Biaya Pendidikan Bulan ke-{$state}")
                    ->badge()
                    ->color('primary'),

                TextColumn::make('amount')
                    ->label('Nominal Tagihan')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->sortable(),

                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'unpaid' => 'Belum Dibayar',
                        'waiting_verification' => 'Menunggu Verifikasi',
                        'overdue' => 'Jatuh Tempo (Overdue)',
                        'paid' => 'Lunas',
                        'waived' => 'Dibebaskan',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'unpaid' => 'warning',
                        'waiting_verification' => 'info',
                        'overdue' => 'danger',
                        'paid' => 'success',
                        'waived' => 'gray',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                Action::make('pay_now')
                    ->label('Bayar Sekarang')
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->color('primary')
                    ->button()
                    ->visible(fn (BillingInvoice $record): bool => in_array($record->status, ['unpaid', 'overdue'], true))
                    ->url(fn (BillingInvoice $record): string => route('billing.pay', $record)),

                Action::make('view_verification')
                    ->label('Lihat Status / Bukti')
                    ->icon(Heroicon::OutlinedClock)
                    ->color('info')
                    ->visible(fn (BillingInvoice $record): bool => $record->status === 'waiting_verification')
                    ->url(fn (BillingInvoice $record): string => $record->latestPaymentTransaction
                        ? route('payment.manual', $record->latestPaymentTransaction->reference_code)
                        : route('billing.pay', $record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBillingInvoices::route('/'),
        ];
    }
}
