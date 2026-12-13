<?php

namespace App\Filament\Resources\NotificationLogs;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;

use App\Filament\Resources\NotificationLogs\Pages\ListNotificationLogs;
use App\Models\NotificationLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class NotificationLogResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = NotificationLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Web Setup & Akses';

    protected static ?string $navigationLabel = 'Log Notifikasi';

    protected static ?string $modelLabel = 'Log Notifikasi';

    protected static ?string $pluralModelLabel = 'Riwayat Log Notifikasi (Email & WA)';

    protected static ?int $navigationSort = 8;

    protected static ?string $recordTitleAttribute = 'type';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('type')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('sent_at')
                    ->label('Waktu Kirim')
                    ->dateTime('d M Y H:i:s')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('channel')
                    ->label('Channel')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->color(fn (string $state): string => $state === 'whatsapp' ? 'success' : 'info'),

                TextColumn::make('type')
                    ->label('Tipe Notifikasi')
                    ->badge()
                    ->color('primary')
                    ->searchable(),

                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('recipient')
                    ->label('Penerima')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('subject')
                    ->label('Subjek')
                    ->limit(50)
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->color(fn (string $state): string => $state === 'sent' ? 'success' : 'danger'),

                TextColumn::make('error_message')
                    ->label('Error')
                    ->placeholder('-')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                DatePeriodFilter::make('created_at', 'Periode Notifikasi'),
                SelectFilter::make('channel')
                    ->label('Channel')
                    ->options([
                        'email' => 'Email',
                        'whatsapp' => 'WhatsApp',
                    ]),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'sent' => 'Sent (Terkirim)',
                        'failed' => 'Failed (Gagal)',
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotificationLogs::route('/'),
        ];
    }
}
