<?php

namespace App\Services\Billing;

use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Services\Notifications\BillingNotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BulkBillingService
{
    public function __construct(
        protected BillingNotificationService $notificationService
    ) {}

    /**
     * Issue monthly SPP BillingInvoices idempotently for active enrollments matching the given filters,
     * and optionally send billing notification emails immediately.
     *
     * @param  array<int, int>|null  $userIds
     * @return array{created: int, skipped: int, emails_sent: int, invoices: Collection<int, BillingInvoice>}
     */
    public function issueBulkSppInvoices(
        ?int $productId,
        ?int $batchId,
        int $monthNumber,
        float $amount,
        string $dueDate,
        bool $sendEmail = true,
        ?array $userIds = null
    ): array {
        $enrollments = Enrollment::with(['user', 'product', 'batch'])
            ->where('status', 'active')
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($batchId, fn ($q) => $q->where('batch_id', $batchId))
            ->when($userIds !== null && count($userIds) > 0, fn ($q) => $q->whereIn('user_id', $userIds))
            ->get();

        $created = 0;
        $skipped = 0;
        $emailsSent = 0;
        $issuedInvoices = collect();

        foreach ($enrollments as $enrollment) {
            $existing = BillingInvoice::where('enrollment_id', $enrollment->id)
                ->where('month_number', $monthNumber)
                ->first();

            if ($existing) {
                $skipped++;

                continue;
            }

            $invoice = BillingInvoice::create([
                'invoice_number' => sprintf(
                    'INV-SPP-%d-M%02d-%s',
                    $enrollment->id,
                    $monthNumber,
                    strtoupper(Str::random(4))
                ),
                'enrollment_id' => $enrollment->id,
                'user_id' => $enrollment->user_id,
                'month_number' => $monthNumber,
                'amount' => $amount,
                'due_date' => $dueDate,
                'status' => 'unpaid',
            ]);

            $created++;
            $issuedInvoices->push($invoice);

            if ($sendEmail && $enrollment->user && filled($enrollment->user->email)) {
                $log = $this->notificationService->sendBillingReminder($invoice, 'billing_bulk_invoice');
                if ($log->status === 'sent') {
                    $emailsSent++;
                }
            }
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'emails_sent' => $emailsSent,
            'invoices' => $issuedInvoices,
        ];
    }

    /**
     * Send bulk email reminders for unpaid/overdue SPP invoices and log every attempt in notification_logs.
     *
     * @param  array<int, int>|null  $userIds
     * @return array{total: int, sent: int, failed: int}
     */
    public function sendBulkUnpaidReminders(
        ?array $userIds = null,
        ?int $productId = null,
        ?int $batchId = null,
        ?int $maxDaysUntilDue = null,
        bool $sendEmail = true,
        bool $sendInApp = false
    ): array {
        $query = BillingInvoice::with(['user', 'enrollment.product', 'enrollment.batch'])
            ->whereIn('status', ['unpaid', 'overdue'])
            ->when($userIds !== null && count($userIds) > 0, fn ($q) => $q->whereIn('user_id', $userIds))
            ->when($productId, fn ($q) => $q->whereHas('enrollment', fn ($eq) => $eq->where('product_id', $productId)))
            ->when($batchId, fn ($q) => $q->whereHas('enrollment', fn ($eq) => $eq->where('batch_id', $batchId)));

        if ($maxDaysUntilDue !== null) {
            $cutoff = Carbon::today()->addDays($maxDaysUntilDue)->toDateString();
            $query->whereDate('due_date', '<=', $cutoff);
        }

        $invoices = $query->orderBy('due_date')->get();

        $sent = 0;
        $failed = 0;

        foreach ($invoices as $invoice) {
            if (! $invoice->user || ($sendEmail && ! $sendInApp && blank($invoice->user->email))) {
                $failed++;

                continue;
            }

            $log = $this->notificationService->sendBillingReminder(
                invoice: $invoice,
                type: 'billing_reminder_bulk',
                sendEmail: $sendEmail && filled($invoice->user->email),
                sendInApp: $sendInApp,
            );
            if ($log->status === 'sent') {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'total' => $invoices->count(),
            'sent' => $sent,
            'failed' => $failed,
        ];
    }
}
