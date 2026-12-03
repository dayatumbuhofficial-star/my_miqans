<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\Product;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class BatchesRelationManager extends RelationManager
{
    protected static string $relationship = 'batches';

    protected static ?string $title = 'Batch Kelas (Angkatan)';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if (($ownerRecord instanceof Product) && ($ownerRecord->type !== 'batch_class')) {
            return false;
        }

        return parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Batch')
                    ->placeholder('Misal: Batch 10')
                    ->required()
                    ->maxLength(255),

                TextInput::make('code')
                    ->label('Kode Batch')
                    ->placeholder('Misal: MIQA-B10')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),

                Select::make('ketua_protokoler_id')
                    ->label('Wali Kelas (Ketua Protokoler)')
                    ->options(fn (): array => User::role(['ketua_protokoler', 'super_admin', 'admin_internal'])->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->nullable(),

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
                    ->nullable(),

                Select::make('status')
                    ->label('Status Batch')
                    ->options([
                        'open' => 'Dibuka (Open)',
                        'ongoing' => 'Sedang Berjalan (Ongoing)',
                        'completed' => 'Selesai (Completed)',
                        'closed' => 'Ditutup (Closed)',
                    ])
                    ->default('open')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('code')->label('Kode')->badge()->color('gray'),
                TextColumn::make('name')->label('Nama Batch')->weight('bold')->searchable(),
                TextColumn::make('start_date')->label('Mulai')->date('d M Y'),
                TextColumn::make('quota')->label('Kuota'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Batch Baru'),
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
}
