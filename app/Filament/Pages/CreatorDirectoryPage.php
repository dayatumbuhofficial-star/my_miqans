<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAdminDateFilter;
use App\Models\User;
use App\Services\CreatorMarketplaceService;
use App\Services\SiteSettingService;
use App\Support\PhoneNormalizer;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class CreatorDirectoryPage extends Page
{
    use HasAdminDateFilter;

    protected static ?string $slug = 'creators';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Daftar Kreator / Tutor';

    protected static ?string $title = 'Daftar Kreator / Tutor Marketplace';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.creator-directory-page';

    public string $statusFilter = 'all';

    public string $search = '';

    public bool $requireKtp = false;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin_internal', 'marketing', 'finance']);
    }

    public function mount(SiteSettingService $settings): void
    {
        $this->initializeHasAdminDateFilter();
        $this->requireKtp = $settings->bool('creator_require_ktp', false);
    }

    public function toggleRequireKtp(SiteSettingService $settings): void
    {
        $this->requireKtp = ! $this->requireKtp;
        $settings->set('creator_require_ktp', $this->requireKtp ? '1' : '0', 'brand');

        Notification::make()
            ->title($this->requireKtp
                ? 'Aturan Wajib KTP Kreator DIAKTIFKAN.'
                : 'Aturan Wajib KTP Kreator DINONAKTIFKAN (Opsional).')
            ->success()
            ->send();
    }

    public function setCreatorStatus(int $userId, string $status): void
    {
        if (! in_array($status, ['pending', 'verified', 'suspended'], true)) {
            return;
        }

        $user = User::find($userId);
        if (! $user) {
            return;
        }

        $user->update(['creator_status' => $status]);

        $label = match ($status) {
            'verified' => 'Terverifikasi / Aktif',
            'suspended' => 'Ditangguhkan',
            default => 'Pending',
        };

        Notification::make()
            ->title("Status Kreator {$user->name} diubah menjadi {$label}.")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $service = app(CreatorMarketplaceService::class);

        [$start, $end] = $this->resolveDateRange();

        $creators = User::query()
            ->where(function ($q): void {
                $q->role('creator')
                    ->orWhereHas('createdProducts');
            })
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->orderByDesc('id')
            ->get();

        $rows = $creators->map(function (User $u) use ($service): array {
            $analytics = $service->getCreatorProductAnalytics($u);
            $publishedCount = $analytics
                ->filter(fn (array $r): bool => $r['product']->approval_status === 'approved' && (bool) $r['product']->is_active)
                ->count();
            $buyersCount = (int) $analytics->sum('buyers_count');
            $grossRevenue = (float) $analytics->sum('gross_revenue');
            $status = (string) ($u->creator_status ?: 'verified');
            $hasKtp = filled($u->ktp_number) && filled($u->ktp_image_path);
            $hasBank = filled($u->bank_name) && filled($u->bank_account_number);
            $normalizedPhone = PhoneNormalizer::normalize($u->phone);

            return [
                'user' => $u,
                'status' => $status,
                'has_ktp' => $hasKtp,
                'has_bank' => $hasBank,
                'published_count' => $publishedCount,
                'buyers_count' => $buyersCount,
                'gross_revenue' => $grossRevenue,
                'wa_url' => filled($normalizedPhone) ? 'https://wa.me/' . $normalizedPhone : null,
            ];
        });

        $kpi = [
            'total' => $rows->count(),
            'verified' => $rows->where('status', 'verified')->count(),
            'pending_or_suspended' => $rows->whereIn('status', ['pending', 'suspended'])->count(),
            'published_products' => (int) $rows->sum('published_count'),
            'gross_revenue' => (float) $rows->sum('gross_revenue'),
        ];

        $q = strtolower(trim($this->search));
        $filtered = $rows->filter(function (array $row) use ($q): bool {
            if ($this->statusFilter !== 'all' && $row['status'] !== $this->statusFilter) {
                return false;
            }
            if ($q !== '') {
                $haystack = strtolower(
                    ($row['user']->name ?? '') . ' ' .
                    ($row['user']->email ?? '') . ' ' .
                    ($row['user']->phone ?? '') . ' ' .
                    ($row['user']->creator_specialty ?? '')
                );

                return str_contains($haystack, $q);
            }

            return true;
        })->values();

        return [
            'kpi' => $kpi,
            'rows' => $filtered,
            'activeDateLabel' => $this->activeDateFilterLabel(),
        ];
    }
}
