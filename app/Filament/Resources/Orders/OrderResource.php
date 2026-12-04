<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use App\Models\Order;
use App\Models\PaymentChannel;
use App\Models\Product;
use App\Services\Orders\OrderFulfillmentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Pesanan & Verifikasi';

    protected static ?string $modelLabel = 'Pesanan';

    protected static ?string $pluralModelLabel = 'Pesanan & Verifikasi Pembayaran';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'order_number';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Utama Pesanan')
                    ->schema([
                        TextInput::make('order_number')
                            ->label('Nomor Order')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Select::make('user_id')
                            ->label('Peserta / Pembeli')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('coupon_id')
                            ->label('Kupon Promo')
                            ->relationship('coupon', 'code')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('payment_status')
                            ->label('Status Pembayaran')
                            ->options([
                                'pending' => 'Pending (Menunggu Bayar)',
                                'waiting_verification' => 'Waiting Verification (Menunggu Verifikasi Manual)',
                                'paid' => 'Paid (Lunas)',
                                'expired' => 'Expired (Kadaluarsa)',
                                'cancelled' => 'Cancelled (Dibatalkan)',
                            ])
                            ->default('pending')
                            ->required(),

                        DateTimePicker::make('paid_at')
                            ->label('Waktu Lunas')
                            ->nullable(),

                        TextInput::make('utm_source')
                            ->label('UTM Source')
                            ->maxLength(255)
                            ->nullable(),

                        TextInput::make('utm_campaign')
                            ->label('UTM Campaign')
                            ->maxLength(255)
                            ->nullable(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Rincian Nominal Transaksi')
                    ->schema([
                        TextInput::make('subtotal')
                            ->label('Subtotal (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required(),

                        TextInput::make('discount_amount')
                            ->label('Diskon Kupon (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required(),

                        TextInput::make('shipping_cost')
                            ->label('Ongkos Kirim (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required(),

                        TextInput::make('grand_total')
                            ->label('Grand Total (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required(),
                    ])
                    ->columns(4)
                    ->columnSpanFull(),

                Section::make('Status Pengiriman Merchandise (Fulfillment GA)')
                    ->schema([
                        Select::make('fulfillment_status')
                            ->label('Status Fulfillment')
                            ->options([
                                'not_required' => 'Tidak Perlu Pengiriman (Non-Merchandise)',
                                'unfulfilled' => 'Unfulfilled (Belum Dikemas)',
                                'packing' => 'Packing (Sedang Dikemas)',
                                'shipped' => 'Shipped (Dikirim)',
                                'delivered' => 'Delivered (Terkirim)',
                            ])
                            ->default('not_required')
                            ->required(),

                        TextInput::make('courier')
                            ->label('Kurir Pengiriman')
                            ->maxLength(255)
                            ->nullable(),

                        TextInput::make('tracking_number')
                            ->label('Nomor Resi Pengiriman')
                            ->maxLength(255)
                            ->nullable(),

                        Textarea::make('shipping_address')
                            ->label('Alamat Lengkap Pengiriman')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('order_number')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('No. Order')
                    ->searchable(['order_number'])
                    ->sortable()
                    ->toggleable()
                    ->copyable()
                    ->description(fn (Order $record): string => ($record->user?->name ?? '-') . ' • ' . ($record->user?->phone ?: ($record->user?->email ?? '-'))),

                TextColumn::make('latestPaymentTransaction.paymentChannel.name')
                    ->label('Metode Bayar')
                    ->placeholder('Belum Dipilih')
                    ->sortable()
                    ->toggleable()
                    ->description(fn (Order $record): ?string => $record->latestPaymentTransaction?->paymentGateway?->name),

                TextColumn::make('grand_total')
                    ->label('Total Tagihan')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('payment_status')
                    ->label('Status Bayar')
                    ->badge()
                    ->sortable()
                    ->toggleable()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Pending',
                        'waiting_verification' => 'Menunggu Verifikasi',
                        'paid' => 'Lunas (Paid)',
                        'expired' => 'Expired',
                        'cancelled' => 'Cancelled',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'gray',
                        'waiting_verification' => 'warning',
                        'paid' => 'success',
                        'expired', 'cancelled' => 'danger',
                        default => 'gray',
                    }),

                ImageColumn::make('latestPaymentTransaction.proof_image_path')
                    ->label('Bukti Transfer')
                    ->disk('public')
                    ->square()
                    ->toggleable(),

                TextColumn::make('fulfillment_status')
                    ->label('Pengiriman')
                    ->badge()
                    ->sortable()
                    ->toggleable()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'not_required' => 'Non-Fisik',
                        'unfulfilled' => 'Belum Dikemas',
                        'packing' => 'Dikemas',
                        'shipped' => 'Dikirim',
                        'delivered' => 'Diterima',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'not_required' => 'gray',
                        'unfulfilled' => 'warning',
                        'packing' => 'info',
                        'shipped' => 'primary',
                        'delivered' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('coupon.code')
                    ->label('Kupon / UTM')
                    ->placeholder('-')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->toggleable()
                    ->description(fn (Order $record): ?string => $record->utm_source ? "UTM: {$record->utm_source}" : null),

                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
            ->filters([
                SelectFilter::make('payment_status')
                    ->label('Status Pembayaran')
                    ->options([
                        'pending' => 'Pending',
                        'waiting_verification' => 'Menunggu Verifikasi Manual',
                        'paid' => 'Paid (Lunas)',
                        'expired' => 'Expired',
                        'cancelled' => 'Cancelled',
                    ]),

                SelectFilter::make('parent_type')
                    ->label('Induk Produk')
                    ->options(Product::parentTypeOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $type = $data['value'] ?? null;
                        if (blank($type)) {
                            return $query;
                        }

                        return $query->whereHas('items.product', fn (Builder $pq) => $pq->where('type', $type));
                    }),

                SelectFilter::make('product_id')
                    ->label('Produk Spesifik')
                    ->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $productId = $data['value'] ?? null;
                        if (blank($productId)) {
                            return $query;
                        }

                        return $query->whereHas('items', fn (Builder $iq) => $iq->where('product_id', $productId));
                    }),

                SelectFilter::make('payment_channel_id')
                    ->label('Metode Pembayaran')
                    ->options(fn (): array => PaymentChannel::orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $channelId = $data['value'] ?? null;
                        if (blank($channelId)) {
                            return $query;
                        }

                        return $query->whereHas('paymentTransactions', fn (Builder $tq) => $tq->where('payment_channel_id', $channelId));
                    }),

                SelectFilter::make('fulfillment_status')
                    ->label('Status Pengiriman')
                    ->options([
                        'not_required' => 'Non-Fisik',
                        'unfulfilled' => 'Unfulfilled',
                        'packing' => 'Packing',
                        'shipped' => 'Shipped',
                        'delivered' => 'Delivered',
                    ]),

                Filter::make('order_date_range')
                    ->label('Rentang Tanggal Pesanan')
                    ->form([
                        DatePicker::make('from')->label('Dari Tanggal'),
                        DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                Action::make('follow_up_wa')
                    ->label('Follow Up')
                    ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                    ->color('success')
                    ->button()
                    ->visible(fn (Order $record): bool => filled($record->user?->phone))
                    ->url(fn (Order $record): ?string => $record->whatsappFollowUpUrl())
                    ->openUrlInNewTab(),

                Action::make('download_invoice')
                    ->label('Invoice')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('info')
                    ->button()
                    ->url(fn (Order $record): string => route('orders.invoice', $record))
                    ->openUrlInNewTab(),

                Action::make('approve_manual_payment')
                    ->label('Verifikasi & Setujui Lunas')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Verifikasi & Setujui Pembayaran Manual')
                    ->modalDescription('Menyetujui pembayaran ini akan otomatis mengaktifkan Enrollment kelas peserta, men-generate jadwal SPP bulanan (jika Kelas Batch SPP), dan memotong stok merchandise.')
                    ->visible(fn (Order $record): bool => $record->payment_status === 'waiting_verification')
                    ->action(function (Order $record, OrderFulfillmentService $fulfillmentService): void {
                        $tx = $record->latestPaymentTransaction;
                        if ($tx) {
                            $fulfillmentService->markAsPaid($tx, Auth::user());

                            Notification::make()
                                ->title("Order #{$record->order_number} berhasil diverifikasi LUNAS!")
                                ->success()
                                ->send();
                        }
                    }),

                Action::make('reject_manual_payment')
                    ->label('Tolak Bukti Transfer')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->modalHeading('Tolak Bukti Transfer Manual')
                    ->visible(fn (Order $record): bool => $record->payment_status === 'waiting_verification')
                    ->schema([
                        Textarea::make('rejection_reason')
                            ->label('Alasan Penolakan Bukti Transfer')
                            ->placeholder('Misal: Nominal transfer tidak sesuai atau gambar bukti buram.')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Order $record, array $data, OrderFulfillmentService $fulfillmentService): void {
                        $tx = $record->latestPaymentTransaction;
                        if ($tx && Auth::user()) {
                            $fulfillmentService->rejectManualPayment($tx, Auth::user(), (string) $data['rejection_reason']);

                            Notification::make()
                                ->title("Bukti transfer Order #{$record->order_number} ditolak.")
                                ->warning()
                                ->send();
                        }
                    }),

                Action::make('update_shipping_tracking')
                    ->label('Input Resi & Pengiriman (GA)')
                    ->icon(Heroicon::OutlinedTruck)
                    ->color('info')
                    ->visible(fn (Order $record): bool => $record->fulfillment_status !== 'not_required')
                    ->fillForm(fn (Order $record): array => [
                        'fulfillment_status' => $record->fulfillment_status === 'unfulfilled' ? 'shipped' : $record->fulfillment_status,
                        'courier' => $record->courier ?? 'JNE REG',
                        'tracking_number' => $record->tracking_number,
                    ])
                    ->schema([
                        Select::make('fulfillment_status')
                            ->label('Status Pengiriman Merchandise')
                            ->options([
                                'unfulfilled' => 'Unfulfilled (Belum Dikemas)',
                                'packing' => 'Packing (Sedang Dikemas)',
                                'shipped' => 'Shipped (Sudah Dikirim)',
                                'delivered' => 'Delivered (Sudah Diterima)',
                            ])
                            ->required(),

                        TextInput::make('courier')
                            ->label('Kurir / Ekspedisi')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('tracking_number')
                            ->label('Nomor Resi Pengiriman')
                            ->placeholder('Misal: JNE8899001122')
                            ->maxLength(255),
                    ])
                    ->action(function (Order $record, array $data): void {
                        $record->update([
                            'fulfillment_status' => $data['fulfillment_status'],
                            'courier' => $data['courier'],
                            'tracking_number' => $data['tracking_number'] ?? null,
                        ]);

                        Notification::make()
                            ->title("Status pengiriman & resi Order #{$record->order_number} berhasil diperbarui!")
                            ->success()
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

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
