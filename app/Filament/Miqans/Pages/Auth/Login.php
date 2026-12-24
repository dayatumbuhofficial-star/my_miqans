<?php

namespace App\Filament\Miqans\Pages\Auth;

use App\Services\SiteSettingService;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    protected static string $layout = 'filament-panels::components.layout.base';

    protected string $view = 'filament.pages.auth.split-screen-auth';

    public function getHeading(): string|Htmlable|null
    {
        return 'Masuk Portal MIQANS';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Akses kelas, materi belajar, dan riwayat transaksi Anda.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $settings = app(SiteSettingService::class);

        return [
            'brandName' => (string) $settings->get('brand_name', 'My MIQANS'),
            'logoUrl' => $settings->logoUrl(),
        ];
    }
}
