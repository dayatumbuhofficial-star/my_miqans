<?php

namespace App\Filament\Resources\LearningSessions\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class MaterialsRelationManager extends RelationManager
{
    protected static string $relationship = 'materials';

    protected static ?string $title = 'Materi Pembelajaran (Video, PDF, Link & Teks)';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('uploaded_by')
                    ->default(fn (): ?int => Auth::id()),

                TextInput::make('title')
                    ->label('Judul Materi')
                    ->placeholder('Misal: Rekaman Video Sesi 1 / Modul PDF')
                    ->required()
                    ->maxLength(255),

                Select::make('type')
                    ->label('Tipe Materi')
                    ->options([
                        'video' => 'Link Video (YouTube / Zoom)',
                        'pdf' => 'File Dokumen PDF (Upload)',
                        'link' => 'Tautan Eksternal / Google Drive',
                        'text' => 'Artikel / Catatan Teks',
                    ])
                    ->default('video')
                    ->required()
                    ->live(),

                TextInput::make('content_url')
                    ->label('URL Video / Tautan Materi')
                    ->placeholder('https://...')
                    ->visible(fn (Get $get): bool => in_array($get('type'), ['video', 'link'], true))
                    ->columnSpanFull(),

                FileUpload::make('pdf_file')
                    ->label('Upload File PDF Materi (Disk Public)')
                    ->disk('public')
                    ->directory('lms/materials')
                    ->acceptedFileTypes(['application/pdf'])
                    ->visible(fn (Get $get): bool => $get('type') === 'pdf')
                    ->columnSpanFull(),

                RichEditor::make('body')
                    ->label('Isi Materi / Catatan Tambahan')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Materi')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->color(fn (string $state): string => match ($state) {
                        'video' => 'danger',
                        'pdf' => 'warning',
                        'link' => 'info',
                        'text' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('content_url')
                    ->label('Tautan / File')
                    ->limit(40)
                    ->placeholder('Materi Teks'),

                TextColumn::make('uploader.name')
                    ->label('Diunggah Oleh')
                    ->placeholder('-'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Unggah Materi Baru')
                    ->mutateDataUsing(function (array $data): array {
                        $data['uploaded_by'] = $data['uploaded_by'] ?? Auth::id();
                        if (($data['type'] ?? '') === 'pdf' && ! empty($data['pdf_file'])) {
                            $data['content_url'] = $data['pdf_file'];
                        }
                        unset($data['pdf_file']);

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(function (array $data): array {
                        if (($data['type'] ?? '') === 'pdf') {
                            $data['pdf_file'] = $data['content_url'] ?? null;
                        }

                        return $data;
                    })
                    ->mutateDataUsing(function (array $data): array {
                        if (($data['type'] ?? '') === 'pdf' && ! empty($data['pdf_file'])) {
                            $data['content_url'] = $data['pdf_file'];
                        }
                        unset($data['pdf_file']);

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
