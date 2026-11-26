<?php

namespace App\Filament\Resources\PaymentGateways\RelationManagers;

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

class ChannelsRelationManager extends RelationManager
{
    protected static string $relationship = 'channels';

    protected static ?string $title = 'Metode Pembayaran (Payment Channels)';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Metode Pembayaran')
                    ->placeholder('Misal: QRIS / VA BCA / ShopeePay')
                    ->required()
                    ->maxLength(255),

                TextInput::make('code')
                    ->label('Kode Channel')
                    ->placeholder('Misal: qris / bca_va / shopeepay')
                    ->required()
                    ->maxLength(255),

                TextInput::make('fee_flat')
                    ->label('Biaya Admin Flat (Rp)')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),

                TextInput::make('fee_percent')
                    ->label('Biaya Admin Persen (%)')
                    ->numeric()
                    ->suffix('%')
                    ->step('0.01')
                    ->default(0)
                    ->required(),

                Toggle::make('is_active')
                    ->label('Channel Aktif')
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
                    ->label('Nama Channel')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('gray')
                    ->searchable(),

                TextColumn::make('fee_flat')
                    ->label('Biaya Flat')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('fee_percent')
                    ->label('Biaya Persen')
                    ->suffix('%')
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
                    ->label('Tambah Channel'),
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
