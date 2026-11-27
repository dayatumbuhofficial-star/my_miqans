<?php

namespace App\Filament\Resources\Enrollments;

use App\Filament\Resources\Enrollments\Pages\CreateEnrollment;
use App\Filament\Resources\Enrollments\Pages\EditEnrollment;
use App\Filament\Resources\Enrollments\Pages\ListEnrollments;
use App\Models\Enrollment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class EnrollmentResource extends Resource
{
    protected static ?string $model = Enrollment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Program & Akademik';

    protected static ?string $navigationLabel = 'Rekap Murid & Wali Kelas';

    protected static ?string $modelLabel = 'Enrollment Murid';

    protected static ?string $pluralModelLabel = 'Rekap Murid & Dashboard Wali Kelas (Ketua Protokoler)';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Enrollment & Status Kelulusan Murid')
                    ->schema([
                        Select::make('user_id')
                            ->label('Murid (MIQANS)')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('product_id')
                            ->label('Program Kelas')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('batch_id')
                            ->label('Batch Kelas')
                            ->relationship('batch', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('status')
                            ->label('Status Akademik & Kelulusan')
                            ->options([
                                'active' => 'Active (Aktif Belajar)',
                                'graduated' => 'Graduated (Lulus / Alumni)',
                                'suspended' => 'Suspended (Cuti / Ditangguhkan)',
                                'cancelled' => 'Cancelled (Batal)',
                            ])
                            ->default('active')
                            ->required(),

                        DateTimePicker::make('enrolled_at')
                            ->label('Tanggal Terdaftar')
                            ->default(fn () => now())
                            ->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Murid (MIQANS)')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Enrollment $record): string => $record->user?->email ?? '-'),

                TextColumn::make('product.name')
                    ->label('Program Kelas')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Enrollment $record): ?string => $record->batch?->name),

                TextColumn::make('batch.name')
                    ->label('Batch')
                    ->badge()
                    ->color('primary')
                    ->placeholder('Short Class'),

                TextColumn::make('attendance_recap')
                    ->label('Persentase Kehadiran')
                    ->state(function (Enrollment $record): string {
                        $summary = $record->attendanceSummary();
                        if ($summary['total'] === 0) {
                            return '0% (0/0 Sesi)';
                        }

                        return "{$summary['percentage']}% ({$summary['hadir']}/{$summary['total']} Hadir)";
                    })
                    ->badge()
                    ->color(function (Enrollment $record): string {
                        $summary = $record->attendanceSummary();
                        if ($summary['total'] === 0) {
                            return 'gray';
                        }

                        return $summary['percentage'] >= 75 ? 'success' : 'warning';
                    }),

                TextColumn::make('average_grade_recap')
                    ->label('Rata-rata Nilai Ujian')
                    ->state(function (Enrollment $record): string {
                        $avg = $record->averageScore();

                        return $avg !== null ? number_format($avg, 2) . ' / 100' : 'Belum Dinilai';
                    })
                    ->badge()
                    ->color(function (Enrollment $record): string {
                        $avg = $record->averageScore();
                        if ($avg === null) {
                            return 'gray';
                        }

                        return $avg >= 80 ? 'success' : ($avg >= 60 ? 'warning' : 'danger');
                    }),

                TextColumn::make('status')
                    ->label('Status & Kelulusan')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktif Belajar',
                        'graduated' => 'Lulus (Graduated)',
                        'suspended' => 'Suspended',
                        'cancelled' => 'Cancelled',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'info',
                        'graduated' => 'success',
                        'suspended' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('batch_id')
                    ->label('Filter Batch')
                    ->relationship('batch', 'name'),

                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options([
                        'active' => 'Active (Aktif Belajar)',
                        'graduated' => 'Graduated (Lulus)',
                        'suspended' => 'Suspended',
                        'cancelled' => 'Cancelled',
                    ]),
            ])
            ->recordActions([
                Action::make('mark_graduated')
                    ->label('Luluskan')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Enrollment $record): bool => $record->status === 'active')
                    ->action(function (Enrollment $record): void {
                        $record->update(['status' => 'graduated']);

                        Notification::make()
                            ->title("{$record->user?->name} telah dinyatakan LULUS (Graduated)!")
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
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
            'index' => ListEnrollments::route('/'),
            'create' => CreateEnrollment::route('/create'),
            'edit' => EditEnrollment::route('/{record}/edit'),
        ];
    }
}
