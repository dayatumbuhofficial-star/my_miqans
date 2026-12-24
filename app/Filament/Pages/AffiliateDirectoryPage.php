<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAdminDateFilter;
use App\Filament\Resources\AffiliatePayouts\AffiliatePayoutResource;
use App\Models\AffiliateCommission;
use App\Models\AffiliatePayout;
use App\Models\AffiliateProduct;
use App\Models\AffiliateProfile;
use App\Models\AffiliateVisit;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AdminPageActivityLogger;
use App\Services\SiteSettingService;
use App\Support\PhoneNormalizer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\On;
use UnitEnum;

class AffiliateDirectoryPage extends Page
{
    use HasAdminDateFilter;

    protected static ?string $slug = 'affiliates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Affiliate';

    protected static ?string $title = 'Affiliate & Channel Tracking';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.affiliate-directory-page';

    public string $statusFilter = 'all';

    public string $typeFilter = 'all';

    public string $search = '';

    public ?int $selectedProfileId = null;

    public ?int $assignProductId = null;

    public string $assignCustomRate = '';

    public string $adminNote = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin_internal', 'marketing', 'finance']);
    }

    #[On('admin-date-filter-updated')]
    public function refreshOnDateFilter(): void
    {
        // Re-render page metrics with updated date range
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create_manual_channel')
                ->label('+ Tambah Affiliate / Channel Manual')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->color('warning')
                ->modalHeading('Tambah Affiliate / Channel Tracking Manual')
                ->modalDescription('Buat channel tracking khusus untuk iklan berbayar (Meta Ads, Google Ads, TikTok), CRM Blasting, SEO, atau KOL manual.')
                ->modalWidth('2xl')
                ->modalSubmitActionLabel('Simpan Channel')
                ->modalCancelActionLabel('Batal')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Affiliate / Channel')
                        ->placeholder('Contoh: Meta Ads Batch 10 / CRM Blasting Winda')
                        ->required()
                        ->maxLength(180),
                    Select::make('channel_type')
                        ->label('Tipe Channel')
                        ->options(AffiliateProfile::MANUAL_CHANNEL_TYPES + ['user_affiliate' => 'Affiliate MIQANS (Manual)'])
                        ->default('meta_ads')
                        ->required()
                        ->native(false),
                    TextInput::make('referral_code')
                        ->label('Kode Referral Kustom (?ref=KODE)')
                        ->placeholder('Contoh: META-ADS-01')
                        ->required()
                        ->maxLength(60)
                        ->helperText('Otomatis diubah menjadi huruf kapital. Digunakan di parameter URL ?ref=KODE.'),
                    TextInput::make('commission_rate')
                        ->label('Rate Komisi (%)')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->helperText('Isi 0 untuk channel internal (Ads / CRM / SEO) agar tidak mencatat hutang komisi affiliate.'),
                    Select::make('product_ids')
                        ->label('Produk Awal yang Didaftarkan (Opsional)')
                        ->multiple()
                        ->searchable()
                        ->options(fn (): array => Product::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all()),
                    TextInput::make('email')
                        ->label('Email PIC / Partner (Opsional)')
                        ->email()
                        ->maxLength(160),
                    TextInput::make('phone')
                        ->label('No. WhatsApp PIC / Partner (Opsional)')
                        ->maxLength(40),
                    Textarea::make('notes')
                        ->label('Catatan Internal (Opsional)')
                        ->rows(2),
                ])
                ->action(function (array $data): void {
                    $code = strtoupper(preg_replace('/[^A-Za-z0-9\-_]/', '', trim((string) $data['referral_code'])) ?: '');
                    if ($code === '') {
                        Notification::make()
                            ->title('Kode Referral Tidak Valid')
                            ->body('Gunakan huruf, angka, atau tanda hubung (-) tanpa spasi.')
                            ->danger()
                            ->send();

                        return;
                    }

                    if (AffiliateProfile::where('referral_code', $code)->exists()) {
                        Notification::make()
                            ->title('Kode Referral Sudah Terpakai')
                            ->body("Kode ?ref={$code} sudah terdaftar. Silakan gunakan kode unik lain.")
                            ->danger()
                            ->send();

                        return;
                    }

                    $rate = ($data['commission_rate'] !== '' && $data['commission_rate'] !== null)
                        ? (float) $data['commission_rate']
                        : 0.0;

                    $profile = AffiliateProfile::create([
                        'user_id' => null,
                        'name' => trim((string) $data['name']),
                        'email' => filled($data['email'] ?? null) ? strtolower(trim((string) $data['email'])) : null,
                        'phone' => filled($data['phone'] ?? null) ? PhoneNormalizer::normalize((string) $data['phone']) : null,
                        'channel_type' => (string) ($data['channel_type'] ?? 'meta_ads'),
                        'is_manual' => true,
                        'referral_code' => $code,
                        'status' => 'active',
                        'commission_rate' => $rate,
                        'notes' => $data['notes'] ?? null,
                        'approved_by' => Auth::id(),
                        'approved_at' => now(),
                    ]);

                    $productIds = array_values(array_filter(array_map('intval', (array) ($data['product_ids'] ?? []))));
                    foreach ($productIds as $pid) {
                        AffiliateProduct::firstOrCreate([
                            'affiliate_profile_id' => $profile->id,
                            'product_id' => $pid,
                        ]);
                    }

                    app(AdminPageActivityLogger::class)->log(
                        'affiliates',
                        'create',
                        "Membuat channel tracking manual {$profile->name} ({$profile->channelLabel()}) kode ?ref={$profile->referral_code}."
                    );

                    Notification::make()
                        ->title('Channel Tracking Berhasil Ditambahkan')
                        ->body("{$profile->name} (?ref={$profile->referral_code}) sekarang aktif dan siap dilacak.")
                        ->success()
                        ->send();

                    $this->selectedProfileId = $profile->id;
                }),

            Action::make('affiliate_settings')
                ->label('Peraturan & Komisi')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->modalHeading('Pengaturan Peraturan & Standar Komisi Affiliate')
                ->modalDescription('Teks peraturan dan persentase komisi standar ini akan tampil langsung pada formulir pendaftaran di Portal MIQANS.')
                ->modalWidth('2xl')
                ->modalSubmitActionLabel('Simpan Pengaturan')
                ->modalCancelActionLabel('Batal')
                ->fillForm(function (): array {
                    $settings = app(SiteSettingService::class);

                    return [
                        'affiliate_default_commission_rate' => (float) $settings->get('affiliate_default_commission_rate', 10),
                        'affiliate_rules_text' => (string) $settings->get('affiliate_rules_text', ''),
                    ];
                })
                ->schema([
                    TextInput::make('affiliate_default_commission_rate')
                        ->label('Persentase Komisi Standar (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required()
                        ->helperText('Digunakan sebagai standar tampilan di form pendaftaran & fallback jika produk belum punya rate khusus.'),
                    Textarea::make('affiliate_rules_text')
                        ->label('Peraturan & Ketentuan Program Affiliate')
                        ->rows(9)
                        ->required()
                        ->helperText('Dibaca dan wajib dicentang oleh setiap calon affiliate sebelum mendaftar.'),
                ])
                ->action(function (array $data): void {
                    $settings = app(SiteSettingService::class);
                    $rate = max(0, min(100, (float) ($data['affiliate_default_commission_rate'] ?? 10)));
                    $settings->set('affiliate_default_commission_rate', (string) $rate, 'affiliate');
                    $settings->set('affiliate_rules_text', trim((string) ($data['affiliate_rules_text'] ?? '')), 'affiliate');

                    app(AdminPageActivityLogger::class)->log(
                        'affiliates',
                        'update',
                        "Memperbarui peraturan affiliate dan komisi standar menjadi {$rate}%."
                    );

                    Notification::make()
                        ->title('Pengaturan Affiliate Disimpan')
                        ->body('Peraturan & komisi standar telah diperbarui di Portal MIQANS.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function openDetail(int $profileId): void
    {
        $profile = AffiliateProfile::find($profileId);
        if (! $profile) {
            return;
        }

        $this->selectedProfileId = $profile->id;
        $this->adminNote = (string) ($profile->notes ?? '');
        $this->assignProductId = null;
        $this->assignCustomRate = '';
    }

    public function closeDetail(): void
    {
        $this->selectedProfileId = null;
        $this->assignProductId = null;
        $this->assignCustomRate = '';
    }

    public function updateProfileStatus(int $profileId, string $status): void
    {
        if (! in_array($status, ['active', 'rejected', 'inactive', 'pending'], true)) {
            return;
        }

        $profile = AffiliateProfile::with('user')->find($profileId);
        if (! $profile) {
            return;
        }

        $updates = [
            'status' => $status,
            'notes' => trim($this->adminNote) !== '' ? trim($this->adminNote) : $profile->notes,
        ];

        if ($status === 'active') {
            $updates['approved_by'] = Auth::id();
            $updates['approved_at'] = now();
        }

        $profile->update($updates);

        if ($profile->user) {
            $profile->user->update([
                'affiliate_status' => $status === 'rejected' ? 'inactive' : $status,
                'affiliate_code' => $profile->referral_code,
            ]);
        }

        $label = AffiliateProfile::STATUS_LABELS[$status] ?? ucfirst($status);

        app(AdminPageActivityLogger::class)->log(
            'affiliates',
            'status_change',
            "Mengubah status {$profile->name} (?ref={$profile->referral_code}) menjadi {$label}."
        );

        Notification::make()
            ->title("Status {$profile->name} → {$label}")
            ->body($status === 'active'
                ? "Link referral ?ref={$profile->referral_code} kini aktif dan mulai melacak kunjungan serta komisi."
                : 'Status channel/affiliate telah diperbarui.')
            ->success()
            ->send();
    }

    public function assignProductToProfile(): void
    {
        if (! $this->selectedProfileId || ! $this->assignProductId) {
            Notification::make()
                ->title('Pilih Produk Terlebih Dahulu')
                ->warning()
                ->send();

            return;
        }

        $profile = AffiliateProfile::find($this->selectedProfileId);
        $product = Product::find($this->assignProductId);

        if (! $profile || ! $product) {
            return;
        }

        $customRate = trim($this->assignCustomRate) !== ''
            ? max(0, min(100, (float) $this->assignCustomRate))
            : null;

        AffiliateProduct::updateOrCreate(
            [
                'affiliate_profile_id' => $profile->id,
                'product_id' => $product->id,
            ],
            [
                'custom_commission_rate' => $customRate,
            ]
        );

        app(AdminPageActivityLogger::class)->log(
            'affiliates',
            'update',
            "Mendaftarkan produk {$product->name} ke channel {$profile->name} (?ref={$profile->referral_code})."
        );

        $this->assignProductId = null;
        $this->assignCustomRate = '';

        Notification::make()
            ->title('Produk Berhasil Didaftarkan')
            ->body("{$product->name} kini terhubung dengan {$profile->name} lengkap dengan link UTM builder.")
            ->success()
            ->send();
    }

    public function removeProductFromProfile(int $affiliateProductId): void
    {
        $item = AffiliateProduct::with(['product', 'affiliateProfile'])->find($affiliateProductId);
        if (! $item) {
            return;
        }

        $productName = $item->product?->name ?? 'Produk';
        $profileName = $item->affiliateProfile?->name ?? 'Channel';
        $item->delete();

        app(AdminPageActivityLogger::class)->log(
            'affiliates',
            'update',
            "Menghapus produk {$productName} dari channel {$profileName}."
        );

        Notification::make()
            ->title('Produk Dihapus dari Channel')
            ->success()
            ->send();
    }

    public function notifyFinanceTeam(): void
    {
        $pendingCount = AffiliatePayout::where('status', 'pending')->count();
        $pendingAmount = (float) AffiliatePayout::where('status', 'pending')->sum('amount');

        $recipients = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['finance', 'super_admin']))->get();
        $sender = Auth::user()?->name ?? 'Tim Marketing & CRM';

        foreach ($recipients as $recipient) {
            Notification::make()
                ->title('Pengingat Pencairan Affiliate Pending')
                ->body("{$sender} mengingatkan: ada {$pendingCount} pengajuan pencairan komisi Affiliate senilai Rp " . number_format($pendingAmount, 0, ',', '.') . ' yang menunggu diproses di Modul Keuangan.')
                ->warning()
                ->sendToDatabase($recipient);
        }

        Notification::make()
            ->title('Pengingat Terkirim ke Tim Keuangan')
            ->body("Notifikasi pengingat ({$pendingCount} pengajuan pending) berhasil dikirim ke {$recipients->count()} akun Tim Keuangan / Admin.")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$start, $end] = $this->resolveDateRange();
        $defaultCommissionRate = (float) app(SiteSettingService::class)->get('affiliate_default_commission_rate', 10);

        $profiles = Schema::hasTable('affiliate_profiles')
            ? AffiliateProfile::with(['user', 'affiliateProducts.product', 'approver'])
                ->orderByDesc('id')
                ->get()
            : collect();

        $visitsByProfile = Schema::hasTable('affiliate_visits')
            ? AffiliateVisit::query()
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->selectRaw('affiliate_profile_id, COUNT(*) as visit_count')
                ->groupBy('affiliate_profile_id')
                ->pluck('visit_count', 'affiliate_profile_id')
            : collect();

        $codeToProfileId = [];
        foreach ($profiles as $p) {
            if (filled($p->referral_code)) {
                $codeToProfileId[strtoupper(trim((string) $p->referral_code))] = $p->id;
            }
        }

        $formLeadsByProfile = [];
        if (Schema::hasTable('leads')) {
            $hasLeadProfileCol = Schema::hasColumn('leads', 'affiliate_profile_id');
            $hasLeadRefCol = Schema::hasColumn('leads', 'referral_code');

            if ($hasLeadProfileCol || $hasLeadRefCol) {
                $leadCols = array_values(array_filter([
                    $hasLeadProfileCol ? 'affiliate_profile_id' : null,
                    $hasLeadRefCol ? 'referral_code' : null,
                ]));

                $leads = Lead::query()
                    ->where(function ($q) use ($hasLeadProfileCol, $hasLeadRefCol): void {
                        if ($hasLeadProfileCol) {
                            $q->whereNotNull('affiliate_profile_id');
                        }
                        if ($hasLeadRefCol) {
                            $hasLeadProfileCol
                                ? $q->orWhereNotNull('referral_code')
                                : $q->whereNotNull('referral_code');
                        }
                    })
                    ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                    ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                    ->get($leadCols);

                foreach ($leads as $lead) {
                    $pid = $hasLeadProfileCol && $lead->affiliate_profile_id
                        ? (int) $lead->affiliate_profile_id
                        : ($hasLeadRefCol ? ($codeToProfileId[strtoupper(trim((string) $lead->referral_code))] ?? null) : null);

                    if ($pid) {
                        $formLeadsByProfile[$pid] = ($formLeadsByProfile[$pid] ?? 0) + 1;
                    }
                }
            }
        }

        $checkoutOrdersByProfile = [];
        $paidOrdersByProfile = [];
        $omzetByProfile = [];
        if (Schema::hasTable('orders')) {
            $hasOrderProfileCol = Schema::hasColumn('orders', 'affiliate_profile_id');
            $hasOrderRefCol = Schema::hasColumn('orders', 'referral_code');

            if ($hasOrderProfileCol || $hasOrderRefCol) {
                $orderCols = array_values(array_filter([
                    $hasOrderProfileCol ? 'affiliate_profile_id' : null,
                    $hasOrderRefCol ? 'referral_code' : null,
                    'payment_status',
                    'grand_total',
                ]));

                $orders = Order::query()
                    ->where(function ($q) use ($hasOrderProfileCol, $hasOrderRefCol): void {
                        if ($hasOrderProfileCol) {
                            $q->whereNotNull('affiliate_profile_id');
                        }
                        if ($hasOrderRefCol) {
                            $hasOrderProfileCol
                                ? $q->orWhereNotNull('referral_code')
                                : $q->whereNotNull('referral_code');
                        }
                    })
                    ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                    ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                    ->get($orderCols);

                foreach ($orders as $order) {
                    $pid = $hasOrderProfileCol && $order->affiliate_profile_id
                        ? (int) $order->affiliate_profile_id
                        : ($hasOrderRefCol ? ($codeToProfileId[strtoupper(trim((string) $order->referral_code))] ?? null) : null);

                    if (! $pid) {
                        continue;
                    }

                    $checkoutOrdersByProfile[$pid] = ($checkoutOrdersByProfile[$pid] ?? 0) + 1;
                    if ($order->payment_status === 'paid') {
                        $paidOrdersByProfile[$pid] = ($paidOrdersByProfile[$pid] ?? 0) + 1;
                        $omzetByProfile[$pid] = ($omzetByProfile[$pid] ?? 0.0) + (float) $order->grand_total;
                    }
                }
            }
        }

        $commissionsByUser = AffiliateCommission::query()
            ->whereIn('status', ['approved', 'paid'])
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->selectRaw('affiliate_user_id, COUNT(*) as comm_count, SUM(commission_amount) as total_commission')
            ->groupBy('affiliate_user_id')
            ->get()
            ->keyBy('affiliate_user_id');

        $rows = $profiles->map(function (AffiliateProfile $p) use (
            $visitsByProfile,
            $formLeadsByProfile,
            $checkoutOrdersByProfile,
            $paidOrdersByProfile,
            $omzetByProfile,
            $commissionsByUser,
            $defaultCommissionRate
        ): array {
            $visitsCount = (int) ($visitsByProfile[$p->id] ?? 0);
            $formLeadsCount = (int) ($formLeadsByProfile[$p->id] ?? 0);
            $checkoutOrdersCount = (int) ($checkoutOrdersByProfile[$p->id] ?? 0);
            $leadsCount = $formLeadsCount + $checkoutOrdersCount;
            $paidOrdersCount = (int) ($paidOrdersByProfile[$p->id] ?? 0);
            $omzetSum = (float) ($omzetByProfile[$p->id] ?? 0.0);

            $commRow = $p->user_id ? $commissionsByUser->get($p->user_id) : null;
            $totalCommission = (float) ($commRow->total_commission ?? 0);

            $conversionRate = $visitsCount > 0
                ? round(($paidOrdersCount / $visitsCount) * 100, 1)
                : 0.0;

            $phone = $p->phone ?: $p->user?->phone;
            $normalizedPhone = PhoneNormalizer::normalize($phone);

            return [
                'id' => $p->id,
                'profile' => $p,
                'status' => (string) $p->status,
                'is_manual' => (bool) $p->is_manual,
                'channel_label' => $p->channelLabel(),
                'channel_colors' => $p->channelBadgeColors(),
                'effective_rate' => $p->commission_rate !== null ? (float) $p->commission_rate : $defaultCommissionRate,
                'has_explicit_rate' => $p->commission_rate !== null,
                'visits_count' => $visitsCount,
                'form_leads_count' => $formLeadsCount,
                'checkout_orders_count' => $checkoutOrdersCount,
                'leads_count' => $leadsCount,
                'paid_orders_count' => $paidOrdersCount,
                'omzet_sum' => $omzetSum,
                'conversion_rate' => $conversionRate,
                'total_commission' => $totalCommission,
                'products_count' => $p->affiliateProducts->count(),
                'phone' => $phone,
                'wa_url' => filled($normalizedPhone) ? 'https://wa.me/' . $normalizedPhone : null,
            ];
        });

        $kpi = [
            'total' => $rows->count(),
            'user_count' => $rows->where('is_manual', false)->count(),
            'manual_count' => $rows->where('is_manual', true)->count(),
            'active' => $rows->where('status', 'active')->count(),
            'pending' => $rows->where('status', 'pending')->count(),
            'total_visits' => (int) $rows->sum('visits_count'),
            'total_paid_orders' => (int) $rows->sum('paid_orders_count'),
            'total_commission' => (float) $rows->sum('total_commission'),
        ];

        $q = strtolower(trim($this->search));
        $filtered = $rows->filter(function (array $row) use ($q): bool {
            if ($this->statusFilter !== 'all' && $row['status'] !== $this->statusFilter) {
                return false;
            }
            if ($this->typeFilter === 'user_affiliate' && $row['is_manual']) {
                return false;
            }
            if ($this->typeFilter === 'manual' && ! $row['is_manual']) {
                return false;
            }
            if ($q !== '') {
                /** @var AffiliateProfile $p */
                $p = $row['profile'];
                $haystack = strtolower(
                    ($p->name ?? '') . ' ' .
                    ($p->email ?? '') . ' ' .
                    ($row['phone'] ?? '') . ' ' .
                    ($p->referral_code ?? '') . ' ' .
                    ($row['channel_label'] ?? '')
                );

                return str_contains($haystack, $q);
            }

            return true;
        })->values();

        $selectedDetail = null;
        if ($this->selectedProfileId) {
            $matched = $rows->firstWhere('id', $this->selectedProfileId);
            if ($matched) {
                $selectedDetail = $matched;
            }
        }

        $activeProducts = Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug', 'type', 'price']);

        $pendingPayoutCount = AffiliatePayout::where('status', 'pending')->count();
        $pendingPayoutAmount = (float) AffiliatePayout::where('status', 'pending')->sum('amount');
        $canOpenFinance = Auth::user()?->hasAnyRole(['super_admin', 'finance']) ?? false;

        return [
            'kpi' => $kpi,
            'rows' => $filtered,
            'selectedDetail' => $selectedDetail,
            'activeProducts' => $activeProducts,
            'defaultCommissionRate' => $defaultCommissionRate,
            'activeDateLabel' => $this->activeDateFilterLabel(),
            'pendingPayoutCount' => $pendingPayoutCount,
            'pendingPayoutAmount' => $pendingPayoutAmount,
            'canOpenFinance' => $canOpenFinance,
            'financePayoutUrl' => $canOpenFinance ? AffiliatePayoutResource::getUrl('index') : null,
        ];
    }
}
