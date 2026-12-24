<?php

namespace App\Filament\Resources\Batches;

use App\Filament\Concerns\AppliesGlobalDateFilter;

use App\Filament\Resources\Batches\Pages\CreateBatch;
use App\Filament\Resources\Batches\Pages\EditBatch;
use App\Filament\Resources\Batches\Pages\ListBatches;
use App\Models\Batch;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class BatchResource extends Resource
{
    use AppliesGlobalDateFilter;

    protected static function globalDateFilterColumn(): string
    {
        return 'start_date';
    }

    protected static function globalDateFilterIsDateOnly(): bool
    {
        return true;
    }
    protected static ?string $model = Batch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Produk & Program';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Batch Kelas';

    protected static ?string $modelLabel = 'Batch Kelas';

    protected static ?string $pluralModelLabel = 'Batch Kelas';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Batch & Jadwal Akademik')
                    ->description('Atur angkatan/batch untuk produk Kelas Batch MIQA.')
                    ->schema([
                        Select::make('product_id')
                            ->label('Produk Kelas Batch')
                            ->relationship(
                                name: 'product',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where('type', 'batch_class'),
                            )
                            ->searchable()
                            ->preload()
                            ->required(),

                        TextInput::make('name')
                            ->label('Nama Batch')
                            ->placeholder('Misal: Batch 9')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('code')
                            ->label('Kode Batch')
                            ->placeholder('Misal: MIQA-B9')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        TextInput::make('quota')
                            ->label('Kuota Peserta')
                            ->numeric()
                            ->default(100)
                            ->minValue(1)
                            ->required(),

                        DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->required(),

                        DatePicker::make('end_date')
                            ->label('Tanggal Selesai')
                            ->required(),

                        Select::make('status')
                            ->label('Status Batch')
                            ->options([
                                'draft' => 'Draft',
                                'open' => 'Open (Pendaftaran Dibuka)',
                                'ongoing' => 'Ongoing (Sedang Berjalan)',
                                'completed' => 'Completed (Selesai)',
                            ])
                            ->default('draft')
                            ->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Penugasan Pengajar & Tim Protokoler')
                    ->description('Tentukan Wali Kelas (Ketua Protokoler), daftar Mentor, dan anggota Protokoler untuk batch ini.')
                    ->schema([
                        Select::make('ketua_protokoler_id')
                            ->label('Ketua Protokoler (Wali Kelas)')
                            ->relationship(
                                name: 'ketuaProtokoler',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->role(['ketua_protokoler', 'super_admin', 'admin_internal']),
                            )
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->columnSpanFull(),

                        Select::make('mentors')
                            ->label('Tim Mentor Pengajar')
                            ->relationship(
                                name: 'mentors',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->role(['mentor', 'super_admin']),
                            )
                            ->multiple()
                            ->searchable()
                            ->preload(),

                        Select::make('protokolers')
                            ->label('Tim Protokoler Pendamping')
                            ->relationship(
                                name: 'protokolers',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->role(['protokoler', 'ketua_protokoler', 'super_admin']),
                            )
                            ->multiple()
                            ->searchable()
                            ->preload(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Batch')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Batch $record): string => $record->code),

                TextColumn::make('product.name')
                    ->label('Produk Kelas')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('ketuaProtokoler.name')
                    ->label('Wali Kelas')
                    ->placeholder('Belum Ditentukan')
                    ->searchable(),

                TextColumn::make('mentors_count')
                    ->label('Mentor')
                    ->counts('mentors')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('protokolers_count')
                    ->label('Protokoler')
                    ->counts('protokolers')
                    ->badge()
                    ->color('info'),

                TextColumn::make('quota')
                    ->label('Kuota')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? number_format((float) $state, 0, ',', '.') : '0')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Str::headline($state))
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'open' => 'info',
                        'ongoing' => 'warning',
                        'completed' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Batch')
                    ->options([
                        'draft' => 'Draft',
                        'open' => 'Open',
                        'ongoing' => 'Ongoing',
                        'completed' => 'Completed',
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

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBatches::route('/'),
            'create' => CreateBatch::route('/create'),
            'edit' => EditBatch::route('/{record}/edit'),
        ];
    }
}
