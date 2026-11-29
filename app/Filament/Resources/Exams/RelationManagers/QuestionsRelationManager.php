<?php

namespace App\Filament\Resources\Exams\RelationManagers;

use App\Models\Exam;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    protected static ?string $title = 'Daftar Soal Kuis Pilihan Ganda (Auto-Grading)';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if (($ownerRecord instanceof Exam) && ($ownerRecord->type !== 'quiz')) {
            return false;
        }

        return parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('question_text')
                    ->label('Pertanyaan Soal')
                    ->placeholder('Tuliskan pertanyaan kuis di sini...')
                    ->rows(3)
                    ->required()
                    ->columnSpanFull(),

                TextInput::make('option_a')
                    ->label('Pilihan A')
                    ->required(),

                TextInput::make('option_b')
                    ->label('Pilihan B')
                    ->required(),

                TextInput::make('option_c')
                    ->label('Pilihan C')
                    ->required(),

                TextInput::make('option_d')
                    ->label('Pilihan D')
                    ->required(),

                Select::make('correct_option')
                    ->label('Kunci Jawaban Benar')
                    ->options([
                        'a' => 'Pilihan A',
                        'b' => 'Pilihan B',
                        'c' => 'Pilihan C',
                        'd' => 'Pilihan D',
                    ])
                    ->default('a')
                    ->required(),

                TextInput::make('points')
                    ->label('Bobot Poin Soal')
                    ->numeric()
                    ->default(10)
                    ->minValue(1)
                    ->required(),

                TextInput::make('sort_order')
                    ->label('Urutan Soal')
                    ->numeric()
                    ->default(0)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question_text')
            ->reorderable('sort_order')
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable()
                    ->width('60px'),

                TextColumn::make('question_text')
                    ->label('Pertanyaan')
                    ->limit(80)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('correct_option')
                    ->label('Kunci Jawaban')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => 'Opsi ' . strtoupper($state))
                    ->color('success'),

                TextColumn::make('points')
                    ->label('Poin')
                    ->badge()
                    ->color('primary')
                    ->suffix(' Poin'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Soal Pilihan Ganda'),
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
