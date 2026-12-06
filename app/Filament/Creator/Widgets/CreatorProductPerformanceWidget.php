<?php

namespace App\Filament\Creator\Widgets;

use App\Models\User;
use App\Services\CreatorMarketplaceService;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class CreatorProductPerformanceWidget extends Widget
{
    protected string $view = 'filament.creator.widgets.creator-product-performance-widget';

    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return ['rows' => collect()];
        }

        return [
            'rows' => app(CreatorMarketplaceService::class)->getCreatorProductAnalytics($user),
        ];
    }
}
