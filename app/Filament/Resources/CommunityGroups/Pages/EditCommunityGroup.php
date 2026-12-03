<?php

namespace App\Filament\Resources\CommunityGroups\Pages;

use App\Filament\Pages\CommunityChatPage;
use App\Filament\Resources\CommunityGroups\CommunityGroupResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditCommunityGroup extends EditRecord
{
    protected static string $resource = CommunityGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open_chat')
                ->label('Buka Ruang Chat & Moderasi')
                ->icon(Heroicon::OutlinedChatBubbleOvalLeftEllipsis)
                ->color('primary')
                ->url(fn (): string => CommunityChatPage::getUrl(['group' => $this->getRecord()->getKey()])),
            DeleteAction::make(),
        ];
    }
}
