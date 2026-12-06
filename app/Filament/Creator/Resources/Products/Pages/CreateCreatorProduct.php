<?php

namespace App\Filament\Creator\Resources\Products\Pages;

use App\Filament\Creator\Resources\Products\CreatorProductResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateCreatorProduct extends CreateRecord
{
    protected static string $resource = CreatorProductResource::class;

    /**
     * Strictly force creator ownership, digital_product type, and draft status.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['creator_id'] = Auth::id();
        $data['type'] = 'digital_product';
        $data['approval_status'] = 'draft';
        $data['is_active'] = false;
        $data['allow_full_payment'] = true;
        $data['allow_installment'] = false;
        $data['has_monthly_billing'] = false;
        $data['platform_fee_percent'] = 20;
        $data['affiliate_commission_type'] = 'percent';
        $data['affiliate_commission_value'] = 10;

        return $data;
    }
}
