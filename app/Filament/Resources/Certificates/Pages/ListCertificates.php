<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Filament\Widgets\ResourceKpis\CertificateStatsWidget;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Services\CertificateIssuanceService;
use App\Services\SiteSettingService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ListCertificates extends ListRecords
{
    protected static string $resource = CertificateResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            CertificateStatsWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('certificate_settings')
                ->label('Pengaturan Format & Predikat')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->modalHeading('Pengaturan Kode Nomor Sertifikat & Aturan Predikat Kelulusan')
                ->modalDescription('Atur format nomor sertifikat dinamis ({BATCH}, {YEAR}, {MONTH}, {SEQ}) dan rentang predikat kelulusan (>4 tingkat) berdasarkan Nilai Akhir & % Kehadiran.')
                ->modalWidth('4xl')
                ->fillForm(function (CertificateIssuanceService $service): array {
                    return [
                        'certificate_number_format' => $service->numberFormat(),
                        'certificate_predicate_rules' => $service->predicateRules(),
                    ];
                })
                ->schema([
                    TextInput::make('certificate_number_format')
                        ->label('Format Kode Nomor Sertifikat')
                        ->required()
                        ->live()
                        ->placeholder('CERT-MIQA-{BATCH}-{YEAR}-{SEQ}')
                        ->helperText(fn (Get $get): string => 'Placeholder: {BATCH}, {YEAR}, {MONTH}, {SEQ}. Contoh hasil: ' . app(CertificateIssuanceService::class)->previewCertificateNumber((string) $get('certificate_number_format'), 'B9', 1)),

                    Repeater::make('certificate_predicate_rules')
                        ->label('Aturan Predikat Kelulusan (Nilai Akhir & Minimal Kehadiran)')
                        ->schema([
                            TextInput::make('name')
                                ->label('Nama Predikat')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('min_score')
                                ->label('Nilai Min')
                                ->numeric()
                                ->required()
                                ->minValue(0)
                                ->maxValue(100),
                            TextInput::make('max_score')
                                ->label('Nilai Max')
                                ->numeric()
                                ->required()
                                ->minValue(0)
                                ->maxValue(100),
                            TextInput::make('min_attendance')
                                ->label('Min Absen (%)')
                                ->numeric()
                                ->suffix('%')
                                ->required()
                                ->minValue(0)
                                ->maxValue(100),
                        ])
                        ->columns(4)
                        ->minItems(1)
                        ->required(),
                ])
                ->action(function (array $data, SiteSettingService $settings): void {
                    $settings->setMany([
                        'certificate_number_format' => trim((string) $data['certificate_number_format']),
                        'certificate_predicate_rules' => array_values($data['certificate_predicate_rules'] ?? []),
                    ], 'certificate');

                    Notification::make()
                        ->title('Pengaturan Format Nomor & Aturan Predikat E-Sertifikat berhasil disimpan!')
                        ->success()
                        ->send();
                }),

            Action::make('bulk_generate_certificates')
                ->label('Generate Kelulusan & Sertifikat Massal')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('primary')
                ->modalHeading('Generate Kelulusan & E-Sertifikat Massal per Batch')
                ->modalDescription('Sistem akan menghitung otomatis Nilai Akhir (+ Bonus) & % Kehadiran seluruh peserta Intensive di Batch terpilih, menerbitkan E-Sertifikat berurutan, serta memindahkan mereka ke Database Alumni & # Forum Alumni MIQANS secara idempoten.')
                ->schema([
                    Select::make('batch_id')
                        ->label('Pilih Batch Intensive / Full Stack')
                        ->options(fn (): array => Batch::whereHas('product', fn ($q) => $q->where('type', 'batch_class'))
                            ->orderByDesc('id')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(),

                    Textarea::make('notes')
                        ->label('Catatan Kelulusan Default (Opsional)')
                        ->rows(2)
                        ->placeholder('Selamat atas kelulusan Anda pada Program Intensive MIQA.'),
                ])
                ->action(function (array $data, CertificateIssuanceService $service): void {
                    $batch = Batch::findOrFail((int) $data['batch_id']);
                    $result = $service->bulkIssueForBatch($batch, Auth::user(), $data['notes'] ?? null);

                    Notification::make()
                        ->title("Berhasil menerbitkan/memperbarui {$result['issued_count']} E-Sertifikat & sinkronisasi Alumni untuk {$batch->name}!")
                        ->success()
                        ->send();
                }),

            Action::make('manual_graduate')
                ->label('Luluskan Manual')
                ->icon(Heroicon::OutlinedAcademicCap)
                ->color('success')
                ->modalHeading('Luluskan Peserta Manual & Terbitkan E-Sertifikat')
                ->modalDescription('Pilih peserta Intensive, sesuaikan Nilai Akhir / Nilai Bonus / % Kehadiran / Predikat (kosongkan agar dihitung otomatis), lalu 1 klik terbitkan E-Sertifikat + pindahkan ke Database Alumni & # Forum Alumni MIQANS.')
                ->schema([
                    Select::make('enrollment_id')
                        ->label('Pilih Peserta / Enrollment (Intensive)')
                        ->options(fn (): array => Enrollment::with(['user', 'batch', 'product'])
                            ->whereHas('product', fn ($q) => $q->where('type', 'batch_class'))
                            ->orderByDesc('id')
                            ->get()
                            ->mapWithKeys(fn (Enrollment $e): array => [
                                $e->id => ($e->user?->name ?? 'Peserta') . ' — ' . ($e->batch?->name ?? $e->product?->name ?? 'Batch'),
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('final_score')
                        ->label('Nilai Akhir Manual (Opsional, kosongkan = hitung otomatis)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->nullable(),

                    TextInput::make('bonus_score')
                        ->label('Nilai Bonus / Penyesuaian (Opsional)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(0),

                    TextInput::make('attendance_rate')
                        ->label('Persentase Kehadiran Manual % (Opsional, kosongkan = otomatis)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->nullable(),

                    Select::make('predicate')
                        ->label('Predikat Manual (Opsional, kosongkan = otomatis sesuai aturan)')
                        ->options(fn (): array => CertificateResource::predicateOptions())
                        ->nullable(),

                    Textarea::make('notes')
                        ->label('Catatan Kelulusan / Wali Kelas')
                        ->rows(2)
                        ->nullable(),
                ])
                ->action(function (array $data, CertificateIssuanceService $service): void {
                    $enrollment = Enrollment::findOrFail((int) $data['enrollment_id']);
                    $cert = $service->issueForEnrollment(
                        enrollment: $enrollment,
                        notes: $data['notes'] ?? null,
                        issuedBy: Auth::user(),
                        overrideFinalScore: filled($data['final_score'] ?? null) ? (float) $data['final_score'] : null,
                        overrideBonusScore: filled($data['bonus_score'] ?? null) ? (float) $data['bonus_score'] : null,
                        overrideAttendanceRate: filled($data['attendance_rate'] ?? null) ? (float) $data['attendance_rate'] : null,
                        overridePredicate: $data['predicate'] ?? null,
                    );

                    Notification::make()
                        ->title("Peserta {$enrollment->user?->name} berhasil diluluskan ({$cert->certificate_number} — {$cert->predicate}) & masuk Database Alumni!")
                        ->success()
                        ->send();
                }),

            CreateAction::make(),
        ];
    }
}
