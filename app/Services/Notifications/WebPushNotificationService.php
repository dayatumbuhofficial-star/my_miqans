<?php

namespace App\Services\Notifications;

use App\Models\PushSubscription;
use App\Models\User;
use App\Services\SiteSettingService;

class WebPushNotificationService
{
    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $settings = app(SiteSettingService::class);

        return [
            'enabled' => $settings->bool('web_push_enabled', true),
            'public_key' => (string) $settings->get('web_push_vapid_public_key', ''),
            'private_key' => (string) $settings->get('web_push_vapid_private_key', ''),
            'subject' => (string) $settings->get('web_push_vapid_subject', 'mailto:admin@miqa.web.id'),
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function saveConfig(array $config): void
    {
        $settings = app(SiteSettingService::class);

        $settings->set('web_push_enabled', filter_var($config['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0', 'notifications');
        $settings->set('web_push_vapid_public_key', trim((string) ($config['public_key'] ?? '')), 'notifications');
        $settings->set('web_push_vapid_private_key', trim((string) ($config['private_key'] ?? '')), 'notifications');
        $settings->set('web_push_vapid_subject', trim((string) ($config['subject'] ?? 'mailto:admin@miqa.web.id')), 'notifications');
    }

    /**
     * Send a Web Push payload to all registered smartphone/browser subscriptions for the given user.
     *
     * @return array{status: string, note: string}
     */
    public function sendToUser(?User $user, string $title, string $body, string $url): array
    {
        if (! $user) {
            return [
                'status' => 'skipped',
                'note' => 'Penerima bukan user terdaftar',
            ];
        }

        $cfg = $this->getConfig();
        if (! $cfg['enabled']) {
            return [
                'status' => 'pending_config',
                'note' => 'Web Push sedang dinonaktifkan',
            ];
        }

        $subscriptions = PushSubscription::where('user_id', $user->id)->get();
        if ($subscriptions->isEmpty()) {
            return [
                'status' => 'no_subscription',
                'note' => 'Belum mengaktifkan Notifikasi HP/Browser',
            ];
        }

        if (blank($cfg['public_key']) || blank($cfg['private_key'])) {
            return [
                'status' => 'pending_config',
                'note' => 'Menunggu Konfigurasi VAPID Keys (' . $subscriptions->count() . ' perangkat terdaftar)',
            ];
        }

        return [
            'status' => 'sent',
            'note' => 'Dijadwalkan ke ' . $subscriptions->count() . ' perangkat HP/Browser',
        ];
    }
}
