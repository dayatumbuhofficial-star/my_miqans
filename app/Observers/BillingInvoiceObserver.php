<?php

namespace App\Observers;

use App\Models\BillingInvoice;
use App\Services\MiqansNotificationService;

class BillingInvoiceObserver
{
    public function created(BillingInvoice $invoice): void
    {
        if ($invoice->status !== 'paid') {
            app(MiqansNotificationService::class)->notifyBillingInvoiceCreated($invoice);
        }
    }

    public function updated(BillingInvoice $invoice): void
    {
        if ($invoice->wasChanged('status') && $invoice->status === 'paid') {
            app(MiqansNotificationService::class)->notifyBillingInvoicePaid($invoice);
        }
    }
}
