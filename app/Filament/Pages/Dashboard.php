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
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.executive-dashboard';

    public string $period = 'all'; // 'today', '7d', '30d', 'this_month', 'all'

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
        if (in_array($period, ['today', '7d', '30d', 'this_month', 'all'], true)) {
            $this->period = $period;
        }
    }

    protected function periodStart(): ?Carbon
    {
        return match ($this->period) {
            'today' => now()->startOfDay(),
            '7d' => now()->subDays(6)->startOfDay(),
            '30d' => now()->subDays(29)->startOfDay(),
            'this_month' => now()->startOfMonth(),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $start = $this->periodStart();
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
            ->when($start, fn ($q) => $q->where('paid_at', '>=', $start));
        $paidOrdersCount = (clone $paidOrdersQuery)->count();
        $orderRevenue = (float) (clone $paidOrdersQuery)->sum('grand_total');

        $paidSppRevenue = (float) BillingInvoice::where('status', 'paid')
            ->when($start, fn ($q) => $q->where('paid_at', '>=', $start))
            ->sum('amount');

        $totalOmzet = $orderRevenue + $paidSppRevenue;

        $totalBankBalance = Schema::hasTable('cash_accounts')
            ? (float) CashAccount::active()->get()->sum('current_balance')
            : 0.0;

        $cashIncome = Schema::hasTable('cash_transactions')
            ? (float) CashTransaction::where('type', 'income')->when($start, fn ($q) => $q->whereDate('transaction_date', '>=', $start->toDateString()))->sum('amount')
            : 0.0;
        $cashExpense = Schema::hasTable('cash_transactions')
            ? (float) CashTransaction::where('type', 'expense')->when($start, fn ($q) => $q->whereDate('transaction_date', '>=', $start->toDateString()))->sum('amount')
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
        $totalLeads = Schema::hasTable('leads') ? Lead::when($start, fn ($q) => $q->where('created_at', '>=', $start))->count() : 0;
        $newLeadsCount = Schema::hasTable('leads') ? Lead::where('status', 'new')->count() : 0;
        $convertedLeads = Schema::hasTable('leads') ? Lead::where('status', 'converted')->when($start, fn ($q) => $q->where('created_at', '>=', $start))->count() : 0;
        $leadConversionRate = $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0.0;

        // CHART 1: 6-Month Revenue & Cashflow Trend
        $trendLabels = [];
        $trendIncome = [];
        $trendExpense = [];
        $trendOrders = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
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
            ? (float) AffiliateCommission::when($start, fn ($q) => $q->where('created_at', '>=', $start))->sum('commission_amount')
            : 0.0;
        $latestCampaign = Schema::hasTable('notification_campaigns')
            ? NotificationCampaign::orderByDesc('sent_at')->first()
            : null;
        $contentPlannerSummary = Schema::hasTable('content_plans')
            ? [
                'draft_prod' => ContentPlan::whereIn('status', ['draft', 'in_production'])->count(),
                'review' => ContentPlan::where('status', 'review')->count(),
                'live' => ContentPlan::whereIn('status', ['approved', 'published'])->count(),
            ]
            : ['draft_prod' => 0, 'review' => 0, 'live' => 0];

        // DIVISION 2: Akademik & LMS Pulse
        $totalAttendance = Schema::hasTable('attendances') ? Attendance::count() : 0;
        $hadirAttendance = Schema::hasTable('attendances') ? Attendance::where('status', 'hadir')->count() : 0;
        $avgAttendancePct = $totalAttendance > 0 ? round(($hadirAttendance / $totalAttendance) * 100, 1) : 100.0;

        $pendingGradingCount = Schema::hasTable('exam_submissions') && Schema::hasColumn('exam_submissions', 'status')
            ? ExamSubmission::where('status', 'submitted')->count()
            : 0;
        $totalCertificates = Schema::hasTable('certificates') ? Certificate::count() : 0;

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
            ->map(function (Product $p) use ($start): array {
                $itemRev = (float) OrderItem::where('product_id', $p->id)
                    ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid')->when($start, fn ($sq) => $sq->where('paid_at', '>=', $start)))
                    ->sum('subtotal');

                $sppRev = (float) BillingInvoice::where('status', 'paid')
                    ->whereHas('enrollment', fn ($q) => $q->where('product_id', $p->id))
                    ->when($start, fn ($q) => $q->where('paid_at', '>=', $start))
                    ->sum('amount');

                $buyers = (int) OrderItem::where('product_id', $p->id)
                    ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid')->when($start, fn ($sq) => $sq->where('paid_at', '>=', $start)))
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
