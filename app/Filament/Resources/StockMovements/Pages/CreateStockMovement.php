<?php

namespace App\Filament\Resources\StockMovements\Pages;

use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateStockMovement extends CreateRecord
{
    protected static string $resource = StockMovementResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = $data['created_by'] ?? Auth::id();
        $qty = (int) ($data['quantity'] ?? 0);

        if (($data['type'] ?? 'in') === 'in') {
            $data['quantity'] = abs($qty);
        } elseif (($data['type'] ?? '') === 'out') {
            $data['quantity'] = -abs($qty);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var StockMovement $movement */
        $movement = $this->getRecord();
        $variant = ProductVariant::find($movement->product_variant_id);

        if ($variant) {
            $variant->increment('stock', (int) $movement->quantity);
        }
    }
}
