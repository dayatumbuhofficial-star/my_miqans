<?php

namespace App\Filament\Miqans\Widgets;

use App\Models\BillingInvoice;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class MiqansSppReminderWidget extends Widget
{
    protected string $view = 'filament.miqans.widgets.miqans-spp-reminder-widget';

    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $userId = Auth::id();

        return $userId !== null && BillingInvoice::where('user_id', $userId)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $userId = Auth::id();
        if (! $userId) {
            return ['invoices' => collect()];
        }

        $invoices = BillingInvoice::with(['enrollment.product', 'enrollment.batch'])
            ->where('user_id', $userId)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->orderBy('due_date', 'asc')
            ->limit(4)
            ->get();

        return [
            'invoices' => $invoices,
        ];
    }
}
