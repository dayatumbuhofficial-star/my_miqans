<?php

namespace App\Filament\Widgets;

use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ProductPerformanceAnalyticsWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.product-performance-analytics-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 3;

    public string $productType = 'all';

    public string $dateRange = 'all';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin_internal', 'finance', 'marketing']);
    }

    public static function typeLabel(?string $type): string
    {
        return match ($type) {
            'batch_class' => 'Kelas Full Stack',
            'short_class' => 'Short Class',
            'digital_product', 'digital' => 'Produk Digital',
            'merchandise', 'physical' => 'Produk Fisik',
            default => Str::headline((string) $type),
        };
    }

    public static function typeBadgeClasses(?string $type): string
    {
        return match ($type) {
            'batch_class' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-200',
            'short_class' => 'bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-200',
            'digital_product', 'digital' => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-200',
            'merchandise', 'physical' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-200',
            default => 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200',
        };
    }

    /**
     * Resolve start date boundary for the selected time range filter.
     */
    protected function resolveStartDate(): ?Carbon
    {
        return match ($this->dateRange) {
            'this_month' => now()->startOfMonth(),
            'last_3_months' => now()->subMonths(3)->startOfDay(),
            default => null,
        };
    }

    /**
     * Build ranked product performance analytics rows.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getAnalyticsRows(): Collection
    {
        $startDate = $this->resolveStartDate();

        $productsQuery = Product::query()->orderBy('name');

        if ($this->productType !== 'all') {
            if ($this->productType === 'merchandise') {
                $productsQuery->whereIn('type', ['merchandise', 'physical']);
            } elseif ($this->productType === 'digital_product') {
                $productsQuery->whereIn('type', ['digital_product', 'digital']);
            } else {
                $productsQuery->where('type', $this->productType);
            }
        }

        $products = $productsQuery->get(['id', 'name', 'slug', 'type', 'is_active']);

        if ($products->isEmpty()) {
            return collect();
        }

        $productIds = $products->pluck('id')->all();

        // 1. Paid Order Items revenue & unique buyers per product
        $paidOrderItems = OrderItem::query()
            ->select([
                'order_items.product_id',
                'order_items.subtotal',
                'orders.user_id',
                'orders.paid_at',
                'orders.created_at',
            ])
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('order_items.product_id', $productIds)
            ->where('orders.payment_status', 'paid')
            ->when($startDate, function ($query) use ($startDate) {
                $query->where(function ($sub) use ($startDate) {
                    $sub->where('orders.paid_at', '>=', $startDate)
                        ->orWhere(function ($fallback) use ($startDate) {
                            $fallback->whereNull('orders.paid_at')
                                ->where('orders.created_at', '>=', $startDate);
                        });
                });
            })
            ->get();

        // 2. Paid SPP Billing Invoices revenue & unique buyers per product (via enrollments)
        $paidInvoices = BillingInvoice::query()
            ->select([
                'enrollments.product_id',
                'billing_invoices.amount',
                'billing_invoices.user_id',
                'billing_invoices.paid_at',
                'billing_invoices.created_at',
            ])
            ->join('enrollments', 'enrollments.id', '=', 'billing_invoices.enrollment_id')
            ->whereIn('enrollments.product_id', $productIds)
            ->where('billing_invoices.status', 'paid')
            ->when($startDate, function ($query) use ($startDate) {
                $query->where(function ($sub) use ($startDate) {
                    $sub->where('billing_invoices.paid_at', '>=', $startDate)
                        ->orWhere(function ($fallback) use ($startDate) {
                            $fallback->whereNull('billing_invoices.paid_at')
                                ->where('billing_invoices.created_at', '>=', $startDate);
                        });
                });
            })
            ->get();

        // 3. Active enrollments per product
        $activeEnrollmentsByProduct = Enrollment::query()
            ->selectRaw('product_id, COUNT(*) as total')
            ->whereIn('product_id', $productIds)
            ->where('status', 'active')
            ->groupBy('product_id')
            ->pluck('total', 'product_id');

        $orderRevenueByProduct = [];
        $sppRevenueByProduct = [];
        $buyersByProduct = [];

        foreach ($paidOrderItems as $item) {
            $pid = (int) $item->product_id;
            $orderRevenueByProduct[$pid] = ($orderRevenueByProduct[$pid] ?? 0.0) + (float) $item->subtotal;
            if ($item->user_id !== null) {
                $buyersByProduct[$pid][(int) $item->user_id] = true;
            }
        }

        foreach ($paidInvoices as $invoice) {
            $pid = (int) $invoice->product_id;
            $sppRevenueByProduct[$pid] = ($sppRevenueByProduct[$pid] ?? 0.0) + (float) $invoice->amount;
            if ($invoice->user_id !== null) {
                $buyersByProduct[$pid][(int) $invoice->user_id] = true;
            }
        }

        $rows = $products->map(function (Product $product) use (
            $orderRevenueByProduct,
            $sppRevenueByProduct,
            $buyersByProduct,
            $activeEnrollmentsByProduct
        ): array {
            $pid = (int) $product->id;
            $orderRevenue = $orderRevenueByProduct[$pid] ?? 0.0;
            $sppRevenue = $sppRevenueByProduct[$pid] ?? 0.0;
            $totalRevenue = $orderRevenue + $sppRevenue;
            $uniqueBuyers = isset($buyersByProduct[$pid]) ? count($buyersByProduct[$pid]) : 0;
            $activeEnrollments = (int) ($activeEnrollmentsByProduct[$pid] ?? 0);

            return [
                'id' => $pid,
                'name' => $product->name,
                'slug' => $product->slug,
                'type' => $product->type,
                'type_label' => static::typeLabel($product->type),
                'type_badge_classes' => static::typeBadgeClasses($product->type),
                'is_active' => (bool) $product->is_active,
                'order_revenue' => $orderRevenue,
                'spp_revenue' => $sppRevenue,
                'total_revenue' => $totalRevenue,
                'unique_buyers' => $uniqueBuyers,
                'active_enrollments' => $activeEnrollments,
            ];
        });

        return $rows
            ->sort(function (array $a, array $b): int {
                return [$b['total_revenue'], $b['unique_buyers'], $b['active_enrollments'], $a['name']]
                    <=> [$a['total_revenue'], $a['unique_buyers'], $a['active_enrollments'], $b['name']];
            })
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $rows = $this->getAnalyticsRows();
        $grandTotalRevenue = (float) $rows->sum('total_revenue');
        $totalActiveParticipants = (int) $rows->sum('active_enrollments');
        $topProduct = $rows->first();

        return [
            'rows' => $rows,
            'grandTotalRevenue' => $grandTotalRevenue,
            'totalActiveParticipants' => $totalActiveParticipants,
            'topProduct' => $topProduct,
            'typeOptions' => [
                'all' => 'Semua Tipe Produk',
                'batch_class' => 'Kelas Full Stack',
                'short_class' => 'Short Class',
                'digital_product' => 'Produk Digital',
                'merchandise' => 'Produk Fisik',
            ],
            'dateRangeOptions' => [
                'all' => 'Semua Waktu',
                'this_month' => 'Bulan Ini',
                'last_3_months' => '3 Bulan Terakhir',
            ],
        ];
    }
}
