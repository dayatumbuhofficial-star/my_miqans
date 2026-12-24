<?php

namespace App\Filament\Resources\ContentPlans\Pages;

use App\Filament\Resources\ContentPlans\ContentPlanResource;
use App\Models\ContentPlan;
use App\Services\AdminPageActivityLogger;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditContentPlan extends EditRecord
{
    protected static string $resource = ContentPlanResource::class;

    protected static ?string $title = 'Edit Rencana Konten';

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Hapus')
                ->after(function (ContentPlan $record): void {
                    app(AdminPageActivityLogger::class)->log(
                        pageKey: 'content-plans',
                        action: 'delete',
                        description: "Menghapus rencana konten \"{$record->title}\".",
                        meta: ['content_plan_id' => $record->id, 'title' => $record->title],
                    );
                }),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->label('Simpan Rencana Konten');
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
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $platforms = is_array($data['platforms'] ?? null) ? $data['platforms'] : [];
        if ($platforms === [] && filled($data['platform'] ?? null)) {
            $platforms = [ContentPlan::normalizePlatformName((string) $data['platform'])];
        } else {
            $platforms = array_values(array_map(
                fn ($p): string => ContentPlan::normalizePlatformName((string) $p),
                $platforms
            ));
        }

        $data['platforms'] = $platforms;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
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

    protected function afterSave(): void
    {
        /** @var ContentPlan $record */
        $record = $this->getRecord();
        $statusLabel = ContentPlan::STATUS_OPTIONS[$record->status] ?? $record->status;
        $date = $record->scheduled_date?->format('d M Y') ?? 'Tanpa Jadwal';

        app(AdminPageActivityLogger::class)->log(
            pageKey: 'content-plans',
            action: 'update',
            description: "Memperbarui rencana konten \"{$record->title}\" (Status: {$statusLabel}, Jadwal: {$date}).",
            meta: ['content_plan_id' => $record->id, 'title' => $record->title],
        );
    }
}
