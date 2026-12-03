<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Resources\LearningSessions\LearningSessionResource;
use App\Models\Batch;
use App\Models\LearningSession;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class LearningSessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'learningSessions';

    protected static ?string $title = 'Sesi & Materi Kurikulum';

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
            return 'Modul & Materi E-Learning';
        }

        return 'Sesi & Materi Kurikulum';
    }

    public function form(Schema $schema): Schema
    {
        /** @var Product $product */
        $product = $this->getOwnerRecord();
        $isDigital = $product->type === 'digital_product';

        return $schema
            ->components([
                TextInput::make('title')
                    ->label($isDigital ? 'Judul Modul / Bab E-Learning' : 'Judul Sesi Pembelajaran')
                    ->placeholder($isDigital ? 'Misal: Modul 1 — Pengenalan Materi' : 'Misal: Pertemuan 1 — Fondasi Materi')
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

                Select::make('mentor_id')
                    ->label('Mentor / Pengajar')
                    ->options(fn (): array => User::role(['mentor', 'super_admin', 'admin_internal'])->pluck('name', 'id')->all())
                    ->default(fn (): ?int => Auth::id())
                    ->searchable()
                    ->preload()
                    ->nullable(),

                DateTimePicker::make('scheduled_at')
                    ->label($isDigital ? 'Jadwal Rilis (Opsional)' : 'Jadwal Pelaksanaan')
                    ->default(fn () => $isDigital ? null : now())
                    ->required(! $isDigital),

                RichEditor::make('description')
                    ->label('Ringkasan / Deskripsi Modul')
                    ->columnSpanFull(),

                Repeater::make('materials')
                    ->relationship('materials')
                    ->label('Daftar Isi Materi (Video, PDF, Tautan, atau Teks)')
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Materi Baru')
                    ->schema([
                        Hidden::make('uploaded_by')->default(fn (): ?int => Auth::id()),

                        TextInput::make('title')
                            ->label('Judul Materi')
                            ->placeholder('Misal: Video Pembahasan 1 / Modul PDF')
                            ->required()
                            ->maxLength(255),

                        Select::make('type')
                            ->label('Tipe Materi')
                            ->options([
                                'video' => 'Link Video (YouTube / Vimeo / Zoom)',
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

                        FileUpload::make('content_url')
                            ->label('Upload File PDF Materi')
                            ->disk('public')
                            ->directory('lms/materials')
                            ->acceptedFileTypes(['application/pdf'])
                            ->visible(fn (Get $get): bool => $get('type') === 'pdf')
                            ->columnSpanFull(),

                        RichEditor::make('body')
                            ->label('Isi Materi Teks / Catatan')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        /** @var Product $product */
        $product = $this->getOwnerRecord();
        $isDigital = $product->type === 'digital_product';

        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('title')
                    ->label($isDigital ? 'Judul Modul' : 'Judul Sesi')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('batch.name')
                    ->label('Batch')
                    ->placeholder('-')
                    ->visible(! $isDigital),

                TextColumn::make('materials_count')
                    ->label('Jumlah Materi')
                    ->counts('materials')
                    ->badge()
                    ->color('info'),

                TextColumn::make('scheduled_at')
                    ->label($isDigital ? 'Jadwal Rilis' : 'Jadwal Sesi')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Akses Mandiri (Fleksibel)'),
            ])
            ->headerActions([
                CreateAction::make()->label($isDigital ? 'Tambah Modul & Materi' : 'Tambah Sesi & Materi'),
            ])
            ->recordActions([
                Action::make('open_session_detail')
                    ->label('Kelola Detail Sesi')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (LearningSession $record): string => LearningSessionResource::getUrl('edit', ['record' => $record])),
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
