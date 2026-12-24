<?php

namespace App\Services\Notifications;

use App\Models\BillingInvoice;
use App\Services\SiteSettingService;

class SppEmailTemplateService
{
    public const SETTING_KEY = 'spp_email_builder_config';

    /**
     * Default visual Email Builder configuration for SPP reminders.
     *
     * @return array<string, mixed>
     */
    public static function defaultConfig(): array
    {
        return [
            'subject' => '[My MIQANS] Pengingat Tagihan Biaya Pendidikan — {nomor_invoice}',
            'header_color' => '#061E3A',
            'button_color' => '#D4AF37',
            'show_logo' => true,
            'banner_title' => 'Pengingat Tagihan Biaya Pendidikan Bulanan',
            'footer_text' => "Terima kasih telah menjadi bagian dari Muslim Qur'anic Academy Aqsyanna (MIQA).",
            'blocks' => [
                [
                    'type' => 'paragraph',
                    'content' => "Assalamu'alaikum {nama_miqans}, semoga Allah senantiasa memberkahi aktivitas belajar Anda. Berikut informasi tagihan Biaya Pendidikan untuk program {program}.",
                ],
                [
                    'type' => 'invoice_summary',
                    'content' => 'Ringkasan Tagihan Biaya Pendidikan',
                ],
                [
                    'type' => 'cta_button',
                    'content' => 'Bayar Biaya Pendidikan Sekarang',
                ],
                [
                    'type' => 'info_note',
                    'content' => 'Abaikan pesan ini apabila Anda sudah melakukan pembayaran. Nomor Invoice: {nomor_invoice}.',
                ],
            ],
        ];
    }

    /**
     * Load saved Email Builder config merged with defaults.
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $defaults = self::defaultConfig();
        $raw = app(SiteSettingService::class)->get(self::SETTING_KEY);

        if (is_string($raw) && filled($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_merge($defaults, $decoded);
            }
        } elseif (is_array($raw)) {
            return array_merge($defaults, $raw);
        }

        return $defaults;
    }

    /**
     * Persist visual Email Builder config to site_settings.
     *
     * @param  array<string, mixed>  $config
     */
    public function saveConfig(array $config): void
    {
        $merged = array_merge(self::defaultConfig(), $config);
        $merged['show_logo'] = filter_var($merged['show_logo'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $merged['blocks'] = array_values(array_filter(
            is_array($merged['blocks'] ?? null) ? $merged['blocks'] : [],
            fn ($block): bool => is_array($block) && filled($block['type'] ?? null)
        ));

        app(SiteSettingService::class)->set(
            self::SETTING_KEY,
            json_encode($merged, JSON_UNESCAPED_UNICODE),
            'billing'
        );
    }

    /**
     * Resolve dynamic placeholders for an invoice (or sample preview data when null).
     *
     * @return array<string, string>
     */
    public function placeholdersForInvoice(?BillingInvoice $invoice = null): array
    {
        if (! $invoice) {
            return [
                '{nama_miqans}' => 'Ahmad Fulan',
                '{program}' => 'MIQA Intensive Batch 9',
                '{nominal}' => 'Rp 350.000',
                '{jatuh_tempo}' => now()->addDays(3)->format('d M Y'),
                '{nomor_invoice}' => 'INV-SPP-SAMPLE-001',
                '{link_bayar}' => url('/miqans/billing-invoices'),
            ];
        }

        $invoice->loadMissing(['user', 'enrollment.product', 'enrollment.batch']);

        $program = $invoice->enrollment?->product?->name ?? 'Program MIQA';
        if ($invoice->enrollment?->batch) {
            $program .= ' — ' . $invoice->enrollment->batch->name;
        }

        return [
            '{nama_miqans}' => $invoice->user?->name ?? 'Peserta MIQANS',
            '{program}' => $program,
            '{nominal}' => 'Rp ' . number_format((float) $invoice->amount, 0, ',', '.'),
            '{jatuh_tempo}' => $invoice->due_date?->format('d M Y') ?? '-',
            '{nomor_invoice}' => (string) $invoice->invoice_number,
            '{link_bayar}' => route('billing.pay', $invoice),
        ];
    }

    /**
     * Render email subject with replaced dynamic placeholders.
     *
     * @param  array<string, mixed>|null  $overrideConfig
     */
    public function renderSubject(?BillingInvoice $invoice = null, ?array $overrideConfig = null): string
    {
        $config = $overrideConfig ? array_merge(self::defaultConfig(), $overrideConfig) : $this->getConfig();
        $placeholders = $this->placeholdersForInvoice($invoice);

        return strtr((string) ($config['subject'] ?? self::defaultConfig()['subject']), $placeholders);
    }

    /**
     * Render campaign email HTML using the visual Email Builder styling with general placeholders:
     * {nama}, {judul}, {pesan}, {link_cta}, plus optional 1x1 open tracking pixel.
     */
    public function renderCampaignHtml(
        string $recipientName,
        string $title,
        string $body,
        ?string $ctaLabel = null,
        ?string $ctaUrl = null,
        ?string $trackingPixelUrl = null,
        ?array $overrideConfig = null
    ): string {
        $config = $overrideConfig ? array_merge(self::defaultConfig(), $overrideConfig) : $this->getConfig();
        $headerColor = e((string) ($config['header_color'] ?? '#061E3A'));
        $buttonColor = e((string) ($config['button_color'] ?? '#D4AF37'));
        $showLogo = filter_var($config['show_logo'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $footerText = e((string) ($config['footer_text'] ?? ''));
        $logoUrl = e(app(SiteSettingService::class)->logoWhiteUrl());

        $placeholders = [
            '{nama}' => $recipientName,
            '{nama_miqans}' => $recipientName,
            '{judul}' => $title,
            '{pesan}' => $body,
            '{link_cta}' => $ctaUrl ?: url('/miqans'),
        ];

        $resolvedTitle = e(strtr($title, $placeholders));
        $resolvedBody = nl2br(e(strtr($body, $placeholders)));
        $resolvedCtaLabel = filled($ctaLabel) ? e(strtr($ctaLabel, $placeholders)) : null;
        $resolvedCtaUrl = filled($ctaUrl) ? e($ctaUrl) : null;

        $logoHtml = $showLogo
            ? "<div style=\"margin-bottom:10px;\"><img src=\"{$logoUrl}\" alt=\"My MIQANS\" style=\"height:38px;max-width:180px;object-fit:contain;\"></div>"
            : '';

        $ctaHtml = ($resolvedCtaLabel && $resolvedCtaUrl)
            ? "<div style=\"text-align:center;margin:24px 0;\"><a href=\"{$resolvedCtaUrl}\" style=\"display:inline-block;padding:12px 26px;background:{$buttonColor};color:#041428;font-weight:800;font-size:14px;text-decoration:none;border-radius:10px;\">{$resolvedCtaLabel}</a></div>"
            : '';

        $pixelHtml = filled($trackingPixelUrl)
            ? '<img src="' . e($trackingPixelUrl) . '" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0;opacity:0;" />'
            : '';

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>
<body style="margin:0;padding:24px;background:#F1F5F9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
  <div style="max-width:600px;margin:0 auto;background:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #E2E8F0;">
    <div style="background:{$headerColor};padding:24px 28px;text-align:center;color:#FFFFFF;">
      {$logoHtml}
      <h1 style="margin:0;font-size:20px;line-height:1.35;color:#FFFFFF;">{$resolvedTitle}</h1>
    </div>
    <div style="padding:26px 28px;color:#1E293B;font-size:14px;line-height:1.7;">
      <p style="margin:0 0 14px 0;">{$resolvedBody}</p>
      {$ctaHtml}
    </div>
    <div style="background:#F8FAFC;padding:16px 24px;text-align:center;font-size:12px;color:#64748B;border-top:1px solid #E2E8F0;">
      {$footerText}
    </div>
  </div>
  {$pixelHtml}
</body>
</html>
HTML;
    }

    /**
     * Render complete inline-styled HTML email from modular blocks with replaced dynamic placeholders.
     *
     * @param  array<string, mixed>|null  $overrideConfig
     */
    public function renderHtml(?BillingInvoice $invoice = null, ?array $overrideConfig = null): string
    {
        $config = $overrideConfig ? array_merge(self::defaultConfig(), $overrideConfig) : $this->getConfig();
        $placeholders = $this->placeholdersForInvoice($invoice);

        $headerColor = e((string) ($config['header_color'] ?? '#061E3A'));
        $buttonColor = e((string) ($config['button_color'] ?? '#D4AF37'));
        $showLogo = filter_var($config['show_logo'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $bannerTitle = e(strtr((string) ($config['banner_title'] ?? 'Pengingat Tagihan SPP'), $placeholders));
        $footerText = e(strtr((string) ($config['footer_text'] ?? ''), $placeholders));
        $logoUrl = e(app(SiteSettingService::class)->logoWhiteUrl());
        $blocks = is_array($config['blocks'] ?? null) ? $config['blocks'] : self::defaultConfig()['blocks'];

        $blocksHtml = '';

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }
            $type = (string) ($block['type'] ?? 'paragraph');
            $rawContent = strtr((string) ($block['content'] ?? ''), $placeholders);

            if ($type === 'paragraph') {
                $blocksHtml .= '<p style="margin:0 0 16px 0;font-size:14px;line-height:1.65;color:#334155;">' . nl2br(e($rawContent)) . '</p>';
            } elseif ($type === 'invoice_summary') {
                $heading = e($rawContent ?: 'Ringkasan Tagihan SPP');
                $blocksHtml .= '<div style="margin:0 0 20px 0;padding:16px 18px;border-radius:12px;background:#F8FAFC;border:1px solid #E2E8F0;">'
                    . '<p style="margin:0 0 10px 0;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:0.05em;color:' . $headerColor . ';">' . $heading . '</p>'
                    . '<table width="100%" cellpadding="4" cellspacing="0" style="font-size:13px;color:#0F172A;border-collapse:collapse;">'
                    . '<tr><td style="color:#64748B;">No. Invoice</td><td align="right" style="font-weight:700;">' . e($placeholders['{nomor_invoice}']) . '</td></tr>'
                    . '<tr><td style="color:#64748B;">Program</td><td align="right" style="font-weight:700;">' . e($placeholders['{program}']) . '</td></tr>'
                    . '<tr><td style="color:#64748B;">Jatuh Tempo</td><td align="right" style="font-weight:700;">' . e($placeholders['{jatuh_tempo}']) . '</td></tr>'
                    . '<tr><td style="color:#64748B;padding-top:8px;border-top:1px solid #E2E8F0;">Nominal Tagihan</td><td align="right" style="padding-top:8px;border-top:1px solid #E2E8F0;font-size:16px;font-weight:800;color:' . $headerColor . ';">' . e($placeholders['{nominal}']) . '</td></tr>'
                    . '</table></div>';
            } elseif ($type === 'cta_button') {
                $btnLabel = e($rawContent ?: 'Bayar Sekarang');
                $payUrl = e($placeholders['{link_bayar}']);
                $blocksHtml .= '<div style="margin:22px 0;text-align:center;">'
                    . '<a href="' . $payUrl . '" style="display:inline-block;padding:13px 28px;border-radius:10px;background:' . $buttonColor . ';color:#041428;font-size:14px;font-weight:800;text-decoration:none;">' . $btnLabel . ' →</a>'
                    . '</div>';
            } elseif ($type === 'info_note') {
                $blocksHtml .= '<div style="margin:0 0 16px 0;padding:12px 15px;border-radius:10px;background:#FFFBEB;border-left:4px solid ' . $buttonColor . ';font-size:12px;line-height:1.6;color:#78350F;">'
                    . nl2br(e($rawContent))
                    . '</div>';
            }
        }

        $logoHtml = $showLogo
            ? '<img src="' . $logoUrl . '" alt="MIQA" style="height:44px;width:auto;margin-bottom:10px;display:inline-block;">'
            : '';

        return '<div style="max-width:600px;margin:0 auto;font-family:\'Plus Jakarta Sans\',Arial,sans-serif;background:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #E2E8F0;">'
            . '<div style="background:' . $headerColor . ';padding:24px 28px;text-align:center;border-bottom:4px solid ' . $buttonColor . ';">'
            . $logoHtml
            . '<h1 style="margin:0;font-size:20px;font-weight:800;color:#FFFFFF;">' . $bannerTitle . '</h1>'
            . '</div>'
            . '<div style="padding:26px 28px;">'
            . $blocksHtml
            . '</div>'
            . '<div style="background:#F8FAFC;padding:16px 28px;text-align:center;border-top:1px solid #E2E8F0;font-size:11px;color:#64748B;">'
            . $footerText
            . '</div>'
            . '</div>';
    }
}
