<?php

namespace App\Filament\Creator\Resources\Products;

use App\Filament\Creator\Resources\Products\Pages\CreateCreatorProduct;
use App\Filament\Creator\Resources\Products\Pages\EditCreatorProduct;
use App\Filament\Creator\Resources\Products\Pages\ListCreatorProducts;
use App\Models\Product;
use App\Models\ProductCategory;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CreatorProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static bool $shouldSkipAuthorization = true;

    protected static ?string $slug = 'products';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Produk Digital Saya';

    protected static ?string $modelLabel = 'Produk Digital';

    protected static ?string $pluralModelLabel = 'Produk Digital Saya (E-Learning & E-Book)';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('creator_id', Auth::id())
            ->where('type', 'digital_product');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Produk Digital (E-Learning / E-Book)')
                    ->description('Kreator dapat menjual produk digital berupa E-Learning Mandiri dan/atau E-Book PDF/ZIP. Produk baru berstatus Draft hingga Anda ajukan review ke Admin MIQA.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Judul E-Learning / E-Book')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('slug', Str::slug((string) $state))),

                        TextInput::make('slug')
                            ->label('Slug URL Publik')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Select::make('product_category_id')
                            ->label('Sub-Kategori Produk Digital')
                            ->options(fn (): array => ProductCategory::active()
                                ->where('parent_type', 'digital_product')
                                ->orderBy('sort_order')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('Hanya menampilkan sub-kategori khusus Produk Digital.'),

                        TextInput::make('price')
                            ->label('Harga Jual (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->default(150000)
                            ->required(),

                        FileUpload::make('thumbnail')
                            ->label('Thumbnail Cover Produk')
                            ->image()
                            ->disk('public')
                            ->directory('products/thumbnails')
                            ->columnSpanFull(),

                        RichEditor::make('description')
                            ->label('Deskripsi Lengkap & Manfaat Produk')
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('File E-Book / Modul Digital (Opsional)')
                    ->description('Unggah file PDF/ZIP jika produk ini berupa E-Book atau menyertakan file unduhan.')
                    ->schema([
                        FileUpload::make('digital_file_path')
                            ->label('File E-Book / Modul (PDF / ZIP)')
                            ->disk('public')
                            ->directory('products/digital')
                            ->acceptedFileTypes(['application/pdf', 'application/zip', 'application/x-zip-compressed'])
                            ->maxSize(51200),

                        TextInput::make('digital_access_url')
                            ->label('Tautan Akses Tambahan (Opsional)')
                            ->url()
                            ->placeholder('https://...')
                            ->maxLength(500),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Varian / Paket Harga (Opsional)')
                    ->description('Buat beberapa tier paket harga untuk E-Learning atau E-Book Anda (misal: Paket Reguler, Paket VIP + Mentoring). Kosongkan jika hanya 1 harga standar.')
                    ->collapsible()
                    ->schema([
                        Repeater::make('variants')
                            ->relationship('variants')
                            ->label('Daftar Paket Harga')
                            ->defaultItems(0)
                            ->orderColumn('sort_order')
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => filled($state['name'] ?? null)
                                ? ($state['name'] . (filled($state['price'] ?? null) ? ' — Rp ' . number_format((float) $state['price'], 0, ',', '.') : ''))
                                : 'Paket Baru')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama Paket / Varian')
                                    ->placeholder('Contoh: Paket Basic / Paket VIP + Mentoring')
                                    ->required()
                                    ->maxLength(160),

                                TextInput::make('price')
                                    ->label('Harga Paket (Rp)')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->minValue(0)
                                    ->required(),

                                TextInput::make('compare_at_price')
                                    ->label('Harga Coret / Normal (Opsional)')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->minValue(0)
                                    ->nullable(),

                                TextInput::make('stock')
                                    ->label('Kuota Peserta (Opsional)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->nullable(),

                                Toggle::make('is_active')
                                    ->label('Aktif')
                                    ->default(true)
                                    ->inline(false),

                                Textarea::make('description')
                                    ->label('Deskripsi / Benefit Paket')
                                    ->placeholder('Jelaskan fasilitas dan bonus yang didapatkan pada paket ini...')
                                    ->rows(2)
                                    ->nullable()
                                    ->columnSpanFull(),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Kurikulum Modul & Materi E-Learning')
                    ->description('Susun modul/bab dan materi pembelajaran (Link Video, Upload MP4, Embed Code, PDF, Link, atau Teks).')
                    ->schema([
                        Repeater::make('learningSessions')
                            ->relationship('learningSessions')
                            ->label('Daftar Modul / Bab')
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Modul Baru')
                            ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                                $data['batch_id'] = null;
                                $data['mentor_id'] = Auth::id();

                                return $data;
                            })
                            ->schema([
                                TextInput::make('title')
                                    ->label('Judul Modul / Bab')
                                    ->placeholder('Misal: Modul 1 — Fondasi Materi')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('meeting_number')
                                    ->label('Urutan Modul')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1),

                                RichEditor::make('description')
                                    ->label('Ringkasan Modul (Opsional)')
                                    ->columnSpanFull(),

                                Repeater::make('materials')
                                    ->relationship('materials')
                                    ->label('Daftar Materi di Modul Ini')
                                    ->defaultItems(0)
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Materi Baru')
                                    ->mutateRelationshipDataBeforeFillUsing(function (array $data): array {
                                        if (($data['type'] ?? '') === 'pdf') {
                                            $data['pdf_file'] = $data['content_url'] ?? null;
                                        }
                                        if (blank($data['video_source'] ?? null)) {
                                            $data['video_source'] = 'url';
                                        }

                                        return $data;
                                    })
                                    ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                                        $data['uploaded_by'] = Auth::id();
                                        $data['mentor_id'] = Auth::id();
                                        if (($data['type'] ?? '') === 'pdf' && ! empty($data['pdf_file'])) {
                                            $data['content_url'] = $data['pdf_file'];
                                        }
                                        unset($data['pdf_file']);
                                        $data['video_source'] = $data['video_source'] ?? 'url';

                                        return $data;
                                    })
                                    ->mutateRelationshipDataBeforeSaveUsing(function (array $data): array {
                                        if (($data['type'] ?? '') === 'pdf' && ! empty($data['pdf_file'])) {
                                            $data['content_url'] = $data['pdf_file'];
                                        }
                                        unset($data['pdf_file']);
                                        $data['video_source'] = $data['video_source'] ?? 'url';

                                        return $data;
                                    })
                                    ->schema([
                                        Hidden::make('uploaded_by')->default(fn (): ?int => Auth::id()),

                                        TextInput::make('title')
                                            ->label('Judul Materi')
                                            ->required()
                                            ->maxLength(255),

                                        Select::make('type')
                                            ->label('Tipe Materi')
                                            ->options([
                                                'video' => 'Video Pembelajaran (Link / Upload MP4 / Embed)',
                                                'pdf' => 'Dokumen PDF (Upload)',
                                                'link' => 'Tautan Eksternal / Drive',
                                                'text' => 'Artikel / Catatan Teks',
                                            ])
                                            ->default('video')
                                            ->required()
                                            ->live(),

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
                                            ->rows(3)
                                            ->visible(fn (Get $get): bool => $get('type') === 'video' && $get('video_source') === 'embed')
                                            ->columnSpanFull(),

                                        FileUpload::make('pdf_file')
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
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Cover')
                    ->disk('public')
                    ->square(),

                TextColumn::make('name')
                    ->label('Produk Digital')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Product $record): string => $record->category?->name ?? 'E-Learning / E-Book'),

                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->sortable(),

                TextColumn::make('learning_sessions_count')
                    ->label('Modul')
                    ->counts('learningSessions')
                    ->badge()
                    ->color('info'),

                TextColumn::make('approval_status')
                    ->label('Status Review')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'approved' => 'Tayang (Disetujui)',
                        'pending_review' => 'Menunggu Review Admin',
                        'rejected' => 'Perlu Revisi',
                        default => 'Draft',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending_review' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->description(fn (Product $record): ?string => $record->approval_status === 'rejected' ? $record->rejection_reason : null),
            ])
            ->recordActions([
                Action::make('submit_review')
                    ->label('Ajukan Review ke Admin MIQA')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('warning')
                    ->visible(fn (Product $record): bool => in_array($record->approval_status, ['draft', 'rejected'], true))
                    ->action(function (Product $record): void {
                        $record->update([
                            'approval_status' => 'pending_review',
                            'is_active' => false,
                            'rejection_reason' => null,
                        ]);

                        Notification::make()
                            ->title('Produk Diajukan untuk Review!')
                            ->body("Produk \"{$record->name}\" masuk ke antrean review Admin MIQA.")
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCreatorProducts::route('/'),
            'create' => CreateCreatorProduct::route('/create'),
            'edit' => EditCreatorProduct::route('/{record}/edit'),
        ];
    }
}
