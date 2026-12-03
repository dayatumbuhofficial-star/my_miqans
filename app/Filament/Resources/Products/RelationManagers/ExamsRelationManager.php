<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Resources\Exams\ExamResource;
use App\Models\Batch;
use App\Models\Exam;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ExamsRelationManager extends RelationManager
{
    protected static string $relationship = 'exams';

    protected static ?string $title = 'Ujian & Kuis';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if (($ownerRecord instanceof Product) && ! in_array($ownerRecord->type, ['batch_class', 'short_class', 'digital_product'], true)) {
            return false;
        }

        return parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        if ($ownerRecord instanceof Product && $ownerRecord->type === 'digital_product') {
            return 'Kuis & Evaluasi E-Learning';
        }

        return 'Ujian & Kuis';
    }

    public function form(Schema $schema): Schema
    {
        /** @var Product $product */
        $product = $this->getOwnerRecord();
        $isDigital = $product->type === 'digital_product';

        return $schema
            ->components([
                Hidden::make('created_by')->default(fn (): ?int => Auth::id()),

                TextInput::make('title')
                    ->label('Judul Ujian / Kuis / Tugas')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Select::make('batch_id')
                    ->label('Batch Kelas (Opsional)')
                    ->options(fn (): array => Batch::where('product_id', $product->id)->orderByDesc('id')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->visible(! $isDigital),

                Select::make('type')
                    ->label('Tipe Evaluasi')
                    ->options(ExamResource::typeOptions())
                    ->default($isDigital ? 'quiz' : 'assignment')
                    ->required()
                    ->live(),

                TextInput::make('max_score')
                    ->label('Nilai Maksimal')
                    ->numeric()
                    ->default(100)
                    ->required(),

                TextInput::make('passing_score')
                    ->label('Nilai KKM')
                    ->numeric()
                    ->default(70)
                    ->required(),

                TextInput::make('duration_minutes')
                    ->label('Durasi Timer Kuis (Menit)')
                    ->numeric()
                    ->default(15)
                    ->visible(fn (Get $get): bool => $get('type') === 'quiz'),

                DateTimePicker::make('due_at')
                    ->label('Batas Waktu (Opsional)')
                    ->nullable(),

                Toggle::make('is_published')
                    ->label('Terbitkan ke Portal MIQANS')
                    ->default(true),

                RichEditor::make('description')
                    ->label('Instruksi Evaluasi')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')->label('Judul Ujian / Kuis')->weight('bold')->searchable(),
                TextColumn::make('type')->label('Tipe')->badge(),
                TextColumn::make('passing_score')->label('KKM'),
                IconColumn::make('is_published')->label('Terbit')->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Ujian / Kuis'),
            ])
            ->recordActions([
                Action::make('manage_exam')
                    ->label('Kelola Soal & Nilai')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Exam $record): string => ExamResource::getUrl('edit', ['record' => $record])),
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
