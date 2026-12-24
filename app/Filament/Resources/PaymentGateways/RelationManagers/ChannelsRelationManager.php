<?php

namespace App\Filament\Resources\PaymentGateways\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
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
                Section::make('Informasi Channel Pembayaran')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Metode Pembayaran')
                            ->placeholder('Misal: QRIS / VA BCA / Transfer Bank BSI Manual')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('code')
                            ->label('Kode Channel')
                            ->placeholder('Misal: qris / bca_va / bsi_manual')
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

                        Toggle::make('is_manual')
                            ->label('Metode Manual (Transfer Rekening / QRIS Statis)')
                            ->default(false)
                            ->live(),

                        Toggle::make('is_active')
                            ->label('Channel Aktif')
                            ->default(true)
                            ->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Konfigurasi Rekening Manual & QRIS Statis')
                    ->description('Isi informasi rekening bank atau unggah gambar QRIS statis untuk metode pembayaran manual.')
                    ->visible(fn (Get $get): bool => (bool) $get('is_manual'))
                    ->schema([
                        TextInput::make('account_name')
                            ->label('Atas Nama Rekening / Merchant QRIS')
                            ->placeholder('Misal: Yayasan Muslim Quranic Academy (MIQA)')
                            ->maxLength(255),

                        TextInput::make('account_number')
                            ->label('Nomor Rekening / NMID QRIS')
                            ->placeholder('Misal: 7188990011')
                            ->maxLength(255),

                        FileUpload::make('qris_image_path')
                            ->label('Gambar QRIS Statis (Opsional)')
                            ->image()
                            ->disk('public')
                            ->directory('payments/qris')
                            ->columnSpanFull(),

                        Textarea::make('instructions')
                            ->label('Instruksi Pembayaran Manual')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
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
                    ->sortable()
                    ->description(fn ($record): ?string => $record->is_manual
                        ? trim(($record->account_number ? $record->account_number . ' — ' : '') . ($record->account_name ?? ''))
                        : null),

                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('gray')
                    ->searchable(),

                IconColumn::make('is_manual')
                    ->label('Manual')
                    ->boolean(),

                ImageColumn::make('qris_image_path')
                    ->label('QRIS')
                    ->disk('public')
                    ->square(),

                TextColumn::make('fee_flat')
                    ->label('Biaya Flat')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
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
