<?php

namespace App\Filament\Miqans\Pages\Auth;

use App\Support\PhoneNormalizer;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;
use Spatie\Permission\Models\Role;

class Register extends BaseRegister
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                TextInput::make('phone')
                    ->label('Nomor WhatsApp / Telepon')
                    ->placeholder('Contoh: 081234567890')
                    ->tel()
                    ->required()
                    ->maxLength(30),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    /**
     * Handle user registration in the MIQANS panel and automatically assign the 'miqans' role.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        if (isset($data['phone'])) {
            $data['phone'] = PhoneNormalizer::normalize((string) $data['phone']);
        }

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
