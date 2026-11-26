<?php

namespace App\Filament\Miqans\Pages\Auth;

use Filament\Auth\Pages\Register as BaseRegister;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;
use Spatie\Permission\Models\Role;

class Register extends BaseRegister
{
    /**
     * Handle user registration in the MIQANS panel and automatically assign the 'miqans' role.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        $user = parent::handleRegistration($data);

        if (method_exists($user, 'assignRole')) {
            Role::firstOrCreate([
                'name' => 'miqans',
                'guard_name' => 'web',
            ]);

            $user->assignRole('miqans');
        }

        return $user;
    }
}
