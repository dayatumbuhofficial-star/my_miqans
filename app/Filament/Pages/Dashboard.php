<?php

namespace App\Filament\Pages;

use App\Models\AcademicCalendarEvent;
use App\Models\AffiliateCommission;
use App\Models\AffiliatePayout;
use App\Models\AffiliateProfile;
use App\Models\AlumniProfile;
use App\Models\Attendance;
use App\Models\BillingInvoice;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Certificate;
use App\Models\ContentPlan;
use App\Models\Coupon;
use App\Models\CreatorPayout;
use App\Models\Enrollment;
use App\Models\ExamSubmission;
use App\Models\Lead;
use App\Models\NotificationCampaign;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use App\Support\AdminDateFilter;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.executive-dashboard';

    public string $period = AdminDateFilter::PRESET_ALL;

    public int $fromMonth = 1;

    public int $fromYear = 2026;

    public int $toMonth = 1;

    public int $toYear = 2026;

    public ?string $dateFrom = null;

    public ?string $dateUntil = null;

    public function mount(): void
    {
        $now = now();
        $state = AdminDateFilter::current('dashboard');
        $this->period = $state['preset'];
        $this->fromMonth = (int) $now->month;
        $this->fromYear = (int) $now->year;
        $this->toMonth = (int) $now->month;
        $this->toYear = (int) $now->year;
        $this->dateFrom = $state['start_date'] ?? $now->copy()->startOfMonth()->toDateString();
        $this->dateUntil = $state['end_date'] ?? $now->toDateString();
    }

    public function getTitle(): string
    {
        return '';
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getWidgets(): array
    {
        return [];
    }

    public function setPeriod(string $period): void
    {
        $allowed = array_merge(array_keys(AdminDateFilter::presetOptions()), ['this_month']);
        if (in_array($period, $allowed, true)) {
            $this->period = $period === 'this_month' ? AdminDateFilter::PRESET_MTD : $period;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function dateFilterParams(): array
    {
        return [
            'from_month' => $this->fromMonth,
            'from_year' => $this->fromYear,
            'to_month' => $this->toMonth,
            'to_year' => $this->toYear,
            'date_from' => $this->dateFrom,
            'date_until' => $this->dateUntil,
        ];
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    protected function periodRange(): array
    {
        if ($this->period !== AdminDateFilter::PRESET_ALL) {
            return AdminDateFilter::resolveRange($this->period, $this->dateFilterParams());
        }

        return AdminDateFilter::currentRange(null, 'dashboard');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        [$start, $end] = $this->periodRange();
        $activePeriodLabel = $this->period !== AdminDateFilter::PRESET_ALL
            ? AdminDateFilter::describe($this->period, $this->dateFilterParams())
            : (AdminDateFilter::isGlobalActive('dashboard') ? 'Periode: ' . AdminDateFilter::current('dashboard')['label'] : null);
        $adminPrefix = '/' . trim((string) config('app.admin_panel_path', 'miqa-console-9x72'), '/');

        // Greeting based on WIB hour
        $hour = (int) now()->timezone('Asia/Jakarta')->format('H');
        $greeting = match (true) {
            $hour < 11 => 'Selamat Pagi',
            $hour < 15 => 'Selamat Siang',
            $hour < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };

        // =====================================================================
        // BAGIAN 1: KEUANGAN & ARUS KAS (6 KARTU TERPISAH)
        // =====================================================================
        $paidOrdersQuery = Order::where('payment_status', 'paid')
            ->when($start, fn ($q) => $q->where('paid_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('paid_at', '<=', $end));
        $paidOrdersCount = (clone $paidOrdersQuery)->count();
        $orderRevenue = (float) (clone $paidOrdersQuery)->sum('grand_total');

        $paidSppRevenue = (float) BillingInvoice::where('status', 'paid')
            ->when($start, fn ($q) => $q->where('paid_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('paid_at', '<=', $end))
            ->sum('amount');

        $totalOmzet = $orderRevenue + $paidSppRevenue;

        $cashIncome = Schema::hasTable('cash_transactions')
            ? (float) CashTransaction::where('type', 'income')
                ->when($start, fn ($q) => $q->whereDate('transaction_date', '>=', $start->toDateString()))
                ->when($end, fn ($q) => $q->whereDate('transaction_date', '<=', $end->toDateString()))
                ->sum('amount')
            : 0.0;

        $cashExpense = Schema::hasTable('cash_transactions')
            ? (float) CashTransaction::where('type', 'expense')
                ->when($start, fn ($q) => $q->whereDate('transaction_date', '>=', $start->toDateString()))
                ->when($end, fn ($q) => $q->whereDate('transaction_date', '<=', $end->toDateString()))
                ->sum('amount')
            : 0.0;

        $netCashflow = $cashIncome - $cashExpense;

        $totalBankBalance = Schema::hasTable('cash_accounts')
            ? (float) CashAccount::active()->get()->sum('current_balance')
            : 0.0;

        // =====================================================================
        // BAGIAN 2: TRANSAKSI, TAGIHAN & PENCAIRAN (4 KARTU TERPISAH)
        // =====================================================================
        $totalOrdersCreated = Order::query()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->count();

        $pendingOrdersQuery = Order::whereIn('payment_status', ['unpaid', 'pending', 'waiting_verification'])
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end));
        $pendingOrdersCount = (clone $pendingOrdersQuery)->count();
        $pendingOrdersAmount = (float) (clone $pendingOrdersQuery)->sum('grand_total');

        $unpaidSppQuery = BillingInvoice::whereIn('status', ['unpaid', 'overdue'])
            ->when($start, fn ($q) => $q->whereDate('due_date', '>=', $start->toDateString()))
            ->when($end, fn ($q) => $q->whereDate('due_date', '<=', $end->toDateString()));
        $unpaidSppCount = (clone $unpaidSppQuery)->count();
        $unpaidSppAmount = (float) (clone $unpaidSppQuery)->sum('amount');

        $pendingCreatorPayoutsQuery = Schema::hasTable('creator_payouts')
            ? CreatorPayout::where('status', 'pending')
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            : null;
        $pendingCreatorPayouts = $pendingCreatorPayoutsQuery ? (clone $pendingCreatorPayoutsQuery)->count() : 0;
        $pendingCreatorPayoutsAmount = $pendingCreatorPayoutsQuery ? (float) (clone $pendingCreatorPayoutsQuery)->sum('amount') : 0.0;

        $pendingAffiliatePayoutsQuery = Schema::hasTable('affiliate_payouts')
            ? AffiliatePayout::where('status', 'pending')
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            : null;
        $pendingAffiliatePayouts = $pendingAffiliatePayoutsQuery ? (clone $pendingAffiliatePayoutsQuery)->count() : 0;
        $pendingAffiliatePayoutsAmount = $pendingAffiliatePayoutsQuery ? (float) (clone $pendingAffiliatePayoutsQuery)->sum('amount') : 0.0;

        $totalPendingPayoutsCount = $pendingCreatorPayouts + $pendingAffiliatePayouts;
        $totalPendingPayoutsAmount = $pendingCreatorPayoutsAmount + $pendingAffiliatePayoutsAmount;

        // =====================================================================
        // BAGIAN 3: MIQANS, AKADEMIK & ALUMNI (4 KARTU TERPISAH)
        // =====================================================================
        $totalMiqans = User::whereHas('roles', fn ($q) => $q->where('name', 'miqans'))
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->count();

        $activeBatchStudents = Enrollment::where('status', 'active')
            ->whereHas('product', fn ($q) => $q->where('type', 'batch_class'))
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->count();

        $totalAlumni = Schema::hasTable('alumni_profiles')
            ? AlumniProfile::query()
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->count()
            : 0;

        $totalCertificates = Schema::hasTable('certificates')
            ? Certificate::query()
                ->when($start, fn ($q) => $q->where('issued_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('issued_at', '<=', $end))
                ->count()
            : 0;

        // =====================================================================
        // BAGIAN 4: MARKETING, KREATOR, AFFILIATE & LEADS (4 KARTU TERPISAH)
        // =====================================================================
        $totalCreators = User::where(function ($q): void {
            $q->whereHas('roles', fn ($rq) => $rq->where('name', 'creator'))
                ->orWhereNotNull('creator_status');
        })
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->count();

        $activeDigitalProducts = Product::where('type', 'digital_product')
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->count();

        $activeAffiliatesCount = User::query()
            ->where(function ($q): void {
                $q->where(function ($sub): void {
                    $sub->whereNotNull('affiliate_code')->where('affiliate_code', '!=', '');
                })->orWhere('affiliate_status', 'active');
            })
            ->where(function ($q): void {
                $q->whereNull('affiliate_status')->orWhere('affiliate_status', 'active');
            })
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->count();

        $totalAffiliateCommission = Schema::hasTable('affiliate_commissions')
            ? (float) AffiliateCommission::when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->sum('commission_amount')
            : 0.0;

        $formLeadsTotal = Schema::hasTable('leads')
            ? Lead::when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->count()
            : 0;

        $totalLeads = $formLeadsTotal + $totalOrdersCreated;

        $newLeadsCount = Schema::hasTable('leads')
            ? Lead::where('status', 'new')
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->count()
            : 0;

        $convertedLeads = Schema::hasTable('leads')
            ? Lead::where('status', 'converted')
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->count()
            : 0;

        $leadConversionRate = $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0.0;

        // =====================================================================
        // GRAFIK 1 & 2: ARUS KAS (INCOME vs EXPENSE) & SUMBER PENDAPATAN (ORDER vs SPP)
        // =====================================================================
        $trendAnchor = ($end ? $end->copy() : now())->startOfMonth();
        $trendLabels = [];
        $trendIncome = [];
        $trendExpense = [];
        $trendOrders = [];
        $trendSpp = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = $trendAnchor->copy()->subMonths($i);
            $trendLabels[] = $month->translatedFormat('M Y');

            $trendOrders[] = (float) Order::where('payment_status', 'paid')
                ->whereYear('paid_at', $month->year)
                ->whereMonth('paid_at', $month->month)
                ->sum('grand_total');

            $trendSpp[] = (float) BillingInvoice::where('status', 'paid')
                ->whereYear('paid_at', $month->year)
                ->whereMonth('paid_at', $month->month)
                ->sum('amount');

            $trendIncome[] = Schema::hasTable('cash_transactions')
                ? (float) CashTransaction::where('type', 'income')
                    ->whereYear('transaction_date', $month->year)
                    ->whereMonth('transaction_date', $month->month)
                    ->sum('amount')
                : 0.0;

            $trendExpense[] = Schema::hasTable('cash_transactions')
                ? (float) CashTransaction::where('type', 'expense')
                    ->whereYear('transaction_date', $month->year)
                    ->whereMonth('transaction_date', $month->month)
                    ->sum('amount')
                : 0.0;
        }

        // =====================================================================
        // GRAFIK 3: BREAKDOWN 4 PILAR PRODUK
        // =====================================================================
        $pillars = [
            'batch_class' => ['label' => 'Kelas Full Stack', 'revenue' => 0.0, 'buyers' => 0],
            'short_class' => ['label' => 'Short Class', 'revenue' => 0.0, 'buyers' => 0],
            'digital_product' => ['label' => 'Produk Digital', 'revenue' => 0.0, 'buyers' => 0],
            'merchandise' => ['label' => 'Merchandise', 'revenue' => 0.0, 'buyers' => 0],
        ];

        $pillarRows = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->where('orders.payment_status', 'paid')
            ->when($start, fn ($q) => $q->where('orders.paid_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('orders.paid_at', '<=', $end))
            ->selectRaw('products.type as ptype, SUM(order_items.subtotal) as rev, COUNT(DISTINCT orders.user_id) as buyers')
            ->groupBy('products.type')
            ->get();

        foreach ($pillarRows as $row) {
            if (isset($pillars[$row->ptype])) {
                $pillars[$row->ptype]['revenue'] = (float) $row->rev;
                $pillars[$row->ptype]['buyers'] = (int) $row->buyers;
            }
        }

        // =====================================================================
        // GRAFIK 4: FUNNEL BISNIS & RINGKASAN EKOSISTEM
        // =====================================================================
        $activeEnrollmentsTotal = Enrollment::where('status', 'active')
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->count();

        $funnel = [
            'labels' => ['Leads Masuk', 'Order Dibuat', 'Order Lunas', 'Peserta Aktif', 'Alumni'],
            'values' => [$totalLeads, $totalOrdersCreated, $paidOrdersCount, $activeEnrollmentsTotal, $totalAlumni],
        ];

        $couponsUsed = Schema::hasTable('coupons') ? (int) Coupon::sum('used_count') : 0;

        $latestCampaign = Schema::hasTable('notification_campaigns')
            ? NotificationCampaign::when($start, fn ($q) => $q->where('sent_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('sent_at', '<=', $end))
                ->orderByDesc('sent_at')
                ->first()
            : null;

        $contentPlannerSummary = Schema::hasTable('content_plans')
            ? [
                'draft_prod' => ContentPlan::whereIn('status', ['draft', 'in_production'])
                    ->when($start, fn ($q) => $q->whereDate('scheduled_date', '>=', $start->toDateString()))
                    ->when($end, fn ($q) => $q->whereDate('scheduled_date', '<=', $end->toDateString()))
                    ->count(),
                'review' => ContentPlan::where('status', 'review')
                    ->when($start, fn ($q) => $q->whereDate('scheduled_date', '>=', $start->toDateString()))
                    ->when($end, fn ($q) => $q->whereDate('scheduled_date', '<=', $end->toDateString()))
                    ->count(),
                'live' => ContentPlan::whereIn('status', ['approved', 'published'])
                    ->when($start, fn ($q) => $q->whereDate('scheduled_date', '>=', $start->toDateString()))
                    ->when($end, fn ($q) => $q->whereDate('scheduled_date', '<=', $end->toDateString()))
                    ->count(),
            ]
            : ['draft_prod' => 0, 'review' => 0, 'live' => 0];

        $totalAttendance = Schema::hasTable('attendances')
            ? Attendance::when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->count()
            : 0;
        $hadirAttendance = Schema::hasTable('attendances')
            ? Attendance::where('status', 'hadir')
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->count()
            : 0;
        $avgAttendancePct = $totalAttendance > 0 ? round(($hadirAttendance / $totalAttendance) * 100, 1) : 100.0;

        $pendingGradingCount = Schema::hasTable('exam_submissions') && Schema::hasColumn('exam_submissions', 'status')
            ? ExamSubmission::where('status', 'submitted')->count()
            : 0;

        // =====================================================================
        // ANALITIK BARU A: PERFORMA CHANNEL MARKETING (TOP -> TERENDAH)
        // =====================================================================
        $channelMap = [];
        $profileChannelById = [];
        $profileChannelByCode = [];
        if (Schema::hasTable('affiliate_profiles')) {
            foreach (AffiliateProfile::all(['id', 'referral_code', 'channel_type']) as $ap) {
                $profileChannelById[(int) $ap->id] = (string) $ap->channel_type;
                if (filled($ap->referral_code)) {
                    $profileChannelByCode[strtoupper(trim((string) $ap->referral_code))] = (string) $ap->channel_type;
                }
            }
        }

        $mapChannelTypeToLabel = static function (string $channelType): string {
            return match ($channelType) {
                'meta_ads' => 'Meta Ads',
                'google_ads' => 'Google Ads',
                'tiktok_ads' => 'TikTok Ads',
                'snackvideo_ads' => 'SnackVideo Ads',
                'seo' => 'SEO / Organik Web',
                'sosmed' => 'Sosial Media Organik',
                'crm_blasting' => 'CRM Blasting',
                'email_marketing' => 'Email Marketing',
                'user_affiliate', 'kol_manual' => 'Affiliate Publik / KOL',
                default => ucwords(str_replace(['_', '-'], ' ', $channelType)),
            };
        };

        $resolveChannelName = static function (
            ?int $affiliateProfileId,
            ?string $referralCode,
            ?int $referredByUserId,
            ?string $utmSource,
            ?string $utmMedium = null
        ) use ($profileChannelById, $profileChannelByCode, $mapChannelTypeToLabel): string {
            if ($affiliateProfileId && isset($profileChannelById[$affiliateProfileId])) {
                return $mapChannelTypeToLabel($profileChannelById[$affiliateProfileId]);
            }

            if (filled($referralCode)) {
                $upperCode = strtoupper(trim((string) $referralCode));
                if (isset($profileChannelByCode[$upperCode])) {
                    return $mapChannelTypeToLabel($profileChannelByCode[$upperCode]);
                }
            }

            $src = strtolower(trim((string) $utmSource));
            $med = strtolower(trim((string) $utmMedium));

            if ($src !== '') {
                if (in_array($src, ['meta', 'meta_ads', 'fb', 'facebook', 'ig', 'instagram'], true)) {
                    return in_array($med, ['organic', 'social'], true) ? 'Sosial Media Organik' : 'Meta Ads';
                }
                if (in_array($src, ['google', 'google_ads', 'adwords', 'gads'], true)) {
                    return $med === 'organic' ? 'SEO / Organik Web' : 'Google Ads';
                }
                if (in_array($src, ['tiktok', 'tiktok_ads', 'tt'], true)) {
                    return 'TikTok Ads';
                }
                if (in_array($src, ['snackvideo', 'snackvideo_ads', 'snack'], true)) {
                    return 'SnackVideo Ads';
                }
                if (in_array($src, ['seo', 'organic'], true)) {
                    return 'SEO / Organik Web';
                }
                if (in_array($src, ['sosmed', 'social'], true)) {
                    return 'Sosial Media Organik';
                }
                if (in_array($src, ['crm', 'crm_blasting', 'crm_wa', 'wa', 'whatsapp'], true)) {
                    return 'CRM Blasting';
                }
                if (in_array($src, ['email', 'email_marketing', 'newsletter'], true)) {
                    return 'Email Marketing';
                }
                if (in_array($src, ['affiliate', 'kol', 'kol_manual', 'influencer'], true)) {
                    return 'Affiliate Publik / KOL';
                }

                return ucwords(str_replace(['_', '-'], ' ', trim((string) $utmSource)));
            }

            if ($referredByUserId || filled($referralCode)) {
                return 'Affiliate Publik / KOL';
            }

            return 'Direct / Tanpa Channel';
        };

        $ensureChannel = static function (string $name) use (&$channelMap): void {
            if (! isset($channelMap[$name])) {
                $channelMap[$name] = [
                    'channel' => $name,
                    'leads' => 0,
                    'orders' => 0,
                    'revenue' => 0.0,
                    'share_pct' => 0.0,
                ];
            }
        };

        $hasOrderProfileCol = Schema::hasColumn('orders', 'affiliate_profile_id');
        $orderCols = array_values(array_filter([
            'id',
            'utm_source',
            'utm_medium',
            'referred_by_user_id',
            'referral_code',
            'grand_total',
            $hasOrderProfileCol ? 'affiliate_profile_id' : null,
        ]));

        // Seluruh Order dibuat pada periode dihitung sebagai Leads Masuk per channel
        $createdOrdersForChannel = Order::query()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->get($orderCols);

        foreach ($createdOrdersForChannel as $ord) {
            $ch = $resolveChannelName(
                $hasOrderProfileCol ? ($ord->affiliate_profile_id ? (int) $ord->affiliate_profile_id : null) : null,
                $ord->referral_code,
                $ord->referred_by_user_id ? (int) $ord->referred_by_user_id : null,
                $ord->utm_source,
                $ord->utm_medium ?? null
            );
            $ensureChannel($ch);
            $channelMap[$ch]['leads']++;
        }

        // Order Lunas pada periode dihitung ke Jumlah Order Lunas & Omzet Lunas (Rp)
        $paidOrdersForChannel = (clone $paidOrdersQuery)->get($orderCols);
        foreach ($paidOrdersForChannel as $ord) {
            $ch = $resolveChannelName(
                $hasOrderProfileCol ? ($ord->affiliate_profile_id ? (int) $ord->affiliate_profile_id : null) : null,
                $ord->referral_code,
                $ord->referred_by_user_id ? (int) $ord->referred_by_user_id : null,
                $ord->utm_source,
                $ord->utm_medium ?? null
            );
            $ensureChannel($ch);
            $channelMap[$ch]['orders']++;
            $channelMap[$ch]['revenue'] += (float) $ord->grand_total;
        }

        // Tabel leads digabungkan ke Leads Masuk per channel
        if (Schema::hasTable('leads')) {
            $hasLeadProfileCol = Schema::hasColumn('leads', 'affiliate_profile_id');
            $hasLeadRefCol = Schema::hasColumn('leads', 'referral_code');
            $hasLeadMediumCol = Schema::hasColumn('leads', 'utm_medium');

            $leadCols = array_values(array_filter([
                'id',
                'utm_source',
                $hasLeadMediumCol ? 'utm_medium' : null,
                $hasLeadProfileCol ? 'affiliate_profile_id' : null,
                $hasLeadRefCol ? 'referral_code' : null,
            ]));

            $leadsForChannel = Lead::query()
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->get($leadCols);

            foreach ($leadsForChannel as $ld) {
                $ch = $resolveChannelName(
                    $hasLeadProfileCol && $ld->affiliate_profile_id ? (int) $ld->affiliate_profile_id : null,
                    $hasLeadRefCol ? $ld->referral_code : null,
                    null,
                    $ld->utm_source,
                    $hasLeadMediumCol ? $ld->utm_medium : null
                );
                $ensureChannel($ch);
                $channelMap[$ch]['leads']++;
            }
        }

        $totalChannelRevenue = collect($channelMap)->sum('revenue');
        $totalChannelActivity = collect($channelMap)->sum(fn (array $c): int => $c['orders'] + $c['leads']);

        $marketingChannels = collect($channelMap)
            ->filter(fn (array $c): bool => ($c['leads'] + $c['orders']) >= 1)
            ->map(function (array $c) use ($totalChannelRevenue, $totalChannelActivity): array {
                $c['share_pct'] = $totalChannelRevenue > 0
                    ? round(($c['revenue'] / $totalChannelRevenue) * 100, 1)
                    : ($totalChannelActivity > 0 ? round((($c['orders'] + $c['leads']) / $totalChannelActivity) * 100, 1) : 0.0);

                return $c;
            })
            ->sort(function (array $a, array $b): int {
                return [$b['revenue'], $b['orders'], $b['leads']] <=> [$a['revenue'], $a['orders'], $a['leads']];
            })
            ->values()
            ->all();

        // =====================================================================
        // ANALITIK BARU B: METODE PEMBAYARAN (TERBANYAK -> PALING SEDIKIT)
        // =====================================================================
        $paymentMap = [];
        $addPaymentStat = static function (string $methodName, float $amount) use (&$paymentMap): void {
            if (! isset($paymentMap[$methodName])) {
                $paymentMap[$methodName] = [
                    'method' => $methodName,
                    'count' => 0,
                    'amount' => 0.0,
                    'share_pct' => 0.0,
                ];
            }
            $paymentMap[$methodName]['count']++;
            $paymentMap[$methodName]['amount'] += $amount;
        };

        if (Schema::hasTable('payment_transactions')) {
            $paidTx = PaymentTransaction::with(['paymentChannel', 'paymentGateway'])
                ->where('status', 'paid')
                ->when($start, fn ($q) => $q->whereRaw('COALESCE(paid_at, created_at) >= ?', [$start]))
                ->when($end, fn ($q) => $q->whereRaw('COALESCE(paid_at, created_at) <= ?', [$end]))
                ->get();

            foreach ($paidTx as $tx) {
                $label = $tx->paymentChannel?->name
                    ?: ($tx->paymentGateway?->name ?: 'Transfer Bank Manual');
                $addPaymentStat($label, (float) $tx->amount);
            }
        }

        // Include any paid orders without a paid PaymentTransaction record
        $ordersWithoutTx = Order::where('payment_status', 'paid')
            ->whereDoesntHave('paymentTransactions', fn ($q) => $q->where('status', 'paid'))
            ->when($start, fn ($q) => $q->where('paid_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('paid_at', '<=', $end))
            ->get(['id', 'grand_total']);

        foreach ($ordersWithoutTx as $ord) {
            $addPaymentStat('Transfer / Verifikasi Admin', (float) $ord->grand_total);
        }

        $totalPaymentTxCount = collect($paymentMap)->sum('count');
        $paymentMethods = collect($paymentMap)
            ->map(function (array $m) use ($totalPaymentTxCount): array {
                $m['share_pct'] = $totalPaymentTxCount > 0
                    ? round(($m['count'] / $totalPaymentTxCount) * 100, 1)
                    : 0.0;

                return $m;
            })
            ->sort(function (array $a, array $b): int {
                return [$b['count'], $b['amount']] <=> [$a['count'], $a['amount']];
            })
            ->values()
            ->all();

        // =====================================================================
        // ACTION CENTER & TOP PERFORMING PRODUCTS
        // =====================================================================
        $pendingOrdersList = Order::with('user')
            ->whereIn('payment_status', ['unpaid', 'pending', 'waiting_verification'])
            ->latest()
            ->limit(4)
            ->get();

        $pendingLeadsList = Schema::hasTable('leads')
            ? Lead::where('status', 'new')->latest()->limit(4)->get()
            : collect();

        $upcomingAcademicEvents = Schema::hasTable('academic_calendar_events')
            ? AcademicCalendarEvent::with('batch')
                ->whereDate('event_date', '>=', today()->toDateString())
                ->orderBy('event_date')
                ->limit(3)
                ->get()
            : collect();

        $topProducts = Product::query()
            ->where('is_active', true)
            ->get()
            ->map(function (Product $p) use ($start, $end): array {
                $itemRev = (float) OrderItem::where('product_id', $p->id)
                    ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid')
                        ->when($start, fn ($sq) => $sq->where('paid_at', '>=', $start))
                        ->when($end, fn ($sq) => $sq->where('paid_at', '<=', $end)))
                    ->sum('subtotal');

                $sppRev = (float) BillingInvoice::where('status', 'paid')
                    ->whereHas('enrollment', fn ($q) => $q->where('product_id', $p->id))
                    ->when($start, fn ($q) => $q->where('paid_at', '>=', $start))
                    ->when($end, fn ($q) => $q->where('paid_at', '<=', $end))
                    ->sum('amount');

                $buyers = (int) OrderItem::where('product_id', $p->id)
                    ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid')
                        ->when($start, fn ($sq) => $sq->where('paid_at', '>=', $start))
                        ->when($end, fn ($sq) => $sq->where('paid_at', '<=', $end)))
                    ->distinct('order_id')
                    ->count('order_id');

                $activeEnrollments = Enrollment::where('product_id', $p->id)
                    ->where('status', 'active')
                    ->count();

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'type' => Product::parentTypeLabel($p->type),
                    'revenue' => $itemRev + $sppRev,
                    'buyers' => $buyers,
                    'active' => $activeEnrollments,
                ];
            })
            ->sortByDesc('revenue')
            ->take(5)
            ->values();

        return [
            'user' => $user,
            'greeting' => $greeting,
            'adminPrefix' => $adminPrefix,
            'activePeriodLabel' => $activePeriodLabel,
            'kpi' => [
                // Bagian 1: Keuangan & Arus Kas
                'order_revenue' => $orderRevenue,
                'spp_revenue' => $paidSppRevenue,
                'total_omzet' => $totalOmzet,
                'cash_income' => $cashIncome,
                'cash_expense' => $cashExpense,
                'net_cashflow' => $netCashflow,
                'bank_balance' => $totalBankBalance,
                // Bagian 2: Transaksi, Tagihan & Pencairan
                'paid_orders' => $paidOrdersCount,
                'pending_orders' => $pendingOrdersCount,
                'pending_orders_amount' => $pendingOrdersAmount,
                'unpaid_spp_count' => $unpaidSppCount,
                'unpaid_spp_amount' => $unpaidSppAmount,
                'pending_payouts_count' => $totalPendingPayoutsCount,
                'pending_payouts_amount' => $totalPendingPayoutsAmount,
                'pending_creator_payouts' => $pendingCreatorPayouts,
                'pending_creator_payouts_amount' => $pendingCreatorPayoutsAmount,
                'pending_affiliate_payouts' => $pendingAffiliatePayouts,
                'pending_affiliate_payouts_amount' => $pendingAffiliatePayoutsAmount,
                // Bagian 3: MIQANS, Akademik & Alumni
                'total_miqans' => $totalMiqans,
                'active_batch_students' => $activeBatchStudents,
                'total_alumni' => $totalAlumni,
                'total_certificates' => $totalCertificates,
                // Bagian 4: Marketing, Kreator, Affiliate & Leads
                'total_creators' => $totalCreators,
                'active_digital_products' => $activeDigitalProducts,
                'active_affiliates' => $activeAffiliatesCount,
                'affiliate_commission' => $totalAffiliateCommission,
                'total_leads' => $totalLeads,
                'new_leads' => $newLeadsCount,
                'converted_leads' => $convertedLeads,
                'lead_conversion_rate' => $leadConversionRate,
            ],
            'chartCashflow' => [
                'labels' => $trendLabels,
                'income' => $trendIncome,
                'expense' => $trendExpense,
            ],
            'chartRevenueSource' => [
                'labels' => $trendLabels,
                'orders' => $trendOrders,
                'spp' => $trendSpp,
            ],
            'pillars' => array_values($pillars),
            'funnel' => $funnel,
            'marketingChannels' => $marketingChannels,
            'paymentMethods' => $paymentMethods,
            'marketing' => [
                'coupons_used' => $couponsUsed,
                'affiliate_commission' => $totalAffiliateCommission,
                'latest_campaign' => $latestCampaign,
                'content_planner' => $contentPlannerSummary,
            ],
            'academic' => [
                'avg_attendance' => $avgAttendancePct,
                'pending_grading' => $pendingGradingCount,
                'total_certificates' => $totalCertificates,
                'upcoming_events' => $upcomingAcademicEvents,
            ],
            'actionCenter' => [
                'pending_orders' => $pendingOrdersList,
                'pending_creator_payouts' => $pendingCreatorPayouts,
                'pending_affiliate_payouts' => $pendingAffiliatePayouts,
                'new_leads' => $pendingLeadsList,
            ],
            'topProducts' => $topProducts,
        ];
    }
}
