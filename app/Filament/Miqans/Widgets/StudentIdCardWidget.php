<?php

namespace App\Filament\Miqans\Widgets;

use Filament\Widgets\Widget;

class StudentIdCardWidget extends Widget
{
    protected string $view = 'filament.miqans.widgets.student-id-card-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 99;

    public static function canView(): bool
    {
        // Superseded by MiqansWelcomeBannerWidget on the main dashboard
        return false;
    }
}
