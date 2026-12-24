<?php

namespace App\Filament\Pages\Auth;

use App\Services\SiteSettingService;
use Filament\Auth\Pages\Login;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;

class AdminLogin extends Login
{
    protected static string $layout = 'filament-panels::components.layout.base';

    protected string $view = 'filament.pages.auth.admin-login';

    public function getHeading(): string|Htmlable|null
    {
        return (string) (app(SiteSettingService::class)->get('admin_login_form_title') ?: 'Panel Internal MIQA');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return (string) (app(SiteSettingService::class)->get('admin_login_form_subtitle') ?: 'Masuk menggunakan akun staf internal yang terdaftar.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $settings = app(SiteSettingService::class);

        $rawSlides = $settings->array('admin_login_slides', SiteSettingService::defaultAdminLoginSlides());
        if ($rawSlides === []) {
            $rawSlides = SiteSettingService::defaultAdminLoginSlides();
        }

        $fallbackGradients = [
            'radial-gradient(circle at 20% 20%, rgba(212, 175, 55, 0.28) 0%, transparent 50%), linear-gradient(135deg, #041428 0%, #061E3A 55%, #0A2E57 100%)',
            'radial-gradient(circle at 80% 25%, rgba(16, 185, 129, 0.22) 0%, transparent 50%), linear-gradient(135deg, #041428 0%, #08264A 60%, #061E3A 100%)',
            'radial-gradient(circle at 50% 80%, rgba(212, 175, 55, 0.24) 0%, transparent 55%), linear-gradient(135deg, #030F1F 0%, #061E3A 50%, #0D3564 100%)',
        ];

        $slides = [];
        foreach (array_values($rawSlides) as $idx => $slide) {
            if (! is_array($slide)) {
                continue;
            }
            $imgPath = $slide['image'] ?? null;
            if (is_array($imgPath)) {
                $imgPath = reset($imgPath) ?: null;
            }

            $imageUrl = null;
            if (is_string($imgPath) && filled($imgPath)) {
                $imageUrl = (str_starts_with($imgPath, 'http://') || str_starts_with($imgPath, 'https://'))
                    ? $imgPath
                    : Storage::disk('public')->url(ltrim($imgPath, '/'));
            }

            $slides[] = [
                'image_url' => $imageUrl,
                'badge' => (string) ($slide['badge'] ?? ''),
                'title' => (string) ($slide['title'] ?? ''),
                'description' => (string) ($slide['description'] ?? ''),
                'gradient' => $fallbackGradients[$idx % count($fallbackGradients)],
            ];
        }

        if ($slides === []) {
            $slides = array_map(
                fn (array $s, int $i): array => [
                    'image_url' => null,
                    'badge' => $s['badge'],
                    'title' => $s['title'],
                    'description' => $s['description'],
                    'gradient' => $fallbackGradients[$i % count($fallbackGradients)],
                ],
                SiteSettingService::defaultAdminLoginSlides(),
                array_keys(SiteSettingService::defaultAdminLoginSlides())
            );
        }

        $intervalSec = max(3, min(15, (int) $settings->get('admin_login_slide_interval', 6)));

        return [
            'brandName' => (string) ($settings->get('admin_login_brand_title') ?: $settings->get('admin_brand_name', 'MIQA Internal ERP')),
            'brandSubtitle' => (string) ($settings->get('admin_login_brand_subtitle') ?: 'Integrated Management Console'),
            'logoUrl' => $settings->logoUrl(),
            'slides' => $slides,
            'slideIntervalMs' => $intervalSec * 1000,
        ];
    }
}
