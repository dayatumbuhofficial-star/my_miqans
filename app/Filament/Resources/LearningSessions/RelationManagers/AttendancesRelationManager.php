<?php

namespace App\Filament\Resources\LearningSessions\RelationManagers;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\LearningSession;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class AttendancesRelationManager extends RelationManager
{
    protected static string $relationship = 'attendances';

    protected static ?string $title = 'Daftar Absensi & Kehadiran Peserta (Protokoler)';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Peserta (MIQANS)')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                Select::make('status')
                    ->label('Status Kehadiran')
                    ->options([
                        'hadir' => 'Hadir',
                        'izin' => 'Izin',
                        'sakit' => 'Sakit',
                        'alpha' => 'Alpha (Tanpa Keterangan)',
                    ])
                    ->default('hadir')
                    ->required(),

                DateTimePicker::make('checked_in_at')
                    ->label('Waktu Absen')
                    ->default(fn () => now()),

                Hidden::make('recorded_by')
                    ->default(fn (): ?int => Auth::id()),

                Textarea::make('notes')
                    ->label('Catatan Kendala / Keterangan')
                    ->placeholder('Misal: Izin sakit / kendala sinyal')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Peserta')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Attendance $record): string => $record->user?->email ?? '-'),

                TextColumn::make('status')
                    ->label('Status Kehadiran')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->color(fn (string $state): string => match ($state) {
                        'hadir' => 'success',
                        'izin' => 'info',
                        'sakit' => 'warning',
                        'alpha' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('notes')
                    ->label('Catatan Kendala')
                    ->placeholder('-')
                    ->limit(50),

                TextColumn::make('checked_in_at')
                    ->label('Waktu Check-In')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),

                TextColumn::make('recorder.name')
                    ->label('Dicatat Oleh')
                    ->placeholder('Absen Mandiri'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'hadir' => 'Hadir',
                        'izin' => 'Izin',
                        'sakit' => 'Sakit',
                        'alpha' => 'Alpha',
                    ]),
            ])
            ->headerActions([
                Action::make('generate_batch_students')
                    ->label('Generate Daftar Peserta Batch')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Generate Baris Absensi Seluruh Peserta Aktif')
                    ->modalDescription('Sistem akan otomatis membuat baris kehadiran untuk seluruh peserta berstatus Active pada Batch/Kelas ini.')
                    ->action(function (): void {
                        /** @var LearningSession $session */
                        $session = $this->getOwnerRecord();

                        $enrollments = Enrollment::where('status', 'active')
                            ->when(
                                $session->batch_id,
                                fn ($q) => $q->where('batch_id', $session->batch_id),
                                fn ($q) => $q->where('product_id', $session->product_id)
                            )
                            ->get();

                        $added = 0;
                        foreach ($enrollments as $enrollment) {
                            $att = Attendance::firstOrCreate(
                                [
                                    'learning_session_id' => $session->id,
                                    'user_id' => $enrollment->user_id,
                                ],
                                [
                                    'status' => 'hadir',
                                    'recorded_by' => Auth::id(),
                                    'checked_in_at' => now(),
                                ]
                            );

                            if ($att->wasRecentlyCreated) {
                                $added++;
                            }
                        }

                        Notification::make()
                            ->title("Berhasil men-generate {$added} baris peserta baru (Total: {$enrollments->count()} peserta).")
                            ->success()
                            ->send();
                    }),

                CreateAction::make()
                    ->label('Tambah Absensi Manual'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
