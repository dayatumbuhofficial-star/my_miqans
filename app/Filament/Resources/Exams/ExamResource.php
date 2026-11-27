<?php

namespace App\Filament\Resources\Exams;

use App\Filament\Resources\Exams\Pages\CreateExam;
use App\Filament\Resources\Exams\Pages\EditExam;
use App\Filament\Resources\Exams\Pages\ListExams;
use App\Filament\Resources\Exams\RelationManagers\GradesRelationManager;
use App\Models\Batch;
use App\Models\Exam;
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
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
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

    protected static string|UnitEnum|null $navigationGroup = 'Program & Akademik';

    protected static ?string $navigationLabel = 'Ujian & Penilaian';

    protected static ?string $modelLabel = 'Ujian / Tugas';

    protected static ?string $pluralModelLabel = 'Ujian, Tugas & Penilaian Mentor';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Ujian / Tugas Evaluasi')
                    ->description('Buat evaluasi ujian atau tugas praktik untuk peserta Batch maupun Short Class.')
                    ->schema([
                        Hidden::make('created_by')
                            ->default(fn (): ?int => Auth::id()),

                        Select::make('batch_id')
                            ->label('Batch Kelas (Jika Kelas Batch)')
                            ->relationship('batch', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?int $state): void {
                                if ($state) {
                                    $batch = Batch::find($state);
                                    if ($batch) {
                                        $set('product_id', $batch->product_id);
                                    }
                                }
                            }),

                        Select::make('product_id')
                            ->label('Program Kelas (Batch / Short Class)')
                            ->relationship(
                                name: 'product',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->whereIn('type', ['batch_class', 'short_class']),
                            )
                            ->searchable()
                            ->preload()
                            ->required(),

                        TextInput::make('title')
                            ->label('Judul Ujian / Tugas')
                            ->placeholder('Misal: Ujian Praktik Retorika Dakwah Batch 9')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('max_score')
                            ->label('Nilai Maksimal')
                            ->numeric()
                            ->default(100)
                            ->minValue(1)
                            ->maxValue(1000)
                            ->required(),

                        DateTimePicker::make('due_at')
                            ->label('Batas Waktu (Deadline)')
                            ->nullable(),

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

                TextColumn::make('batch.name')
                    ->label('Batch / Kelas')
                    ->placeholder('Short Class')
                    ->description(fn (Exam $record): ?string => $record->product?->name),

                TextColumn::make('max_score')
                    ->label('Nilai Maks')
                    ->numeric(),

                TextColumn::make('student_grades_count')
                    ->label('Murid Dinilai')
                    ->counts('studentGrades')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('due_at')
                    ->label('Batas Waktu')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),

                TextColumn::make('creator.name')
                    ->label('Pembuat')
                    ->placeholder('-'),
            ])
            ->filters([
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
