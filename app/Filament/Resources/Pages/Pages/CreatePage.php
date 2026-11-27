<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRecordPage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected string $view = 'filament.resources.pages.page-form-with-preview';

    public string $viewMode = 'editor'; // 'editor' or 'preview'

    public string $previewViewport = 'desktop'; // 'desktop' or 'mobile'

    public int $previewKey = 1;

    public string $previewUrl = '';

    public function mount(): void
    {
        parent::mount();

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

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }

    public function save(): void
    {
        $this->create();
    }
}

class_alias(CreateRecordPage::class, 'App\Filament\Resources\Pages\Pages\CreatePage');
