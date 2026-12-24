<?php

namespace App\Filament\Resources\LearningSessions;

use App\Support\AdminDateFilter;

use App\Filament\Resources\LearningSessions\Pages\CreateLearningSession;
use App\Filament\Resources\LearningSessions\Pages\EditLearningSession;
use App\Filament\Resources\LearningSessions\Pages\ListLearningSessions;
use App\Filament\Resources\LearningSessions\RelationManagers\AttendancesRelationManager;
use App\Filament\Resources\LearningSessions\RelationManagers\MaterialsRelationManager;
use App\Models\Batch;
use App\Models\LearningSession;
use App\Models\Product;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use UnitEnum;

class LearningSessionResource extends Resource
{
    protected static ?string $model = LearningSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Sesi & Materi Belajar';

    protected static ?string $modelLabel = 'Sesi Pembelajaran';

    protected static ?string $pluralModelLabel = 'Sesi & Materi Pembelajaran';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        return AdminDateFilter::applyCurrentToQuery(
            parent::getEloquentQuery()
                ->whereHas('product', fn (Builder $query): Builder => $query->where('type', 'batch_class')),
            'scheduled_at',
            false,
            trim((string) static::getSlug(), '/')
        );
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Sesi & Pertemuan Kelas Intensive / Full Stack')
                    ->description('Kelola pertemuan kelas, jadwal sesi, absensi, dan materi pembelajaran khusus program Intensive / Full Stack.')
                    ->schema([
                        Select::make('product_id')
                            ->label('Program Intensive / Full Stack')
                            ->options(fn (): array => Product::where('type', 'batch_class')->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live(),

                        Select::make('batch_id')
                            ->label('Batch / Angkatan Kelas')
                            ->relationship(
                                name: 'batch',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->whereHas('product', fn (Builder $pq) => $pq->where('type', 'batch_class')),
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?int $state): void {
                                if ($state) {
                                    $batch = Batch::find($state);
                                    if ($batch) {
                                        $set('product_id', $batch->product_id);
                                    }
                                }
                            }),

                        Select::make('mentor_id')
                            ->label('Mentor Pengajar')
                            ->relationship(
                                name: 'mentor',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->role(['mentor', 'super_admin', 'admin_internal']),
                            )
                            ->default(fn (): ?int => Auth::id())
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        DateTimePicker::make('scheduled_at')
                            ->label('Jadwal Pelaksanaan')
                            ->default(fn () => now())
                            ->required(),

                        TextInput::make('title')
                            ->label('Judul Sesi / Pertemuan')
                            ->placeholder('Misal: Pertemuan 1 — Fondasi Public Speaking Qur\'ani')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        TextInput::make('meeting_number')
                            ->label('Pertemuan Ke-')
                            ->numeric()
                            ->minValue(1)
                            ->placeholder('Contoh: 1, 2, 3')
                            ->visible(fn (Get $get): bool => ! Product::isDigitalProductId($get('product_id'))),

                        TextInput::make('month_number')
                            ->label('Bulan Ke- (1 s/d 6)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(36)
                            ->placeholder('Contoh: 1')
                            ->visible(fn (Get $get): bool => ! Product::isDigitalProductId($get('product_id'))),

                        RichEditor::make('description')
                            ->label('Deskripsi & Ringkasan Materi')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Daftar Kelas / Turunan Materi dalam Pertemuan Ini')
                    ->description('Susun sub-kelas / turunan materi berurutan di dalam pertemuan ini. Data tersinkron 2 arah secara otomatis dengan Intensive Class — Master Hub.')
                    ->visible(fn (Get $get): bool => ! Product::isDigitalProductId($get('product_id')))
                    ->schema([
                        Repeater::make('items')
                            ->label('Turunan Kelas / Sub-Materi')
                            ->relationship('items')
                            ->orderColumn('sort_order')
                            ->reorderable()
                            ->collapsible()
                            ->cloneable()
                            ->defaultItems(0)
                            ->addActionLabel('Tambah Turunan Kelas / Materi')
                            ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? trim((string) $state['title']) : 'Turunan Materi Baru')
                            ->schema([
                                TextInput::make('title')
                                    ->label('Judul Kelas / Sub-Materi')
                                    ->placeholder('Contoh: Fondasi Retorika')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Select::make('mentor_id')
                                    ->label('Mentor / Coach')
                                    ->options(fn (): array => User::whereHas('roles', fn ($q) => $q->whereIn('name', ['mentor', 'ketua_protokoler', 'super_admin', 'admin_internal']))->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),

                                TextInput::make('start_time')
                                    ->label('Jam Mulai (WIB)')
                                    ->placeholder('19:30')
                                    ->maxLength(20)
                                    ->nullable(),

                                TextInput::make('duration_minutes')
                                    ->label('Durasi (Menit)')
                                    ->numeric()
                                    ->minValue(5)
                                    ->maxValue(600)
                                    ->placeholder('45')
                                    ->nullable(),

                                TextInput::make('meeting_url')
                                    ->label('Link Zoom / Meeting (Opsional)')
                                    ->url()
                                    ->maxLength(500)
                                    ->nullable(),

                                TextInput::make('material_url')
                                    ->label('Link Materi / Slide / Video (Opsional)')
                                    ->url()
                                    ->maxLength(500)
                                    ->nullable(),

                                FileUpload::make('attachment_path')
                                    ->label('Lampiran File Materi (Opsional)')
                                    ->disk('public')
                                    ->directory('learning-session-items')
                                    ->nullable()
                                    ->columnSpanFull(),

                                Textarea::make('summary')
                                    ->label('Ringkasan / Catatan Sub-Materi')
                                    ->rows(2)
                                    ->nullable()
                                    ->columnSpanFull(),

                                Toggle::make('is_completed')
                                    ->label('Sudah Terlaksana (Selesai)')
                                    ->default(false),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Pengaturan Absensi Protokoler')
                    ->description('Pilih mode absensi (1x per pertemuan atau terpisah per materi/pelajaran) dan kelola token absensi.')
                    ->visible(fn (Get $get): bool => ! Product::isDigitalProductId($get('product_id')))
                    ->schema([
                        Select::make('attendance_mode')
                            ->label('Mode Absensi Sesi')
                            ->options([
                                'per_meeting' => 'Per Pertemuan (1 Absen per Sesi)',
                                'per_material' => 'Per Materi / Pelajaran (Absen terpisah tiap Materi di sesi ini)',
                            ])
                            ->default('per_meeting')
                            ->required()
                            ->live()
                            ->columnSpanFull(),

                        Toggle::make('is_attendance_open')
                            ->label('Buka Absensi Mandiri (Mode Per Pertemuan)')
                            ->default(false)
                            ->live()
                            ->visible(fn (Get $get): bool => ($get('attendance_mode') ?? 'per_meeting') === 'per_meeting'),

                        TextInput::make('attendance_token')
                            ->label('Kode / Token Absensi Sesi (6 Karakter)')
                            ->default(fn (): string => strtoupper(Str::random(6)))
                            ->maxLength(16)
                            ->visible(fn (Get $get): bool => ($get('attendance_mode') ?? 'per_meeting') === 'per_meeting')
                            ->dehydrateStateUsing(fn (?string $state): string => filled($state) ? strtoupper(trim($state)) : strtoupper(Str::random(6)))
                            ->helperText('Token otomatis 6 karakter huruf/angka. Bagikan kepada peserta saat sesi berlangsung.'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Jadwal Tugas Protokoler Sesi')
                    ->description('Catat giliran petugas sesi/panitia (MC, Fotografer, Operator, Tilawah/Doa, Protokoler) agar tertata rapi di tiap pertemuan.')
                    ->visible(fn (Get $get): bool => ! Product::isDigitalProductId($get('product_id')))
                    ->schema([
                        Repeater::make('duty_roster')
                            ->label('Daftar Petugas Sesi')
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => trim(($state['role'] ?? 'Petugas') . ' — ' . ($state['assignee_name'] ?? '')))
                            ->schema([
                                Select::make('role')
                                    ->label('Peran Tugas')
                                    ->options([
                                        'MC' => 'MC / Pembawa Acara',
                                        'Fotografer' => 'Fotografer / Dokumentasi',
                                        'Operator / Teknis' => 'Operator / Teknis Zoom & Audio',
                                        'Tilawah / Doa' => 'Tilawah / Pembaca Doa',
                                        'Protokoler' => 'Protokoler / Penyambutan',
                                        'Notulensi' => 'Notulensi / Resume',
                                        'Lainnya' => 'Tugas Lainnya',
                                    ])
                                    ->required(),

                                Select::make('user_id')
                                    ->label('Pilih Akun MIQANS / Staf (Opsional)')
                                    ->options(fn (): array => \App\Models\User::orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->preload()
                                    ->nullable()
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, $state): void {
                                        if ($state) {
                                            $u = \App\Models\User::find($state);
                                            if ($u) {
                                                $set('assignee_name', $u->name);
                                            }
                                        }
                                    }),

                                TextInput::make('assignee_name')
                                    ->label('Nama Petugas')
                                    ->placeholder('Otomatis terisi atau ketik manual')
                                    ->required()
                                    ->maxLength(150),

                                TextInput::make('notes')
                                    ->label('Catatan Tugas (Opsional)')
                                    ->placeholder('Misal: Standby 15 menit sebelum sesi')
                                    ->maxLength(255),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('scheduled_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Sesi')
                    ->searchable()
                    ->sortable()
                    ->description(fn (LearningSession $record): string => $record->scheduled_at ? $record->scheduled_at->format('d M Y H:i') . ' WIB' : '-'),

                TextColumn::make('batch.name')
                    ->label('Batch / Kelas')
                    ->placeholder('Short Class')
                    ->description(fn (LearningSession $record): ?string => $record->product?->name),

                TextColumn::make('mentor.name')
                    ->label('Mentor')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('items_count')
                    ->label('Sub-Materi')
                    ->counts('items')
                    ->badge()
                    ->color('success'),

                TextColumn::make('materials_count')
                    ->label('Materi')
                    ->counts('materials')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('attendances_count')
                    ->label('Absensi')
                    ->counts('attendances')
                    ->badge()
                    ->color('info'),

                IconColumn::make('is_completed')
                    ->label('Selesai')
                    ->boolean()
                    ->sortable(),

                IconColumn::make('is_attendance_open')
                    ->label('Absen Buka')
                    ->boolean(),

                TextColumn::make('attendance_token')
                    ->label('Token Absen')
                    ->badge()
                    ->color('warning')
                    ->copyable()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('batch_id')
                    ->label('Filter Batch')
                    ->relationship('batch', 'name'),
            ])
            ->recordActions([
                Action::make('toggle_completed')
                    ->label(fn (LearningSession $record): string => $record->is_completed ? 'Batal Selesai' : 'Tandai Selesai')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color(fn (LearningSession $record): string => $record->is_completed ? 'gray' : 'success')
                    ->action(function (LearningSession $record): void {
                        $next = ! (bool) $record->is_completed;
                        $record->update([
                            'is_completed' => $next,
                            'completed_at' => $next ? now() : null,
                        ]);

                        Notification::make()
                            ->title($next ? "Sesi \"{$record->title}\" ditandai Selesai" : 'Status selesai sesi dibatalkan.')
                            ->success()
                            ->send();
                    }),

                Action::make('scan_qr_attendance')
                    ->label('Buka Scanner Absensi QR')
                    ->icon(Heroicon::OutlinedQrCode)
                    ->color('primary')
                    ->url(fn (LearningSession $record): string => route('admin.learning-sessions.scan', $record)),

                Action::make('show_session_qr')
                    ->label('Tampilkan QR Sesi')
                    ->icon(Heroicon::OutlinedViewfinderCircle)
                    ->color('info')
                    ->visible(fn (LearningSession $record): bool => (bool) $record->is_attendance_open)
                    ->modalHeading(fn (LearningSession $record): string => 'QR Code Absensi Sesi — ' . $record->title)
                    ->modalContent(fn (LearningSession $record) => view('filament.resources.learning-sessions.session-qr-modal', ['session' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup Layar QR'),

                Action::make('open_attendance')
                    ->label('Buka Absensi')
                    ->icon(Heroicon::OutlinedLockOpen)
                    ->color('success')
                    ->visible(fn (LearningSession $record): bool => ! $record->is_attendance_open)
                    ->action(function (LearningSession $record): void {
                        $token = filled($record->attendance_token)
                            ? strtoupper($record->attendance_token)
                            : strtoupper(Str::random(6));

                        $record->update([
                            'is_attendance_open' => true,
                            'attendance_token' => $token,
                        ]);

                        Notification::make()
                            ->title("Absensi dibuka! Token: {$token}")
                            ->success()
                            ->send();
                    }),

                Action::make('close_attendance')
                    ->label('Tutup Absensi')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('warning')
                    ->visible(fn (LearningSession $record): bool => (bool) $record->is_attendance_open)
                    ->action(function (LearningSession $record): void {
                        $record->update([
                            'is_attendance_open' => false,
                        ]);

                        Notification::make()
                            ->title('Sesi absensi telah ditutup.')
                            ->info()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MaterialsRelationManager::class,
            AttendancesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLearningSessions::route('/'),
            'create' => CreateLearningSession::route('/create'),
            'edit' => EditLearningSession::route('/{record}/edit'),
        ];
    }
}
