<?php

namespace App\Filament\Resources\Mentors\Pages;

use App\Filament\Resources\Mentors\MentorResource;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateMentor extends CreateRecord
{
    protected static string $resource = MentorResource::class;

    /** @var array<int, int> */
    protected array $pendingBatchIds = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $email = strtolower(trim((string) $data['email']));
        $normalizedPhone = PhoneNormalizer::normalize($data['phone'] ?? null);

        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $email,
                'phone' => $normalizedPhone,
                'avatar_path' => $data['avatar_path'] ?? null,
                'password' => Hash::make((string) $data['password']),
            ]);
        } else {
            $updates = [
                'name' => $data['name'],
                'phone' => $normalizedPhone ?? $user->phone,
            ];
            if (filled($data['avatar_path'] ?? null)) {
                $updates['avatar_path'] = $data['avatar_path'];
            }
            if (filled($data['password'] ?? null)) {
                $updates['password'] = Hash::make((string) $data['password']);
            }
            $user->update($updates);
        }

        Role::firstOrCreate(['name' => 'mentor', 'guard_name' => 'web']);
        if (! $user->hasRole('mentor')) {
            $user->assignRole('mentor');
        }

        $this->pendingBatchIds = array_map('intval', (array) ($data['batch_ids'] ?? []));

        return [
            'user_id' => $user->id,
            'specialty' => $data['specialty'] ?? null,
            'bio' => $data['bio'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    protected function afterCreate(): void
    {
        if ($this->record->user) {
            $this->record->user->mentoredBatches()->sync($this->pendingBatchIds);
        }
    }
}
