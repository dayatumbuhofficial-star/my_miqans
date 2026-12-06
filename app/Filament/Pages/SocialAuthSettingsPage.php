<?php

namespace App\Filament\Pages;

use App\Services\SiteSettingService;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class SocialAuthSettingsPage extends Page
{
    protected static ?string $slug = 'social-auth-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Web Setup & Akses';

    protected static ?string $navigationLabel = 'Social Login (OAuth)';

    protected static ?string $title = 'Pengaturan Social Login Google, Apple, & Facebook';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.social-auth-settings-page';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin_internal', 'marketing']);
    }

    public function mount(SiteSettingService $settingService): void
    {
        $masterEnabled = $settingService->bool('social_login_enabled', true);
        $googleEnabled = $settingService->bool('social_login_google_enabled', true);
        $appleEnabled = $settingService->bool('social_login_apple_enabled', true);
        $facebookEnabled = $settingService->bool('social_login_facebook_enabled', true);

        $this->form->fill([
            'social_login_enabled' => $masterEnabled,
            'quick_google_enabled' => $googleEnabled,
            'quick_apple_enabled' => $appleEnabled,
            'quick_facebook_enabled' => $facebookEnabled,

            'social_login_google_enabled' => $googleEnabled,
            'social_login_google_client_id' => (string) $settingService->get('social_login_google_client_id', ''),
            'social_login_google_client_secret' => (string) $settingService->get('social_login_google_client_secret', ''),

            'social_login_apple_enabled' => $appleEnabled,
            'social_login_apple_client_id' => (string) $settingService->get('social_login_apple_client_id', ''),
            'social_login_apple_client_secret' => (string) $settingService->get('social_login_apple_client_secret', ''),

            'social_login_facebook_enabled' => $facebookEnabled,
            'social_login_facebook_client_id' => (string) $settingService->get('social_login_facebook_client_id', ''),
            'social_login_facebook_client_secret' => (string) $settingService->get('social_login_facebook_client_secret', ''),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Status Global & Ringkasan Cepat Provider Social Login (OAuth)')
                    ->description('Atur status aktif/nonaktif Social Login secara keseluruhan maupun per provider (Google, Apple, Facebook). Perubahan langsung berlaku di Login, Register, dan Checkout.')
                    ->schema([
                        Toggle::make('social_login_enabled')
                            ->label('Aktifkan Social Login secara Keseluruhan (Master Toggle)')
                            ->default(true)
                            ->columnSpanFull(),

                        Toggle::make('quick_google_enabled')
                            ->label('Google Sign-In Aktif')
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(fn (bool $state, Set $set) => $set('social_login_google_enabled', $state)),

                        Toggle::make('quick_apple_enabled')
                            ->label('Apple Sign-In Aktif')
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(fn (bool $state, Set $set) => $set('social_login_apple_enabled', $state)),

                        Toggle::make('quick_facebook_enabled')
                            ->label('Facebook Login Aktif')
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(fn (bool $state, Set $set) => $set('social_login_facebook_enabled', $state)),
                    ])
                    ->columns(3),

                Tabs::make('Pengaturan OAuth Social Providers')
                    ->tabs([
                        Tab::make('Google Sign-In')
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->schema([
                                Section::make('Google OAuth 2.0 Credentials')
                                    ->description('Aktifkan tombol Sign in with Google di halaman Login, Register, dan Checkout.')
                                    ->schema([
                                        Toggle::make('social_login_google_enabled')
                                            ->label('Aktifkan Login dengan Google')
                                            ->default(true)
                                            ->live()
                                            ->afterStateUpdated(fn (bool $state, Set $set) => $set('quick_google_enabled', $state))
                                            ->columnSpanFull(),

                                        TextInput::make('social_login_google_client_id')
                                            ->label('Google Client ID')
                                            ->placeholder('xxxx.apps.googleusercontent.com')
                                            ->maxLength(255),

                                        TextInput::make('social_login_google_client_secret')
                                            ->label('Google Client Secret')
                                            ->password()
                                            ->revealable()
                                            ->maxLength(255),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('Apple Sign-In')
                            ->icon(Heroicon::OutlinedDevicePhoneMobile)
                            ->schema([
                                Section::make('Apple OAuth Credentials')
                                    ->description('Aktifkan tombol Sign in with Apple di halaman Login & Register Portal MIQANS.')
                                    ->schema([
                                        Toggle::make('social_login_apple_enabled')
                                            ->label('Aktifkan Login dengan Apple')
                                            ->default(true)
                                            ->live()
                                            ->afterStateUpdated(fn (bool $state, Set $set) => $set('quick_apple_enabled', $state))
                                            ->columnSpanFull(),

                                        TextInput::make('social_login_apple_client_id')
                                            ->label('Apple Services ID (Client ID)')
                                            ->placeholder('com.miqa.service')
                                            ->maxLength(255),

                                        TextInput::make('social_login_apple_client_secret')
                                            ->label('Apple Secret / Private Key')
                                            ->password()
                                            ->revealable()
                                            ->maxLength(255),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('Facebook Login')
                            ->icon(Heroicon::OutlinedUserGroup)
                            ->schema([
                                Section::make('Facebook / Meta OAuth Credentials')
                                    ->description('Aktifkan tombol Sign in with Facebook di halaman Login & Register Portal MIQANS.')
                                    ->schema([
                                        Toggle::make('social_login_facebook_enabled')
                                            ->label('Aktifkan Login dengan Facebook')
                                            ->default(true)
                                            ->live()
                                            ->afterStateUpdated(fn (bool $state, Set $set) => $set('quick_facebook_enabled', $state))
                                            ->columnSpanFull(),

                                        TextInput::make('social_login_facebook_client_id')
                                            ->label('Facebook App ID (Client ID)')
                                            ->placeholder('1234567890')
                                            ->maxLength(255),

                                        TextInput::make('social_login_facebook_client_secret')
                                            ->label('Facebook App Secret')
                                            ->password()
                                            ->revealable()
                                            ->maxLength(255),
                                    ])
                                    ->columns(2),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function save(SiteSettingService $settingService): void
    {
        $state = $this->form->getState();

        foreach ([
            'social_login_enabled',
            'social_login_google_enabled',
            'social_login_apple_enabled',
            'social_login_facebook_enabled',
        ] as $boolKey) {
            $state[$boolKey] = filter_var($state[$boolKey] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        $settingService->setMany($state, 'social_auth');
        $settingService->clearCache();

        Notification::make()
            ->title('Pengaturan Social Login Google, Apple, & Facebook berhasil disimpan!')
            ->success()
            ->send();
    }
}
