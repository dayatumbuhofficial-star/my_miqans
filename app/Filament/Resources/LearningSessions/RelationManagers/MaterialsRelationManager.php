<?php

namespace App\Filament\Resources\LearningSessions\RelationManagers;

use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MaterialsRelationManager extends RelationManager
{
    protected static string $relationship = 'materials';

    protected static ?string $title = 'Materi / Pelajaran dalam Pertemuan Ini (Bisa 2+ Materi)';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('uploaded_by')
                    ->default(fn (): ?int => Auth::id()),

                TextInput::make('title')
                    ->label('Judul Materi / Pelajaran')
                    ->placeholder('Misal: Materi 1 — Aqidah / Materi 2 — Public Speaking')
                    ->required()
                    ->maxLength(255),

                Select::make('mentor_id')
                    ->label('Mentor / Coach Pengampu Materi')
                    ->options(fn (): array => User::role(['mentor', 'super_admin', 'admin_internal'])->orderBy('name')->pluck('name', 'id')->all())
                    ->default(fn (): ?int => Auth::id())
                    ->searchable()
                    ->preload()
                    ->nullable(),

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

                TextInput::make('sort_order')
                    ->label('Urutan Materi')
                    ->numeric()
                    ->default(1)
                    ->minValue(0),

                Select::make('video_source')
                    ->label('Sumber Video')
                    ->options([
                        'url' => 'Link Video (YouTube / Vimeo / Google Drive)',
                        'upload' => 'Upload File Video (MP4 / WebM)',
                        'embed' => 'Embed Code (<iframe>)',
                    ])
                    ->default('url')
                    ->required()
                    ->live()
                    ->visible(fn (Get $get): bool => $get('type') === 'video')
                    ->columnSpanFull(),

                TextInput::make('content_url')
                    ->label(fn (Get $get): string => $get('type') === 'video'
                        ? 'URL Video (YouTube / Vimeo / Google Drive)'
                        : 'URL Tautan Materi')
                    ->placeholder('https://www.youtube.com/watch?v=...')
                    ->visible(fn (Get $get): bool => $get('type') === 'link' || ($get('type') === 'video' && ($get('video_source') ?? 'url') === 'url'))
                    ->columnSpanFull(),

                FileUpload::make('video_file_path')
                    ->label('Upload File Video (MP4 / WebM)')
                    ->disk('public')
                    ->directory('lms/videos')
                    ->acceptedFileTypes(['video/mp4', 'video/webm'])
                    ->maxSize(102400)
                    ->visible(fn (Get $get): bool => $get('type') === 'video' && $get('video_source') === 'upload')
                    ->columnSpanFull(),

                Textarea::make('video_embed_code')
                    ->label('Kode Embed Video (<iframe>)')
                    ->placeholder('<iframe src="https://..." width="100%" height="400" allowfullscreen></iframe>')
                    ->rows(3)
                    ->visible(fn (Get $get): bool => $get('type') === 'video' && $get('video_source') === 'embed')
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
        /** @var LearningSession $session */
        $session = $this->getOwnerRecord();
        $isPerMaterial = ($session->attendance_mode ?? 'per_meeting') === 'per_material';

        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Judul Materi / Pelajaran')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (LearningMaterial $record): ?string => $isPerMaterial && filled($record->attendance_token)
                        ? "Token Absensi: {$record->attendance_token}"
                        : null),

                TextColumn::make('mentor.name')
                    ->label('Mentor / Coach')
                    ->placeholder('-')
                    ->badge()
                    ->color('primary'),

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

                IconColumn::make('is_attendance_open')
                    ->label('Absensi Dibuka')
                    ->boolean()
                    ->visible($isPerMaterial),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Materi / Pelajaran')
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
                Action::make('toggle_material_attendance')
                    ->label(fn (LearningMaterial $record): string => $record->is_attendance_open ? 'Tutup Absensi' : 'Buka Absensi Materi')
                    ->icon(Heroicon::OutlinedQrCode)
                    ->color(fn (LearningMaterial $record): string => $record->is_attendance_open ? 'danger' : 'success')
                    ->visible($isPerMaterial)
                    ->action(function (LearningMaterial $record): void {
                        $opening = ! $record->is_attendance_open;
                        $token = filled($record->attendance_token) ? $record->attendance_token : strtoupper(Str::random(6));

                        $record->update([
                            'is_attendance_open' => $opening,
                            'attendance_token' => $token,
                        ]);

                        Notification::make()
                            ->title($opening ? "Absensi Materi '{$record->title}' DIBUKA (Token: {$token})" : "Absensi Materi '{$record->title}' DITUTUP.")
                            ->success()
                            ->send();
                    }),

                Action::make('scan_material_qr')
                    ->label('Scan QR Materi')
                    ->icon(Heroicon::OutlinedCamera)
                    ->color('info')
                    ->visible($isPerMaterial)
                    ->url(fn (LearningMaterial $record): string => route('admin.learning-sessions.scan', [
                        'session' => $record->learning_session_id,
                        'material' => $record->id,
                    ]))
                    ->openUrlInNewTab(),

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
