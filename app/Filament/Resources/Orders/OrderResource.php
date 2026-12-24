<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use App\Models\Order;
use App\Services\AdminPageActivityLogger;
use App\Services\Orders\OrderFulfillmentService;
use App\Services\SiteSettingService;
use App\Support\AdminDateFilter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

class OrderResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Transaksi & Penjualan';

    protected static ?string $modelLabel = 'Transaksi';

    protected static ?string $pluralModelLabel = 'Transaksi & Penjualan';

    protected static ?int $navigationSort = 4;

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

                        TextInput::make('utm_medium')
                            ->label('UTM Medium')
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

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with([
                'user.crmPic',
                'affiliateProfile',
                'referrer',
                'coupon',
                'items.product',
                'items.batch',
                'items.productVariant',
                'latestPaymentTransaction.paymentChannel',
                'latestPaymentTransaction.paymentGateway',
                'financeVerifier',
                'followedUpBy',
            ]);

        return AdminDateFilter::applyCurrentToQuery($query, 'created_at', false, 'orders');
    }

    /**
     * Render a compact Excel-style AutoFilter header label for a table column.
     */
    protected static function excelHeaderLabel(
        TextColumn $column,
        string $label,
        string $filterKey,
        string $sortColumn,
        string $sortType = 'text'
    ): HtmlString {
        $livewire = $column->getTable()->getLivewire();
        $activeFilter = (is_object($livewire) && property_exists($livewire, 'excelFilters'))
            ? ($livewire->excelFilters[$filterKey] ?? null)
            : null;
        $activeSortColumn = (is_object($livewire) && property_exists($livewire, 'excelSortColumn'))
            ? $livewire->excelSortColumn
            : null;
        $activeSortDirection = (is_object($livewire) && property_exists($livewire, 'excelSortDirection'))
            ? $livewire->excelSortDirection
            : 'desc';

        $options = (is_object($livewire) && method_exists($livewire, 'getExcelOptionsFor'))
            ? $livewire->getExcelOptionsFor($filterKey)
            : [];

        return new HtmlString(view('filament.components.excel-column-filter', [
            'label' => $label,
            'filterKey' => $filterKey,
            'sortColumn' => $sortColumn,
            'sortType' => $sortType,
            'options' => $options,
            'activeFilter' => $activeFilter,
            'activeSortColumn' => $activeSortColumn,
            'activeSortDirection' => $activeSortDirection,
        ])->render());
    }

    public static function table(Table $table): Table
    {
        $activeStages = max(1, min(5, (int) app(SiteSettingService::class)->get('order_followup_stages', 3)));

        $columns = [
            // 1. Tanggal (paling pojok kiri!)
            TextColumn::make('created_at')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'Tanggal',
                    'created_at',
                    'created_at',
                    'date'
                ))
                ->toggleable()
                ->html()
                ->state(function (Order $record): HtmlString {
                    if (! $record->created_at) {
                        return new HtmlString('<span style="color:#94a3b8;">-</span>');
                    }
                    $dateStr = e($record->created_at->format('d M Y'));
                    $timeStr = e($record->created_at->format('H:i')) . ' WIB';

                    return new HtmlString(
                        '<div style="white-space:nowrap;line-height:1.3;">'
                        . '<div style="font-size:12.5px;font-weight:700;color:#061E3A;">' . $dateStr . '</div>'
                        . '<div style="font-size:10.5px;color:#64748b;">' . $timeStr . '</div>'
                        . '</div>'
                    );
                }),

            // 2. No. Order (plus link cepat ke Digital Invoice)
            TextColumn::make('order_number')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'No. Order',
                    'order_number',
                    'order_number',
                    'text'
                ))
                ->searchable(['order_number'])
                ->toggleable()
                ->copyable()
                ->html()
                ->formatStateUsing(function (?string $state, Order $record): HtmlString {
                    $num = e((string) ($state ?: $record->order_number));
                    $invoiceUrl = e(route('orders.invoice.view', $record));
                    $pdfUrl = e(route('orders.invoice', $record));

                    return new HtmlString(
                        '<div style="white-space:nowrap;line-height:1.35;">'
                        . '<div style="font-size:12.5px;font-weight:800;color:#061E3A;font-family:ui-monospace,monospace;">' . $num . '</div>'
                        . '<div style="display:inline-flex;align-items:center;gap:5px;margin-top:4px;">'
                        . '<a href="' . $invoiceUrl . '" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()" data-testid="view-invoice-btn-' . $record->id . '" style="display:inline-flex;align-items:center;gap:4px;background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;font-size:11.5px;font-weight:600;padding:3px 9px;border-radius:6px;text-decoration:none;white-space:nowrap;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>Lihat Invoice</a>'
                        . '<a href="' . $pdfUrl . '" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()" data-testid="download-pdf-btn-' . $record->id . '" style="display:inline-flex;align-items:center;gap:3px;background:#061E3A;color:#ffffff;font-size:11px;font-weight:600;padding:3px 8px;border-radius:6px;text-decoration:none;white-space:nowrap;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>PDF</a>'
                        . '</div>'
                        . '</div>'
                    );
                }),

            // 3. Nama Customer
            TextColumn::make('user.name')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'Nama Customer',
                    'customer_name',
                    'customer_name',
                    'text'
                ))
                ->searchable(['user.name'])
                ->toggleable()
                ->weight('bold')
                ->state(fn (Order $record): string => (string) ($record->user?->name ?? '-'))
                ->extraAttributes(['style' => 'max-width:165px;']),

            // 4. No. WA (terpisah)
            TextColumn::make('user.phone')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'No. WA',
                    'customer_phone',
                    'customer_phone',
                    'text'
                ))
                ->searchable(['user.phone'])
                ->toggleable()
                ->copyable()
                ->placeholder('-')
                ->state(fn (Order $record): ?string => $record->user?->phone)
                ->extraAttributes(['style' => 'white-space:nowrap;']),

            // 5. Email (terpisah)
            TextColumn::make('user.email')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'Email',
                    'customer_email',
                    'customer_email',
                    'text'
                ))
                ->searchable(['user.email'])
                ->toggleable()
                ->copyable()
                ->html()
                ->state(function (Order $record): HtmlString {
                    $email = $record->user?->email;
                    if (blank($email)) {
                        return new HtmlString('<span style="color:#94a3b8;">-</span>');
                    }

                    return new HtmlString(
                        '<span title="' . e($email) . '" style="display:inline-block;max-width:155px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#334155;font-size:12px;">' . e($email) . '</span>'
                    );
                }),

            // 6. Program / Produk
            TextColumn::make('programs_summary')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'Program / Produk',
                    'programs_summary',
                    'order_number',
                    'text'
                ))
                ->toggleable()
                ->html()
                ->state(function (Order $record): HtmlString {
                    $titles = $record->productTitles();
                    $count = count($titles);
                    if ($count === 0) {
                        return new HtmlString('<span style="font-size:11px;color:#94a3b8;">Tanpa item</span>');
                    }

                    $first = e($titles[0]);
                    $tooltip = e(implode("\n• ", $titles));
                    $moreCount = $count - 1;

                    $html = '<div title="• ' . $tooltip . '" style="display:inline-flex;align-items:center;gap:4px;max-width:190px;cursor:help;">';
                    $html .= '<span style="display:inline-block;max-width:132px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;padding:3px 9px;border-radius:9999px;font-size:11px;font-weight:700;background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;">' . $first . '</span>';
                    if ($moreCount > 0) {
                        $html .= '<span style="flex-shrink:0;padding:2px 7px;border-radius:9999px;font-size:10.5px;font-weight:800;background:#061E3A;color:#F4D57B;">+' . $moreCount . ' lainnya</span>';
                    }
                    $html .= '</div>';

                    return new HtmlString($html);
                }),

            // 7. Pengiriman
            TextColumn::make('fulfillment_status')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'Pengiriman',
                    'fulfillment_status',
                    'fulfillment_status',
                    'text'
                ))
                ->toggleable()
                ->html()
                ->state(function (Order $record): HtmlString {
                    $status = (string) $record->fulfillment_status;
                    if ($status === 'not_required') {
                        return new HtmlString(
                            '<span style="display:inline-block;padding:3px 9px;border-radius:9999px;font-size:11px;font-weight:700;background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;white-space:nowrap;">Non-Fisik</span>'
                        );
                    }

                    [$label, $bg, $color, $border] = match ($status) {
                        'unfulfilled' => ['Fisik • Belum Dikemas', '#fffbeb', '#b45309', '#fde68a'],
                        'packing' => ['Fisik • Dikemas', '#eff6ff', '#1d4ed8', '#bfdbfe'],
                        'shipped' => ['Fisik • Dikirim', '#eef2ff', '#4338ca', '#c7d2fe'],
                        'delivered' => ['Fisik • Diterima', '#ecfdf5', '#047857', '#a7f3d0'],
                        default => ['Fisik • ' . ucfirst($status), '#f1f5f9', '#334155', '#cbd5e1'],
                    };

                    $html = '<div style="line-height:1.3;white-space:nowrap;">';
                    $html .= '<span style="display:inline-block;padding:3px 9px;border-radius:9999px;font-size:11px;font-weight:700;background:' . $bg . ';color:' . $color . ';border:1px solid ' . $border . ';">' . e($label) . '</span>';
                    if (filled($record->tracking_number)) {
                        $resi = trim(($record->courier ? $record->courier . ': ' : '') . $record->tracking_number);
                        $html .= '<div style="font-size:10.5px;color:#475569;margin-top:2px;font-family:ui-monospace,monospace;">' . e(Str::limit($resi, 24)) . '</div>';
                    }
                    $html .= '</div>';

                    return new HtmlString($html);
                }),

            // 8. Kupon
            TextColumn::make('coupon.code')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'Kupon',
                    'coupon',
                    'order_number',
                    'text'
                ))
                ->toggleable()
                ->html()
                ->state(function (Order $record): HtmlString {
                    if (! $record->coupon) {
                        return new HtmlString('<span style="color:#94a3b8;font-size:12px;">-</span>');
                    }

                    $code = e($record->coupon->code);
                    $disc = (float) $record->discount_amount > 0
                        ? '-Rp ' . number_format((float) $record->discount_amount, 0, ',', '.')
                        : '';

                    $html = '<div style="white-space:nowrap;line-height:1.3;">';
                    $html .= '<span style="display:inline-block;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:800;background:#fffbeb;color:#92400e;border:1px solid #fde68a;">' . $code . '</span>';
                    if ($disc !== '') {
                        $html .= '<div style="font-size:10.5px;font-weight:700;color:#059669;margin-top:2px;">' . e($disc) . '</div>';
                    }
                    $html .= '</div>';

                    return new HtmlString($html);
                }),

            // 9. Referral (Affiliate / Ads / CRM / SEO / PIC / Direct)
            TextColumn::make('referral_owner')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'Referral',
                    'referral',
                    'order_number',
                    'text'
                ))
                ->toggleable()
                ->html()
                ->state(function (Order $record): HtmlString {
                    $meta = $record->referralBadgeMeta();

                    return new HtmlString(
                        '<span style="display:inline-block;padding:3px 9px;border-radius:9999px;font-size:11px;font-weight:700;background:' . $meta['bg'] . ';color:' . $meta['color'] . ';border:1px solid ' . $meta['border'] . ';white-space:nowrap;max-width:165px;overflow:hidden;text-overflow:ellipsis;" title="' . e($meta['label']) . '">' . e($meta['label']) . '</span>'
                    );
                }),

            // 10. UTM (Multi-UTM Badges: src / med / cmp + content & term tooltip)
            TextColumn::make('utm_tracking')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'UTM',
                    'utm',
                    'utm_source',
                    'text'
                ))
                ->toggleable()
                ->html()
                ->state(function (Order $record): HtmlString {
                    $src = trim((string) $record->utm_source);
                    $med = trim((string) ($record->utm_medium ?? ''));
                    $cmp = trim((string) $record->utm_campaign);
                    $cnt = trim((string) ($record->utm_content ?? ''));
                    $trm = trim((string) ($record->utm_term ?? ''));

                    if ($src === '' && $med === '' && $cmp === '' && $cnt === '' && $trm === '') {
                        return new HtmlString('<span style="color:#94a3b8;font-size:12px;">-</span>');
                    }

                    $tooltipParts = array_filter([
                        $src !== '' ? "Source: {$src}" : null,
                        $med !== '' ? "Medium: {$med}" : null,
                        $cmp !== '' ? "Campaign: {$cmp}" : null,
                        $cnt !== '' ? "Content: {$cnt}" : null,
                        $trm !== '' ? "Term: {$trm}" : null,
                    ]);
                    $tooltip = e(implode("\n", $tooltipParts));

                    $html = '<div title="' . $tooltip . '" style="display:flex;flex-wrap:wrap;gap:3px;max-width:190px;line-height:1.25;cursor:help;">';
                    if ($src !== '') {
                        $html .= '<span style="padding:1.5px 6px;border-radius:6px;font-size:10.5px;font-weight:700;background:#ecfeff;color:#0e7490;border:1px solid #a5f3fc;white-space:nowrap;">src: ' . e(Str::limit($src, 14)) . '</span>';
                    }
                    if ($med !== '') {
                        $html .= '<span style="padding:1.5px 6px;border-radius:6px;font-size:10.5px;font-weight:700;background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe;white-space:nowrap;">med: ' . e(Str::limit($med, 12)) . '</span>';
                    }
                    if ($cmp !== '') {
                        $html .= '<span style="padding:1.5px 6px;border-radius:6px;font-size:10.5px;font-weight:700;background:#fffbeb;color:#b45309;border:1px solid #fde68a;white-space:nowrap;">cmp: ' . e(Str::limit($cmp, 16)) . '</span>';
                    }
                    $extraCount = ($cnt !== '' ? 1 : 0) + ($trm !== '' ? 1 : 0);
                    if ($extraCount > 0) {
                        $html .= '<span style="padding:1.5px 6px;border-radius:6px;font-size:10px;font-weight:800;background:#061E3A;color:#F4D57B;white-space:nowrap;">+' . $extraCount . '</span>';
                    }
                    $html .= '</div>';

                    return new HtmlString($html);
                }),

            // 11. Metode Bayar & Total Tagihan
            TextColumn::make('grand_total')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'Metode Bayar & Total',
                    'payment_method_total',
                    'grand_total',
                    'number'
                ))
                ->toggleable()
                ->html()
                ->state(function (Order $record): HtmlString {
                    $tx = $record->latestPaymentTransaction;
                    $channelName = $tx?->paymentChannel?->name
                        ?: ($tx?->paymentGateway?->name ?: 'Transfer Manual');
                    $isManual = $record->isManualPayment();
                    $total = 'Rp ' . number_format((float) $record->grand_total, 0, ',', '.');

                    $tagBg = $isManual ? '#fff7ed' : '#ecfdf5';
                    $tagColor = $isManual ? '#c2410c' : '#047857';
                    $tagBorder = $isManual ? '#fed7aa' : '#a7f3d0';
                    $tagText = $isManual ? 'Manual • Wajib Verif. Finance' : 'Payment Gateway • Otomatis';

                    $html = '<div style="line-height:1.35;white-space:nowrap;">';
                    $html .= '<div style="font-size:13px;font-weight:800;color:#061E3A;">' . e($total) . '</div>';
                    $html .= '<div style="font-size:11px;font-weight:600;color:#475569;margin-top:1px;">' . e($channelName) . '</div>';
                    $html .= '<div style="margin-top:3px;">';
                    $html .= '<span style="padding:1px 6px;border-radius:6px;font-size:10px;font-weight:700;background:' . $tagBg . ';color:' . $tagColor . ';border:1px solid ' . $tagBorder . ';">' . e($tagText) . '</span>';
                    $html .= '</div></div>';

                    return new HtmlString($html);
                }),

            // 11b. Bukti Bayar (Thumbnail 36x36 + Tombol Pill Lihat Bukti + Modal Preview)
            TextColumn::make('payment_proof')
                ->label('Bukti Bayar')
                ->disabledClick()
                ->toggleable()
                ->html()
                ->state(function (Order $record): HtmlString {
                    if (! $record->isManualPayment()) {
                        return new HtmlString(
                            '<span style="display:inline-flex;align-items:center;gap:4px;padding:4px 9px;border-radius:9999px;font-size:11px;font-weight:700;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;white-space:nowrap;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>Otomatis Gateway</span>'
                        );
                    }

                    $tx = $record->latestPaymentTransaction;
                    if (! $tx || blank($tx->proof_image_path)) {
                        return new HtmlString(
                            '<span style="display:inline-flex;align-items:center;padding:4px 9px;border-radius:9999px;font-size:11px;font-weight:700;background:#f1f5f9;color:#64748b;border:1px solid #cbd5e1;white-space:nowrap;">Belum Ada Bukti</span>'
                        );
                    }

                    $proofUrl = Storage::disk('public')->url($tx->proof_image_path);
                    $jsUrl = e(json_encode($proofUrl));
                    $jsOrder = e(json_encode((string) $record->order_number));

                    $openJs = "event.stopPropagation(); event.preventDefault(); window.dispatchEvent(new CustomEvent('miqa-open-proof-modal', { detail: { url: {$jsUrl}, orderNumber: {$jsOrder} } }));";

                    $html = '<div style="display:inline-flex;align-items:center;gap:8px;white-space:nowrap;">';
                    $html .= '<button type="button" onclick="' . $openJs . '" title="Perbesar Bukti Transfer" style="padding:0;border:none;background:transparent;cursor:pointer;flex-shrink:0;">';
                    $html .= '<img src="' . e($proofUrl) . '" alt="Bukti Transfer" style="width:36px;height:36px;border-radius:8px;border:1.5px solid #93c5fd;object-fit:cover;display:block;box-shadow:0 1px 3px rgba(6,30,58,0.12);" />';
                    $html .= '</button>';
                    $html .= '<button type="button" onclick="' . $openJs . '" data-testid="view-proof-btn-' . $record->id . '" style="display:inline-flex;align-items:center;gap:4px;padding:5px 10px;border-radius:9999px;background:#eff6ff;border:1px solid #3b82f6;color:#1d4ed8;font-size:11px;font-weight:600;cursor:pointer;">Lihat Bukti</button>';
                    $html .= '</div>';

                    return new HtmlString($html);
                }),

            // 12. Status Bayar — Toggle Switch On/Off langsung di tabel
            TextColumn::make('payment_status')
                ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                    $column,
                    'Status Bayar',
                    'payment_status',
                    'payment_status',
                    'text'
                ))
                ->disabledClick()
                ->toggleable()
                ->html()
                ->state(function (Order $record): HtmlString {
                    $isPaid = $record->payment_status === 'paid';
                    $isManual = $record->isManualPayment();

                    $trackBg = $isPaid ? '#059669' : '#dc2626';
                    $knobTransform = $isPaid ? 'translateX(20px)' : 'translateX(2px)';
                    $switchLabel = $isPaid ? 'Lunas (Paid)' : match ($record->payment_status) {
                        'waiting_verification' => 'Waiting Verif.',
                        'expired' => 'Expired',
                        'cancelled' => 'Dibatalkan',
                        default => 'Waiting / Unpaid',
                    };

                    if ($isPaid) {
                        $subBadge = $isManual
                            ? '<span style="display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:700;color:#047857;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><polyline points="20 6 9 17 4 12"/></svg>Terverifikasi Finance</span>'
                            : '<span style="display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:700;color:#0284c7;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>Otomatis Gateway</span>';
                    } else {
                        $subBadge = $isManual
                            ? '<span style="font-size:10px;font-weight:700;color:#b45309;">Wajib Verif. Finance</span>'
                            : '<span style="font-size:10px;font-weight:600;color:#64748b;">Menunggu Gateway</span>';
                    }

                    $html = '<div style="display:flex;flex-direction:column;gap:3px;white-space:nowrap;">';
                    $html .= '<div style="display:inline-flex;align-items:center;gap:7px;">';
                    $html .= '<button type="button" role="switch" aria-checked="' . ($isPaid ? 'true' : 'false') . '" wire:click.stop.prevent="toggleOrderPaymentStatus(' . $record->id . ')" onclick="event.stopPropagation()" wire:loading.attr="disabled" data-testid="order-pay-switch-' . $record->id . '" title="Klik untuk ubah status pembayaran" style="position:relative;display:inline-flex;align-items:center;width:42px;height:22px;border-radius:9999px;background:' . $trackBg . ';border:none;cursor:pointer;padding:0;transition:background 0.2s ease;flex-shrink:0;">';
                    $html .= '<span style="display:block;width:18px;height:18px;border-radius:9999px;background:#ffffff;box-shadow:0 1px 3px rgba(0,0,0,0.3);transform:' . $knobTransform . ';transition:transform 0.2s ease;"></span>';
                    $html .= '</button>';
                    $html .= '<span style="font-size:11.5px;font-weight:800;color:' . ($isPaid ? '#047857' : '#b91c1c') . ';">' . e($switchLabel) . '</span>';
                    $html .= '</div>';
                    $html .= $subBadge;
                    $html .= '</div>';

                    return new HtmlString($html);
                }),
        ];

        // 13. Kolom Ringkas Follow Up (1 kolom berikon WhatsApp SVG + angka tahap 1..N)
        $waSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0;"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.47 0 .11 5.36.11 11.95c0 2.11.55 4.17 1.6 5.98L0 24l6.24-1.64a11.9 11.9 0 0 0 5.82 1.49h.01c6.59 0 11.95-5.36 11.95-11.95 0-3.19-1.24-6.19-3.5-8.42ZM12.06 21.84h-.01a9.9 9.9 0 0 1-5.05-1.38l-.36-.22-3.7.97.99-3.61-.24-.37a9.87 9.87 0 0 1-1.51-5.28c0-5.46 4.44-9.9 9.9-9.9 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 0 1 2.9 7c0 5.46-4.45 9.89-9.92 9.89Zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.21 5.08 4.5.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/></svg>';

        $columns[] = TextColumn::make('follow_up_stages')
            ->label('Follow Up')
            ->disabledClick()
            ->toggleable()
            ->html()
            ->state(function (Order $record) use ($activeStages, $waSvg): HtmlString {
                $history = is_array($record->follow_up_history) ? $record->follow_up_history : [];
                $waBaseCheck = filled($record->user?->phone);

                $html = '<div style="display:inline-flex;align-items:center;gap:5px;flex-wrap:nowrap;">';

                for ($stage = 1; $stage <= $activeStages; $stage++) {
                    $entry = $history["fu_{$stage}"] ?? null;
                    $isDone = (bool) ($entry['done'] ?? false);
                    $doneAt = isset($entry['at']) ? \Illuminate\Support\Carbon::parse($entry['at'])->format('d M Y, H:i') : null;
                    $doneBy = $entry['by_name'] ?? null;

                    $tooltip = $isDone
                        ? ('Follow Up ' . $stage . ' selesai' . ($doneAt ? " pada {$doneAt}" : '') . ($doneBy ? " oleh {$doneBy}" : ''))
                        : ($waBaseCheck ? "Kirim Follow Up {$stage} via WhatsApp" : "Follow Up {$stage} (No. WA kosong)");

                    if ($isDone) {
                        $style = 'display:inline-flex;align-items:center;gap:3px;padding:4px 8px;border-radius:9999px;font-size:11px;font-weight:800;background:#16a34a;color:#ffffff;border:1px solid #16a34a;text-decoration:none;cursor:pointer;white-space:nowrap;';
                        $inner = $waSvg . '<span>' . $stage . '</span><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><polyline points="20 6 9 17 4 12"/></svg>';
                    } else {
                        $style = 'display:inline-flex;align-items:center;gap:3px;padding:4px 8px;border-radius:9999px;font-size:11px;font-weight:800;background:#f0fdf4;color:#15803d;border:1px solid #25D366;text-decoration:none;cursor:pointer;white-space:nowrap;';
                        $inner = '<span style="color:#25D366;display:inline-flex;">' . $waSvg . '</span><span>' . $stage . '</span>';
                    }

                    $waUrl = $waBaseCheck ? $record->whatsappFollowUpStageUrl($stage) : null;

                    if (filled($waUrl)) {
                        $html .= '<a href="' . e($waUrl) . '" target="_blank" rel="noopener noreferrer" wire:click.stop="triggerFollowUp(' . $record->id . ', ' . $stage . ')" onclick="event.stopPropagation()" data-testid="fu-btn-' . $record->id . '-' . $stage . '" style="' . $style . '" title="' . e($tooltip) . '">' . $inner . '</a>';
                    } else {
                        $html .= '<button type="button" wire:click.stop.prevent="triggerFollowUp(' . $record->id . ', ' . $stage . ')" onclick="event.stopPropagation()" data-testid="fu-btn-' . $record->id . '-' . $stage . '" style="' . $style . '" title="' . e($tooltip) . '">' . $inner . '</button>';
                    }
                }

                $html .= '</div>';

                return new HtmlString($html);
            });

        // 14. Di-Follow Up Oleh (kolom tersendiri)
        $columns[] = TextColumn::make('followed_up_by_name')
            ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                $column,
                'Di-Follow Up Oleh',
                'followed_up_by',
                'followed_up_by_name',
                'text'
            ))
            ->toggleable()
            ->html()
            ->state(function (Order $record): HtmlString {
                if (blank($record->followed_up_by_name)) {
                    return new HtmlString('<span style="color:#94a3b8;font-size:12px;">-</span>');
                }

                $name = e($record->followed_up_by_name);
                $time = $record->followed_up_at?->format('d M, H:i') ?? '';

                $html = '<div style="white-space:nowrap;line-height:1.3;">';
                $html .= '<span style="display:inline-block;padding:2px 8px;border-radius:9999px;font-size:11px;font-weight:700;background:#061E3A;color:#F4D57B;">' . $name . '</span>';
                if ($time !== '') {
                    $html .= '<div style="font-size:10px;color:#64748b;margin-top:2px;">' . e($time) . '</div>';
                }
                $html .= '</div>';

                return new HtmlString($html);
            });

        return $table
            ->recordTitleAttribute('order_number')
            ->recordUrl(null)
            ->defaultSort('created_at', 'desc')
            ->columns($columns)
            ->recordActions([
                Action::make('reject_manual_payment')
                    ->label('Tolak Bukti')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->modalHeading('Tolak Bukti Transfer Manual')
                    ->visible(fn (Order $record): bool => $record->payment_status === 'waiting_verification' && (bool) Auth::user()?->hasAnyRole(['finance', 'super_admin']))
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

                            app(AdminPageActivityLogger::class)->log(
                                pageKey: 'orders',
                                action: 'reject_payment',
                                description: "Menolak bukti transfer Order #{$record->order_number}: {$data['rejection_reason']}",
                                meta: ['order_id' => $record->id],
                            );

                            Notification::make()
                                ->title("Bukti transfer Order #{$record->order_number} ditolak.")
                                ->warning()
                                ->send();
                        }
                    }),

                Action::make('update_shipping_tracking')
                    ->label('Resi (GA)')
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
            ])
            ->emptyStateHeading('Belum Ada Data Pesanan')
            ->emptyStateDescription('Belum ada pesanan yang cocok dengan filter atau rentang tanggal yang dipilih.');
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
