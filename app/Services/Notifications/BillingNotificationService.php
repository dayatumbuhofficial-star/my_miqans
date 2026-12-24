<?php

namespace App\Services\Notifications;

use App\Mail\BillingReminderMail;
use App\Mail\PaymentConfirmedMail;
use App\Models\BillingInvoice;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Services\MiqansNotificationService;
use App\Services\Notifications\Channels\EmailNotificationChannel;
use Illuminate\Database\Eloquent\Model;

class BillingNotificationService
{
    public function __construct(
        protected EmailNotificationChannel $emailChannel
    ) {}

    /**
     * Send an In-App notification + Admin MIQA Personal DM directly to the MIQANS user
     * and record an in-app notification log.
     */
    public function sendInAppReminder(BillingInvoice $invoice, string $type = 'billing_reminder_in_app'): ?NotificationLog
    {
        $invoice->loadMissing(['user', 'enrollment.product', 'enrollment.batch']);
        $user = $invoice->user;

        if (! $user) {
            return null;
        }

        app(MiqansNotificationService::class)->sendSppReminder(
            miqansUser: $user,
            invoice: $invoice,
        );

        return NotificationLog::create([
            'user_id' => $user->id,
            'channel' => 'in_app',
            'type' => $type,
            'recipient' => (string) ($user->email ?: $user->id),
            'subject' => "Pengingat Tagihan Biaya Pendidikan — {$invoice->invoice_number}",
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Send a billing reminder (In-App + Admin DM and/or Email) and log to notification_logs.
     */
    public function sendBillingReminder(
        BillingInvoice $invoice,
        string $type = 'billing_reminder_manual',
        bool $sendEmail = true,
        bool $sendInApp = true
    ): NotificationLog {
        $invoice->loadMissing(['user', 'enrollment.product', 'enrollment.batch']);

        $inAppLog = null;
        if ($sendInApp) {
            if ($sendEmail) {
                if ($invoice->user) {
                    app(MiqansNotificationService::class)->sendSppReminder(
                        miqansUser: $invoice->user,
                        invoice: $invoice,
                    );
                }
            } else {
                $inAppLog = $this->sendInAppReminder($invoice, $type);
            }
        }

        if (! $sendEmail) {
            return $inAppLog ?? NotificationLog::create([
                'user_id' => $invoice->user_id,
                'channel' => 'in_app',
                'type' => $type,
                'recipient' => (string) ($invoice->user?->email ?? 'unknown'),
                'subject' => "Pengingat Tagihan Biaya Pendidikan — {$invoice->invoice_number}",
                'status' => 'failed',
                'error_message' => 'User tidak ditemukan.',
            ]);
        }

        $stageLabel = match ($type) {
            'billing_reminder_h7' => 'Pengingat Tagihan Biaya Pendidikan (H-7 Jatuh Tempo)',
            'billing_reminder_h3' => 'Pengingat Tagihan Biaya Pendidikan (H-3 Jatuh Tempo)',
            'billing_reminder_h0' => 'Pengingat Tagihan Biaya Pendidikan (Jatuh Tempo Hari Ini)',
            'billing_reminder_hplus3' => 'Pemberitahuan Tagihan Biaya Pendidikan Terlambat (H+3 Overdue)',
            'billing_bulk_invoice' => 'Penerbitan Tagihan Biaya Pendidikan Bulanan',
            'billing_reminder_bulk' => 'Pengingat Tagihan Biaya Pendidikan Bulanan',
            default => 'Pengingat Tagihan Biaya Pendidikan Bulanan',
        };

        $mailable = new BillingReminderMail($invoice, $stageLabel);
        $subject = app(SppEmailTemplateService::class)->renderSubject($invoice);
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
            ? "Biaya Pendidikan Bulan ke-{$payable->month_number} (#{$payable->invoice_number})"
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
