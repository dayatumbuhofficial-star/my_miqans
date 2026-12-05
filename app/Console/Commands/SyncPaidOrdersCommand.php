<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Orders\OrderFulfillmentService;
use Illuminate\Console\Command;

class SyncPaidOrdersCommand extends Command
{
    protected $signature = 'miqa:sync-paid-orders';

    protected $description = 'Backfill & synchronize enrollments, community memberships, Cash Book income, affiliate commissions, and creator earnings for all paid orders.';

    public function handle(OrderFulfillmentService $fulfillmentService): int
    {
        $paidOrders = Order::with(['items.product', 'enrollments'])
            ->where('payment_status', 'paid')
            ->orderBy('id')
            ->get();

        $totalOrders = $paidOrders->count();
        $createdEnrollments = 0;

        foreach ($paidOrders as $order) {
            $beforeCount = $order->enrollments()->count();
            $fulfillmentService->fulfillOrder($order);
            $afterCount = $order->enrollments()->count();

            if ($afterCount > $beforeCount) {
                $diff = $afterCount - $beforeCount;
                $createdEnrollments += $diff;
                $this->info("Synced Order #{$order->order_number}: +{$diff} enrollment(s) created.");
            }
        }

        $this->info("Selesai! Diperiksa {$totalOrders} order berstatus paid; {$createdEnrollments} enrollment baru berhasil disinkronkan.");

        return self::SUCCESS;
    }
}
