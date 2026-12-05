<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\Orders\OrderFulfillmentService;

class OrderObserver
{
    /**
     * If an Order is created already marked as 'paid', automatically fulfill it idempotently.
     */
    public function created(Order $order): void
    {
        if ($order->payment_status === 'paid') {
            app(OrderFulfillmentService::class)->fulfillOrder($order);
        }
    }

    /**
     * Whenever orders.payment_status transitions to 'paid' (via gateway, finance verification,
     * or manual edit in /admin/orders), automatically fulfill it idempotently.
     */
    public function updated(Order $order): void
    {
        if ($order->wasChanged('payment_status') && $order->payment_status === 'paid') {
            app(OrderFulfillmentService::class)->fulfillOrder($order);
        }
    }
}
