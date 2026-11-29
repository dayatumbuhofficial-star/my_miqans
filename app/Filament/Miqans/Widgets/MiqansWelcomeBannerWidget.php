<?php

namespace App\Filament\Miqans\Widgets;

use Filament\Widgets\Widget;

class MiqansWelcomeBannerWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.miqans.widgets.miqans-welcome-banner-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 1;
}
