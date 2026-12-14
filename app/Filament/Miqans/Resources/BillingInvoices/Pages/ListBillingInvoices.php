<?php

namespace App\Filament\Miqans\Resources\BillingInvoices\Pages;

use App\Filament\Miqans\Resources\BillingInvoices\BillingInvoiceResource;
use App\Filament\Miqans\Widgets\MiqansBillingPageReminderWidget;
use Filament\Resources\Pages\ListRecords;

class ListBillingInvoices extends ListRecords
{
    protected static string $resource = BillingInvoiceResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            MiqansBillingPageReminderWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
