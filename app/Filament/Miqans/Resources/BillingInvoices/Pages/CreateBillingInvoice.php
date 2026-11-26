<?php

namespace App\Filament\Miqans\Resources\BillingInvoices\Pages;

use App\Filament\Miqans\Resources\BillingInvoices\BillingInvoiceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBillingInvoice extends CreateRecord
{
    protected static string $resource = BillingInvoiceResource::class;
}
