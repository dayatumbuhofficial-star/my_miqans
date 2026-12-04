<?php

namespace App\Filament\Miqans\Pages;

use App\Models\Certificate;
use App\Models\Enrollment;
use BackedEnum;
use UnitEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class StudentCertificatesPage extends Page
{
    protected static ?string $slug = 'certificates-and-transcripts';

    protected static string|UnitEnum|null $navigationGroup = 'Akademi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $navigationLabel = 'Sertifikat & Rapor';

    protected static ?string $title = 'E-Sertifikat Kelulusan & Rapor Transkrip Akademik';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.miqans.pages.student-certificates-page';

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $userId = Auth::id();

        $certificates = Certificate::with(['product', 'batch.ketuaProtokoler', 'enrollment'])
            ->where('user_id', $userId)
            ->orderByDesc('issued_at')
            ->get();

        $enrollments = Enrollment::with(['product', 'batch.ketuaProtokoler', 'certificate'])
            ->where('user_id', $userId)
            ->whereIn('status', ['active', 'graduated'])
            ->orderByDesc('id')
            ->get();

        return [
            'certificates' => $certificates,
            'enrollments' => $enrollments,
        ];
    }
}
