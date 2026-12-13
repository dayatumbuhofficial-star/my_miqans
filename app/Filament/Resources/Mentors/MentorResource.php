<?php

namespace App\Filament\Resources\Mentors;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;

use App\Filament\Resources\Mentors\Pages\CreateMentor;
use App\Filament\Resources\Mentors\Pages\EditMentor;
use App\Filament\Resources\Mentors\Pages\ListMentors;
use App\Models\Batch;
use App\Models\MentorProfile;
use App\Models\User;
use App\Support\PhoneNormalizer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use UnitEnum;

class MentorResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = MentorProfile::class;

    protected static ?string $slug = 'mentors';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Mentor / Coach';

    protected static ?string $modelLabel = 'Mentor / Coach';

    protected static ?string $pluralModelLabel = 'Manajemen Mentor & Coach';

    protected static ?int $navigationSort = 0;

    protected static ?string $recordTitleAttribute = 'specialty';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'admin_internal', 'ketua_protokoler', 'hrd'])
            || $user->can('ViewAny:MentorProfile')
        );
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return static::canAccess();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Akun Login & Identitas Mentor / Coach')
                    ->description('Tambah atau kelola akun Mentor / Coach. Sistem otomatis memberikan role mentor agar langsung dapat login ke /admin.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap Mentor / Coach')
                            ->required()
                            ->maxLength(255)
                            ->afterStateHydrated(fn ($component, $record) => $record instanceof MentorProfile && $record->user ? $component->state($record->user->name) : null),

                        TextInput::make('email')
                            ->label('Email Login')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->afterStateHydrated(fn ($component, $record) => $record instanceof MentorProfile && $record->user ? $component->state($record->user->email) : null),

                        TextInput::make('phone')
                            ->label('No. WhatsApp / Telepon')
                            ->tel()
                            ->placeholder('081234567890')
                            ->maxLength(30)
                            ->afterStateHydrated(fn ($component, $record) => $record instanceof MentorProfile && $record->user ? $component->state($record->user->phone) : null),

                        TextInput::make('password')
                            ->label('Password Login')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->minLength(8)
                            ->placeholder(fn (string $operation): string => $operation === 'create' ? 'Minimal 8 karakter' : 'Kosongkan jika tidak ingin mengubah password')
                            ->suffixAction(
                                Action::make('generate_password')
                                    ->label('Generate')
                                    ->icon(Heroicon::OutlinedKey)
                                    ->action(fn ($set) => $set('password', 'Miqa' . Str::random(6) . '9!'))
                            ),

                        TextInput::make('specialty')
                            ->label('Bidang Keahlian / Pelajaran')
                            ->placeholder('Misal: Public Speaking Qur\'ani, Aqidah, Leadership')
                            ->maxLength(255),

                        Toggle::make('is_active')
                            ->label('Status Mentor Aktif')
                            ->default(true),

                        Select::make('batch_ids')
                            ->label('Batch / Kelas yang Diampu')
                            ->multiple()
                            ->options(fn (): array => Batch::with('product')->orderByDesc('id')->get()->mapWithKeys(fn (Batch $b) => [$b->id => ($b->product?->name ? "{$b->product->name} — " : '') . $b->name])->all())
                            ->searchable()
                            ->preload()
                            ->afterStateHydrated(fn ($component, $record) => $record instanceof MentorProfile && $record->user ? $component->state($record->user->mentoredBatches()->pluck('batches.id')->all()) : null)
                            ->columnSpanFull(),

                        FileUpload::make('avatar_path')
                            ->label('Foto Profil Mentor (Opsional)')
                            ->image()
                            ->disk('public')
                            ->directory('mentors/avatars')
                            ->afterStateHydrated(fn ($component, $record) => $record instanceof MentorProfile && $record->user ? $component->state($record->user->avatar_path) : null)
                            ->columnSpanFull(),

                        Textarea::make('bio')
                            ->label('Bio Singkat Mentor')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('user.avatar_path')
                    ->label('Foto')
                    ->disk('public')
                    ->circular(),

                TextColumn::make('user.name')
                    ->label('Nama Mentor / Coach')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (MentorProfile $record): string => (string) ($record->user?->email ?? '-')),

                TextColumn::make('specialty')
                    ->label('Bidang / Spesialisasi')
                    ->badge()
                    ->color('primary')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('user.phone')
                    ->label('No. WA')
                    ->placeholder('-')
                    ->copyable(),

                TextColumn::make('batches_list')
                    ->label('Batch Diampu')
                    ->badge()
                    ->color('info')
                    ->state(fn (MentorProfile $record): array => $record->user
                        ? $record->user->mentoredBatches()->pluck('name')->all()
                        : []),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                DatePeriodFilter::make('created_at', 'Periode Dibuat'),
            ])
            ->recordActions([
                Action::make('chat_wa')
                    ->label('Chat WA')
                    ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                    ->color('success')
                    ->visible(fn (MentorProfile $record): bool => filled($record->user?->phone))
                    ->url(fn (MentorProfile $record): ?string => PhoneNormalizer::whatsappUrl($record->user?->phone))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMentors::route('/'),
            'create' => CreateMentor::route('/create'),
            'edit' => EditMentor::route('/{record}/edit'),
        ];
    }
}
