<?php

namespace App\Filament\Resources\MiqansCrm\Pages;

use App\Filament\Resources\MiqansCrm\MiqansCrmResource;
use App\Models\User;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewMiqansCrm extends ViewRecord
{
    protected static string $resource = MiqansCrmResource::class;

    protected string $view = 'filament.pages.view-miqans-crm';

    public function getTitle(): string|Htmlable
    {
        /** @var User $user */
        $user = $this->getRecord();

        return "Detail CRM — {$user->name}";
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var User $member */
        $member = $this->getRecord();
        $member->load([
            'orders.items.product',
            'enrollments.product.category',
            'enrollments.batch',
            'billingInvoices.enrollment.product',
            'billingInvoices.enrollment.batch',
            'alumniProfile',
        ]);

        $paidOrdersTotal = (float) $member->orders->where('payment_status', 'paid')->sum('grand_total');
        $paidSppTotal = (float) $member->billingInvoices->where('status', 'paid')->sum('amount');
        $unpaidSppTotal = (float) $member->billingInvoices->whereIn('status', ['unpaid', 'overdue'])->sum('amount');

        return [
            'member' => $member,
            'ltvTotal' => $paidOrdersTotal + $paidSppTotal,
            'unpaidSppTotal' => $unpaidSppTotal,
        ];
    }
}
