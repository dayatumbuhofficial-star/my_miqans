<?php

namespace App\Filament\Resources\ContentPlans;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;
use App\Filament\Resources\ContentPlans\Pages\CreateContentPlan;
use App\Filament\Resources\ContentPlans\Pages\EditContentPlan;
use App\Filament\Resources\ContentPlans\Pages\ListContentPlans;
use App\Models\ContentPlan;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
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

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Perencanaan Konten & Kampanye Marketing MIQA')
                    ->description('Kelola jadwal konten media sosial, brief kreatif, dan link aset publikasi.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Konten / Kampanye')
                            ->placeholder('Misal: Reels Testimoni Alumni Batch 8')
                            ->required()
                            ->maxLength(255),

                        Select::make('platform')
                            ->label('Platform Publikasi')
                            ->options([
                                'instagram' => 'Instagram',
                                'tiktok' => 'TikTok',
                                'youtube' => 'YouTube',
                                'threads' => 'Threads',
                                'website' => 'Website / Artikel MIQA',
                            ])
                            ->default('instagram')
                            ->required(),

                        Select::make('pic_id')
                            ->label('PIC / Penanggung Jawab')
                            ->relationship('pic', 'name')
                            ->default(fn (): ?int => Auth::id())
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        DatePicker::make('scheduled_date')
                            ->label('Jadwal Tayang')
                            ->default(fn () => today()->addDays(2)),

                        Select::make('status')
                            ->label('Status Konten')
                            ->options([
                                'draft' => 'Draft / Ide',
                                'in_production' => 'Produksi',
                                'review' => 'Menunggu Review',
                                'approved' => 'Approved (Siap Tayang)',
                                'published' => 'Published (Sudah Tayang)',
                            ])
                            ->default('draft')
                            ->required(),

                        TextInput::make('asset_url')
                            ->label('Link Asset (Drive / Canva / Figma / Post URL)')
                            ->placeholder('https://...')
                            ->maxLength(500),

                        Textarea::make('brief')
                            ->label('Content Brief / Script / Caption')
                            ->rows(4)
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
            ->defaultSort('scheduled_date', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Konten')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ContentPlan $record): ?string => $record->brief ? str($record->brief)->limit(55)->toString() : null),

                TextColumn::make('platform')
                    ->label('Platform')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'instagram' => 'danger',
                        'tiktok' => 'primary',
                        'youtube' => 'warning',
                        'threads' => 'gray',
                        'website' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('pic.name')
                    ->label('PIC')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('scheduled_date')
                    ->label('Jadwal Tayang')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'DRAFT / IDE',
                        'in_production' => 'PRODUKSI',
                        'review' => 'REVIEW',
                        'approved' => 'APPROVED',
                        'published' => 'PUBLISHED',
                        default => strtoupper($state),
                    })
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
                DatePeriodFilter::make('scheduled_date', 'Periode Jadwal Tayang', isDateOnly: true),
                SelectFilter::make('platform')
                    ->label('Filter Platform')
                    ->options([
                        'instagram' => 'Instagram',
                        'tiktok' => 'TikTok',
                        'youtube' => 'YouTube',
                        'threads' => 'Threads',
                        'website' => 'Website',
                    ]),

                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options([
                        'draft' => 'Draft / Ide',
                        'in_production' => 'Produksi',
                        'review' => 'Review',
                        'approved' => 'Approved',
                        'published' => 'Published',
                    ]),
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
            'index' => ListContentPlans::route('/'),
            'create' => CreateContentPlan::route('/create'),
            'edit' => EditContentPlan::route('/{record}/edit'),
        ];
    }
}
