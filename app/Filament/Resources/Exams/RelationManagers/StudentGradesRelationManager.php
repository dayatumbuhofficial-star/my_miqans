<?php

namespace App\Filament\Resources\Exams\RelationManagers;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\StudentGrade;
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
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class StudentGradesRelationManager extends RelationManager
{
    protected static string $relationship = 'studentGrades';

    protected static ?string $title = 'Daftar Nilai & Feedback Evaluasi Murid (Mentor)';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Murid (MIQANS)')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                Select::make('enrollment_id')
                    ->label('ID Enrollment Kelas')
                    ->options(function (): array {
                        /** @var Exam $exam */
                        $exam = $this->getOwnerRecord();

                        return Enrollment::with('user')
                            ->when(
                                $exam->batch_id,
                                fn ($q) => $q->where('batch_id', $exam->batch_id),
                                fn ($q) => $q->where('product_id', $exam->product_id)
                            )
                            ->get()
                            ->mapWithKeys(fn (Enrollment $e): array => [
                                $e->id => ($e->user?->name ?? 'Murid') . " (Enrollment #{$e->id})",
                            ])
                            ->all();
                    })
                    ->searchable()
                    ->required(),

                TextInput::make('score')
                    ->label('Nilai (Score)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(1000)
                    ->required(),

                DateTimePicker::make('graded_at')
                    ->label('Waktu Penilaian')
                    ->default(fn () => now()),

                Hidden::make('graded_by')
                    ->default(fn (): ?int => Auth::id()),

                Textarea::make('feedback')
                    ->label('Catatan Evaluasi / Feedback Mentor')
                    ->placeholder('Berikan apresiasi dan saran perbaikan untuk murid...')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Murid')
                    ->searchable()
                    ->sortable()
                    ->description(fn (StudentGrade $record): string => $record->user?->email ?? '-'),

                TextColumn::make('score')
                    ->label('Nilai (Score)')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? number_format((float) $state, 2, ',', '.') : '0')
                    ->badge()
                    ->color(fn (float $state): string => $state >= 80 ? 'success' : ($state >= 60 ? 'warning' : 'danger'))
                    ->sortable(),

                TextColumn::make('feedback')
                    ->label('Feedback Mentor')
                    ->placeholder('Belum ada feedback')
                    ->limit(60),

                TextColumn::make('grader.name')
                    ->label('Dinilai Oleh')
                    ->placeholder('-'),

                TextColumn::make('graded_at')
                    ->label('Waktu Dinilai')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->headerActions([
                Action::make('generate_batch_students')
                    ->label('Generate Daftar Murid Batch')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Generate Lembar Penilaian Seluruh Murid Aktif')
                    ->modalDescription('Sistem akan menyiapkan baris nilai untuk seluruh murid berstatus Active di Batch/Kelas ini agar Mentor tinggal mengisi nilai dan feedback.')
                    ->action(function (): void {
                        /** @var Exam $exam */
                        $exam = $this->getOwnerRecord();

                        $enrollments = Enrollment::where('status', 'active')
                            ->when(
                                $exam->batch_id,
                                fn ($q) => $q->where('batch_id', $exam->batch_id),
                                fn ($q) => $q->where('product_id', $exam->product_id)
                            )
                            ->get();

                        $added = 0;
                        foreach ($enrollments as $enrollment) {
                            $grade = StudentGrade::firstOrCreate(
                                [
                                    'exam_id' => $exam->id,
                                    'enrollment_id' => $enrollment->id,
                                    'user_id' => $enrollment->user_id,
                                ],
                                [
                                    'graded_by' => Auth::id() ?? $exam->created_by,
                                    'score' => 0,
                                    'feedback' => null,
                                    'graded_at' => now(),
                                ]
                            );

                            if ($grade->wasRecentlyCreated) {
                                $added++;
                            }
                        }

                        Notification::make()
                            ->title("Berhasil menyiapkan {$added} baris penilaian murid baru.")
                            ->success()
                            ->send();
                    }),

                CreateAction::make()
                    ->label('Input Nilai Murid')
                    ->mutateDataUsing(function (array $data): array {
                        $data['graded_by'] = $data['graded_by'] ?? Auth::id();
                        $data['graded_at'] = $data['graded_at'] ?? now();

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateDataUsing(function (array $data): array {
                        $data['graded_by'] = Auth::id() ?? $data['graded_by'];
                        $data['graded_at'] = now();

                        return $data;
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
