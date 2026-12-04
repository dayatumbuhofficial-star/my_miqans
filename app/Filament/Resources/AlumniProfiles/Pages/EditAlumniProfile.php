<?php

namespace App\Filament\Resources\AlumniProfiles\Pages;

use App\Filament\Resources\AlumniProfiles\AlumniProfileResource;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAlumniProfile extends EditRecord
{
    protected static string $resource = AlumniProfileResource::class;

    protected ?string $pendingPhone = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingPhone = isset($data['user_phone']) ? (string) $data['user_phone'] : null;
        unset($data['user_phone']);

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->pendingPhone !== null && $this->record->user_id) {
            User::where('id', $this->record->user_id)->update([
                'phone' => PhoneNormalizer::normalize($this->pendingPhone),
            ]);
        }
    }
}
