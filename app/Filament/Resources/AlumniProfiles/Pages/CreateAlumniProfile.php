<?php

namespace App\Filament\Resources\AlumniProfiles\Pages;

use App\Filament\Resources\AlumniProfiles\AlumniProfileResource;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Filament\Resources\Pages\CreateRecord;

class CreateAlumniProfile extends CreateRecord
{
    protected static string $resource = AlumniProfileResource::class;

    protected ?string $pendingPhone = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingPhone = isset($data['user_phone']) ? (string) $data['user_phone'] : null;
        unset($data['user_phone']);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (filled($this->pendingPhone) && $this->record->user_id) {
            User::where('id', $this->record->user_id)->update([
                'phone' => PhoneNormalizer::normalize($this->pendingPhone),
            ]);
        }
    }
}
