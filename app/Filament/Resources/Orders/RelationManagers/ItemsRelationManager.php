<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Rincian Item Pesanan (Kelas & Merchandise)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable(),

                TextColumn::make('product.type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'batch_class' => 'Kelas Batch',
                        'short_class' => 'Short Class',
                        'merchandise' => 'Merchandise',
                        default => $state,
                    }),

                TextColumn::make('batch.name')
                    ->label('Batch')
                    ->placeholder('-'),

                TextColumn::make('productVariant.name')
                    ->label('Varian Merchandise')
                    ->placeholder('-'),

                TextColumn::make('quantity')
                    ->label('Qty')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? number_format((float) $state, 0, ',', '.') : '0'),

                TextColumn::make('unit_price')
                    ->label('Harga Satuan')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0'),

                TextColumn::make('subtotal')
                    ->label('Subtotal')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0'),
            ]);
    }
}
