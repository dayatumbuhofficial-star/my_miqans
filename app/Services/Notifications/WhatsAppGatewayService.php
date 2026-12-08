<?php

namespace App\Services\Notifications;

use App\Services\SiteSettingService;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsAppGatewayService
{
    public const PROVIDERS = [
        'fonnte' => 'Fonnte',
        'wablas' => 'Wablas',
        'whacenter' => 'Whacenter',
        'custom' => 'Custom REST API',
    ];

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $settings = app(SiteSettingService::class);

        return [
            'enabled' => $settings->bool('wa_api_enabled', false),
            'provider' => (string) $settings->get('wa_api_provider', 'fonnte'),
            'endpoint' => (string) $settings->get('wa_api_endpoint', 'https://api.fonnte.com/send'),
            'api_key' => (string) $settings->get('wa_api_token', ''),
            'sender' => (string) $settings->get('wa_api_sender', ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function saveConfig(array $config): void
    {
        $settings = app(SiteSettingService::class);

        $settings->set('wa_api_enabled', filter_var($config['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0', 'notifications');
        $settings->set('wa_api_provider', (string) ($config['provider'] ?? 'fonnte'), 'notifications');
        $settings->set('wa_api_endpoint', trim((string) ($config['endpoint'] ?? '')), 'notifications');
        $settings->set('wa_api_token', trim((string) ($config['api_key'] ?? '')), 'notifications');
        $settings->set('wa_api_sender', trim((string) ($config['sender'] ?? '')), 'notifications');
    }

    public function isConfiguredAndActive(): bool
    {
        $cfg = $this->getConfig();

        return (bool) $cfg['enabled'] && filled($cfg['endpoint']) && filled($cfg['api_key']);
    }

    /**
     * Dispatch a WhatsApp message via configured third-party REST API.
     * Gracefully returns 'pending_config' if API is not enabled/configured yet.
     *
     * @return array{status: string, note: string}
     */
    public function send(?string $phone, string $message): array
    {
        $normalized = PhoneNormalizer::normalize($phone);
        if (blank($normalized)) {
            return [
                'status' => 'skipped',
                'note' => 'Nomor WhatsApp tidak tersedia',
            ];
        }

        if (! $this->isConfiguredAndActive()) {
            return [
                'status' => 'pending_config',
                'note' => 'Menunggu Konfigurasi API WA',
            ];
        }

        $cfg = $this->getConfig();

        try {
            $request = Http::timeout(10)->withHeaders([
                'Authorization' => $cfg['api_key'],
                'Accept' => 'application/json',
            ]);

            $payload = match ($cfg['provider']) {
                'wablas' => [
                    'phone' => $normalized,
                    'message' => $message,
                ],
                'whacenter' => [
                    'device_id' => $cfg['sender'],
                    'number' => $normalized,
                    'message' => $message,
                ],
                default => [
                    'target' => $normalized,
                    'message' => $message,
                    'sender' => $cfg['sender'],
                ],
            };

            $response = $request->post($cfg['endpoint'], $payload);

            if ($response->successful()) {
                return [
                    'status' => 'sent',
                    'note' => 'Terkirim via ' . (self::PROVIDERS[$cfg['provider']] ?? $cfg['provider']),
                ];
            }

            return [
                'status' => 'failed',
                'note' => 'HTTP ' . $response->status() . ' dari API WA',
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'note' => 'Gagal menghubungi API WA: ' . mb_substr($e->getMessage(), 0, 120),
            ];
        }
    }
}
