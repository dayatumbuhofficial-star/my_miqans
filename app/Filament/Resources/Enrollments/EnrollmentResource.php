<?php

namespace App\Filament\Resources\Enrollments;

use App\Filament\Concerns\AppliesGlobalDateFilter;
use App\Filament\Filters\DatePeriodFilter;

use App\Filament\Resources\Enrollments\Pages\CreateEnrollment;
use App\Filament\Resources\Enrollments\Pages\EditEnrollment;
use App\Filament\Resources\Enrollments\Pages\ListEnrollments;
use App\Models\Enrollment;
use App\Services\CertificateIssuanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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
use UnitEnum;

class EnrollmentResource extends Resource
{
    use AppliesGlobalDateFilter;
    protected static ?string $model = Enrollment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Rekap MIQANS';

    protected static ?string $modelLabel = 'MIQANS';

    protected static ?string $pluralModelLabel = 'Rekap MIQANS';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Kepesertaan & Status Kelulusan MIQANS')
                    ->schema([
                        Select::make('user_id')
                            ->label('Nama MIQANS')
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
                DatePeriodFilter::make('created_at', 'Periode Pendaftaran'),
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
                Action::make('issue_certificate')
                    ->label('Luluskan Manual')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->modalHeading(fn (Enrollment $record): string => 'Luluskan Manual & Terbitkan E-Sertifikat — ' . ($record->user?->name ?? 'Murid'))
                    ->modalDescription('Kosongkan nilai/kehadiran/predikat untuk perhitungan otomatis sesuai aturan. Peserta otomatis masuk Database Alumni & grup # Forum Alumni MIQANS.')
                    ->visible(fn (): bool => auth()->user()?->hasAnyRole(['super_admin', 'admin_internal', 'ketua_protokoler']) ?? false)
                    ->fillForm(fn (Enrollment $record): array => [
                        'bonus_score' => (float) ($record->bonus_score ?? 0),
                        'notes' => $record->certificate?->notes ?? 'Selamat atas kelulusan Anda. Teruslah mengamalkan ilmu dan berdakwah dengan adab Qur\'ani.',
                    ])
                    ->schema([
                        TextInput::make('final_score')
                            ->label('Nilai Akhir Manual (Opsional)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->nullable(),

                        TextInput::make('bonus_score')
                            ->label('Nilai Bonus / Penyesuaian')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(0),

                        TextInput::make('attendance_rate')
                            ->label('Persentase Kehadiran Manual % (Opsional)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->nullable(),

                        Select::make('predicate')
                            ->label('Predikat Manual (Opsional)')
                            ->options(fn (): array => \App\Filament\Resources\Certificates\CertificateResource::predicateOptions())
                            ->nullable(),

                        Textarea::make('notes')
                            ->label('Catatan Wali Kelas / Ketua Protokoler (Tampil di Rapor PDF)')
                            ->rows(3)
                            ->placeholder('Tuliskan pesan & evaluasi akhir untuk murid ini...'),
                    ])
                    ->action(function (Enrollment $record, array $data, CertificateIssuanceService $service): void {
                        $cert = $service->issueForEnrollment(
                            enrollment: $record,
                            notes: $data['notes'] ?? null,
                            issuedBy: auth()->user(),
                            overrideFinalScore: filled($data['final_score'] ?? null) ? (float) $data['final_score'] : null,
                            overrideBonusScore: filled($data['bonus_score'] ?? null) ? (float) $data['bonus_score'] : null,
                            overrideAttendanceRate: filled($data['attendance_rate'] ?? null) ? (float) $data['attendance_rate'] : null,
                            overridePredicate: $data['predicate'] ?? null,
                        );

                        Notification::make()
                            ->title("E-Sertifikat {$cert->certificate_number} ({$cert->predicate}) untuk {$record->user?->name} berhasil diterbitkan & masuk Database Alumni!")
                            ->success()
                            ->send();
                    }),

                Action::make('download_transcript')
                    ->label('Rapor PDF')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('info')
                    ->url(fn (Enrollment $record): string => route('miqans.enrollments.transcript', $record))
                    ->openUrlInNewTab(),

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
