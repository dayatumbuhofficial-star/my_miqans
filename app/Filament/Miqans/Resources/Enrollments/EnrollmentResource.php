<?php

namespace App\Filament\Miqans\Resources\Enrollments;

use App\Filament\Miqans\Resources\Enrollments\Pages\ListEnrollments;
use App\Filament\Miqans\Resources\Enrollments\Pages\ViewEnrollment;
use App\Models\Enrollment;
use BackedEnum;
use UnitEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EnrollmentResource extends Resource
{
    protected static ?string $model = Enrollment::class;

    protected static bool $shouldSkipAuthorization = true;

    protected static string|UnitEnum|null $navigationGroup = 'Akademi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'Kelas & Materi';

    protected static ?string $modelLabel = 'Kelas Saya';

    protected static ?string $pluralModelLabel = 'Kelas & Materi Pembelajaran Saya';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'id';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', Auth::id())
            ->with(['product', 'batch', 'studentGrades.exam']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('product.name')
                    ->label('Program Kelas')
                    ->searchable()
                    ->description(fn (Enrollment $record): ?string => $record->batch
                        ? "Angkatan: {$record->batch->name} ({$record->batch->code})"
                        : ($record->product?->type === 'digital_product' ? 'E-Learning / Produk Digital' : 'Short Class')),

                TextColumn::make('batch.name')
                    ->label('Batch / Format')
                    ->badge()
                    ->color('primary')
                    ->placeholder(fn (Enrollment $record): string => $record->product?->type === 'digital_product' ? 'E-Learning' : 'Short Class'),

                TextColumn::make('attendance_summary')
                    ->label('Progres / Kehadiran')
                    ->state(function (Enrollment $record): string {
                        if (! $record->isIntensiveBatch()) {
                            $pct = $record->getProgressPercentage();
                            $done = $record->getCompletedMaterialsCount();
                            $total = $record->getTotalMaterialsCount();

                            return "{$pct}% ({$done}/{$total} Materi)";
                        }

                        $summary = $record->attendanceSummary();

                        return "{$summary['percentage']}% ({$summary['hadir']}/{$summary['total']} Hadir)";
                    })
                    ->badge()
                    ->color('info'),

                TextColumn::make('average_score')
                    ->label('Rata-rata Nilai')
                    ->state(function (Enrollment $record): string {
                        $avg = $record->averageScore();

                        return $avg !== null ? number_format($avg, 2) . ' / 100' : 'Belum Ada Nilai';
                    })
                    ->badge()
                    ->color('success'),

                TextColumn::make('status')
                    ->label('Status Akademik')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktif Belajar',
                        'graduated' => 'Lulus (Alumni)',
                        'suspended' => 'Cuti / Suspended',
                        'cancelled' => 'Dibatalkan',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'graduated' => 'primary',
                        'suspended' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Buka Ruang Belajar & Materi')
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->color('primary')
                    ->button(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnrollments::route('/'),
            'view' => ViewEnrollment::route('/{record}'),
        ];
    }
}
