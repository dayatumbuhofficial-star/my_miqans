<?php

namespace App\Filament\Resources\CommunityGroups;

use App\Filament\Concerns\AppliesGlobalDateFilter;

use App\Filament\Pages\CommunityChatPage;
use App\Filament\Resources\CommunityGroups\Pages\CreateCommunityGroup;
use App\Filament\Resources\CommunityGroups\Pages\EditCommunityGroup;
use App\Filament\Resources\CommunityGroups\Pages\ListCommunityGroups;
use App\Filament\Resources\CommunityGroups\RelationManagers\MembersRelationManager;
use App\Models\Batch;
use App\Models\CommunityGroup;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\Action;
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
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class CommunityGroupResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = CommunityGroup::class;

    protected static ?string $slug = 'community-groups';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Grup Komunitas';

    protected static ?string $modelLabel = 'Grup Komunitas';

    protected static ?string $pluralModelLabel = 'Grup Komunitas MIQANS';

    protected static ?int $navigationSort = 8;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->where('type', '!=', CommunityGroup::TYPE_DIRECT_ADMIN);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Konfigurasi Grup Komunitas')
                    ->description('Kelola channel komunitas MIQANS, hubungkan ke Produk/Batch, atau aktifkan Mode Pengumuman (locked).')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Grup / Channel')
                            ->placeholder('Misal: Kelas Full Stack — Batch 9')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('slug', Str::slug((string) $state))),

                        TextInput::make('slug')
                            ->label('Slug Channel')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Select::make('type')
                            ->label('Tipe Grup')
                            ->options(CommunityGroup::TYPES)
                            ->default('custom')
                            ->required(),

                        Select::make('product_id')
                            ->label('Terkait Produk / Program (Opsional)')
                            ->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('batch_id')
                            ->label('Terkait Batch Kelas (Opsional)')
                            ->options(fn (): array => Batch::orderByDesc('id')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Toggle::make('is_locked')
                            ->label('Mode Pengumuman (Hanya Admin/Mentor/Moderator yang dapat mengirim pesan)')
                            ->default(false),

                        Toggle::make('is_active')
                            ->label('Grup Aktif')
                            ->default(true),

                        Textarea::make('description')
                            ->label('Deskripsi Channel')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')
                    ->label('Channel')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->prefix('# ')
                    ->description(fn (CommunityGroup $record): string => $record->slug),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CommunityGroup::TYPES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'global' => 'primary',
                        'batch' => 'warning',
                        'product' => 'info',
                        'alumni' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('members_count')
                    ->label('Anggota')
                    ->counts('members')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('messages_count')
                    ->label('Pesan')
                    ->counts('messages')
                    ->badge()
                    ->color('info'),

                IconColumn::make('is_locked')
                    ->label('Mode Pengumuman')
                    ->boolean(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe Grup')
                    ->options(CommunityGroup::TYPES),
            ])
            ->recordActions([
                Action::make('open_chat')
                    ->label('Buka Ruang Chat & Moderasi')
                    ->icon(Heroicon::OutlinedChatBubbleOvalLeftEllipsis)
                    ->color('primary')
                    ->url(fn (CommunityGroup $record): string => CommunityChatPage::getUrl(['group' => $record->id])),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MembersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCommunityGroups::route('/'),
            'create' => CreateCommunityGroup::route('/create'),
            'edit' => EditCommunityGroup::route('/{record}/edit'),
        ];
    }
}
