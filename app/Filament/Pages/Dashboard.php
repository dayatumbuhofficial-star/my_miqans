<?php

namespace App\Filament\Pages;

use App\Models\AcademicCalendarEvent;
use App\Models\AffiliateCommission;
use App\Models\AffiliatePayout;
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

        // 1. REVENUE & CASHFLOW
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

        $totalBankBalance = Schema::hasTable('cash_accounts')
            ? (float) CashAccount::active()->get()->sum('current_balance')
            : 0.0;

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

        // 2. MIQANS & ALUMNI ECOSYSTEM
        $totalMiqans = User::whereHas('roles', fn ($q) => $q->where('name', 'miqans'))->count();
        $activeBatchStudents = Enrollment::where('status', 'active')
            ->whereHas('product', fn ($q) => $q->where('type', 'batch_class'))
            ->count();
        $totalAlumni = Schema::hasTable('alumni_profiles') ? AlumniProfile::count() : 0;

        // 3. TRANSACTIONS & VERIFICATION
        $pendingOrdersCount = Order::whereIn('payment_status', ['unpaid', 'pending', 'awaiting_verification'])->count();
        $unpaidSppCount = BillingInvoice::whereIn('status', ['unpaid', 'overdue'])->count();
        $unpaidSppAmount = (float) BillingInvoice::whereIn('status', ['unpaid', 'overdue'])->sum('amount');

        // 4. CREATORS, AFFILIATES & LEADS
        $totalCreators = User::where(function ($q): void {
            $q->whereHas('roles', fn ($rq) => $rq->where('name', 'creator'))
                ->orWhereNotNull('creator_status');
        })->count();
        $activeDigitalProducts = Product::where('type', 'digital_product')
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->count();
        $totalLeads = Schema::hasTable('leads')
            ? Lead::when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->count()
            : 0;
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

        // CHART 1: Revenue & Cashflow Trend (6-Month anchor ending at selected end date or now)
        $trendAnchor = ($end ? $end->copy() : now())->startOfMonth();
        $trendLabels = [];
        $trendIncome = [];
        $trendExpense = [];
        $trendOrders = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $trendAnchor->copy()->subMonths($i);
            $trendLabels[] = $month->translatedFormat('M Y');

            $trendOrders[] = (float) Order::where('payment_status', 'paid')
                ->whereYear('paid_at', $month->year)
                ->whereMonth('paid_at', $month->month)
                ->sum('grand_total');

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

        // CHART 2: 4 Product Pillars Breakdown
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

        // DIVISION 1: Marketing, Funnel & Broadcast
        $couponsUsed = Schema::hasTable('coupons') ? (int) Coupon::sum('used_count') : 0;
        $totalAffiliateCommission = Schema::hasTable('affiliate_commissions')
            ? (float) AffiliateCommission::when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->sum('commission_amount')
            : 0.0;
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

        // DIVISION 2: Akademik & LMS Pulse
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
        $totalCertificates = Schema::hasTable('certificates')
            ? Certificate::when($start, fn ($q) => $q->where('issued_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('issued_at', '<=', $end))
                ->count()
            : 0;

        $upcomingAcademicEvents = Schema::hasTable('academic_calendar_events')
            ? AcademicCalendarEvent::with('batch')
                ->whereDate('event_date', '>=', today()->toDateString())
                ->orderBy('event_date')
                ->limit(3)
                ->get()
            : collect();

        // ACTION CENTER (Urgent Pending Items)
        $pendingOrdersList = Order::with('user')
            ->whereIn('payment_status', ['unpaid', 'pending', 'awaiting_verification'])
            ->latest()
            ->limit(4)
            ->get();

        $pendingCreatorPayouts = Schema::hasTable('creator_payouts') ? CreatorPayout::where('status', 'pending')->count() : 0;
        $pendingAffiliatePayouts = Schema::hasTable('affiliate_payouts') ? AffiliatePayout::where('status', 'pending')->count() : 0;
        $pendingLeadsList = Schema::hasTable('leads') ? Lead::where('status', 'new')->latest()->limit(4)->get() : collect();

        // TOP PERFORMING PRODUCTS (Order Revenue + Paid SPP Revenue)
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
                'total_omzet' => $totalOmzet,
                'order_revenue' => $orderRevenue,
                'spp_revenue' => $paidSppRevenue,
                'bank_balance' => $totalBankBalance,
                'cash_income' => $cashIncome,
                'cash_expense' => $cashExpense,
                'net_cashflow' => $netCashflow,
                'total_miqans' => $totalMiqans,
                'active_batch_students' => $activeBatchStudents,
                'total_alumni' => $totalAlumni,
                'paid_orders' => $paidOrdersCount,
                'pending_orders' => $pendingOrdersCount,
                'unpaid_spp_count' => $unpaidSppCount,
                'unpaid_spp_amount' => $unpaidSppAmount,
                'total_creators' => $totalCreators,
                'active_digital_products' => $activeDigitalProducts,
                'total_leads' => $totalLeads,
                'new_leads' => $newLeadsCount,
                'lead_conversion_rate' => $leadConversionRate,
            ],
            'chartTrend' => [
                'labels' => $trendLabels,
                'orders' => $trendOrders,
                'income' => $trendIncome,
                'expense' => $trendExpense,
            ],
            'pillars' => array_values($pillars),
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
