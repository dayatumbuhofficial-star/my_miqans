<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

class BillingInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'enrollment_id',
        'user_id',
        'month_number',
        'amount',
        'due_date',
        'status',
        'reminded_h7_at',
        'reminded_h3_at',
        'reminded_h0_at',
        'reminded_hplus3_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'month_number' => 'integer',
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'reminded_h7_at' => 'datetime',
            'reminded_h3_at' => 'datetime',
            'reminded_h0_at' => 'datetime',
            'reminded_hplus3_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentTransactions(): MorphMany
    {
        return $this->morphMany(PaymentTransaction::class, 'payable');
    }

    public function latestPaymentTransaction(): MorphOne
    {
        return $this->morphOne(PaymentTransaction::class, 'payable')->latestOfMany();
    }

    /**
     * Signed integer days until due date (+7 = H-7, 0 = Hari H, -3 = Telat 3 Hari).
     */
    public function daysUntilDue(?Carbon $referenceDate = null): int
    {
        if (! $this->due_date) {
            return 0;
        }

        $ref = ($referenceDate ? $referenceDate->copy() : Carbon::today())->startOfDay();
        $due = $this->due_date->copy()->startOfDay();

        return (int) $ref->diffInDays($due, false);
    }

    /**
     * Real-time countdown badge metadata with progressive color coding (Blue -> Yellow -> Orange -> Red).
     *
     * @return array{days: int, label: string, bucket: string, badge_classes: string}
     */
    public function countdownMeta(?Carbon $referenceDate = null): array
    {
        $days = $this->daysUntilDue($referenceDate);

        if ($days < 0) {
            $late = abs($days);

            return [
                'days' => $days,
                'label' => "Telat {$late} Hari",
                'bucket' => 'overdue',
                'badge_classes' => 'bg-rose-100 text-rose-800 border border-rose-300 dark:bg-rose-500/20 dark:text-rose-200',
            ];
        }

        if ($days === 0) {
            return [
                'days' => 0,
                'label' => 'HARI H',
                'bucket' => 'h0',
                'badge_classes' => 'bg-red-100 text-red-800 border border-red-300 dark:bg-red-500/20 dark:text-red-200',
            ];
        }

        if ($days <= 3) {
            return [
                'days' => $days,
                'label' => "H-{$days}",
                'bucket' => 'h1_h3',
                'badge_classes' => 'bg-orange-100 text-orange-800 border border-orange-300 dark:bg-orange-500/20 dark:text-orange-200',
            ];
        }

        if ($days <= 5) {
            return [
                'days' => $days,
                'label' => "H-{$days}",
                'bucket' => 'h4_h7',
                'badge_classes' => 'bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-500/20 dark:text-amber-200',
            ];
        }

        if ($days <= 7) {
            return [
                'days' => $days,
                'label' => "H-{$days}",
                'bucket' => 'h4_h7',
                'badge_classes' => 'bg-sky-100 text-sky-800 border border-sky-300 dark:bg-sky-500/20 dark:text-sky-200',
            ];
        }

        return [
            'days' => $days,
            'label' => "H-{$days}",
            'bucket' => 'upcoming',
            'badge_classes' => 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-white/10 dark:text-slate-200',
        ];
    }

    /**
     * Build a ready-to-send WhatsApp reminder link (wa.me) if student phone is filled.
     */
    public function whatsappReminderUrl(): ?string
    {
        $rawPhone = (string) ($this->user?->phone ?? '');
        $digits = preg_replace('/\D+/', '', $rawPhone);

        if (blank($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }

        $studentName = $this->user?->name ?? 'Sahabat MIQANS';
        $programName = $this->enrollment?->product?->name ?? 'Program MIQA';
        $batchName = $this->enrollment?->batch?->name ? " ({$this->enrollment->batch->name})" : '';
        $amountFormatted = 'Rp ' . number_format((float) $this->amount, 0, ',', '.');
        $dueFormatted = $this->due_date?->format('d M Y') ?? '-';
        $payUrl = url("/billing/{$this->id}/pay");

        $message = "Assalamu'alaikum {$studentName}, kami mengingatkan tagihan Biaya Pendidikan Bulan ke-{$this->month_number} untuk {$programName}{$batchName} sebesar {$amountFormatted} (Invoice #{$this->invoice_number}) dengan jatuh tempo {$dueFormatted}. Silakan lakukan pembayaran melalui tautan berikut: {$payUrl}. Terima kasih.";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    /**
     * Latest reminder stage label recorded on this invoice.
     */
    public function latestReminderLabel(): string
    {
        if ($this->reminded_hplus3_at) {
            return 'H+3 (' . $this->reminded_hplus3_at->format('d M H:i') . ')';
        }
        if ($this->reminded_h0_at) {
            return 'Hari H (' . $this->reminded_h0_at->format('d M H:i') . ')';
        }
        if ($this->reminded_h3_at) {
            return 'H-3 (' . $this->reminded_h3_at->format('d M H:i') . ')';
        }
        if ($this->reminded_h7_at) {
            return 'H-7 (' . $this->reminded_h7_at->format('d M H:i') . ')';
        }

        return 'Belum diingatkan';
    }
}
