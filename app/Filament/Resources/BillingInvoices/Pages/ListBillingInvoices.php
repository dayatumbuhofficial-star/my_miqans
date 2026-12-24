<?php

namespace App\Filament\Resources\BillingInvoices\Pages;

use App\Filament\Resources\BillingInvoices\BillingInvoiceResource;
use App\Filament\Resources\BillingInvoices\Widgets\BillingInvoiceStatsWidget;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBillingInvoices extends ListRecords
{
    protected static string $resource = BillingInvoiceResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            BillingInvoiceStatsWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat Tagihan Biaya Pendidikan'),
        ];
    }
}
