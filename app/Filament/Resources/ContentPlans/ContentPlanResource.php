<?php

namespace App\Filament\Resources\ContentPlans;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Resources\ContentPlans\Pages\CreateContentPlan;
use App\Filament\Resources\ContentPlans\Pages\EditContentPlan;
use App\Filament\Resources\ContentPlans\Pages\ListContentPlans;
use App\Models\ContentPlan;
use App\Services\AdminPageActivityLogger;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ContentPlanResource extends Resource
{
    use AppliesGlobalDateFilter;

    protected static function globalDateFilterColumn(): string
    {
        return 'scheduled_date';
    }

    protected static function globalDateFilterIsDateOnly(): bool
    {
        return true;
    }

    protected static ?string $model = ContentPlan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Content Planner';

    protected static ?string $modelLabel = 'Rencana Konten';

    protected static ?string $pluralModelLabel = 'Content Planner & Kampanye Marketing';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['pic', 'copywriter']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(12)
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'miqa-cp-studio-grid'])
                    ->schema([
                        // KOLOM KIRI (8/12) — Area Kreatif & Materi
                        Group::make([
                            Section::make('Identitas, Format & Platform Konten')
                                ->description('Tentukan judul kampanye, format visual, dan target multi-platform publikasi.')
                                ->icon(Heroicon::OutlinedSparkles)
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Judul Konten / Kampanye')
                                        ->placeholder('Misal: Reels Testimoni Alumni Batch 9 — Perubahan Hidup Setelah Ikut MIQA')
                                        ->required()
                                        ->maxLength(255)
                                        ->columnSpanFull(),

                                    ToggleButtons::make('content_format')
                                        ->label('Format Konten')
                                        ->options(ContentPlan::CONTENT_FORMATS)
                                        ->icons([
                                            'carousel' => Heroicon::OutlinedSquares2x2,
                                            'single_image' => Heroicon::OutlinedPhoto,
                                            'video_portrait' => Heroicon::OutlinedDevicePhoneMobile,
                                            'video_landscape' => Heroicon::OutlinedFilm,
                                        ])
                                        ->inline()
                                        ->default('video_portrait')
                                        ->required()
                                        ->columnSpanFull(),

                                    Select::make('platforms')
                                        ->label('Platform Publikasi')
                                        ->helperText('Bisa pilih lebih dari 1 platform sekaligus atau tambahkan platform baru dengan tombol (+).')
                                        ->multiple()
                                        ->searchable()
                                        ->preload()
                                        ->options(fn (): array => ContentPlan::allPlatformOptions())
                                        ->default(['Instagram'])
                                        ->required()
                                        ->createOptionModalHeading('Tambah Platform Sosial Media Baru')
                                        ->createOptionForm([
                                            TextInput::make('name')
                                                ->label('Nama Platform Baru')
                                                ->placeholder('Misal: Lemon8, Pinterest, Telegram, Podcast')
                                                ->required()
                                                ->maxLength(60),
                                        ])
                                        ->createOptionUsing(fn (array $data): string => ContentPlan::addCustomPlatform((string) $data['name']))
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Brief Kreatif & Copywriting')
                                ->description('Tulis naskah hook/script/caption dan catatan arahan visual untuk tim desain/video.')
                                ->icon(Heroicon::OutlinedPencilSquare)
                                ->schema([
                                    Textarea::make('copywriting_text')
                                        ->label('Naskah Copywriting (Hook, Script & Caption)')
                                        ->placeholder("Hook 3 detik pertama:\n...\n\nIsi Script / Body:\n...\n\nCTA & Caption:\n...")
                                        ->rows(6)
                                        ->columnSpanFull(),

                                    Textarea::make('brief')
                                        ->label('Catatan Brief Visual / Arahan Produksi')
                                        ->placeholder('Arahan warna, referensi gaya editing, musik latar, atau properti shooting...')
                                        ->rows(4)
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Aset & Referensi Inspirasi')
                                ->description('Sertakan tautan aset produksi, link referensi kompetitor/inspirasi, dan lampiran file.')
                                ->icon(Heroicon::OutlinedPaperClip)
                                ->schema([
                                    TextInput::make('asset_url')
                                        ->label('Link Asset Produksi (Drive / Canva / Figma / Post URL)')
                                        ->placeholder('https://drive.google.com/... atau https://canva.com/...')
                                        ->maxLength(500)
                                        ->columnSpanFull(),

                                    Textarea::make('reference_links')
                                        ->label('Link Referensi Inspirasi / Kompetitor')
                                        ->placeholder("https://instagram.com/reel/...\nhttps://tiktok.com/@...")
                                        ->rows(3)
                                        ->columnSpanFull(),

                                    FileUpload::make('reference_attachments')
                                        ->label('Lampiran File Referensi (Gambar / PDF)')
                                        ->multiple()
                                        ->disk('public')
                                        ->directory('content-references')
                                        ->acceptedFileTypes(['image/*', 'application/pdf'])
                                        ->openable()
                                        ->downloadable()
                                        ->reorderable()
                                        ->columnSpanFull(),
                                ]),
                        ])->columnSpan(['default' => 12, 'lg' => 8]),

                        // KOLOM KANAN (4/12) — Panel Jadwal & Tim Produksi
                        Group::make([
                            Section::make('Status & Jadwal Tayang')
                                ->description('Atur tahapan produksi dan target tanggal publikasi.')
                                ->icon(Heroicon::OutlinedCalendarDays)
                                ->schema([
                                    Select::make('status')
                                        ->label('Status Konten')
                                        ->options(ContentPlan::STATUS_OPTIONS)
                                        ->default('draft')
                                        ->required(),

                                    DatePicker::make('scheduled_date')
                                        ->label('Jadwal Tayang')
                                        ->default(fn () => today()->addDays(2)),
                                ]),

                            Section::make('Tim Produksi')
                                ->description('Penanggung jawab utama konten & tim copywriting.')
                                ->icon(Heroicon::OutlinedUsers)
                                ->schema([
                                    Select::make('pic_id')
                                        ->label('PIC / Penanggung Jawab')
                                        ->relationship('pic', 'name')
                                        ->default(fn (): ?int => Auth::id())
                                        ->searchable()
                                        ->preload()
                                        ->nullable(),

                                    Select::make('copywriter_id')
                                        ->label('PIC Copywriting')
                                        ->relationship('copywriter', 'name')
                                        ->helperText('Otomatis terisi jika akun login memiliki role Copywriter.')
                                        ->default(function (): ?int {
                                            $user = Auth::user();
                                            if (! $user) {
                                                return null;
                                            }
                                            $isCopywriter = $user->roles->contains(
                                                fn ($role): bool => str_contains(strtolower((string) $role->name), 'copywrit')
                                            );

                                            return $isCopywriter ? (int) $user->id : null;
                                        })
                                        ->searchable()
                                        ->preload()
                                        ->nullable(),
                                ]),
                        ])->columnSpan(['default' => 12, 'lg' => 4]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('scheduled_date', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Konten')
                    ->searchable(['title', 'brief', 'copywriting_text'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (ContentPlan $record): ?string => $record->brief ? str($record->brief)->limit(55)->toString() : ($record->copywriting_text ? str($record->copywriting_text)->limit(55)->toString() : null)),

                TextColumn::make('platforms')
                    ->label('Platform')
                    ->html()
                    ->state(function (ContentPlan $record): HtmlString {
                        $list = $record->resolvedPlatforms();
                        if ($list === []) {
                            return new HtmlString('<span style="color:#94a3b8;">-</span>');
                        }

                        $pills = array_map(static function (string $name): string {
                            [$bg, $color] = match (strtolower($name)) {
                                'instagram' => ['#fce7f3', '#9d174d'],
                                'tiktok' => ['#0f172a', '#ffffff'],
                                'youtube' => ['#fee2e2', '#991b1b'],
                                'facebook' => ['#dbeafe', '#1d4ed8'],
                                'threads' => ['#e4e4e7', '#27272a'],
                                'linkedin' => ['#e0f2fe', '#0369a1'],
                                'whatsapp channel' => ['#dcfce7', '#166534'],
                                default => ['#f1f5f9', '#334155'],
                            };

                            return '<span style="display:inline-block;padding:2px 8px;border-radius:9999px;font-size:10.5px;font-weight:700;background:' . $bg . ';color:' . $color . ';white-space:nowrap;">' . e($name) . '</span>';
                        }, $list);

                        return new HtmlString('<div style="display:inline-flex;flex-wrap:wrap;gap:4px;max-width:190px;">' . implode('', $pills) . '</div>');
                    }),

                TextColumn::make('content_format')
                    ->label('Format')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, ContentPlan $record): string => $record->formatLabel() ?? '-')
                    ->color(fn (?string $state): string => match ($state) {
                        'carousel' => 'info',
                        'single_image' => 'warning',
                        'video_portrait' => 'primary',
                        'video_landscape' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('pic.name')
                    ->label('PIC')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('copywriter.name')
                    ->label('Copywriter')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('scheduled_date')
                    ->label('Jadwal Tayang & Deadline')
                    ->sortable()
                    ->html()
                    ->state(function (ContentPlan $record): HtmlString {
                        $dateStr = $record->scheduled_date ? e($record->scheduled_date->format('d M Y')) : 'Belum dijadwalkan';
                        $dl = $record->deadlineMeta();

                        return new HtmlString(
                            '<div style="white-space:nowrap;line-height:1.35;">'
                            . '<div style="font-size:12.5px;font-weight:700;color:#061E3A;">' . $dateStr . '</div>'
                            . '<span style="display:inline-block;margin-top:3px;padding:2px 7px;border-radius:9999px;font-size:10px;font-weight:800;background:' . $dl['bg'] . ';color:' . $dl['color'] . ';border:1px solid ' . $dl['border'] . ';">' . e($dl['label']) . '</span>'
                            . '</div>'
                        );
                    }),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ContentPlan::STATUS_OPTIONS[$state] ?? strtoupper($state))
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'in_production' => 'primary',
                        'review' => 'warning',
                        'approved' => 'info',
                        'published' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('platform')
                    ->label('Filter Platform')
                    ->options(fn (): array => ContentPlan::allPlatformOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;
                        if (blank($val)) {
                            return $query;
                        }

                        return $query->where(function (Builder $sub) use ($val): void {
                            $sub->whereJsonContains('platforms', $val)
                                ->orWhere('platform', strtolower((string) $val))
                                ->orWhere('platform', $val);
                        });
                    }),

                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options(ContentPlan::STATUS_OPTIONS),
            ])
            ->recordActions([
                Action::make('preview_content')
                    ->label('Preview')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->action(function (ContentPlan $record, $livewire): void {
                        if (method_exists($livewire, 'openPreview')) {
                            $livewire->openPreview($record->id);
                        }
                    }),
                EditAction::make(),
                DeleteAction::make()
                    ->after(function (ContentPlan $record): void {
                        app(AdminPageActivityLogger::class)->log(
                            pageKey: 'content-plans',
                            action: 'delete',
                            description: "Menghapus rencana konten \"{$record->title}\".",
                            meta: ['content_plan_id' => $record->id, 'title' => $record->title],
                        );
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(function (EloquentCollection $records): void {
                            $titles = $records->pluck('title')->take(5)->implode(', ');
                            $count = $records->count();
                            app(AdminPageActivityLogger::class)->log(
                                pageKey: 'content-plans',
                                action: 'delete',
                                description: "Menghapus {$count} rencana konten secara massal ({$titles}).",
                                meta: ['count' => $count],
                            );
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContentPlans::route('/'),
            'create' => CreateContentPlan::route('/create'),
            'edit' => EditContentPlan::route('/{record}/edit'),
        ];
    }
}
