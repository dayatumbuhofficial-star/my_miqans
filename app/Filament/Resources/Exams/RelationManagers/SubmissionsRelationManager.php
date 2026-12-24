<?php

namespace App\Filament\Resources\Exams\RelationManagers;

use App\Models\Exam;
use App\Models\ExamSubmission;
use App\Models\StudentGrade;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static ?string $title = 'Kiriman Tugas & Hasil Pengerjaan Kuis Murid';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if (($ownerRecord instanceof Exam) && ! in_array($ownerRecord->type, ['assignment', 'quiz'], true)) {
            return false;
        }

        return parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Murid')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ExamSubmission $record): string => ($record->user?->nim ? $record->user->nim . ' • ' : '') . ($record->user?->email ?? '-')),

                TextColumn::make('submission_text')
                    ->label('Jawaban Teks')
                    ->limit(60)
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('submission_url')
                    ->label('Link Video / Drive')
                    ->placeholder('-')
                    ->url(fn (ExamSubmission $record): ?string => filled($record->submission_url) ? $record->submission_url : null, shouldOpenInNewTab: true)
                    ->color('primary'),

                TextColumn::make('attachment_path')
                    ->label('Lampiran File')
                    ->placeholder('Tidak ada')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? 'Unduh Lampiran ↗' : '-')
                    ->url(fn (ExamSubmission $record): ?string => filled($record->attachment_path) ? asset('storage/' . ltrim($record->attachment_path, '/')) : null, shouldOpenInNewTab: true)
                    ->color('info'),

                TextColumn::make('auto_score')
                    ->label('Skor Kuis Otomatis')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? number_format((float) $state, 2, ',', '.') : '-')
                    ->placeholder('-')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'graded' ? 'Sudah Dinilai' : 'Menunggu Penilaian')
                    ->color(fn (string $state): string => $state === 'graded' ? 'success' : 'warning'),

                TextColumn::make('submitted_at')
                    ->label('Waktu Kirim')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('grade_submission')
                    ->label('Beri Nilai & Feedback')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->fillForm(function (ExamSubmission $record): array {
                        $existingGrade = StudentGrade::where('exam_id', $record->exam_id)
                            ->where('user_id', $record->user_id)
                            ->first();

                        return [
                            'score' => $existingGrade?->score ?? $record->auto_score ?? 85,
                            'bonus_score' => $existingGrade?->bonus_score ?? 0,
                            'feedback' => $existingGrade?->feedback ?? '',
                        ];
                    })
                    ->schema([
                        TextInput::make('score')
                            ->label('Nilai Utama (Score)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(1000)
                            ->required(),

                        TextInput::make('bonus_score')
                            ->label('Nilai Bonus / Penyesuaian (Opsional)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(0)
                            ->helperText('Ditambahkan ke nilai utama (maksimal 100) untuk apresiasi keaktifan atau kualitas tugas.'),

                        Textarea::make('feedback')
                            ->label('Feedback & Catatan Evaluasi Mentor')
                            ->placeholder('Tuliskan masukan dan apresiasi untuk tugas/kuis murid ini...')
                            ->rows(3),
                    ])
                    ->action(function (ExamSubmission $record, array $data): void {
                        StudentGrade::updateOrCreate(
                            [
                                'exam_id' => $record->exam_id,
                                'user_id' => $record->user_id,
                            ],
                            [
                                'enrollment_id' => $record->enrollment_id,
                                'graded_by' => Auth::id() ?? $record->exam?->created_by,
                                'score' => (float) $data['score'],
                                'bonus_score' => (float) ($data['bonus_score'] ?? 0),
                                'feedback' => $data['feedback'] ?? null,
                                'graded_at' => now(),
                            ]
                        );

                        $record->update([
                            'status' => 'graded',
                        ]);

                        Notification::make()
                            ->title("Nilai & feedback untuk {$record->user?->name} berhasil disimpan!")
                            ->success()
                            ->send();
                    }),

                DeleteAction::make(),
            ]);
    }
}
