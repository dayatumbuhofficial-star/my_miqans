<?php

namespace App\Filament\Creator\Resources\Pixels;

use App\Filament\Creator\Resources\Pixels\Pages\CreateCreatorPixel;
use App\Filament\Creator\Resources\Pixels\Pages\EditCreatorPixel;
use App\Filament\Creator\Resources\Pixels\Pages\ListCreatorPixels;
use App\Models\CreatorPixel;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class CreatorPixelResource extends Resource
{
    protected static ?string $model = CreatorPixel::class;

    protected static bool $shouldSkipAuthorization = true;

    protected static ?string $slug = 'pixels';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracketSquare;

    protected static ?string $navigationLabel = 'Pixel Saya';

    protected static ?string $modelLabel = 'Tracking Pixel';

    protected static ?string $pluralModelLabel = 'Tracking Pixel Iklan Saya';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', Auth::id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pengaturan Tracking Pixel Kreator')
                    ->description('Pixel aktif milik Anda akan otomatis ditembakkan saat pengunjung membuka halaman produk Anda (/products/{slug}) dan saat checkout produk Anda.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Label Pixel')
                            ->placeholder('Contoh: Meta Pixel Ads E-Book')
                            ->required()
                            ->maxLength(255),

                        Select::make('platform')
                            ->label('Platform Iklan')
                            ->options(CreatorPixel::platformOptions())
                            ->default('meta_pixel')
                            ->required(),

                        TextInput::make('pixel_id')
                            ->label('Pixel ID / Container ID')
                            ->placeholder('Contoh: 123456789012345 / GTM-XXXXXX')
                            ->maxLength(255)
                            ->nullable(),

                        Toggle::make('is_active')
                            ->label('Aktifkan Pixel Ini')
                            ->default(true),

                        Textarea::make('header_script')
                            ->label('Custom Header Script (Opsional — di dalam <head>)')
                            ->rows(3)
                            ->columnSpanFull()
                            ->nullable(),

                        Textarea::make('footer_script')
                            ->label('Custom Footer Script (Opsional — sebelum </body>)')
                            ->rows(3)
                            ->columnSpanFull()
                            ->nullable(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Pixel')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('platform')
                    ->label('Platform')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CreatorPixel::platformOptions()[$state] ?? $state)
                    ->color('info'),

                TextColumn::make('pixel_id')
                    ->label('Pixel ID')
                    ->fontFamily('mono')
                    ->placeholder('-'),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCreatorPixels::route('/'),
            'create' => CreateCreatorPixel::route('/create'),
            'edit' => EditCreatorPixel::route('/{record}/edit'),
        ];
    }
}
