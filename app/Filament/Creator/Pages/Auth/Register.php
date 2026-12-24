<?php

namespace App\Filament\Creator\Pages\Auth;

use App\Services\SiteSettingService;
use App\Support\PhoneNormalizer;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;
use Spatie\Permission\Models\Role;

class Register extends BaseRegister
{
    protected static string $layout = 'filament-panels::components.layout.base';

    protected string $view = 'filament.pages.auth.split-screen-auth';

    public function getHeading(): string|Htmlable|null
    {
        return 'Daftar Kreator / Tutor';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Bergabung sebagai Kreator & jual kelas e-learning atau e-book Anda.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $settings = app(SiteSettingService::class);

        return [
            'brandName' => 'MIQA Creator Center',
            'logoUrl' => $settings->logoUrl(),
        ];
    }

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
                TextInput::make('creator_specialty')
                    ->label('Bidang Keahlian / Topik Kelas (Opsional)')
                    ->placeholder('Contoh: Public Speaking, Desain Dakwah, Digital Marketing')
                    ->maxLength(160),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    /**
     * Handle creator self-registration and automatically assign the 'creator' role.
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
                'name' => 'creator',
                'guard_name' => 'web',
            ]);

            $user->assignRole('creator');
        }

        return $user;
    }
}
