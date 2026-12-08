<?php

namespace App\Filament\Pages;

use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Product;
use App\Services\Billing\BulkBillingService;
use App\Services\Notifications\BillingNotificationService;
use App\Services\Notifications\SppEmailTemplateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class BillingCountdownPage extends Page
{
    protected static ?string $slug = 'billing-countdown';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Pengingat SPP';

    protected static ?string $title = 'Pengingat SPP (Notifikasi In-App & Email Builder)';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.billing-countdown-page';

    public string $activeTab = 'reminders';

    public string $countdownRange = 'lte_7';

    public ?string $productFilter = null;

    public ?string $batchFilter = null;

    public bool $alsoSendEmail = false;

    /**
     * Visual Email Builder state.
     *
     * @var array<string, mixed>
     */
    public array $emailBuilder = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'admin_internal', 'finance', 'ketua_protokoler'])
            || $user->can('View:BillingCountdownPage')
        );
    }

    public function mount(): void
    {
        $this->emailBuilder = app(SppEmailTemplateService::class)->getConfig();
    }

    public function addEmailBlock(string $type = 'paragraph'): void
    {
        $defaultText = match ($type) {
            'invoice_summary' => 'Ringkasan Tagihan SPP',
            'cta_button' => 'Bayar SPP Sekarang',
            'info_note' => 'Catatan tambahan untuk {nama_miqans}.',
            default => "Assalamu'alaikum {nama_miqans}, silakan selesaikan tagihan {nomor_invoice} sebesar {nominal}.",
        };

        $blocks = is_array($this->emailBuilder['blocks'] ?? null) ? $this->emailBuilder['blocks'] : [];
        $blocks[] = ['type' => $type, 'content' => $defaultText];
        $this->emailBuilder['blocks'] = array_values($blocks);
    }

    public function removeEmailBlock(int $index): void
    {
        $blocks = is_array($this->emailBuilder['blocks'] ?? null) ? $this->emailBuilder['blocks'] : [];
        unset($blocks[$index]);
        $this->emailBuilder['blocks'] = array_values($blocks);
    }

    public function moveEmailBlock(int $index, string $direction): void
    {
        $blocks = is_array($this->emailBuilder['blocks'] ?? null) ? $this->emailBuilder['blocks'] : [];
        $target = $direction === 'up' ? $index - 1 : $index + 1;
        if (! isset($blocks[$index]) || ! isset($blocks[$target])) {
            return;
        }
        $tmp = $blocks[$index];
        $blocks[$index] = $blocks[$target];
        $blocks[$target] = $tmp;
        $this->emailBuilder['blocks'] = array_values($blocks);
    }

    public function saveEmailBuilder(): void
    {
        app(SppEmailTemplateService::class)->saveConfig($this->emailBuilder);

        Notification::make()
            ->title('Desain Email Builder Pengingat SPP berhasil disimpan!')
            ->success()
            ->send();
    }

    public function resetEmailBuilder(): void
    {
        $this->emailBuilder = SppEmailTemplateService::defaultConfig();
        app(SppEmailTemplateService::class)->saveConfig($this->emailBuilder);

        Notification::make()
            ->title('Desain Email Builder dikembalikan ke template default MIQA.')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('send_all_h7_to_overdue')
                ->label('Kirim Pengingat Massal (H-7 s/d Overdue)')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('warning')
                ->modalHeading('Kirim Pengingat SPP Massal (H-7 s/d Overdue)')
                ->modalDescription('Sistem secara otomatis mengirim Notifikasi In-App ke lonceng & Dashboard portal /miqans masing-masing peserta. Aktifkan opsi di bawah jika ingin mengirim Email juga.')
                ->fillForm(fn (): array => ['send_email' => $this->alsoSendEmail])
                ->schema([
                    Toggle::make('send_email')
                        ->label('Kirim juga via Email (menggunakan desain Email Builder)')
                        ->default(false),
                ])
                ->action(function (array $data): void {
                    $sendEmail = (bool) ($data['send_email'] ?? false);

                    $result = app(BulkBillingService::class)->sendBulkUnpaidReminders(
                        productId: filled($this->productFilter) ? (int) $this->productFilter : null,
                        batchId: filled($this->batchFilter) ? (int) $this->batchFilter : null,
                        maxDaysUntilDue: 7,
                        sendEmail: $sendEmail,
                        sendInApp: true,
                    );

                    Notification::make()
                        ->title('Pengingat SPP Massal Selesai')
                        ->body("Total tagihan: {$result['total']} • Terkirim: {$result['sent']} (In-App" . ($sendEmail ? ' + Email' : '') . ") • Gagal: {$result['failed']}.")
                        ->success()
                        ->send();
                }),
        ];
    }

    /**
     * Send an immediate In-App (+ optional Email) reminder for a single invoice row.
     */
    public function sendSingleReminder(int $invoiceId): void
    {
        $invoice = BillingInvoice::with(['user', 'enrollment.product', 'enrollment.batch'])->find($invoiceId);

        if (! $invoice) {
            Notification::make()
                ->title('Tagihan tidak ditemukan.')
                ->danger()
                ->send();

            return;
        }

        $days = $invoice->daysUntilDue();
        $type = match (true) {
            $days < 0 => 'billing_reminder_hplus3',
            $days === 0 => 'billing_reminder_h0',
            $days <= 3 => 'billing_reminder_h3',
            $days <= 7 => 'billing_reminder_h7',
            default => 'billing_reminder_manual',
        };

        $log = app(BillingNotificationService::class)->sendBillingReminder(
            invoice: $invoice,
            type: $type,
            sendEmail: $this->alsoSendEmail,
            sendInApp: true,
        );

        if ($log->status === 'sent') {
            if ($type === 'billing_reminder_h7' && ! $invoice->reminded_h7_at) {
                $invoice->update(['reminded_h7_at' => now()]);
            } elseif ($type === 'billing_reminder_h3' && ! $invoice->reminded_h3_at) {
                $invoice->update(['reminded_h3_at' => now()]);
            } elseif ($type === 'billing_reminder_h0' && ! $invoice->reminded_h0_at) {
                $invoice->update(['reminded_h0_at' => now()]);
            } elseif ($type === 'billing_reminder_hplus3' && ! $invoice->reminded_hplus3_at) {
                $invoice->update(['reminded_hplus3_at' => now()]);
            }

            $channelsLabel = $this->alsoSendEmail ? 'In-App + Email' : 'In-App';

            Notification::make()
                ->title("Pengingat ({$channelsLabel}) terkirim ke {$invoice->user?->name} ({$invoice->invoice_number})")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title("Gagal mengirim pengingat untuk {$invoice->invoice_number}")
                ->danger()
                ->send();
        }
    }

    /**
     * @return Collection<int, BillingInvoice>
     */
    protected function baseUnpaidInvoices(): Collection
    {
        return BillingInvoice::with(['user', 'enrollment.product', 'enrollment.batch'])
            ->whereIn('status', ['unpaid', 'overdue'])
            ->when(filled($this->productFilter), fn ($q) => $q->whereHas(
                'enrollment',
                fn ($eq) => $eq->where('product_id', (int) $this->productFilter)
            ))
            ->when(filled($this->batchFilter), fn ($q) => $q->whereHas(
                'enrollment',
                fn ($eq) => $eq->where('batch_id', (int) $this->batchFilter)
            ))
            ->orderBy('due_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $today = Carbon::today();
        $allInvoices = $this->baseUnpaidInvoices();

        $summary = [
            'overdue' => 0,
            'h0' => 0,
            'h1_h3' => 0,
            'h4_h7' => 0,
        ];

        foreach ($allInvoices as $inv) {
            $meta = $inv->countdownMeta($today);
            if (isset($summary[$meta['bucket']])) {
                $summary[$meta['bucket']]++;
            }
        }

        $filteredInvoices = $allInvoices->filter(function (BillingInvoice $inv) use ($today): bool {
            $days = $inv->daysUntilDue($today);

            return match ($this->countdownRange) {
                'lte_7' => $days <= 7,
                'h4_h7' => $days >= 4 && $days <= 7,
                'h0_h3' => $days >= 0 && $days <= 3,
                'overdue' => $days < 0,
                default => true,
            };
        })->values();

        $templateService = app(SppEmailTemplateService::class);
        $sampleInvoice = $filteredInvoices->first();

        return [
            'summary' => $summary,
            'invoices' => $filteredInvoices,
            'today' => $today,
            'previewSubject' => $templateService->renderSubject($sampleInvoice, $this->emailBuilder),
            'previewHtml' => $templateService->renderHtml($sampleInvoice, $this->emailBuilder),
            'products' => Product::whereIn('type', ['batch_class', 'short_class'])
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
            'batches' => Batch::orderByDesc('id')
                ->pluck('name', 'id')
                ->all(),
            'rangeOptions' => [
                'lte_7' => 'Mendesak (≤ 7 Hari & Overdue)',
                'h4_h7' => 'H-7 s/d H-4',
                'h0_h3' => 'H-3 s/d Hari H',
                'overdue' => 'Khusus Overdue (Terlambat)',
                'all' => 'Semua Tagihan Belum Lunas',
            ],
        ];
    }
}
