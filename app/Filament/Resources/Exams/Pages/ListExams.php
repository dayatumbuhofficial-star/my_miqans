<?php

namespace App\Filament\Resources\Exams\Pages;

use App\Filament\Resources\Exams\ExamResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListExams extends ListRecords
{
    protected static string $resource = ExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),

            'batch_class' => Tab::make('Kelas Full Stack')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('product', fn (Builder $pq) => $pq->where('type', 'batch_class'))),

            'short_class' => Tab::make('Short Class')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('product', fn (Builder $pq) => $pq->where('type', 'short_class'))),

            'digital_product' => Tab::make('E-Learning / Produk Digital')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('product', fn (Builder $pq) => $pq->where('type', 'digital_product'))),
        ];
    }
}
