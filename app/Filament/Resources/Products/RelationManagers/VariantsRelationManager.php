<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Varian Merchandise (Ukuran / Warna & Stok)';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if (($ownerRecord instanceof Product) && ($ownerRecord->type !== 'merchandise')) {
            return false;
        }

        return parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Varian (Ukuran / Warna)')
                    ->placeholder('Misal: L / Navy Gold')
                    ->required()
                    ->maxLength(255),

                TextInput::make('sku')
                    ->label('Kode SKU')
                    ->placeholder('Misal: MIQA-TSHIRT-NVY-L')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),

                TextInput::make('price_adjustment')
                    ->label('Selisih Harga (+/- Rp)')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),

                TextInput::make('stock')
                    ->label('Stok Tersedia')
                    ->numeric()
                    ->default(0)
                    ->required(),

                TextInput::make('weight_grams')
                    ->label('Berat (Gram)')
                    ->numeric()
                    ->suffix('gram')
                    ->default(250)
                    ->required(),

                Toggle::make('is_active')
                    ->label('Varian Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Varian')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->copyable()
                    ->badge()
                    ->color('gray'),

                TextColumn::make('price_adjustment')
                    ->label('Selisih Harga')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->sortable(),

                TextColumn::make('stock')
                    ->label('Stok')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? number_format((float) $state, 0, ',', '.') : '0')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger')
                    ->sortable(),

                TextColumn::make('weight_grams')
                    ->label('Berat')
                    ->suffix(' gr')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Varian'),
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
