<?php

namespace App\Services\Academic;

use App\Models\AcademicCalendarEvent;
use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\NotificationLog;
use Filament\Actions\Action as FilamentNotificationAction;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class AcademicSppReminderService
{
    /**
     * Dispatch pure In-App SPP reminders for a single AcademicCalendarEvent (NO email blasting).
     *
     * @return array{sent: int, skipped: bool}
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

        foreach ($enrollments as $enrollment) {
            $user = $enrollment->user;
            if (! $user) {
                continue;
            }

            // Look up active unpaid/overdue invoice for this user/enrollment
            $invoiceQuery = BillingInvoice::where('user_id', $user->id)
                ->whereIn('status', ['unpaid', 'overdue'])
                ->where('enrollment_id', $enrollment->id);

            if ($event->spp_month_number) {
                $matched = (clone $invoiceQuery)->where('month_number', $event->spp_month_number)->first();
                $invoice = $matched ?: $invoiceQuery->orderBy('due_date')->first();
            } else {
                $invoice = $invoiceQuery->orderBy('due_date')->first();
            }

            $batchName = $enrollment->batch?->name ?? ($event->batch?->name ?? 'Program Intensive');
            $monthLabel = $event->spp_month_number ? "Bulan ke-{$event->spp_month_number}" : ($invoice ? "Bulan ke-{$invoice->month_number}" : 'Bulanan');
            $dueLabel = $event->event_date?->format('d M Y') ?? '-';

            if ($invoice) {
                $nominal = 'Rp ' . number_format((float) $invoice->amount, 0, ',', '.');
                $body = "Assalamu'alaikum {$user->name}, pengingat pembayaran SPP {$monthLabel} ({$batchName}) sebesar {$nominal}. Jadwal jatuh tempo: {$dueLabel}.";
                $payUrl = route('billing.pay', $invoice);
            } else {
                $body = "Assalamu'alaikum {$user->name}, pengingat agenda {$event->title} ({$batchName}) pada tanggal {$dueLabel}." . (filled($event->description) ? ' ' . $event->description : '');
                $payUrl = url('/miqans/billing-invoices');
            }

            if (Schema::hasTable('notifications')) {
                FilamentNotification::make()
                    ->title("🔔 {$event->title}")
                    ->body($body)
                    ->warning()
                    ->actions([
                        FilamentNotificationAction::make('pay_spp_now')
                            ->label('Bayar Sekarang')
                            ->url($payUrl)
                            ->markAsRead(),
                    ])
                    ->sendToDatabase($user);
            }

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

        return ['sent' => $sent, 'skipped' => false];
    }

    /**
     * Find and dispatch all due AcademicCalendarEvent SPP reminders idempotently.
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
