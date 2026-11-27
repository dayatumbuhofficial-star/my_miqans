<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRecordPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected string $view = 'filament.resources.pages.edit-record-preview';

    public string $previewViewport = 'desktop'; // desktop (100%) or mobile (390px)

    public int $previewKey = 1;

    public function setViewport(string $viewport): void
    {
        $this->previewViewport = $viewport;
    }

    public function refreshPreview(): void
    {
        $this->previewKey++;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openInNewTab')
                ->label('Buka Publik')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn (): string => $this->getRecord()->is_homepage ? url('/') : url('/p/' . $this->getRecord()->slug))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}

class_alias(EditRecordPage::class, 'App\Filament\Resources\Pages\Pages\EditPage');
