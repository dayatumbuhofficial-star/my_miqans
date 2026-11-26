<?php

namespace App\Filament\Miqans\Resources\BillingInvoices\Pages;

use App\Filament\Miqans\Resources\BillingInvoices\BillingInvoiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBillingInvoices extends ListRecords
{
    protected static string $resource = BillingInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
