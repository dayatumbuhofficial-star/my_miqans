<?php

namespace App\Services\Notifications;

use App\Mail\BillingReminderMail;
use App\Mail\PaymentConfirmedMail;
use App\Models\BillingInvoice;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Services\Notifications\Channels\EmailNotificationChannel;
use Illuminate\Database\Eloquent\Model;

class BillingNotificationService
{
    public function __construct(
        protected EmailNotificationChannel $emailChannel
    ) {}

    /**
     * Send a billing reminder email (H-3, H0, H+3, or manual trigger) and log to notification_logs.
     */
    public function sendBillingReminder(BillingInvoice $invoice, string $type = 'billing_reminder_manual'): NotificationLog
    {
        $invoice->loadMissing(['user', 'enrollment.product', 'enrollment.batch']);

        $stageLabel = match ($type) {
            'billing_reminder_h7' => 'Pengingat Tagihan SPP (H-7 Jatuh Tempo)',
            'billing_reminder_h3' => 'Pengingat Tagihan SPP (H-3 Jatuh Tempo)',
            'billing_reminder_h0' => 'Pengingat Tagihan SPP (Jatuh Tempo Hari Ini)',
            'billing_reminder_hplus3' => 'Pemberitahuan Tagihan SPP Terlambat (H+3 Overdue)',
            'billing_bulk_invoice' => 'Penerbitan Tagihan SPP Bulanan',
            'billing_reminder_bulk' => 'Pengingat Tagihan SPP Bulanan',
            default => 'Pengingat Tagihan SPP Bulanan',
        };

        $mailable = new BillingReminderMail($invoice, $stageLabel);
        $subject = "[My MIQANS] {$stageLabel} — Invoice #{$invoice->invoice_number}";
        $recipient = $invoice->user?->email ?? 'unknown@miqa.web.id';

        return $this->emailChannel->send(
            user: $invoice->user,
            type: $type,
            recipient: $recipient,
            subject: $subject,
            content: $mailable,
        );
    }

    /**
     * Send payment confirmation email for a paid Order or BillingInvoice.
     */
    public function sendPaymentConfirmation(Model $payable, PaymentTransaction $transaction): ?NotificationLog
    {
        if (! ($payable instanceof Order || $payable instanceof BillingInvoice)) {
            return null;
        }

        $payable->loadMissing('user');
        $user = $payable->user;

        if (! $user || blank($user->email)) {
            return null;
        }

        $title = $payable instanceof BillingInvoice
            ? "SPP Bulan ke-{$payable->month_number} (#{$payable->invoice_number})"
            : "Order #{$payable->order_number}";

        $subject = "[My MIQANS] Konfirmasi Pembayaran Lunas — {$title}";
        $mailable = new PaymentConfirmedMail($payable, $transaction);

        return $this->emailChannel->send(
            user: $user,
            type: $payable instanceof BillingInvoice ? 'spp_payment_confirmed' : 'order_payment_confirmed',
            recipient: $user->email,
            subject: $subject,
            content: $mailable,
        );
    }
}
