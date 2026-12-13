<?php

namespace App\Filament\Resources\StaffProfiles;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;

use App\Filament\Resources\StaffProfiles\Pages\CreateStaffProfile;
use App\Filament\Resources\StaffProfiles\Pages\EditStaffProfile;
use App\Filament\Resources\StaffProfiles\Pages\ListStaffProfiles;
use App\Models\StaffProfile;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class StaffProfileResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = StaffProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional (GA & HRD)';

    protected static ?string $navigationLabel = 'Direktori Staf (HRD)';

    protected static ?string $modelLabel = 'Profil Staf';

    protected static ?string $pluralModelLabel = 'Direktori Staf & Pengurus MIQA (HRD)';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'job_title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Profil Staf & Penempatan Divisi (HRD)')
                    ->description('Kelola data pengurus internal, mentor, protokoler, dan tim marketing MIQA.')
                    ->schema([
                        Select::make('user_id')
                            ->label('Akun User Staf')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->unique(ignoreRecord: true),

                        Select::make('division')
                            ->label('Divisi / Pilar Organisasi')
                            ->options([
                                'operasional' => 'Pilar Operasional (Admin, Finance, HRD, GA)',
                                'program' => 'Pilar Program & Produk (Mentor & Protokoler)',
                                'marketing' => 'Pilar Marketing & Kreatif',
                            ])
                            ->default('operasional')
                            ->required(),

                        TextInput::make('job_title')
                            ->label('Jabatan (Job Title)')
                            ->placeholder('Misal: Head of Finance / Lead Protokoler')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label('Nomor WhatsApp / Telepon')
                            ->tel()
                            ->placeholder('0812xxxxxxxx')
                            ->maxLength(30),

                        DatePicker::make('joined_at')
                            ->label('Tanggal Bergabung')
                            ->default(fn () => today()),

                        Toggle::make('is_active')
                            ->label('Status Staf Aktif')
                            ->default(true)
                            ->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('job_title')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Staf')
                    ->searchable()
                    ->sortable()
                    ->description(fn (StaffProfile $record): string => $record->user?->email ?? '-'),

                TextColumn::make('division')
                    ->label('Divisi')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'operasional' => 'Pilar Operasional',
                        'program' => 'Pilar Program & Produk',
                        'marketing' => 'Pilar Marketing',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'operasional' => 'warning',
                        'program' => 'primary',
                        'marketing' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('job_title')
                    ->label('Jabatan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('phone')
                    ->label('No. WhatsApp')
                    ->placeholder('-')
                    ->copyable(),

                TextColumn::make('joined_at')
                    ->label('Bergabung')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                DatePeriodFilter::make('created_at', 'Periode Dibuat'),
                SelectFilter::make('division')
                    ->label('Filter Divisi')
                    ->options([
                        'operasional' => 'Pilar Operasional',
                        'program' => 'Pilar Program & Produk',
                        'marketing' => 'Pilar Marketing',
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

    public static function getPages(): array
    {
        return [
            'index' => ListStaffProfiles::route('/'),
            'create' => CreateStaffProfile::route('/create'),
            'edit' => EditStaffProfile::route('/{record}/edit'),
        ];
    }
}
