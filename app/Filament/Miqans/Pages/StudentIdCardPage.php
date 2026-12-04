<?php

namespace App\Filament\Miqans\Pages;

use App\Models\User;
use App\Services\NimGeneratorService;
use BackedEnum;
use UnitEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * @property-read Schema $form
 */
class StudentIdCardPage extends Page
{
    protected static ?string $slug = 'student-id-card';

    protected static string|UnitEnum|null $navigationGroup = 'Akademi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $navigationLabel = 'Kartu MIQANS';

    protected static ?string $title = 'Kartu Digital MIQANS (Student ID Card)';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.miqans.pages.student-id-card-page';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    public function mount(NimGeneratorService $nimService): void
    {
        /** @var User $user */
        $user = Auth::user();
        $nimService->ensureAssigned($user);

        $this->form->fill([
            'name' => $user->name,
            'phone' => $user->phone,
            'avatar_path' => $user->avatar_path,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Perbarui Foto & Profil Kartu MIQANS')
                    ->description('Unggah foto profil formal terbaik Anda untuk ditampilkan pada Kartu Digital MIQANS.')
                    ->schema([
                        FileUpload::make('avatar_path')
                            ->label('Foto Profil Kartu MIQANS')
                            ->image()
                            ->avatar()
                            ->disk('public')
                            ->directory('avatars'),

                        TextInput::make('name')
                            ->label('Nama Lengkap pada Kartu')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label('Nomor WhatsApp / Telepon')
                            ->placeholder('0812xxxxxxxx')
                            ->maxLength(32),
                    ])
                    ->columns(3),
            ]);
    }

    public function saveProfile(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $state = $this->form->getState();

        $user->update([
            'name' => $state['name'] ?? $user->name,
            'phone' => $state['phone'] ?? $user->phone,
            'avatar_path' => $state['avatar_path'] ?? $user->avatar_path,
        ]);

        Notification::make()
            ->title('Profil & Foto Kartu MIQANS berhasil diperbarui!')
            ->success()
            ->send();
    }
}
