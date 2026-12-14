<?php

namespace App\Filament\Pages;

use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\NotificationCampaign;
use App\Models\NotificationCampaignRecipient;
use App\Services\InternalLinkOptionsService;
use App\Services\Notifications\BillingNotificationService;
use App\Services\Notifications\PushCampaignService;
use App\Services\Notifications\SppEmailTemplateService;
use App\Services\Notifications\WebPushNotificationService;
use App\Services\Notifications\WhatsAppGatewayService;
use App\Support\AdminDateFilter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class BillingCountdownPage extends Page
{
    protected static ?string $slug = 'billing-countdown';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Push Notification';

    protected static ?string $title = 'Push Notification & Blasting Omnichannel';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.billing-countdown-page';

    public string $activeTab = 'dashboard'; // 'dashboard', 'email_builder', 'api_settings'

    // Date Picker & History Filters (Unified AdminDateFilter + legacy compatible)
    public string $datePreset = AdminDateFilter::PRESET_ALL;

    public int $dateFromMonth = 1;

    public int $dateFromYear = 2026;

    public int $dateToMonth = 1;

    public int $dateToYear = 2026;

    public ?string $dateUntil = null;

    public string $dateFilterMode = 'all'; // 'all', 'date', 'range', 'month'

    public ?string $specificDate = null;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?int $filterMonth = null;

    public ?int $filterYear = null;

    public string $categoryFilter = 'all';

    public string $searchCampaign = '';

    // Backward-compatible property for legacy tests
    public bool $alsoSendEmail = false;

    // Create Blasting Modal State
    public bool $showCreateModal = false;

    /** @var array<string, mixed> */
    public array $campaignForm = [
        'title' => '',
        'category' => 'promo_marketing',
        'audience_type' => 'batch_intensive',
        'batch_id' => '',
        'message_title' => '',
        'message_body' => "Assalamu'alaikum {nama},\n\n",
        'cta_label' => 'Buka Portal My MIQANS',
        'cta_link_mode' => 'internal',
        'cta_internal_url' => '/miqans',
        'cta_custom_url' => '',
        'channels' => ['in_app'],
        'send_admin_dm' => false,
        'spp_amount' => '',
    ];

    // Detail Analytics Modal State
    public ?int $detailCampaignId = null;

    public string $detailStatusFilter = 'all'; // 'all', 'read', 'unread', 'clicked'

    // Visual Email Builder State
    /** @var array<string, mixed> */
    public array $emailBuilder = [];

    // Channel API Settings State
    /** @var array<string, mixed> */
    public array $waConfig = [];

    /** @var array<string, mixed> */
    public array $webPushConfig = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'admin_internal', 'finance', 'marketing', 'ketua_protokoler'])
            || $user->can('View:BillingCountdownPage')
        );
    }

    public function mount(): void
    {
        $global = AdminDateFilter::current('billing-countdown');
        $this->datePreset = $global['preset'];
        $this->specificDate = now()->toDateString();
        $this->dateFrom = $global['start_date'] ?? now()->startOfMonth()->toDateString();
        $this->dateTo = $global['end_date'] ?? now()->toDateString();
        $this->dateUntil = $global['end_date'] ?? now()->toDateString();
        $this->filterMonth = (int) now()->month;
        $this->filterYear = (int) now()->year;
        $this->dateFromMonth = (int) now()->month;
        $this->dateFromYear = (int) now()->year;
        $this->dateToMonth = (int) now()->month;
        $this->dateToYear = (int) now()->year;

        $this->emailBuilder = app(SppEmailTemplateService::class)->getConfig();
        $this->waConfig = app(WhatsAppGatewayService::class)->getConfig();
        $this->webPushConfig = app(WebPushNotificationService::class)->getConfig();

        $firstBatch = Batch::orderByDesc('id')->first();
        if ($firstBatch) {
            $this->campaignForm['batch_id'] = (string) $firstBatch->id;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create_push_notif')
                ->label('+ Buat Push Notif')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('primary')
                ->action(fn () => $this->openCreateModal()),
        ];
    }

    public function openCreateModal(): void
    {
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
    }

    public function updatedCampaignFormCategory(mixed $value): void
    {
        if ($value === 'spp_reminder') {
            $this->campaignForm['send_admin_dm'] = true;
        }
    }

    public function sendCampaign(): void
    {
        $this->validate([
            'campaignForm.title' => ['required', 'string', 'max:200'],
            'campaignForm.category' => ['required', 'string'],
            'campaignForm.audience_type' => ['required', 'string'],
            'campaignForm.message_title' => ['required', 'string', 'max:200'],
            'campaignForm.message_body' => ['required', 'string', 'max:4000'],
            'campaignForm.channels' => ['required', 'array', 'min:1'],
        ], [
            'campaignForm.title.required' => 'Nama Blasting / Campaign wajib diisi.',
            'campaignForm.message_title.required' => 'Judul Notifikasi wajib diisi.',
            'campaignForm.message_body.required' => 'Isi Pesan wajib diisi.',
            'campaignForm.channels.required' => 'Pilih minimal satu channel pengiriman.',
        ]);

        $ctaUrl = ($this->campaignForm['cta_link_mode'] ?? 'internal') === 'custom'
            ? trim((string) ($this->campaignForm['cta_custom_url'] ?? ''))
            : trim((string) ($this->campaignForm['cta_internal_url'] ?? ''));

        $filter = [];
        if (in_array($this->campaignForm['audience_type'], ['batch_intensive', 'unpaid_spp'], true) && filled($this->campaignForm['batch_id'] ?? null)) {
            $filter['batch_id'] = (int) $this->campaignForm['batch_id'];
        }

        $campaign = app(PushCampaignService::class)->launchCampaign([
            'title' => $this->campaignForm['title'],
            'category' => $this->campaignForm['category'],
            'audience_type' => $this->campaignForm['audience_type'],
            'audience_filter' => $filter,
            'message_title' => $this->campaignForm['message_title'],
            'message_body' => $this->campaignForm['message_body'],
            'cta_label' => $this->campaignForm['cta_label'] ?? null,
            'cta_url' => filled($ctaUrl) ? $ctaUrl : null,
            'channels' => $this->campaignForm['channels'],
            'send_admin_dm' => (bool) ($this->campaignForm['send_admin_dm'] ?? ($this->campaignForm['category'] === 'spp_reminder')),
            'spp_amount' => filled($this->campaignForm['spp_amount'] ?? null) ? (float) $this->campaignForm['spp_amount'] : null,
        ], Auth::user());

        $this->showCreateModal = false;
        $this->campaignForm['title'] = '';
        $this->campaignForm['message_title'] = '';
        $this->campaignForm['message_body'] = "Assalamu'alaikum {nama},\n\n";
        $this->campaignForm['spp_amount'] = '';

        Notification::make()
            ->title("Blasting \"{$campaign->title}\" Berhasil Dikirim!")
            ->body("Target: {$campaign->total_recipients} penerima • Terkirim: {$campaign->sent_count}.")
            ->success()
            ->send();
    }

    public function openDetailModal(int $campaignId): void
    {
        $this->detailCampaignId = $campaignId;
        $this->detailStatusFilter = 'all';
    }

    public function closeDetailModal(): void
    {
        $this->detailCampaignId = null;
    }

    public function saveWhatsAppSettings(): void
    {
        app(WhatsAppGatewayService::class)->saveConfig($this->waConfig);

        Notification::make()
            ->title('Pengaturan API WhatsApp Pihak Ketiga berhasil disimpan!')
            ->success()
            ->send();
    }

    public function saveWebPushSettings(): void
    {
        app(WebPushNotificationService::class)->saveConfig($this->webPushConfig);

        Notification::make()
            ->title('Pengaturan Web Push (VAPID Keys) berhasil disimpan!')
            ->success()
            ->send();
    }

    public function addEmailBlock(string $type = 'paragraph'): void
    {
        $defaultText = match ($type) {
            'invoice_summary' => 'Ringkasan Tagihan / Info Penting',
            'cta_button' => 'Buka Tautan Sekarang',
            'info_note' => 'Catatan tambahan untuk {nama}.',
            default => "Assalamu'alaikum {nama}, {pesan}",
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
            ->title('Desain Email Builder berhasil disimpan!')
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

    /**
     * Backward-compatible single SPP invoice reminder helper.
     */
    public function sendSingleReminder(int $invoiceId): void
    {
        $invoice = BillingInvoice::with(['user', 'enrollment.product', 'enrollment.batch'])->find($invoiceId);
        if (! $invoice) {
            return;
        }

        app(BillingNotificationService::class)->sendBillingReminder(
            invoice: $invoice,
            type: 'billing_reminder_manual',
            sendEmail: $this->alsoSendEmail,
            sendInApp: true,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $query = NotificationCampaign::query()->orderByDesc('sent_at')->orderByDesc('id');

        $dateParams = [
            'from_month' => $this->dateFromMonth,
            'from_year' => $this->dateFromYear,
            'to_month' => $this->dateToMonth,
            'to_year' => $this->dateToYear,
            'date_from' => $this->dateFrom,
            'date_until' => $this->dateUntil ?? $this->dateTo,
        ];

        if ($this->datePreset !== AdminDateFilter::PRESET_ALL) {
            AdminDateFilter::applyToQuery($query, 'sent_at', $this->datePreset, $dateParams);
        } elseif (AdminDateFilter::isGlobalActive('billing-countdown')) {
            AdminDateFilter::applyCurrentToQuery($query, 'sent_at', false, 'billing-countdown');
        } elseif ($this->dateFilterMode === 'date' && filled($this->specificDate)) {
            $query->whereDate('sent_at', $this->specificDate);
        } elseif ($this->dateFilterMode === 'range' && filled($this->dateFrom) && filled($this->dateTo)) {
            $query->whereBetween('sent_at', [
                Carbon::parse($this->dateFrom)->startOfDay(),
                Carbon::parse($this->dateTo)->endOfDay(),
            ]);
        } elseif ($this->dateFilterMode === 'month' && filled($this->filterMonth) && filled($this->filterYear)) {
            $query->whereMonth('sent_at', (int) $this->filterMonth)
                ->whereYear('sent_at', (int) $this->filterYear);
        }

        // KPI follows the Date Picker filter
        $kpiCampaigns = (clone $query)->get();
        $totalCampaigns = $kpiCampaigns->count();
        $totalDelivered = (int) $kpiCampaigns->sum('sent_count');
        $totalRead = (int) $kpiCampaigns->sum('read_count');
        $totalClick = (int) $kpiCampaigns->sum('click_count');

        $kpi = [
            'total_campaigns' => $totalCampaigns,
            'total_delivered' => $totalDelivered,
            'total_read' => $totalRead,
            'read_rate' => $totalDelivered > 0 ? round(($totalRead / $totalDelivered) * 100, 1) : 0.0,
            'total_click' => $totalClick,
            'click_rate' => $totalDelivered > 0 ? round(($totalClick / $totalDelivered) * 100, 1) : 0.0,
        ];

        // History table filters
        if ($this->categoryFilter !== 'all') {
            $query->where('category', $this->categoryFilter);
        }
        $q = trim($this->searchCampaign);
        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('message_title', 'like', "%{$q}%");
            });
        }

        $campaigns = $query->limit(50)->get();

        // Real-time audience estimation for Create Modal
        $estimateFilter = [];
        if (in_array($this->campaignForm['audience_type'] ?? '', ['batch_intensive', 'unpaid_spp'], true) && filled($this->campaignForm['batch_id'] ?? null)) {
            $estimateFilter['batch_id'] = (int) $this->campaignForm['batch_id'];
        }
        $estimatedAudience = app(PushCampaignService::class)->resolveAudience(
            (string) ($this->campaignForm['audience_type'] ?? 'batch_intensive'),
            $estimateFilter
        );
        $estimatedRecipients = $estimatedAudience->count();
        $estimatedPreviewNames = $estimatedAudience->pluck('name')->filter()->take(5)->values()->all();

        // Detail Analytics Modal data
        $detailCampaign = null;
        $detailRecipients = collect();
        if ($this->detailCampaignId) {
            $detailCampaign = NotificationCampaign::find($this->detailCampaignId);
            if ($detailCampaign) {
                $recQuery = NotificationCampaignRecipient::where('campaign_id', $detailCampaign->id)
                    ->orderByDesc('clicked_at')
                    ->orderByDesc('read_at')
                    ->orderBy('recipient_name');

                if ($this->detailStatusFilter === 'read') {
                    $recQuery->whereNotNull('read_at');
                } elseif ($this->detailStatusFilter === 'unread') {
                    $recQuery->whereNull('read_at');
                } elseif ($this->detailStatusFilter === 'clicked') {
                    $recQuery->whereNotNull('clicked_at');
                }

                $detailRecipients = $recQuery->limit(200)->get();
            }
        }

        $emailService = app(SppEmailTemplateService::class);
        $previewHtml = $emailService->renderHtml(null, $this->emailBuilder);
        $previewSubject = $emailService->renderSubject(null, $this->emailBuilder);

        return [
            'kpi' => $kpi,
            'campaigns' => $campaigns,
            'batches' => Batch::with('product')->orderByDesc('id')->get(),
            'linkOptions' => app(InternalLinkOptionsService::class)->options(),
            'estimatedRecipients' => $estimatedRecipients,
            'estimatedPreviewNames' => $estimatedPreviewNames,
            'detailCampaign' => $detailCampaign,
            'detailRecipients' => $detailRecipients,
            'previewHtml' => $previewHtml,
            'previewSubject' => $previewSubject,
            'activeDateLabel' => AdminDateFilter::describe($this->datePreset, $dateParams),
        ];
    }
}
