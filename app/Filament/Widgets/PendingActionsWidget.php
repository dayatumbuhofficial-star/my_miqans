<?php

namespace App\Filament\Widgets;

use App\Models\ExamSubmission;
use App\Models\Order;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class PendingActionsWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.pending-actions-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 4;

    public static function canView(): bool
    {
        return Auth::check();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $pendingSubmissions = ExamSubmission::with(['user', 'exam'])
            ->where('status', 'submitted')
            ->latest('submitted_at')
            ->take(5)
            ->get();

        $pendingMerchOrders = Order::with('user')
            ->whereIn('fulfillment_status', ['unfulfilled', 'packing'])
            ->latest()
            ->take(5)
            ->get();

        return [
            'pendingSubmissions' => $pendingSubmissions,
            'pendingMerchOrders' => $pendingMerchOrders,
        ];
    }
}
