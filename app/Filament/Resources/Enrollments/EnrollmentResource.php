<?php

namespace App\Filament\Resources\Enrollments;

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
                Action::make('issue_certificate')
                    ->label('Luluskan & Terbitkan Sertifikat')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->modalHeading(fn (Enrollment $record): string => 'Luluskan & Terbitkan E-Sertifikat — ' . ($record->user?->name ?? 'Murid'))
                    ->modalDescription('Sistem akan menghitung otomatis persentase kehadiran, rata-rata nilai akhir, menentukan predikat kelulusan (Mumtaz / Jayyid Jiddan / Jayyid / Lulus), dan menerbitkan E-Sertifikat resmi ber-QR Code.')
                    ->visible(fn (): bool => auth()->user()?->hasAnyRole(['super_admin', 'admin_internal', 'ketua_protokoler']) ?? false)
                    ->fillForm(fn (Enrollment $record): array => [
                        'notes' => $record->certificate?->notes ?? 'Selamat atas kelulusan Anda. Teruslah mengamalkan ilmu dan berdakwah dengan adab Qur\'ani.',
                    ])
                    ->schema([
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
                        );

                        Notification::make()
                            ->title("E-Sertifikat {$cert->certificate_number} ({$cert->predicate}) untuk {$record->user?->name} berhasil diterbitkan!")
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
