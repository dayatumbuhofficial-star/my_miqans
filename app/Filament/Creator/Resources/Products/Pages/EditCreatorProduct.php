<?php

namespace App\Filament\Creator\Resources\Products\Pages;

use App\Filament\Creator\Resources\Products\CreatorProductResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class EditCreatorProduct extends EditRecord
{
    protected static string $resource = CreatorProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit_review')
                ->label('Ajukan Review ke Admin MIQA')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('warning')
                ->visible(fn (): bool => in_array($this->record->approval_status, ['draft', 'rejected'], true))
                ->action(function (): void {
                    $this->record->update([
                        'approval_status' => 'pending_review',
                        'is_active' => false,
                        'rejection_reason' => null,
                    ]);

                    Notification::make()
                        ->title('Produk Diajukan untuk Review!')
                        ->body('Produk Anda telah dikirim ke antrean review Admin MIQA.')
                        ->success()
                        ->send();
                }),

            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['creator_id'] = Auth::id();
        $data['type'] = 'digital_product';

        return $data;
    }
}
