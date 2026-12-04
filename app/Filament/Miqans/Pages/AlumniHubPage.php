<?php

namespace App\Filament\Miqans\Pages;

use App\Models\AlumniProfile;
use App\Models\Coupon;
use App\Models\Product;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AlumniHubPage extends Page
{
    protected static ?string $slug = 'alumni-hub';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'Alumni Hub';

    protected static ?string $title = 'Alumni Hub MIQANS';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.miqans.pages.alumni-hub-page';

    public string $activeTab = 'directory';

    public string $search = '';

    public string $batchFilter = '';

    public string $graduation_batch = '';

    public string $profession = '';

    public string $city = '';

    public string $bio = '';

    public string $instagram_url = '';

    public string $linkedin_url = '';

    public bool $is_directory_visible = true;

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    public function mount(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->isAlumni()) {
            return;
        }

        $profile = $user->alumniProfile;

        if ($profile) {
            $this->graduation_batch = (string) ($profile->graduation_batch ?? '');
            $this->profession = (string) ($profile->profession ?? '');
            $this->city = (string) ($profile->city ?? '');
            $this->bio = (string) ($profile->bio ?? '');
            $this->instagram_url = (string) ($profile->instagram_url ?? '');
            $this->linkedin_url = (string) ($profile->linkedin_url ?? '');
            $this->is_directory_visible = (bool) $profile->is_directory_visible;
        } else {
            $graduatedEnrollment = $user->enrollments()
                ->with(['batch', 'product'])
                ->where('status', 'graduated')
                ->latest('id')
                ->first();

            $this->graduation_batch = (string) ($graduatedEnrollment?->batch?->name ?? $graduatedEnrollment?->product?->name ?? '');
            $this->is_directory_visible = true;
        }
    }

    public function saveProfile(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->isAlumni()) {
            abort(403, 'Hanya Alumni MIQANS yang dapat memperbarui profil Alumni Hub.');
        }

        $validated = $this->validate([
            'graduation_batch' => ['nullable', 'string', 'max:100'],
            'profession' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'instagram_url' => ['nullable', 'string', 'max:255'],
            'linkedin_url' => ['nullable', 'string', 'max:255'],
            'is_directory_visible' => ['boolean'],
        ]);

        $existing = $user->alumniProfile;

        AlumniProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'graduation_batch' => filled($validated['graduation_batch']) ? trim($validated['graduation_batch']) : null,
                'profession' => filled($validated['profession']) ? trim($validated['profession']) : null,
                'city' => filled($validated['city']) ? trim($validated['city']) : null,
                'bio' => filled($validated['bio']) ? trim($validated['bio']) : null,
                'instagram_url' => filled($validated['instagram_url']) ? trim($validated['instagram_url']) : null,
                'linkedin_url' => filled($validated['linkedin_url']) ? trim($validated['linkedin_url']) : null,
                'is_directory_visible' => (bool) $validated['is_directory_visible'],
                'verified_at' => $existing?->verified_at ?? now(),
            ]
        );

        Notification::make()
            ->title('Profil Alumni Berhasil Disimpan')
            ->body('Perubahan profil jejaring dan pengaturan privasi direktori Anda telah diperbarui.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $isAlumni = (bool) $user?->isAlumni();

        if (! $isAlumni) {
            return [
                'isAlumni' => false,
                'myProfile' => null,
                'alumniDirectory' => collect(),
                'availableBatches' => collect(),
                'alumniCoupons' => collect(),
                'alumniProducts' => collect(),
            ];
        }

        $myProfile = $user->alumniProfile()->first();

        $search = trim($this->search);
        $batchFilter = trim($this->batchFilter);

        $alumniDirectory = AlumniProfile::with('user')
            ->where('is_directory_visible', true)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('graduation_batch', 'like', "%{$search}%")
                        ->orWhere('profession', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('nim', 'like', "%{$search}%");
                        });
                });
            })
            ->when($batchFilter !== '', fn (Builder $query) => $query->where('graduation_batch', $batchFilter))
            ->orderByDesc('graduation_batch')
            ->orderByDesc('id')
            ->get();

        $availableBatches = AlumniProfile::query()
            ->where('is_directory_visible', true)
            ->whereNotNull('graduation_batch')
            ->where('graduation_batch', '!=', '')
            ->distinct()
            ->orderBy('graduation_batch')
            ->pluck('graduation_batch');

        $alumniCoupons = Coupon::query()
            ->where('is_active', true)
            ->where('is_alumni_only', true)
            ->where(function (Builder $q): void {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', now());
            })
            ->where(function (Builder $q): void {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', now());
            })
            ->where(function (Builder $q): void {
                $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses');
            })
            ->orderByDesc('discount_value')
            ->get();

        $alumniProducts = Product::query()
            ->where('is_active', true)
            ->where('is_alumni_only', true)
            ->orderByDesc('id')
            ->get();

        return [
            'isAlumni' => true,
            'myProfile' => $myProfile,
            'alumniDirectory' => $alumniDirectory,
            'availableBatches' => $availableBatches,
            'alumniCoupons' => $alumniCoupons,
            'alumniProducts' => $alumniProducts,
        ];
    }
}
