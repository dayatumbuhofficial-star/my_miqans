<?php

namespace App\Filament\Resources\Mentors\Pages;

use App\Filament\Resources\Mentors\MentorResource;
use App\Support\PhoneNormalizer;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class EditMentor extends EditRecord
{
    protected static string $resource = MentorResource::class;

    /** @var array<int, int> */
    protected array $pendingBatchIds = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = $this->record->user;

        if ($user) {
            $updates = [
                'name' => $data['name'],
                'email' => strtolower(trim((string) $data['email'])),
                'phone' => PhoneNormalizer::normalize($data['phone'] ?? null),
                'avatar_path' => $data['avatar_path'] ?? $user->avatar_path,
            ];

            if (filled($data['password'] ?? null)) {
                $updates['password'] = Hash::make((string) $data['password']);
            }

            $user->update($updates);

            Role::firstOrCreate(['name' => 'mentor', 'guard_name' => 'web']);
            if (! $user->hasRole('mentor')) {
                $user->assignRole('mentor');
            }
        }

        $this->pendingBatchIds = array_map('intval', (array) ($data['batch_ids'] ?? []));

        return [
            'specialty' => $data['specialty'] ?? null,
            'bio' => $data['bio'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    protected function afterSave(): void
    {
        if ($this->record->user) {
            $this->record->user->mentoredBatches()->sync($this->pendingBatchIds);
        }
    }
}
