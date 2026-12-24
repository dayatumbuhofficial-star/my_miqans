<?php

namespace App\Filament\Resources\Certificates;

use App\Support\AdminDateFilter;

use App\Filament\Resources\Certificates\Pages\CreateCertificate;
use App\Filament\Resources\Certificates\Pages\EditCertificate;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Models\Certificate;
use App\Services\CertificateIssuanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static ?string $slug = 'certificates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'E-Sertifikat & Kelulusan';

    protected static ?string $modelLabel = 'E-Sertifikat';

    protected static ?string $pluralModelLabel = 'E-Sertifikat Kelulusan & Rapor Akhir Batch';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'certificate_number';

    public static function getEloquentQuery(): Builder
    {
        return AdminDateFilter::applyCurrentToQuery(
            parent::getEloquentQuery()
                ->whereHas('product', fn (Builder $query): Builder => $query->where('type', 'batch_class')),
            'issued_at',
            false,
            trim((string) static::getSlug(), '/')
        );
    }

    public static function predicateOptions(): array
    {
        $options = [];
        foreach (app(CertificateIssuanceService::class)->predicateRules() as $rule) {
            $options[$rule['name']] = "{$rule['name']} (Nilai {$rule['min_score']}-{$rule['max_score']}, Absen >= {$rule['min_attendance']}%)";
        }
        $options['Lulus'] = 'Lulus';

        return $options;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail E-Sertifikat Kelulusan MIQANS')
                    ->description('Kelola data sertifikat kelulusan, nilai akhir, predikat, dan catatan Wali Kelas.')
                    ->schema([
                        TextInput::make('certificate_number')
                            ->label('Nomor Sertifikat Resmi')
                            ->required()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true),

                        Select::make('enrollment_id')
                            ->label('Enrollment Kelas')
                            ->relationship('enrollment', 'id')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('user_id')
                            ->label('Nama Peserta / Alumni')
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
                            ->label('Batch / Angkatan')
                            ->relationship('batch', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('predicate')
                            ->label('Predikat Kelulusan')
                            ->options(static::predicateOptions())
                            ->default('Mumtaz')
                            ->required(),

                        TextInput::make('final_score')
                            ->label('Nilai Akhir Rata-Rata')
                            ->numeric()
                            ->default(0)
                            ->required(),

                        TextInput::make('attendance_rate')
                            ->label('Persentase Kehadiran (%)')
                            ->numeric()
                            ->suffix('%')
                            ->default(0)
                            ->required(),

                        DateTimePicker::make('issued_at')
                            ->label('Tanggal Diterbitkan')
                            ->default(fn () => now())
                            ->required(),

                        Textarea::make('notes')
                            ->label('Catatan Wali Kelas / Ketua Protokoler')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('certificate_number')
            ->defaultSort('issued_at', 'desc')
            ->columns([
                TextColumn::make('certificate_number')
                    ->label('Nomor Sertifikat')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('user.name')
                    ->label('Nama Alumni')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Certificate $record): string => $record->user?->nim ?? ($record->user?->email ?? '-')),

                TextColumn::make('product.name')
                    ->label('Program / Batch')
                    ->description(fn (Certificate $record): ?string => $record->batch?->name),

                TextColumn::make('final_score')
                    ->label('Nilai Akhir')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? number_format((float) $state, 2, ',', '.') : '0')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('attendance_rate')
                    ->label('Kehadiran')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? number_format((float) $state, 1, ',', '.') : '0')
                    ->suffix('%')
                    ->sortable(),

                TextColumn::make('predicate')
                    ->label('Predikat')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Mumtaz' => 'success',
                        'Jayyid Jiddan' => 'primary',
                        'Jayyid' => 'info',
                        default => 'warning',
                    }),

                TextColumn::make('issued_at')
                    ->label('Tanggal Terbit')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('batch_id')
                    ->label('Filter Batch')
                    ->relationship('batch', 'name'),

                SelectFilter::make('predicate')
                    ->label('Filter Predikat')
                    ->options(static::predicateOptions()),
            ])
            ->recordActions([
                Action::make('download_certificate_pdf')
                    ->label('Unduh Sertifikat PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->url(fn (Certificate $record): string => route('miqans.certificates.download', $record))
                    ->openUrlInNewTab(),

                Action::make('download_transcript_pdf')
                    ->label('Unduh Rapor PDF')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('info')
                    ->url(fn (Certificate $record): string => route('miqans.enrollments.transcript', $record->enrollment_id))
                    ->openUrlInNewTab(),

                Action::make('public_verify')
                    ->label('Halaman Verifikasi Publik')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->color('primary')
                    ->url(fn (Certificate $record): string => route('certificates.verify', $record->certificate_number))
                    ->openUrlInNewTab(),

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
            'index' => ListCertificates::route('/'),
            'create' => CreateCertificate::route('/create'),
            'edit' => EditCertificate::route('/{record}/edit'),
        ];
    }
}
