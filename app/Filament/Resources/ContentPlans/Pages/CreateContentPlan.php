<?php

namespace App\Filament\Resources\ContentPlans\Pages;

use App\Filament\Resources\ContentPlans\ContentPlanResource;
use App\Models\ContentPlan;
use App\Services\AdminPageActivityLogger;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateContentPlan extends CreateRecord
{
    protected static string $resource = ContentPlanResource::class;

    protected static ?string $title = 'Buat Rencana Konten Baru';

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Simpan Rencana Konten');
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()
            ->label('Simpan & Buat Lagi');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->label('Batal');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $platforms = array_values(array_filter(
            array_map(fn ($p): string => ContentPlan::normalizePlatformName((string) $p), (array) ($data['platforms'] ?? []))
        ));

        if ($platforms === []) {
            $platforms = ['Instagram'];
        }

        $data['platforms'] = $platforms;
        $data['platform'] = strtolower($platforms[0]);

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var ContentPlan $record */
        $record = $this->getRecord();
        $fmt = $record->formatLabel() ?? '-';
        $date = $record->scheduled_date?->format('d M Y') ?? 'Tanpa Jadwal';

        app(AdminPageActivityLogger::class)->log(
            pageKey: 'content-plans',
            action: 'create',
            description: "Menambahkan rencana konten baru \"{$record->title}\" (Format: {$fmt}, Jadwal: {$date}).",
            meta: ['content_plan_id' => $record->id, 'title' => $record->title],
        );
    }
}
