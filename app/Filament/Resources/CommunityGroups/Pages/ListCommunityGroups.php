<?php

namespace App\Filament\Resources\CommunityGroups\Pages;

use App\Filament\Pages\CommunityChatPage;
use App\Filament\Resources\CommunityGroups\CommunityGroupResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCommunityGroups extends ListRecords
{
    protected static string $resource = CommunityGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open_community_chat')
                ->label('Buka Ruang Chat & Moderasi')
                ->icon(Heroicon::OutlinedChatBubbleOvalLeftEllipsis)
                ->color('warning')
                ->url(fn (): string => CommunityChatPage::getUrl()),
            CreateAction::make(),
        ];
    }
}
