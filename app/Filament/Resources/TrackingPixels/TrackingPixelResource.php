<?php

namespace App\Filament\Resources\TrackingPixels;

use App\Filament\Concerns\AppliesGlobalDateFilter;

use App\Filament\Resources\TrackingPixels\Pages\CreateTrackingPixel;
use App\Filament\Resources\TrackingPixels\Pages\EditTrackingPixel;
use App\Filament\Resources\TrackingPixels\Pages\ListTrackingPixels;
use App\Models\TrackingPixel;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class TrackingPixelResource extends Resource
{
    use AppliesGlobalDateFilter;

    protected static ?string $model = TrackingPixel::class;

    protected static ?string $slug = 'tracking-pixels';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Web Setup & Akses';

    protected static ?string $navigationLabel = 'Tracking Pixel & Tag Manager';

    protected static ?string $modelLabel = 'Tracking Pixel';

    protected static ?string $pluralModelLabel = 'Tracking Pixel & Tag Manager';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * Platform label dictionary.
     *
     * @return array<string, string>
     */
    public static function platformOptions(): array
    {
        return [
            'google_tag_manager' => 'Google Tag Manager (GTM)',
            'meta_pixel' => 'Meta Pixel (Facebook / Instagram)',
            'tiktok_pixel' => 'TikTok Pixel',
            'snackvideo_pixel' => 'SnackVideo Pixel',
            'google_analytics' => 'Google Analytics 4 (GA4)',
            'custom' => 'Custom Script / Lainnya',
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas & Platform Tracking Pixel')
                    ->description('Anda dapat menambahkan lebih dari 1 pixel untuk platform yang sama (misal: 2 Meta Pixel untuk kampanye iklan berbeda atau 2 GTM Container).')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama / Label Pixel')
                            ->placeholder('Misal: Meta Pixel Utama MIQA atau Meta Pixel Ads Batch 9')
                            ->required()
                            ->maxLength(255),

                        Select::make('platform')
                            ->label('Platform')
                            ->options(static::platformOptions())
                            ->default('meta_pixel')
                            ->required(),

                        TextInput::make('pixel_id')
                            ->label('Pixel ID / Container ID (Opsional)')
                            ->placeholder('Misal: GTM-XXXXXXX, 123456789012345, CXXXXXXX, SV-XXXXXXX, atau G-XXXXXXX')
                            ->helperText('Jika diisi, sistem otomatis meng-generate base script resmi platform di <head> (dan <noscript> di <body> untuk GTM).')
                            ->maxLength(120),

                        TextInput::make('sort_order')
                            ->label('Urutan Render (Sort Order)')
                            ->numeric()
                            ->default(0)
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Status Aktif (Render di Storefront)')
                            ->default(true)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Custom Script Header (<head>) & Footer (Sebelum </body>)')
                    ->description('Setiap pixel memiliki kolom script Header dan Footer terpisah apabila Anda ingin menyisipkan snippet HTML/JavaScript kustom atau event tambahan.')
                    ->schema([
                        Textarea::make('header_script')
                            ->label('Header Script — Dirender di dalam <head>')
                            ->placeholder("<!-- Contoh script atau meta verification di <head> -->\n<script>...</script>")
                            ->rows(6)
                            ->extraInputAttributes(['class' => 'font-mono text-xs']),

                        Textarea::make('footer_script')
                            ->label('Footer / Body Script — Dirender sebelum </body>')
                            ->placeholder("<!-- Contoh noscript atau custom body/footer script sebelum </body> -->\n<script>...</script>")
                            ->rows(6)
                            ->extraInputAttributes(['class' => 'font-mono text-xs']),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->reorderable('sort_order')
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable()
                    ->width('60px'),

                TextColumn::make('name')
                    ->label('Nama Pixel / Kampanye')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('platform')
                    ->label('Platform')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => static::platformOptions()[$state] ?? ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'google_tag_manager' => 'info',
                        'meta_pixel' => 'primary',
                        'tiktok_pixel' => 'danger',
                        'snackvideo_pixel' => 'warning',
                        'google_analytics' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('pixel_id')
                    ->label('Pixel / Container ID')
                    ->placeholder('Custom Script Only')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('scripts_indicator')
                    ->label('Kustom Script')
                    ->badge()
                    ->state(function (TrackingPixel $record): string {
                        $parts = [];
                        if (filled($record->header_script)) {
                            $parts[] = 'Head';
                        }
                        if (filled($record->footer_script)) {
                            $parts[] = 'Footer';
                        }

                        return empty($parts) ? 'Auto Base Script' : implode(' + ', $parts);
                    })
                    ->color(fn (string $state): string => $state === 'Auto Base Script' ? 'gray' : 'success'),

                ToggleColumn::make('is_active')
                    ->label('Aktif'),

                TextColumn::make('updated_at')
                    ->label('Terakhir Diubah')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('platform')
                    ->label('Filter Platform')
                    ->options(static::platformOptions()),

                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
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
            'index' => ListTrackingPixels::route('/'),
            'create' => CreateTrackingPixel::route('/create'),
            'edit' => EditTrackingPixel::route('/{record}/edit'),
        ];
    }
}
