<?php

namespace App\Filament\Resources\Announcements;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;

use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Models\Announcement;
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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AnnouncementResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = Announcement::class;

    protected static ?string $slug = 'announcements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Pengumuman Akademi';

    protected static ?string $modelLabel = 'Pengumuman';

    protected static ?string $pluralModelLabel = 'Papan Pengumuman Akademi';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    public static function categoryOptions(): array
    {
        return [
            'info' => 'Informasi Umum',
            'academic' => 'Akademik & Perkuliahan',
            'event' => 'Event & Agenda Komunitas',
            'urgent' => 'Penting / Urgent',
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Pengumuman Akademi MIQA')
                    ->description('Publikasikan pengumuman resmi untuk seluruh peserta MIQANS (Global) atau khusus angkatan/Batch tertentu.')
                    ->schema([
                        Hidden::make('created_by')
                            ->default(fn (): ?int => Auth::id()),

                        TextInput::make('title')
                            ->label('Judul Pengumuman')
                            ->placeholder('Misal: Jadwal Orientasi & Pembukaan Kelas Batch 9')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Select::make('batch_id')
                            ->label('Target Penerima (Batch)')
                            ->relationship('batch', 'name')
                            ->placeholder('Global — Seluruh Peserta & Alumni MIQANS')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('Kosongkan jika pengumuman ditujukan untuk seluruh peserta MIQANS secara global.'),

                        Select::make('category')
                            ->label('Kategori Pengumuman')
                            ->options(static::categoryOptions())
                            ->default('info')
                            ->required(),

                        DateTimePicker::make('published_at')
                            ->label('Waktu Publikasi')
                            ->default(fn () => now())
                            ->required(),

                        Toggle::make('is_pinned')
                            ->label('Sematkan di Atas (Pin Pengumuman Penting)')
                            ->default(false),

                        Toggle::make('is_published')
                            ->label('Terbitkan Sekarang (Publish)')
                            ->default(true),

                        RichEditor::make('body')
                            ->label('Isi Pengumuman')
                            ->required()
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
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Pengumuman')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('batch.name')
                    ->label('Target')
                    ->placeholder('Global (Semua MIQANS)')
                    ->badge()
                    ->color(fn (?string $state): string => filled($state) ? 'primary' : 'info'),

                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => static::categoryOptions()[$state] ?? ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'urgent' => 'danger',
                        'academic' => 'primary',
                        'event' => 'success',
                        default => 'info',
                    }),

                IconColumn::make('is_pinned')
                    ->label('Pin')
                    ->boolean(),

                IconColumn::make('is_published')
                    ->label('Terbit')
                    ->boolean(),

                TextColumn::make('published_at')
                    ->label('Dipublikasikan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('creator.name')
                    ->label('Pembuat')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                DatePeriodFilter::make('created_at', 'Periode Pengumuman'),
                SelectFilter::make('category')
                    ->label('Filter Kategori')
                    ->options(static::categoryOptions()),

                SelectFilter::make('batch_id')
                    ->label('Filter Batch')
                    ->relationship('batch', 'name'),

                TernaryFilter::make('is_pinned')
                    ->label('Status Pin'),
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

    public static function getPages(): array
    {
        return [
            'index' => ListAnnouncements::route('/'),
            'create' => CreateAnnouncement::route('/create'),
            'edit' => EditAnnouncement::route('/{record}/edit'),
        ];
    }
}
