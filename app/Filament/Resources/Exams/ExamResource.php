<?php

namespace App\Filament\Resources\Exams;

use App\Filament\Filters\DatePeriodFilter;
use App\Support\AdminDateFilter;

use App\Filament\Resources\Exams\Pages\CreateExam;
use App\Filament\Resources\Exams\Pages\EditExam;
use App\Filament\Resources\Exams\Pages\ListExams;
use App\Filament\Resources\Exams\RelationManagers\GradesRelationManager;
use App\Filament\Resources\Exams\RelationManagers\QuestionsRelationManager;
use App\Filament\Resources\Exams\RelationManagers\SubmissionsRelationManager;
use App\Models\Batch;
use App\Models\Exam;
use App\Models\LearningSession;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
use UnitEnum;

class ExamResource extends Resource
{
    protected static ?string $model = Exam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Ujian & Penilaian';

    protected static ?string $modelLabel = 'Ujian / Tugas';

    protected static ?string $pluralModelLabel = 'Ujian, Tugas & Penilaian Mentor';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        return AdminDateFilter::applyCurrentToQuery(
            parent::getEloquentQuery()
                ->whereHas('product', fn (Builder $query): Builder => $query->where('type', 'batch_class')),
            'created_at',
            false,
            trim((string) static::getSlug(), '/')
        );
    }

    public static function typeOptions(): array
    {
        return [
            'assignment' => 'Tugas Online / Assignment (Upload File / Teks / Link)',
            'quiz' => 'Kuis Pilihan Ganda (Auto-Grading)',
            'offline' => 'Ujian Tatap Muka / Manual',
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Ujian, Kuis & Tugas Evaluasi (Program Intensive / Full Stack)')
                    ->description('Buat jadwal ujian manual, tugas online (upload file/link/teks), atau kuis pilihan ganda interaktif khusus program Intensive / Full Stack.')
                    ->schema([
                        Hidden::make('created_by')
                            ->default(fn (): ?int => Auth::id()),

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

                        Select::make('learning_session_id')
                            ->label('Sesi Pertemuan Terkait (Opsional)')
                            ->options(fn (Get $get): array => LearningSession::query()
                                ->when($get('batch_id'), fn ($q, $bId) => $q->where('batch_id', $bId))
                                ->whereHas('product', fn ($pq) => $pq->where('type', 'batch_class'))
                                ->orderBy('meeting_number')
                                ->orderBy('id')
                                ->pluck('title', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        TextInput::make('title')
                            ->label('Judul Ujian / Tugas / Kuis')
                            ->placeholder('Misal: Kuis Evaluasi Dasar Public Speaking Qur\'ani')
                            ->required()
                            ->maxLength(255),

                        Select::make('type')
                            ->label('Tipe Evaluasi')
                            ->options(static::typeOptions())
                            ->default('offline')
                            ->required()
                            ->live(),

                        TextInput::make('max_score')
                            ->label('Nilai Maksimal')
                            ->numeric()
                            ->default(100)
                            ->minValue(1)
                            ->maxValue(1000)
                            ->required(),

                        TextInput::make('passing_score')
                            ->label('Nilai KKM (Batas Lulus)')
                            ->numeric()
                            ->default(70)
                            ->minValue(0)
                            ->maxValue(1000)
                            ->required(),

                        TextInput::make('duration_minutes')
                            ->label('Durasi Timer Kuis (Menit)')
                            ->numeric()
                            ->default(15)
                            ->minValue(1)
                            ->maxValue(300)
                            ->visible(fn (Get $get): bool => $get('type') === 'quiz')
                            ->helperText('Timer hitung mundur saat peserta mengerjakan kuis pilihan ganda.'),

                        DateTimePicker::make('available_from')
                            ->label('Jadwal Dibuka (Opsional)')
                            ->nullable(),

                        DateTimePicker::make('due_at')
                            ->label('Batas Waktu (Deadline)')
                            ->nullable(),

                        Toggle::make('is_published')
                            ->label('Terbitkan ke Portal MIQANS')
                            ->default(true),

                        RichEditor::make('description')
                            ->label('Instruksi & Kriteria Penilaian')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Ujian / Tugas')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'assignment' => 'Tugas Online',
                        'quiz' => 'Kuis Pilihan Ganda',
                        default => 'Tatap Muka / Manual',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'assignment' => 'info',
                        'quiz' => 'primary',
                        default => 'gray',
                    }),

                TextColumn::make('batch.name')
                    ->label('Batch / Kelas')
                    ->placeholder('Short Class')
                    ->description(fn (Exam $record): ?string => $record->product?->name),

                TextColumn::make('passing_score')
                    ->label('KKM / Maks')
                    ->formatStateUsing(fn (Exam $record): string => number_format((float) $record->passing_score, 0) . ' / ' . number_format((float) $record->max_score, 0)),

                TextColumn::make('submissions_count')
                    ->label('Kiriman')
                    ->counts('submissions')
                    ->badge()
                    ->color('warning'),

                TextColumn::make('student_grades_count')
                    ->label('Murid Dinilai')
                    ->counts('studentGrades')
                    ->badge()
                    ->color('success'),

                IconColumn::make('is_published')
                    ->label('Terbit')
                    ->boolean(),

                TextColumn::make('due_at')
                    ->label('Batas Waktu')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->filters([
                DatePeriodFilter::make('created_at', 'Periode Dibuat'),
                SelectFilter::make('type')
                    ->label('Filter Tipe')
                    ->options(static::typeOptions()),

                SelectFilter::make('batch_id')
                    ->label('Filter Batch')
                    ->relationship('batch', 'name'),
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

    public static function getRelations(): array
    {
        return [
            QuestionsRelationManager::class,
            SubmissionsRelationManager::class,
            GradesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExams::route('/'),
            'create' => CreateExam::route('/create'),
            'edit' => EditExam::route('/{record}/edit'),
        ];
    }
}
