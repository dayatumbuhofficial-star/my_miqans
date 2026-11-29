<?php

namespace App\Filament\Miqans\Widgets;

use Filament\Widgets\Widget;

class StudentIdCardWidget extends Widget
{
    protected string $view = 'filament.miqans.widgets.student-id-card-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -2;
}
