<?php

namespace App\Filament\Resources\LearningSessions\Pages;

use App\Filament\Pages\AcademicCalendarPage;
use App\Filament\Resources\LearningSessions\LearningSessionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListLearningSessions extends ListRecords
{
    protected static string $resource = LearningSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open_academic_calendar')
                ->label('Buka Kalender Akademik')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('gray')
                ->url(fn (): string => AcademicCalendarPage::getUrl()),
            CreateAction::make(),
        ];
    }
}
