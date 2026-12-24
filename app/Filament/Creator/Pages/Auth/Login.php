<?php

namespace App\Filament\Creator\Pages\Auth;

use App\Services\SiteSettingService;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    protected static string $layout = 'filament-panels::components.layout.base';

    protected string $view = 'filament.pages.auth.split-screen-auth';

    public function getHeading(): string|Htmlable|null
    {
        return 'Masuk Creator Center';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Kelola kelas digital, e-book, dan bagi hasil Anda.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $settings = app(SiteSettingService::class);

        return [
            'brandName' => 'MIQA Creator Center',
            'logoUrl' => $settings->logoUrl(),
        ];
    }
}
