<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRecordPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected string $view = 'filament.resources.pages.page-form-with-preview';

    public string $viewMode = 'editor'; // 'editor' or 'preview'

    public string $previewViewport = 'desktop'; // 'desktop' or 'mobile'

    public int $previewKey = 1;

    public string $previewUrl = '';

    public function mount(int | string $record): void
    {
        parent::mount($record);

        $this->syncDraftPreview();
    }

    public function setMode(string $mode): void
    {
        $this->viewMode = $mode;

        if ($mode === 'preview') {
            $this->syncDraftPreview();
        }
    }

    public function setViewport(string $viewport): void
    {
        $this->previewViewport = $viewport;
    }

    public function refreshPreview(): void
    {
        $this->syncDraftPreview();
        $this->previewKey++;
    }

    protected function syncDraftPreview(): void
    {
        $state = $this->data ?? $this->form->getRawState();
        session(['cms_page_draft_state' => $state]);
        $this->previewUrl = route('admin.pages.preview.draft') . '?t=' . time();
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
