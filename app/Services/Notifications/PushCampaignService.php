<?php

namespace App\Services\Notifications;

use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\Lead;
use App\Models\NotificationCampaign;
use App\Models\NotificationCampaignRecipient;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\MiqansNotificationService;
use Filament\Actions\Action as FilamentNotificationAction;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class PushCampaignService
{
    public function __construct(
        protected SppEmailTemplateService $emailTemplateService,
        protected WhatsAppGatewayService $whatsAppGateway,
        protected WebPushNotificationService $webPushService,
    ) {}

    /**
     * Resolve deduplicated target recipients for the selected audience segment (anti-spam).
     *
     * @param  array<string, mixed>  $filter
     * @return Collection<int, array{user: ?User, user_id: ?int, name: string, email: ?string, phone: ?string}>
     */
    public function resolveAudience(string $audienceType, array $filter = []): Collection
    {
        $batchId = filled($filter['batch_id'] ?? null) ? (int) $filter['batch_id'] : null;

        if ($audienceType === 'leads') {
            return Lead::query()
                ->orderByDesc('id')
                ->get()
                ->unique(fn (Lead $l) => strtolower((string) ($l->email ?: ($l->phone ?: $l->id))))
                ->map(fn (Lead $l): array => [
                    'user' => null,
                    'user_id' => null,
                    'name' => $l->name,
                    'email' => $l->email,
                    'phone' => $l->phone,
                ])
                ->values();
        }

        $users = match ($audienceType) {
            'batch_intensive' => $batchId
                ? User::whereIn('id', Enrollment::where('batch_id', $batchId)->pluck('user_id'))->get()
                : collect(),

            'all_intensive' => User::whereIn(
                'id',
                Enrollment::whereHas('product', fn ($q) => $q->where('type', 'batch_class'))->pluck('user_id')
            )->get(),

            'short_class' => User::whereIn(
                'id',
                Enrollment::whereHas('product', fn ($q) => $q->where('type', 'short_class'))->pluck('user_id')
            )->get(),

            'digital_buyers' => User::whereIn(
                'id',
                Enrollment::whereHas('product', fn ($q) => $q->where('type', 'digital_product'))->pluck('user_id')
            )->get(),

            'unpaid_spp' => User::whereIn(
                'id',
                BillingInvoice::whereIn('status', ['unpaid', 'overdue'])
                    ->when($batchId, fn ($q) => $q->whereHas('enrollment', fn ($eq) => $eq->where('batch_id', $batchId)))
                    ->pluck('user_id')
            )->get(),

            'alumni' => User::whereHas('alumniProfile')->get(),

            'creators' => User::where(function ($q): void {
                $q->whereHas('roles', fn ($rq) => $rq->where('name', 'creator'))
                    ->orWhereNotNull('creator_status');
            })->get(),

            'affiliates' => User::where(function ($q): void {
                $q->where(function ($sub): void {
                    $sub->whereNotNull('affiliate_code')->where('affiliate_code', '!=', '');
                })->orWhereNotNull('affiliate_status');
            })->get(),

            default => collect(),
        };

        return $users
            ->unique('id')
            ->map(fn (User $u): array => [
                'user' => $u,
                'user_id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
            ])
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    public function estimateAudienceCount(string $audienceType, array $filter = []): int
    {
        return $this->resolveAudience($audienceType, $filter)->count();
    }

    /**
     * Create and immediately dispatch an omnichannel push notification campaign.
     *
     * @param  array<string, mixed>  $data
     */
    public function launchCampaign(array $data, ?User $creator = null): NotificationCampaign
    {
        $audienceType = (string) ($data['audience_type'] ?? 'all_intensive');
        $filter = is_array($data['audience_filter'] ?? null) ? $data['audience_filter'] : [];

        if (filled($filter['batch_id'] ?? null) && empty($filter['batch_name'])) {
            $batch = Batch::find((int) $filter['batch_id']);
            if ($batch) {
                $filter['batch_name'] = $batch->name;
            }
        }

        $channels = array_values(array_unique(array_filter((array) ($data['channels'] ?? ['in_app']))));
        if ($channels === []) {
            $channels = ['in_app'];
        }

        $category = (string) ($data['category'] ?? 'general');
        $sendAdminDm = (bool) ($data['send_admin_dm'] ?? ($category === 'spp_reminder'));
        $overrideSppAmount = filled($data['spp_amount'] ?? null) ? (float) $data['spp_amount'] : null;

        $recipients = $this->resolveAudience($audienceType, $filter);

        $campaign = NotificationCampaign::create([
            'title' => trim((string) ($data['title'] ?? 'Push Notifikasi')),
            'category' => $category,
            'audience_type' => $audienceType,
            'audience_filter' => $filter !== [] ? $filter : null,
            'message_title' => trim((string) ($data['message_title'] ?? $data['title'] ?? 'Informasi My MIQANS')),
            'message_body' => trim((string) ($data['message_body'] ?? '')),
            'cta_label' => filled($data['cta_label'] ?? null) ? trim((string) $data['cta_label']) : null,
            'cta_url' => filled($data['cta_url'] ?? null) ? trim((string) $data['cta_url']) : null,
            'channels' => $channels,
            'total_recipients' => $recipients->count(),
            'sent_count' => 0,
            'read_count' => 0,
            'click_count' => 0,
            'created_by' => $creator?->id,
            'sent_at' => now(),
        ]);

        $sentCount = 0;

        foreach ($recipients as $target) {
            $token = Str::random(40);
            $personalizedTitle = str_replace(['{nama}', '{nama_miqans}'], $target['name'], $campaign->message_title);
            $personalizedBody = str_replace(['{nama}', '{nama_miqans}'], $target['name'], $campaign->message_body);

            $clickUrl = route('notifications.track.click', ['token' => $token]);
            $openPixelUrl = route('notifications.track.open', ['token' => $token]);

            $recipientRecord = NotificationCampaignRecipient::create([
                'campaign_id' => $campaign->id,
                'user_id' => $target['user_id'],
                'recipient_name' => $target['name'],
                'recipient_email' => $target['email'],
                'recipient_phone' => $target['phone'],
                'tracking_token' => $token,
                'channel_statuses' => [],
                'delivered_at' => null,
            ]);

            $channelStatuses = [];
            $delivered = false;

            // 1. In-App Notification (My MIQANS Portal Bell + Admin MIQA Personal DM)
            if (in_array('in_app', $channels, true)) {
                if ($target['user'] && Schema::hasTable('notifications')) {
                    try {
                        if ($campaign->category === 'spp_reminder') {
                            $unpaidInvoice = BillingInvoice::where('user_id', $target['user']->id)
                                ->whereIn('status', ['unpaid', 'overdue'])
                                ->orderBy('due_date')
                                ->first();

                            app(MiqansNotificationService::class)->sendSppReminder(
                                miqansUser: $target['user'],
                                invoice: $unpaidInvoice,
                                customTitle: $personalizedTitle,
                                customBody: $personalizedBody,
                                sender: $creator,
                                actionUrl: $clickUrl,
                                overrideAmount: $overrideSppAmount,
                                campaignRecipientId: $recipientRecord->id,
                            );

                            $channelStatuses['in_app'] = ['status' => 'sent', 'note' => 'Terkirim ke In-App & Pesan Pribadi Admin MIQA'];
                        } else {
                            $notif = FilamentNotification::make()
                                ->title($personalizedTitle)
                                ->body($personalizedBody)
                                ->info();

                            $actionLabel = filled($campaign->cta_label) ? $campaign->cta_label : 'Buka & Tandai Dibaca';
                            $notif->actions([
                                FilamentNotificationAction::make('open_cta')
                                    ->label($actionLabel)
                                    ->url($clickUrl)
                                    ->markAsRead(),
                            ]);

                            $target['user']->notifyNow($notif->toDatabase(), ['database']);

                            if ($sendAdminDm) {
                                $cleanTitle = trim(str_replace('*', '', $personalizedTitle));
                                $cleanBody = trim(str_replace('*', '', $personalizedBody));
                                $cardPayload = [
                                    'type' => $campaign->category,
                                    'badge' => 'INFO RESMI MIQA',
                                    'title' => $cleanTitle,
                                    'body' => $cleanBody,
                                    'amount' => $overrideSppAmount && $overrideSppAmount > 0 ? $overrideSppAmount : null,
                                    'cta_label' => filled($campaign->cta_label) ? $campaign->cta_label : 'Buka Portal My MIQANS',
                                    'cta_url' => $clickUrl,
                                    'campaign_recipient_id' => $recipientRecord->id,
                                ];

                                app(MiqansNotificationService::class)->sendAdminDmMessage(
                                    $target['user'],
                                    "{$cleanTitle}\n{$cleanBody}",
                                    $creator,
                                    $cardPayload
                                );
                                $channelStatuses['in_app'] = ['status' => 'sent', 'note' => 'Terkirim ke In-App & Pesan Pribadi Admin MIQA'];
                            } else {
                                $channelStatuses['in_app'] = ['status' => 'sent', 'note' => 'Terkirim ke In-App My MIQANS'];
                            }
                        }

                        $delivered = true;

                        NotificationLog::create([
                            'user_id' => $target['user_id'],
                            'channel' => 'in_app',
                            'type' => 'campaign_' . $campaign->id,
                            'recipient' => (string) ($target['email'] ?: $target['user_id']),
                            'subject' => $personalizedTitle,
                            'status' => 'sent',
                            'sent_at' => now(),
                        ]);
                    } catch (Throwable $e) {
                        report($e);
                        $channelStatuses['in_app'] = ['status' => 'failed', 'note' => 'Gagal kirim In-App: ' . mb_substr($e->getMessage(), 0, 100)];
                    }
                } else {
                    $channelStatuses['in_app'] = ['status' => 'skipped', 'note' => 'Penerima belum memiliki akun portal'];
                }
            } elseif ($sendAdminDm && $target['user']) {
                try {
                    $cleanTitle = trim(str_replace('*', '', $personalizedTitle));
                    $cleanBody = trim(str_replace('*', '', $personalizedBody));
                    $cardPayload = [
                        'type' => $campaign->category,
                        'badge' => $campaign->category === 'spp_reminder' ? 'PENGINGAT BIAYA PENDIDIKAN' : 'INFO RESMI MIQA',
                        'title' => $cleanTitle,
                        'body' => $cleanBody,
                        'amount' => $overrideSppAmount && $overrideSppAmount > 0 ? $overrideSppAmount : null,
                        'cta_label' => filled($campaign->cta_label) ? $campaign->cta_label : 'Buka Portal My MIQANS',
                        'cta_url' => $clickUrl,
                        'campaign_recipient_id' => $recipientRecord->id,
                    ];
                    app(MiqansNotificationService::class)->sendAdminDmMessage(
                        $target['user'],
                        "{$cleanTitle}\n{$cleanBody}",
                        $creator,
                        $cardPayload
                    );
                    $channelStatuses['admin_dm'] = ['status' => 'sent', 'note' => 'Terkirim ke Pesan Pribadi Admin MIQA'];
                    $delivered = true;
                } catch (Throwable $e) {
                    report($e);
                    $channelStatuses['admin_dm'] = ['status' => 'failed', 'note' => 'Gagal kirim DM Admin'];
                }
            }

            // 2. Web Push (Smartphone / Browser PWA)
            if (in_array('web_push', $channels, true)) {
                $wpResult = $this->webPushService->sendToUser($target['user'], $personalizedTitle, $personalizedBody, $clickUrl);
                $channelStatuses['web_push'] = $wpResult;
                if ($wpResult['status'] === 'sent') {
                    $delivered = true;
                }
            }

            // 3. Email (Visual Email Builder + Tracking Pixel & Tracked CTA)
            if (in_array('email', $channels, true)) {
                if (filled($target['email'])) {
                    try {
                        $html = $this->emailTemplateService->renderCampaignHtml(
                            recipientName: $target['name'],
                            title: $personalizedTitle,
                            body: $personalizedBody,
                            ctaLabel: $campaign->cta_label ?: 'Lihat Selengkapnya',
                            ctaUrl: $clickUrl,
                            trackingPixelUrl: $openPixelUrl,
                        );

                        Mail::html($html, function ($mail) use ($target, $personalizedTitle): void {
                            $mail->to($target['email'], $target['name'])
                                ->subject($personalizedTitle);
                        });

                        $channelStatuses['email'] = ['status' => 'sent', 'note' => 'Terkirim ke ' . $target['email']];
                        $delivered = true;
                    } catch (Throwable $e) {
                        $channelStatuses['email'] = ['status' => 'failed', 'note' => 'Gagal kirim email: ' . mb_substr($e->getMessage(), 0, 100)];
                    }
                } else {
                    $channelStatuses['email'] = ['status' => 'skipped', 'note' => 'Email tidak tersedia'];
                }
            }

            // 4. WhatsApp (Third-party API — never fails the campaign if not configured)
            if (in_array('whatsapp', $channels, true)) {
                $waText = "*{$personalizedTitle}*\n\n{$personalizedBody}" . (filled($campaign->cta_url) ? "\n\n{$clickUrl}" : '');
                $waResult = $this->whatsAppGateway->send($target['phone'], $waText);
                $channelStatuses['whatsapp'] = $waResult;
                if ($waResult['status'] === 'sent') {
                    $delivered = true;
                }
            }

            $recipientRecord->update([
                'channel_statuses' => $channelStatuses,
                'delivered_at' => $delivered ? now() : null,
            ]);

            if ($delivered) {
                $sentCount++;
            }
        }

        $campaign->update([
            'sent_count' => $sentCount,
            'sent_at' => now(),
        ]);

        return $campaign->fresh();
    }
}
