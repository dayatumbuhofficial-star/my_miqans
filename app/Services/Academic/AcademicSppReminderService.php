<?php

namespace App\Services\Academic;

use App\Models\AcademicCalendarEvent;
use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\NotificationLog;
use App\Services\MiqansNotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AcademicSppReminderService
{
    /**
     * Ensure monthly BillingInvoices exist for all active enrollments of a Batch for a specific month,
     * then dispatch In-App reminders to all 3 points in /miqans (Admin DM Rich Card, Notification Bell/Dashboard, Billing Page).
     *
     * @return array{invoices_created: int, sent: int}
     */
    public function issueAndRemindMonth(
        Batch $batch,
        int $monthNumber,
        float $amount,
        string $dueDate,
        ?string $label = null,
        bool $forceNotify = true
    ): array {
        $enrollments = Enrollment::with(['user', 'product', 'batch'])
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->get()
            ->unique('user_id')
            ->values();

        $invoicesCreated = 0;
        $sent = 0;
        $dueCarbon = Carbon::parse($dueDate);
        $dueLabel = $dueCarbon->format('d M Y');
        $monthLabel = $label ?: "Bulan ke-{$monthNumber}";

        foreach ($enrollments as $enrollment) {
            $user = $enrollment->user;
            if (! $user) {
                continue;
            }

            $invoice = BillingInvoice::where('enrollment_id', $enrollment->id)
                ->where('month_number', $monthNumber)
                ->first();

            if (! $invoice && $amount > 0) {
                $invoice = BillingInvoice::create([
                    'invoice_number' => sprintf(
                        'INV-BP-%d-M%02d-%s',
                        $enrollment->id,
                        $monthNumber,
                        strtoupper(Str::random(4))
                    ),
                    'enrollment_id' => $enrollment->id,
                    'user_id' => $user->id,
                    'month_number' => $monthNumber,
                    'amount' => $amount,
                    'due_date' => $dueCarbon->toDateString(),
                    'status' => 'unpaid',
                ]);
                $invoicesCreated++;
            }

            if ($invoice && $invoice->status === 'paid') {
                continue;
            }

            if (! $forceNotify && $invoice && $invoice->reminded_h7_at !== null) {
                continue;
            }

            $nominal = 'Rp ' . number_format((float) ($invoice?->amount ?? $amount), 0, ',', '.');
            $title = "🔔 Pengingat Biaya Pendidikan {$monthLabel} — {$batch->name}";
            $body = "Assalamu'alaikum {$user->name}, pengingat pembayaran Biaya Pendidikan {$monthLabel} ({$batch->name}) sebesar {$nominal}. Jatuh tempo: {$dueLabel}.";
            $payUrl = $invoice ? route('billing.pay', $invoice) : url('/miqans/billing-invoices');

            app(MiqansNotificationService::class)->sendSppReminder(
                miqansUser: $user,
                invoice: $invoice,
                customTitle: $title,
                customBody: $body,
                actionUrl: $payUrl,
                overrideAmount: $amount > 0 ? $amount : null,
            );

            if ($invoice && ! $invoice->reminded_h7_at) {
                $invoice->update(['reminded_h7_at' => now()]);
            }

            NotificationLog::create([
                'user_id' => $user->id,
                'channel' => 'in_app',
                'type' => 'intensive_tuition_m' . $monthNumber . '_b' . $batch->id,
                'recipient' => (string) ($user->email ?: $user->id),
                'subject' => $title,
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            $sent++;
        }

        return [
            'invoices_created' => $invoicesCreated,
            'sent' => $sent,
        ];
    }

    /**
     * Dispatch pure In-App Biaya Pendidikan reminders for a single AcademicCalendarEvent (NO email blasting),
     * automatically ensuring BillingInvoices exist for active batch students.
     *
     * @return array{sent: int, skipped: bool, invoices_created?: int}
     */
    public function dispatchEvent(AcademicCalendarEvent $event, bool $force = false): array
    {
        if (! $force && $event->notified_at !== null) {
            return ['sent' => 0, 'skipped' => true];
        }

        $enrollmentsQuery = Enrollment::with(['user', 'product', 'batch'])
            ->where('status', 'active');

        if ($event->batch_id) {
            $enrollmentsQuery->where('batch_id', $event->batch_id);
        } else {
            $enrollmentsQuery->whereHas('product', fn ($q) => $q->where('type', 'batch_class'));
        }

        $enrollments = $enrollmentsQuery->get()->unique('user_id')->values();
        $sent = 0;
        $invoicesCreated = 0;

        $batch = $event->batch;
        $scheduleItem = null;
        if ($batch && is_array($batch->tuition_schedule) && $event->spp_month_number) {
            $scheduleItem = collect($batch->tuition_schedule)
                ->firstWhere('month', (int) $event->spp_month_number);
        }

        foreach ($enrollments as $enrollment) {
            $user = $enrollment->user;
            if (! $user) {
                continue;
            }

            $invoice = null;
            if ($event->spp_month_number) {
                $invoice = BillingInvoice::where('enrollment_id', $enrollment->id)
                    ->where('month_number', (int) $event->spp_month_number)
                    ->first();

                if (! $invoice) {
                    $resolvedAmount = (float) ($scheduleItem['amount']
                        ?? $enrollment->batch?->effectiveMonthlyTuitionFee()
                        ?? $enrollment->product?->monthly_fee
                        ?? 0);

                    if ($resolvedAmount > 0) {
                        $invoice = BillingInvoice::create([
                            'invoice_number' => sprintf(
                                'INV-BP-%d-M%02d-%s',
                                $enrollment->id,
                                (int) $event->spp_month_number,
                                strtoupper(Str::random(4))
                            ),
                            'enrollment_id' => $enrollment->id,
                            'user_id' => $user->id,
                            'month_number' => (int) $event->spp_month_number,
                            'amount' => $resolvedAmount,
                            'due_date' => ($scheduleItem['due_date'] ?? $event->event_date?->toDateString() ?? now()->toDateString()),
                            'status' => 'unpaid',
                        ]);
                        $invoicesCreated++;
                    }
                } elseif ($invoice->status === 'paid') {
                    continue;
                }
            } else {
                $invoice = BillingInvoice::where('user_id', $user->id)
                    ->whereIn('status', ['unpaid', 'overdue'])
                    ->where('enrollment_id', $enrollment->id)
                    ->orderBy('due_date')
                    ->first();
            }

            $batchName = $enrollment->batch?->name ?? ($event->batch?->name ?? 'Program Intensive');
            $monthLabel = $event->spp_month_number ? "Bulan ke-{$event->spp_month_number}" : ($invoice ? "Bulan ke-{$invoice->month_number}" : 'Bulanan');
            $dueLabel = $event->event_date?->format('d M Y') ?? '-';

            if ($invoice) {
                $nominal = 'Rp ' . number_format((float) $invoice->amount, 0, ',', '.');
                $body = "Assalamu'alaikum {$user->name}, pengingat pembayaran Biaya Pendidikan {$monthLabel} ({$batchName}) sebesar {$nominal}. Jatuh tempo: {$dueLabel}.";
                $payUrl = route('billing.pay', $invoice);
            } else {
                $body = "Assalamu'alaikum {$user->name}, pengingat agenda {$event->title} ({$batchName}) pada tanggal {$dueLabel}." . (filled($event->description) ? ' ' . $event->description : '');
                $payUrl = url('/miqans/billing-invoices');
            }

            app(MiqansNotificationService::class)->sendSppReminder(
                miqansUser: $user,
                invoice: $invoice,
                customTitle: "🔔 {$event->title}",
                customBody: $body,
                actionUrl: $payUrl,
            );

            NotificationLog::create([
                'user_id' => $user->id,
                'channel' => 'in_app',
                'type' => 'academic_spp_calendar_' . $event->id,
                'recipient' => (string) ($user->email ?: $user->id),
                'subject' => $event->title,
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            $sent++;
        }

        $event->update(['notified_at' => now()]);

        return ['sent' => $sent, 'skipped' => false, 'invoices_created' => $invoicesCreated];
    }

    /**
     * Find and dispatch all due AcademicCalendarEvent Biaya Pendidikan reminders idempotently.
     *
     * @return array{events_processed: int, notifications_sent: int}
     */
    public function dispatchDueEvents(?Carbon $today = null): array
    {
        $dueEvents = AcademicCalendarEvent::with('batch')
            ->where('event_type', 'spp_reminder')
            ->where('auto_notify_in_app', true)
            ->whereNull('notified_at')
            ->orderBy('event_date')
            ->get()
            ->filter(fn (AcademicCalendarEvent $event): bool => $event->isDueForNotification($today));

        $eventsProcessed = 0;
        $notificationsSent = 0;

        foreach ($dueEvents as $event) {
            $result = $this->dispatchEvent($event, false);
            if (! $result['skipped']) {
                $eventsProcessed++;
                $notificationsSent += $result['sent'];
            }
        }

        return [
            'events_processed' => $eventsProcessed,
            'notifications_sent' => $notificationsSent,
        ];
    }
}
