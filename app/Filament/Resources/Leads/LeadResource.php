<?php

namespace App\Filament\Resources\Leads;

use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Models\Lead;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class LeadResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = Lead::class;

    protected static ?string $slug = 'leads';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Leads Umum';

    protected static ?string $modelLabel = 'Lead';

    protected static ?string $pluralModelLabel = 'Leads Umum (Form & Landing Page)';

    protected static ?int $navigationSort = 9;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin_internal', 'marketing']);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Lead & Sumber Form')
                    ->schema([
                        TextInput::make('name')->label('Nama Lengkap')->required(),
                        TextInput::make('email')->label('Email')->email()->nullable(),
                        TextInput::make('phone')->label('No. WhatsApp')->nullable(),
                        Select::make('status')
                            ->label('Status Follow-Up')
                            ->options(Lead::STATUS_OPTIONS)
                            ->required(),
                        TextInput::make('source_page_slug')->label('Slug Halaman Asal')->nullable(),
                        TextInput::make('source_page_title')->label('Judul Halaman Asal')->nullable(),
                        TextInput::make('form_name')->label('Nama Form')->nullable(),
                        TextInput::make('utm_source')->label('UTM Source')->nullable(),
                        TextInput::make('utm_campaign')->label('UTM Campaign')->nullable(),
                        Textarea::make('notes')->label('Catatan Follow-Up Tim Marketing')->rows(3)->columnSpanFull(),
                        KeyValue::make('payload')
                            ->label('Data Field Kustom (Payload Form)')
                            ->keyLabel('Nama Field')
                            ->valueLabel('Isi Jawaban')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Lead')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Lead $record): string => trim(($record->email ?? '-') . ' • ' . ($record->phone ?? '-'))),

                TextColumn::make('form_name')
                    ->label('Form & Halaman Asal')
                    ->searchable()
                    ->badge()
                    ->color('info')
                    ->description(fn (Lead $record): string => $record->source_page_title ?: ($record->source_page_slug ? '/p/' . $record->source_page_slug : 'Halaman Umum')),

                TextColumn::make('payload_summary')
                    ->label('Field Kustom (Payload)')
                    ->state(function (Lead $record): string {
                        if (empty($record->payload) || ! is_array($record->payload)) {
                            return '-';
                        }

                        return collect($record->payload)
                            ->map(fn ($v, $k): string => "{$k}: " . (is_scalar($v) ? (string) $v : json_encode($v)))
                            ->take(3)
                            ->implode(' | ');
                    })
                    ->limit(80)
                    ->wrap(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Lead::STATUS_OPTIONS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'warning',
                        'contacted' => 'info',
                        'qualified' => 'primary',
                        'converted' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Waktu Masuk')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                DatePeriodFilter::make('created_at', 'Periode Masuk Leads'),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Lead::STATUS_OPTIONS),

                SelectFilter::make('source_page_slug')
                    ->label('Halaman Asal')
                    ->options(fn (): array => Lead::query()
                        ->whereNotNull('source_page_slug')
                        ->distinct()
                        ->pluck('source_page_slug', 'source_page_slug')
                        ->all()),

                SelectFilter::make('form_name')
                    ->label('Nama Form')
                    ->options(fn (): array => Lead::query()
                        ->whereNotNull('form_name')
                        ->distinct()
                        ->pluck('form_name', 'form_name')
                        ->all()),
            ])
            ->recordActions([
                Action::make('follow_up_wa')
                    ->label('WA')
                    ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                    ->color('success')
                    ->button()
                    ->visible(fn (Lead $record): bool => filled($record->whatsappFollowUpUrl()))
                    ->url(fn (Lead $record): ?string => $record->whatsappFollowUpUrl())
                    ->openUrlInNewTab(),

                Action::make('update_status')
                    ->label('Ubah Status')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('primary')
                    ->fillForm(fn (Lead $record): array => [
                        'status' => $record->status,
                        'notes' => $record->notes,
                    ])
                    ->schema([
                        Select::make('status')
                            ->label('Status Baru')
                            ->options(Lead::STATUS_OPTIONS)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan Follow-Up')
                            ->rows(2),
                    ])
                    ->action(function (Lead $record, array $data): void {
                        $record->update([
                            'status' => $data['status'],
                            'notes' => $data['notes'] ?? $record->notes,
                        ]);

                        Notification::make()
                            ->title("Status lead {$record->name} diperbarui.")
                            ->success()
                            ->send();
                    }),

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
            'index' => ListLeads::route('/'),
            'edit' => EditLead::route('/{record}/edit'),
        ];
    }
}
