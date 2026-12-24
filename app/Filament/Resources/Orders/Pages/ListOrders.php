<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Widgets\OrderStatsWidget;
use App\Models\Order;
use App\Services\AdminPageActivityLogger;
use App\Services\Orders\OrderFulfillmentService;
use App\Services\SiteSettingService;
use App\Support\AdminDateFilter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    /** @var array<string, array{selected: array<int, string>, search: string}> */
    public array $excelFilters = [];

    public ?string $excelSortColumn = null;

    public string $excelSortDirection = 'desc';

    /** @var array<string, array<string, string>>|null */
    protected ?array $cachedExcelOptions = null;

    protected function getHeaderWidgets(): array
    {
        return [
            OrderStatsWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('followup_settings')
                ->label('Pengaturan Follow Up')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->visible(fn (): bool => (bool) Auth::user()?->hasAnyRole([
                    'super_admin',
                    'admin_internal',
                    'admin',
                    'manager',
                    'tim_leader',
                    'team_leader',
                    'marketing',
                ]))
                ->modalHeading('Pengaturan Tahap & Template WhatsApp Follow Up')
                ->modalDescription('Atur jumlah tahap Follow Up aktif (1–5) dan sesuaikan pesan WhatsApp di setiap tab tahap.')
                ->modalWidth('2xl')
                ->modalSubmitActionLabel('Simpan Pengaturan')
                ->modalCancelActionLabel('Batal')
                ->fillForm(function (): array {
                    $settings = app(SiteSettingService::class);
                    $defaults = SiteSettingService::defaultOrderFollowUpTemplates();

                    return [
                        'order_followup_stages' => max(1, min(5, (int) $settings->get('order_followup_stages', 3))),
                        'order_followup_template_1' => (string) $settings->get('order_followup_template_1', $defaults[1]),
                        'order_followup_template_2' => (string) $settings->get('order_followup_template_2', $defaults[2]),
                        'order_followup_template_3' => (string) $settings->get('order_followup_template_3', $defaults[3]),
                        'order_followup_template_4' => (string) $settings->get('order_followup_template_4', $defaults[4]),
                        'order_followup_template_5' => (string) $settings->get('order_followup_template_5', $defaults[5]),
                    ];
                })
                ->schema([
                    Select::make('order_followup_stages')
                        ->label('Jumlah Tahap Follow Up Aktif')
                        ->options([
                            1 => '1 Tahap (FU 1 saja)',
                            2 => '2 Tahap (FU 1 – FU 2)',
                            3 => '3 Tahap (FU 1 – FU 3)',
                            4 => '4 Tahap (FU 1 – FU 4)',
                            5 => '5 Tahap (FU 1 – FU 5)',
                        ])
                        ->required()
                        ->live(),

                    Placeholder::make('followup_variables_hint')
                        ->label('Variabel Template Dinamis')
                        ->content(new HtmlString(
                            '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;">'
                            . '<div style="font-size:11.5px;color:#475569;margin-bottom:6px;">Klik/salin variabel berikut ke dalam pesan WhatsApp:</div>'
                            . '<div style="display:flex;flex-wrap:wrap;gap:6px;">'
                            . collect(['{nama}', '{no_order}', '{program}', '{total}', '{link_bayar}'])
                                ->map(fn (string $v): string => '<span style="font-family:ui-monospace,monospace;font-size:11px;font-weight:700;padding:3px 8px;border-radius:6px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;">' . e($v) . '</span>')
                                ->implode('')
                            . '</div></div>'
                        )),

                    Tabs::make('Template Follow Up')
                        ->tabs([
                            Tab::make('Follow Up 1')
                                ->visible(fn (Get $get): bool => (int) ($get('order_followup_stages') ?? 3) >= 1)
                                ->schema([
                                    Textarea::make('order_followup_template_1')
                                        ->label('Template Pesan WA — Tahap 1')
                                        ->rows(4)
                                        ->required(),
                                ]),
                            Tab::make('Follow Up 2')
                                ->visible(fn (Get $get): bool => (int) ($get('order_followup_stages') ?? 3) >= 2)
                                ->schema([
                                    Textarea::make('order_followup_template_2')
                                        ->label('Template Pesan WA — Tahap 2')
                                        ->rows(4)
                                        ->required(),
                                ]),
                            Tab::make('Follow Up 3')
                                ->visible(fn (Get $get): bool => (int) ($get('order_followup_stages') ?? 3) >= 3)
                                ->schema([
                                    Textarea::make('order_followup_template_3')
                                        ->label('Template Pesan WA — Tahap 3')
                                        ->rows(4)
                                        ->required(),
                                ]),
                            Tab::make('Follow Up 4')
                                ->visible(fn (Get $get): bool => (int) ($get('order_followup_stages') ?? 3) >= 4)
                                ->schema([
                                    Textarea::make('order_followup_template_4')
                                        ->label('Template Pesan WA — Tahap 4')
                                        ->rows(4)
                                        ->required(),
                                ]),
                            Tab::make('Follow Up 5')
                                ->visible(fn (Get $get): bool => (int) ($get('order_followup_stages') ?? 3) >= 5)
                                ->schema([
                                    Textarea::make('order_followup_template_5')
                                        ->label('Template Pesan WA — Tahap 5')
                                        ->rows(4)
                                        ->required(),
                                ]),
                        ]),
                ])
                ->action(function (array $data): void {
                    $stages = max(1, min(5, (int) ($data['order_followup_stages'] ?? 3)));
                    $defaults = SiteSettingService::defaultOrderFollowUpTemplates();

                    $payload = [
                        'order_followup_stages' => (string) $stages,
                    ];

                    for ($i = 1; $i <= 5; $i++) {
                        $key = "order_followup_template_{$i}";
                        $payload[$key] = filled($data[$key] ?? null)
                            ? trim((string) $data[$key])
                            : $defaults[$i];
                    }

                    app(SiteSettingService::class)->setMany($payload, 'orders');

                    app(AdminPageActivityLogger::class)->log(
                        pageKey: 'orders',
                        action: 'update',
                        description: "Memperbarui Pengaturan Follow Up Order: {$stages} tahap aktif & template WA.",
                        meta: ['stages' => $stages],
                    );

                    Notification::make()
                        ->title("Pengaturan Follow Up ({$stages} tahap) berhasil disimpan.")
                        ->success()
                        ->send();
                }),

            CreateAction::make(),
        ];
    }

    /**
     * Inline table Toggle Switch to mark an Order Paid or revert back to Pending,
     * enforcing Finance / Super Admin verification for Manual payment channels.
     */
    public function toggleOrderPaymentStatus(int $orderId): void
    {
        /** @var Order|null $order */
        $order = Order::with([
            'user',
            'latestPaymentTransaction.paymentChannel',
            'latestPaymentTransaction.paymentGateway',
        ])->find($orderId);

        if (! $order) {
            return;
        }

        $actor = Auth::user();
        $isManual = $order->isManualPayment();
        $isFinanceOrSuperAdmin = $actor !== null && $actor->hasAnyRole(['finance', 'super_admin']);

        if ($order->payment_status !== 'paid') {
            if ($isManual && ! $isFinanceOrSuperAdmin) {
                Notification::make()
                    ->title('Verifikasi Keuangan Diperlukan')
                    ->body('Pembayaran manual (Transfer Bank / QRIS Statis) hanya dapat diverifikasi Lunas oleh Tim Finance atau Super Admin.')
                    ->warning()
                    ->send();

                return;
            }

            DB::transaction(function () use ($order, $actor, $isManual): void {
                $now = now();
                $updates = [
                    'paid_at' => $order->paid_at ?? $now,
                ];

                if ($isManual && Schema::hasColumn('orders', 'finance_verified_by')) {
                    $updates['finance_verified_by'] = $actor?->id;
                    $updates['finance_verified_at'] = $now;
                }

                $order->update($updates);
                $tx = $order->latestPaymentTransaction;

                if ($tx) {
                    app(OrderFulfillmentService::class)->markAsPaid($tx, $actor);
                } else {
                    $order->update([
                        'payment_status' => 'paid',
                        'paid_at' => $order->paid_at ?? $now,
                    ]);
                }
            });

            app(AdminPageActivityLogger::class)->log(
                pageKey: 'orders',
                action: 'verify_payment',
                description: "Mengubah status Order #{$order->order_number} menjadi LUNAS"
                    . ($isManual ? ' (Terverifikasi Finance)' : ' (Payment Gateway)')
                    . " oleh {$actor?->name}.",
                meta: ['order_id' => $order->id, 'order_number' => $order->order_number, 'is_manual' => $isManual],
            );

            $this->dispatch('order-updated');

            Notification::make()
                ->title("Order #{$order->order_number} berstatus LUNAS.")
                ->success()
                ->send();

            return;
        }

        // Turning OFF (Paid -> Pending)
        if (! $isFinanceOrSuperAdmin) {
            Notification::make()
                ->title('Akses Terbatas')
                ->body('Pembatalan status Lunas hanya dapat dilakukan oleh Tim Finance atau Super Admin.')
                ->warning()
                ->send();

            return;
        }

        DB::transaction(function () use ($order): void {
            $updates = [
                'payment_status' => 'pending',
                'paid_at' => null,
            ];

            if (Schema::hasColumn('orders', 'finance_verified_by')) {
                $updates['finance_verified_by'] = null;
                $updates['finance_verified_at'] = null;
            }

            $order->update($updates);

            if ($tx = $order->latestPaymentTransaction) {
                $tx->update([
                    'status' => 'pending',
                    'paid_at' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ]);
            }
        });

        app(AdminPageActivityLogger::class)->log(
            pageKey: 'orders',
            action: 'update',
            description: "Mengembalikan status Order #{$order->order_number} dari Lunas ke Pending oleh {$actor?->name}.",
            meta: ['order_id' => $order->id, 'order_number' => $order->order_number],
        );

        $this->dispatch('order-updated');

        Notification::make()
            ->title("Status Order #{$order->order_number} dikembalikan ke Waiting / Pending.")
            ->info()
            ->send();
    }

    /**
     * Record a Follow-Up stage (1..5) click and stamp the logged-in CRM/Admin staff as follower.
     */
    public function triggerFollowUp(int $orderId, int $stage): void
    {
        $stage = max(1, min(5, $stage));

        /** @var Order|null $order */
        $order = Order::with('user')->find($orderId);
        if (! $order) {
            return;
        }

        $phone = trim((string) ($order->user?->phone ?? ''));
        if ($phone === '' || blank($order->whatsappFollowUpStageUrl($stage))) {
            Notification::make()
                ->warning()
                ->title('Nomor Telepon Tidak Tersedia')
                ->body('Customer ini belum memiliki nomor WhatsApp/telepon yang dapat dihubungi.')
                ->send();

            return;
        }

        $actor = Auth::user();
        $actorName = $actor?->name ?? 'Admin';
        $history = is_array($order->follow_up_history) ? $order->follow_up_history : [];
        $history["fu_{$stage}"] = [
            'done' => true,
            'by_id' => $actor?->id,
            'by_name' => $actorName,
            'at' => now()->toDateTimeString(),
        ];

        $updates = ['follow_up_history' => $history];
        if (Schema::hasColumn('orders', 'followed_up_by_id')) {
            $updates['followed_up_by_id'] = $actor?->id;
            $updates['followed_up_by_name'] = $actorName;
            $updates['followed_up_at'] = now();
        }

        $order->update($updates);

        app(AdminPageActivityLogger::class)->log(
            pageKey: 'orders',
            action: 'follow_up',
            description: "Follow Up {$stage} dilakukan untuk Order #{$order->order_number} ({$order->user?->name}) oleh {$actorName}.",
            meta: ['order_id' => $order->id, 'stage' => $stage],
        );

        Notification::make()
            ->title("Follow Up {$stage} tercatat oleh {$actorName}.")
            ->body('WhatsApp terbuka di tab baru.')
            ->success()
            ->send();
    }

    public function setExcelFilter(string $key, mixed $payload = null): void
    {
        if ($payload === null || $payload === '') {
            unset($this->excelFilters[$key]);
            $this->resetPage();

            return;
        }

        if (is_array($payload)) {
            $selected = array_values(array_unique(array_filter(
                array_map('strval', (array) ($payload['selected'] ?? [])),
                fn (string $v): bool => $v !== ''
            )));
            $search = trim((string) ($payload['search'] ?? ''));

            if ($selected === [] && $search === '') {
                unset($this->excelFilters[$key]);
            } else {
                $this->excelFilters[$key] = [
                    'selected' => $selected,
                    'search' => $search,
                ];
            }
        } else {
            $strVal = trim((string) $payload);
            if ($strVal === '') {
                unset($this->excelFilters[$key]);
            } else {
                $this->excelFilters[$key] = [
                    'selected' => [$strVal],
                    'search' => '',
                ];
            }
        }

        $this->resetPage();
    }

    public function setExcelSort(string $column, string $direction = 'asc'): void
    {
        $this->excelSortColumn = $column;
        $this->excelSortDirection = strtolower($direction) === 'asc' ? 'asc' : 'desc';
        $this->resetPage();
    }

    public function resetExcelFilters(): void
    {
        $this->excelFilters = [];
        $this->excelSortColumn = null;
        $this->excelSortDirection = 'desc';
        $this->resetPage();
    }

    public function hasActiveExcelFilters(): bool
    {
        if (filled($this->excelSortColumn)) {
            return true;
        }

        foreach ($this->excelFilters as $f) {
            if (! is_array($f)) {
                if (filled($f)) {
                    return true;
                }

                continue;
            }
            if (! empty($f['selected']) || filled($f['search'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build dynamic unique Excel AutoFilter options from the period-filtered base dataset.
     *
     * @return array<string, string>
     */
    public function getExcelOptionsFor(string $filterKey): array
    {
        if ($this->cachedExcelOptions === null) {
            $with = [
                'user.crmPic',
                'affiliateProfile',
                'referrer',
                'coupon',
                'items.product',
                'latestPaymentTransaction.paymentChannel',
                'latestPaymentTransaction.paymentGateway',
            ];

            $orders = AdminDateFilter::applyCurrentToQuery(Order::query(), 'created_at', false, 'orders')
                ->with($with)
                ->orderByDesc('created_at')
                ->get();

            $dateOpts = [];
            $orderNumOpts = [];
            $nameOpts = [];
            $phoneOpts = [];
            $emailOpts = [];
            $progOpts = [];
            $fulfillOpts = [];
            $couponOpts = ['__none__' => 'Tanpa Kupon (-)'];
            $refOpts = [];
            $utmOpts = ['__none__' => 'Tanpa UTM (-)'];
            $methodOpts = [];
            $statusOpts = [
                'pending' => 'Pending',
                'waiting_verification' => 'Menunggu Verifikasi',
                'paid' => 'Lunas (Paid)',
                'expired' => 'Expired',
                'cancelled' => 'Dibatalkan',
            ];
            $fuByOpts = ['__none__' => 'Belum di-Follow Up (-)'];

            foreach ($orders as $o) {
                /** @var Order $o */
                if ($o->created_at) {
                    $dKey = $o->created_at->format('Y-m-d');
                    $dateOpts[$dKey] = $o->created_at->format('d M Y');
                }

                $orderNumOpts[(string) $o->order_number] = (string) $o->order_number;

                if (filled($o->user?->name)) {
                    $nameOpts[(string) $o->user->name] = (string) $o->user->name;
                }

                if (filled($o->user?->phone)) {
                    $phoneOpts[(string) $o->user->phone] = (string) $o->user->phone;
                } else {
                    $phoneOpts['__empty__'] = 'Belum diisi (-)';
                }

                if (filled($o->user?->email)) {
                    $emailOpts[(string) $o->user->email] = (string) $o->user->email;
                }

                $titles = $o->productTitles();
                if ($titles === []) {
                    $progOpts['__none__'] = 'Tanpa Item';
                } else {
                    foreach ($titles as $t) {
                        $base = preg_replace('/\s*\([^)]+\)$/', '', $t) ?: $t;
                        $progOpts[$base] = $base;
                    }
                }

                $fStatus = (string) $o->fulfillment_status;
                $fulfillOpts[$fStatus] = match ($fStatus) {
                    'not_required' => 'Non-Fisik',
                    'unfulfilled' => 'Fisik • Belum Dikemas',
                    'packing' => 'Fisik • Dikemas',
                    'shipped' => 'Fisik • Dikirim',
                    'delivered' => 'Fisik • Diterima',
                    default => ucfirst($fStatus),
                };

                if ($o->coupon) {
                    $couponOpts[(string) $o->coupon->code] = (string) $o->coupon->code;
                }

                $refLbl = $o->referralDisplayLabel();
                $refOpts[$refLbl] = $refLbl;

                $utmJoined = collect([$o->utm_source, $o->utm_medium, $o->utm_campaign, $o->utm_content, $o->utm_term])
                    ->filter(fn ($v): bool => filled($v))
                    ->implode(' / ');
                if ($utmJoined !== '') {
                    $utmOpts[$utmJoined] = $utmJoined;
                }

                $channelName = $o->latestPaymentTransaction?->paymentChannel?->name
                    ?: ($o->latestPaymentTransaction?->paymentGateway?->name ?: 'Belum Dipilih');
                $methodOpts[$channelName] = $channelName;

                if (filled($o->followed_up_by_name)) {
                    $fuByOpts[(string) $o->followed_up_by_name] = (string) $o->followed_up_by_name;
                }
            }

            krsort($dateOpts);
            krsort($orderNumOpts);
            asort($nameOpts);
            asort($phoneOpts);
            asort($emailOpts);
            asort($progOpts);
            asort($fulfillOpts);
            asort($couponOpts);
            asort($refOpts);
            asort($utmOpts);
            asort($methodOpts);
            asort($fuByOpts);

            $this->cachedExcelOptions = [
                'created_at' => $dateOpts,
                'order_number' => $orderNumOpts,
                'customer_name' => $nameOpts,
                'customer_phone' => $phoneOpts,
                'customer_email' => $emailOpts,
                'programs_summary' => $progOpts,
                'fulfillment_status' => $fulfillOpts,
                'coupon' => $couponOpts,
                'referral' => $refOpts,
                'utm' => $utmOpts,
                'payment_method_total' => $methodOpts,
                'payment_status' => $statusOpts,
                'followed_up_by' => $fuByOpts,
            ];
        }

        return $this->cachedExcelOptions[$filterKey] ?? [];
    }

    /**
     * @return array{selected: array<int, string>, search: string}
     */
    protected function extractFilter(string $key): array
    {
        $raw = $this->excelFilters[$key] ?? null;
        if (is_array($raw)) {
            return [
                'selected' => array_values(array_filter(
                    array_map('strval', (array) ($raw['selected'] ?? [])),
                    fn (string $v): bool => $v !== ''
                )),
                'search' => trim((string) ($raw['search'] ?? '')),
            ];
        }

        $str = trim((string) $raw);

        return [
            'selected' => $str !== '' ? [$str] : [],
            'search' => '',
        ];
    }

    protected function getTableQuery(): ?Builder
    {
        $query = parent::getTableQuery();
        if (! $query) {
            return null;
        }

        // 1. Tanggal (created_at)
        $fDate = $this->extractFilter('created_at');
        $dateTerms = $fDate['selected'] !== [] ? $fDate['selected'] : ($fDate['search'] !== '' ? [$fDate['search']] : []);
        if ($dateTerms !== []) {
            $query->where(function (Builder $outer) use ($dateTerms): void {
                foreach ($dateTerms as $term) {
                    try {
                        $parsed = Carbon::parse($term);
                        $outer->orWhereDate('orders.created_at', $parsed->toDateString());
                    } catch (\Throwable) {
                        $outer->orWhere('orders.created_at', 'like', "%{$term}%");
                    }
                }
            });
        }

        // 2. No. Order
        $fNum = $this->extractFilter('order_number');
        if ($fNum['selected'] !== []) {
            $query->whereIn('order_number', $fNum['selected']);
        } elseif ($fNum['search'] !== '') {
            $query->where('order_number', 'like', '%' . $fNum['search'] . '%');
        }

        // 3. Nama Customer
        $fName = $this->extractFilter('customer_name');
        if ($fName['selected'] !== []) {
            $query->whereHas('user', fn (Builder $uq) => $uq->whereIn('name', $fName['selected']));
        } elseif ($fName['search'] !== '') {
            $query->whereHas('user', fn (Builder $uq) => $uq->where('name', 'like', '%' . $fName['search'] . '%'));
        }

        // 4. No. WA
        $fPhone = $this->extractFilter('customer_phone');
        if ($fPhone['selected'] !== []) {
            $includeEmpty = in_array('__empty__', $fPhone['selected'], true);
            $phones = array_values(array_diff($fPhone['selected'], ['__empty__']));
            $query->whereHas('user', function (Builder $uq) use ($includeEmpty, $phones): void {
                $uq->where(function (Builder $sub) use ($includeEmpty, $phones): void {
                    if ($includeEmpty) {
                        $sub->whereNull('phone')->orWhere('phone', '');
                    }
                    if ($phones !== []) {
                        if ($includeEmpty) {
                            $sub->orWhereIn('phone', $phones);
                        } else {
                            $sub->whereIn('phone', $phones);
                        }
                    }
                });
            });
        } elseif ($fPhone['search'] !== '') {
            $query->whereHas('user', fn (Builder $uq) => $uq->where('phone', 'like', '%' . $fPhone['search'] . '%'));
        }

        // 5. Email
        $fEmail = $this->extractFilter('customer_email');
        if ($fEmail['selected'] !== []) {
            $query->whereHas('user', fn (Builder $uq) => $uq->whereIn('email', $fEmail['selected']));
        } elseif ($fEmail['search'] !== '') {
            $query->whereHas('user', fn (Builder $uq) => $uq->where('email', 'like', '%' . $fEmail['search'] . '%'));
        }

        // 6. Program / Produk
        $fProg = $this->extractFilter('programs_summary');
        $progTerms = $fProg['selected'] !== [] ? $fProg['selected'] : ($fProg['search'] !== '' ? [$fProg['search']] : []);
        if ($progTerms !== []) {
            $query->where(function (Builder $outer) use ($progTerms): void {
                foreach ($progTerms as $term) {
                    if ($term === '__none__') {
                        $outer->orWhereDoesntHave('items');
                    } else {
                        $outer->orWhereHas('items.product', fn (Builder $pq) => $pq->where('name', 'like', "%{$term}%"));
                    }
                }
            });
        }

        // 7. Pengiriman
        $fFulfill = $this->extractFilter('fulfillment_status');
        if ($fFulfill['selected'] !== []) {
            $query->whereIn('fulfillment_status', $fFulfill['selected']);
        } elseif ($fFulfill['search'] !== '') {
            $kw = $fFulfill['search'];
            $query->where(function (Builder $sub) use ($kw): void {
                $sub->where('fulfillment_status', 'like', "%{$kw}%")
                    ->orWhere('tracking_number', 'like', "%{$kw}%")
                    ->orWhere('courier', 'like', "%{$kw}%");
            });
        }

        // 8. Kupon
        $fCoupon = $this->extractFilter('coupon');
        if ($fCoupon['selected'] !== []) {
            $includeNone = in_array('__none__', $fCoupon['selected'], true);
            $codes = array_values(array_diff($fCoupon['selected'], ['__none__']));
            $query->where(function (Builder $sub) use ($includeNone, $codes): void {
                if ($includeNone) {
                    $sub->whereNull('coupon_id');
                }
                if ($codes !== []) {
                    if ($includeNone) {
                        $sub->orWhereHas('coupon', fn (Builder $cq) => $cq->whereIn('code', $codes));
                    } else {
                        $sub->whereHas('coupon', fn (Builder $cq) => $cq->whereIn('code', $codes));
                    }
                }
            });
        } elseif ($fCoupon['search'] !== '') {
            $query->whereHas('coupon', fn (Builder $cq) => $cq->where('code', 'like', '%' . $fCoupon['search'] . '%'));
        }

        // 9. Referral
        $fRef = $this->extractFilter('referral');
        $refTerms = $fRef['selected'] !== [] ? $fRef['selected'] : ($fRef['search'] !== '' ? [$fRef['search']] : []);
        if ($refTerms !== []) {
            $matchedIds = AdminDateFilter::applyCurrentToQuery(Order::query(), 'created_at', false, 'orders')
                ->with(['affiliateProfile', 'referrer', 'user.crmPic'])
                ->get(['id', 'user_id', 'referred_by_user_id', 'affiliate_profile_id', 'referral_code'])
                ->filter(function (Order $o) use ($refTerms, $fRef): bool {
                    $lbl = $o->referralDisplayLabel();
                    if ($fRef['selected'] !== []) {
                        return in_array($lbl, $refTerms, true);
                    }

                    return stripos($lbl, $refTerms[0]) !== false;
                })
                ->pluck('id')
                ->all();

            $query->whereIn('orders.id', $matchedIds !== [] ? $matchedIds : [0]);
        }

        // 10. UTM
        $fUtm = $this->extractFilter('utm');
        if ($fUtm['selected'] !== []) {
            $includeNone = in_array('__none__', $fUtm['selected'], true);
            $vals = array_values(array_diff($fUtm['selected'], ['__none__']));
            $query->where(function (Builder $sub) use ($includeNone, $vals): void {
                if ($includeNone) {
                    $sub->where(function (Builder $nq): void {
                        $nq->whereNull('utm_source')
                            ->whereNull('utm_medium')
                            ->whereNull('utm_campaign')
                            ->whereNull('utm_content')
                            ->whereNull('utm_term');
                    });
                }
                foreach ($vals as $v) {
                    $firstPart = trim(explode(' / ', $v)[0]);
                    $sub->orWhere('utm_source', $firstPart)
                        ->orWhere('utm_campaign', $firstPart);
                }
            });
        } elseif ($fUtm['search'] !== '') {
            $kw = $fUtm['search'];
            $query->where(function (Builder $sub) use ($kw): void {
                $sub->where('utm_source', 'like', "%{$kw}%")
                    ->orWhere('utm_medium', 'like', "%{$kw}%")
                    ->orWhere('utm_campaign', 'like', "%{$kw}%")
                    ->orWhere('utm_content', 'like', "%{$kw}%")
                    ->orWhere('utm_term', 'like', "%{$kw}%");
            });
        }

        // 11. Metode Bayar & Total
        $fMethod = $this->extractFilter('payment_method_total');
        if ($fMethod['selected'] !== []) {
            $includeEmpty = in_array('Belum Dipilih', $fMethod['selected'], true);
            $names = array_values(array_diff($fMethod['selected'], ['Belum Dipilih']));
            $query->where(function (Builder $sub) use ($includeEmpty, $names): void {
                if ($includeEmpty) {
                    $sub->whereDoesntHave('paymentTransactions');
                }
                if ($names !== []) {
                    $sub->orWhereHas('latestPaymentTransaction', function (Builder $txq) use ($names): void {
                        $txq->whereHas('paymentChannel', fn (Builder $cq) => $cq->whereIn('name', $names))
                            ->orWhereHas('paymentGateway', fn (Builder $gq) => $gq->whereIn('name', $names));
                    });
                }
            });
        } elseif ($fMethod['search'] !== '') {
            $kw = $fMethod['search'];
            $query->where(function (Builder $sub) use ($kw): void {
                $sub->where('grand_total', 'like', "%{$kw}%")
                    ->orWhereHas('latestPaymentTransaction.paymentChannel', fn (Builder $cq) => $cq->where('name', 'like', "%{$kw}%"))
                    ->orWhereHas('latestPaymentTransaction.paymentGateway', fn (Builder $gq) => $gq->where('name', 'like', "%{$kw}%"));
            });
        }

        // 12. Status Bayar
        $fStatus = $this->extractFilter('payment_status');
        if ($fStatus['selected'] !== []) {
            $query->whereIn('payment_status', $fStatus['selected']);
        } elseif ($fStatus['search'] !== '') {
            $query->where('payment_status', 'like', '%' . $fStatus['search'] . '%');
        }

        // 14. Di-Follow Up Oleh
        $fFuBy = $this->extractFilter('followed_up_by');
        if (Schema::hasColumn('orders', 'followed_up_by_name')) {
            if ($fFuBy['selected'] !== []) {
                $includeNone = in_array('__none__', $fFuBy['selected'], true);
                $names = array_values(array_diff($fFuBy['selected'], ['__none__']));
                $query->where(function (Builder $sub) use ($includeNone, $names): void {
                    if ($includeNone) {
                        $sub->whereNull('followed_up_by_name')->orWhere('followed_up_by_name', '');
                    }
                    if ($names !== []) {
                        if ($includeNone) {
                            $sub->orWhereIn('followed_up_by_name', $names);
                        } else {
                            $sub->whereIn('followed_up_by_name', $names);
                        }
                    }
                });
            } elseif ($fFuBy['search'] !== '') {
                $query->where('followed_up_by_name', 'like', '%' . $fFuBy['search'] . '%');
            }
        }

        // Excel Sorting
        $dir = $this->excelSortDirection === 'asc' ? 'asc' : 'desc';
        if ($this->excelSortColumn === 'created_at') {
            $query->reorder()->orderBy('created_at', $dir);
        } elseif ($this->excelSortColumn === 'order_number') {
            $query->reorder()->orderBy('order_number', $dir);
        } elseif ($this->excelSortColumn === 'customer_name') {
            $query->reorder()->orderByRaw("(SELECT COALESCE(u.name, 'zzz') FROM users u WHERE u.id = orders.user_id LIMIT 1) {$dir}");
        } elseif ($this->excelSortColumn === 'customer_phone') {
            $query->reorder()->orderByRaw("(SELECT COALESCE(u.phone, 'zzz') FROM users u WHERE u.id = orders.user_id LIMIT 1) {$dir}");
        } elseif ($this->excelSortColumn === 'customer_email') {
            $query->reorder()->orderByRaw("(SELECT COALESCE(u.email, 'zzz') FROM users u WHERE u.id = orders.user_id LIMIT 1) {$dir}");
        } elseif ($this->excelSortColumn === 'fulfillment_status') {
            $query->reorder()->orderBy('fulfillment_status', $dir);
        } elseif ($this->excelSortColumn === 'grand_total') {
            $query->reorder()->orderBy('grand_total', $dir);
        } elseif ($this->excelSortColumn === 'payment_status') {
            $query->reorder()->orderBy('payment_status', $dir);
        } elseif ($this->excelSortColumn === 'utm_source') {
            $query->reorder()->orderByRaw("COALESCE(utm_source, 'zzz') {$dir}");
        } elseif ($this->excelSortColumn === 'followed_up_by_name' && Schema::hasColumn('orders', 'followed_up_by_name')) {
            $query->reorder()->orderByRaw("COALESCE(followed_up_by_name, 'zzz') {$dir}");
        } else {
            $query->reorder()->orderByDesc('created_at')->orderByDesc('id');
        }

        return $query;
    }
}
