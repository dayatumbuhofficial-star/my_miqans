<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Widgets\ResourceKpis\ProductCatalogStatsWidget;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            ProductCatalogStatsWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua Produk'),
            'pending_review' => Tab::make('Menunggu Review Kreator')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('approval_status', 'pending_review'))
                ->badge(fn (): int => Product::where('approval_status', 'pending_review')->count())
                ->badgeColor('warning'),
            'creator_courses' => Tab::make('Kelas Kreator')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('creator_id'))
                ->badge(fn (): int => Product::whereNotNull('creator_id')->count())
                ->badgeColor('info'),
            'official' => Tab::make('Resmi MIQA')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('creator_id')),
        ];
    }
}
