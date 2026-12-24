<?php

namespace App\Filament\Miqans\Resources\Orders;

use App\Filament\Miqans\Resources\Enrollments\EnrollmentResource;
use App\Filament\Miqans\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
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

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static bool $shouldSkipAuthorization = true;

    protected static string|UnitEnum|null $navigationGroup = 'Transaksi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'Pesanan Saya';

    protected static ?string $modelLabel = 'Pesanan';

    protected static ?string $pluralModelLabel = 'Riwayat Pesanan Saya';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'order_number';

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
            ->with(['items.product', 'enrollments', 'latestPaymentTransaction.paymentChannel']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('order_number')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('No. Pesanan')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('items_summary')
                    ->label('Item Dibeli')
                    ->state(fn (Order $record): string => $record->items
                        ->map(function ($i): string {
                            $vName = $i->displayVariantName();
                            $base = $i->product?->name ?? 'Produk';

                            return ($vName ? "{$base} — {$vName}" : $base) . " (×{$i->quantity})";
                        })
                        ->implode(', ')),

                TextColumn::make('grand_total')
                    ->label('Total Tagihan')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->sortable(),

                TextColumn::make('payment_status')
                    ->label('Status Pembayaran')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Menunggu Pembayaran',
                        'waiting_verification' => 'Menunggu Verifikasi',
                        'paid' => 'Lunas',
                        'expired' => 'Expired',
                        'cancelled' => 'Dibatalkan',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'waiting_verification' => 'info',
                        'paid' => 'success',
                        'expired', 'cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('fulfillment_status')
                    ->label('Pengiriman Merchandise')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'not_required' => 'Produk Digital/Kelas',
                        'unfulfilled' => 'Diproses',
                        'packing' => 'Sedang Dikemas',
                        'shipped' => 'Dikirim',
                        'delivered' => 'Diterima',
                        default => $state,
                    })
                    ->description(fn (Order $record): ?string => $record->tracking_number ? "Resi: {$record->tracking_number}" : null),

                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i'),
            ])
            ->recordActions([
                Action::make('open_class')
                    ->label('Buka Kelas')
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->color('success')
                    ->button()
                    ->visible(fn (Order $record): bool => $record->payment_status === 'paid' && $record->enrollments->isNotEmpty())
                    ->url(fn (Order $record): string => EnrollmentResource::getUrl('view', ['record' => $record->enrollments->first()])),

                Action::make('view_invoice')
                    ->label('Invoice Digital')
                    ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
                    ->color('gray')
                    ->button()
                    ->url(fn (Order $record): string => route('orders.invoice.view', $record))
                    ->openUrlInNewTab(),

                Action::make('download_invoice')
                    ->label('Unduh Invoice (PDF)')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('info')
                    ->button()
                    ->url(fn (Order $record): string => route('orders.invoice', $record))
                    ->openUrlInNewTab(),

                Action::make('continue_payment')
                    ->label('Lanjutkan Pembayaran')
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->color('primary')
                    ->button()
                    ->visible(fn (Order $record): bool => in_array($record->payment_status, ['pending', 'waiting_verification'], true) && $record->latestPaymentTransaction !== null)
                    ->url(fn (Order $record): string => $record->latestPaymentTransaction?->payment_url ?? url('/miqans')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
        ];
    }
}
