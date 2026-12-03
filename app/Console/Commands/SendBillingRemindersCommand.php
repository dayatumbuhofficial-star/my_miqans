<?php

namespace App\Console\Commands;

use App\Models\BillingInvoice;
use App\Services\Notifications\BillingNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendBillingRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'miqa:send-billing-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update overdue SPP billing invoices and send automated H-7, H-3, H-0, and H+3 email reminders idempotently.';

    /**
     * Execute the console command.
     */
    public function handle(BillingNotificationService $notificationService): int
    {
        $today = Carbon::today();

        // 1. Mark unpaid invoices past due_date as overdue (without locking/suspending student enrollment)
        $overdueCount = BillingInvoice::where('status', 'unpaid')
            ->whereDate('due_date', '<', $today->toDateString())
            ->update(['status' => 'overdue']);

        if ($overdueCount > 0) {
            $this->info("Marked {$overdueCount} unpaid invoices as overdue.");
        }

        $sentCount = 0;

        // 1b. H-7 Reminders (due_date == today + 7 days, reminded_h7_at is null)
        $h7Date = $today->copy()->addDays(7)->toDateString();
        $h7Invoices = BillingInvoice::with(['user', 'enrollment.product', 'enrollment.batch'])
            ->whereIn('status', ['unpaid', 'overdue'])
            ->whereDate('due_date', $h7Date)
            ->whereNull('reminded_h7_at')
            ->get();

        foreach ($h7Invoices as $invoice) {
            $log = $notificationService->sendBillingReminder($invoice, 'billing_reminder_h7');
            if ($log->status === 'sent') {
                $invoice->update(['reminded_h7_at' => now()]);
                $sentCount++;
            }
        }

        // 2. H-3 Reminders (due_date == today + 3 days, reminded_h3_at is null)
        $h3Date = $today->copy()->addDays(3)->toDateString();
        $h3Invoices = BillingInvoice::with(['user', 'enrollment.product', 'enrollment.batch'])
            ->whereIn('status', ['unpaid', 'overdue'])
            ->whereDate('due_date', $h3Date)
            ->whereNull('reminded_h3_at')
            ->get();

        foreach ($h3Invoices as $invoice) {
            $log = $notificationService->sendBillingReminder($invoice, 'billing_reminder_h3');
            if ($log->status === 'sent') {
                $invoice->update(['reminded_h3_at' => now()]);
                $sentCount++;
            }
        }

        // 3. Hari H Reminders (due_date == today, reminded_h0_at is null)
        $h0Date = $today->toDateString();
        $h0Invoices = BillingInvoice::with(['user', 'enrollment.product', 'enrollment.batch'])
            ->whereIn('status', ['unpaid', 'overdue'])
            ->whereDate('due_date', $h0Date)
            ->whereNull('reminded_h0_at')
            ->get();

        foreach ($h0Invoices as $invoice) {
            $log = $notificationService->sendBillingReminder($invoice, 'billing_reminder_h0');
            if ($log->status === 'sent') {
                $invoice->update(['reminded_h0_at' => now()]);
                $sentCount++;
            }
        }

        // 4. H+3 Overdue Reminders (due_date == today - 3 days, reminded_hplus3_at is null)
        $hPlus3Date = $today->copy()->subDays(3)->toDateString();
        $hPlus3Invoices = BillingInvoice::with(['user', 'enrollment.product', 'enrollment.batch'])
            ->whereIn('status', ['unpaid', 'overdue'])
            ->whereDate('due_date', $hPlus3Date)
            ->whereNull('reminded_hplus3_at')
            ->get();

        foreach ($hPlus3Invoices as $invoice) {
            $log = $notificationService->sendBillingReminder($invoice, 'billing_reminder_hplus3');
            if ($log->status === 'sent') {
                $invoice->update(['reminded_hplus3_at' => now()]);
                $sentCount++;
            }
        }

        $this->info("Billing reminder job completed. Sent {$sentCount} reminder(s).");

        return self::SUCCESS;
    }
}
