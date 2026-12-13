<?php

namespace App\Filament\Resources\AlumniProfiles;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;

use App\Filament\Resources\AlumniProfiles\Pages\CreateAlumniProfile;
use App\Filament\Resources\AlumniProfiles\Pages\EditAlumniProfile;
use App\Filament\Resources\AlumniProfiles\Pages\ListAlumniProfiles;
use App\Models\AlumniProfile;
use App\Support\PhoneNormalizer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class AlumniProfileResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = AlumniProfile::class;

    protected static ?string $slug = 'alumni-profiles';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Database Alumni';

    protected static ?string $modelLabel = 'Profil Alumni';

    protected static ?string $pluralModelLabel = 'Database Alumni MIQANS';

    protected static ?int $navigationSort = 7;

    protected static ?string $recordTitleAttribute = 'graduation_batch';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Profil Alumni MIQANS')
                    ->description('Kelola database alumni lintas batch (termasuk pendaftaran alumni angkatan lama Batch 1–8) untuk jejaring Alumni Hub.')
                    ->schema([
                        Select::make('user_id')
                            ->label('Akun Peserta / Alumni')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->unique(ignoreRecord: true),

                        TextInput::make('user_phone')
                            ->label('Nomor Telepon / WhatsApp')
                            ->placeholder('Contoh: 081234567890')
                            ->tel()
                            ->maxLength(30)
                            ->dehydrated(true)
                            ->afterStateHydrated(function ($component, $record): void {
                                if ($record instanceof AlumniProfile && $record->user) {
                                    $component->state($record->user->phone);
                                }
                            })
                            ->helperText('Tersinkronisasi otomatis dengan nomor telepon/WhatsApp akun MIQANS.'),

                        TextInput::make('graduation_batch')
                            ->label('Angkatan / Batch Kelulusan')
                            ->placeholder('Contoh: Batch 8')
                            ->maxLength(100)
                            ->nullable(),

                        TextInput::make('profession')
                            ->label('Profesi / Bidang Aktivitas')
                            ->placeholder('Contoh: Pengajar & Content Creator Dakwah')
                            ->maxLength(255)
                            ->nullable(),

                        TextInput::make('city')
                            ->label('Domisili / Kota')
                            ->placeholder('Contoh: Jakarta Selatan')
                            ->maxLength(120)
                            ->nullable(),

                        TextInput::make('instagram_url')
                            ->label('Link Instagram')
                            ->placeholder('https://instagram.com/username')
                            ->maxLength(255)
                            ->nullable(),

                        TextInput::make('linkedin_url')
                            ->label('Link LinkedIn')
                            ->placeholder('https://linkedin.com/in/username')
                            ->maxLength(255)
                            ->nullable(),

                        Textarea::make('bio')
                            ->label('Bio Singkat & Fokus Dakwah')
                            ->rows(3)
                            ->columnSpanFull(),

                        Toggle::make('is_directory_visible')
                            ->label('Tampilkan di Direktori Alumni')
                            ->helperText('Jika aktif, profil alumni ini tampil pada Direktori Jejaring Alumni di Panel /miqans.')
                            ->default(true),

                        DateTimePicker::make('verified_at')
                            ->label('Tanggal Verifikasi Alumni')
                            ->default(fn () => now())
                            ->nullable(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('user.avatar_url')
                    ->label('Foto')
                    ->circular()
                    ->size(40)
                    ->defaultImageUrl(fn (AlumniProfile $record): string => 'https://ui-avatars.com/api/?name=' . urlencode((string) ($record->user?->name ?? 'A')) . '&background=061E3A&color=F4D57B&bold=true'),
                TextColumn::make('user.name')
                    ->label('Nama Alumni')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (AlumniProfile $record): string => $record->user?->nim ?? ($record->user?->email ?? '-')),

                TextColumn::make('user.phone')
                    ->label('No. Telepon / WA')
                    ->placeholder('Belum diisi')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('graduation_batch')
                    ->label('Angkatan / Batch')
                    ->badge()
                    ->color('primary')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('profession')
                    ->label('Profesi')
                    ->placeholder('-')
                    ->searchable()
                    ->limit(35),

                TextColumn::make('city')
                    ->label('Kota')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_directory_visible')
                    ->label('Direktori')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('verified_at')
                    ->label('Terverifikasi')
                    ->date('d M Y')
                    ->placeholder('Belum')
                    ->sortable(),
            ])
            ->filters([
                DatePeriodFilter::make('created_at', 'Periode Alumni'),
                SelectFilter::make('graduation_batch')
                    ->label('Filter Angkatan / Batch')
                    ->options(fn (): array => AlumniProfile::query()
                        ->whereNotNull('graduation_batch')
                        ->where('graduation_batch', '!=', '')
                        ->distinct()
                        ->orderBy('graduation_batch')
                        ->pluck('graduation_batch', 'graduation_batch')
                        ->all()),

                SelectFilter::make('city')
                    ->label('Filter Kota')
                    ->options(fn (): array => AlumniProfile::query()
                        ->whereNotNull('city')
                        ->where('city', '!=', '')
                        ->distinct()
                        ->orderBy('city')
                        ->pluck('city', 'city')
                        ->all()),

                TernaryFilter::make('is_directory_visible')
                    ->label('Tampil di Direktori'),
            ])
            ->recordActions([
                Action::make('chat_wa')
                    ->label('Chat WA')
                    ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                    ->color('success')
                    ->visible(fn (AlumniProfile $record): bool => filled($record->user?->phone))
                    ->url(fn (AlumniProfile $record): ?string => PhoneNormalizer::whatsappUrl(
                        $record->user?->phone,
                        "Assalamu'alaikum {$record->user?->name}, salam silaturahmi dari Tim MIQA."
                    ))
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
            'index' => ListAlumniProfiles::route('/'),
            'create' => CreateAlumniProfile::route('/create'),
            'edit' => EditAlumniProfile::route('/{record}/edit'),
        ];
    }
}
