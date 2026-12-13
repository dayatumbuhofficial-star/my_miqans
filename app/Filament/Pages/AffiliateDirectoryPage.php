<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAdminDateFilter;
use App\Filament\Resources\AffiliatePayouts\AffiliatePayoutResource;
use App\Models\AffiliateCommission;
use App\Models\AffiliatePayout;
use App\Models\User;
use App\Support\PhoneNormalizer;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AffiliateDirectoryPage extends Page
{
    use HasAdminDateFilter;

    protected static ?string $slug = 'affiliates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Daftar Affiliate';

    protected static ?string $title = 'Daftar Member Affiliate MIQANS';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.affiliate-directory-page';

    public string $statusFilter = 'all';

    public string $search = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin_internal', 'marketing', 'finance']);
    }

    public function setAffiliateStatus(int $userId, string $status): void
    {
        if (! in_array($status, ['pending', 'active', 'inactive'], true)) {
            return;
        }

        $user = User::find($userId);
        if (! $user) {
            return;
        }

        $user->update(['affiliate_status' => $status]);

        $label = match ($status) {
            'active' => 'Aktif / Disetujui',
            'inactive' => 'Dinonaktifkan',
            default => 'Pending',
        };

        Notification::make()
            ->title("Status Affiliate {$user->name} diubah menjadi {$label}.")
            ->success()
            ->send();
    }

    public function notifyFinanceTeam(): void
    {
        $pendingCount = AffiliatePayout::where('status', 'pending')->count();
        $pendingAmount = (float) AffiliatePayout::where('status', 'pending')->sum('amount');

        $recipients = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['finance', 'super_admin']))->get();
        $sender = Auth::user()?->name ?? 'Tim Marketing & CRM';

        foreach ($recipients as $recipient) {
            Notification::make()
                ->title('Pengingat Pencairan Affiliate Pending')
                ->body("{$sender} mengingatkan: ada {$pendingCount} pengajuan pencairan komisi Affiliate senilai Rp " . number_format($pendingAmount, 0, ',', '.') . ' yang menunggu diproses di Modul Keuangan.')
                ->warning()
                ->sendToDatabase($recipient);
        }

        Notification::make()
            ->title('Pengingat Terkirim ke Tim Keuangan')
            ->body("Notifikasi pengingat ({$pendingCount} pengajuan pending) berhasil dikirim ke {$recipients->count()} akun Tim Keuangan / Admin.")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$start, $end] = $this->resolveDateRange();

        $allAffiliates = User::query()
            ->where(function ($q): void {
                $q->where(function ($sub): void {
                    $sub->whereNotNull('affiliate_code')
                        ->where('affiliate_code', '!=', '');
                })
                    ->orWhereNotNull('affiliate_status')
                    ->orWhereHas('affiliateCommissions');
            })
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->withCount('referredOrders')
            ->orderByDesc('id')
            ->get();

        $commissionsByUser = AffiliateCommission::query()
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->selectRaw('affiliate_user_id, COUNT(*) as tx_count, SUM(commission_amount) as total_commission')
            ->groupBy('affiliate_user_id')
            ->get()
            ->keyBy('affiliate_user_id');

        $rows = $allAffiliates->map(function (User $u) use ($commissionsByUser): array {
            $comm = $commissionsByUser->get($u->id);
            $status = (string) ($u->affiliate_status ?: 'active');
            $normalizedPhone = PhoneNormalizer::normalize($u->phone);

            return [
                'user' => $u,
                'status' => $status,
                'referral_url' => filled($u->affiliate_code) ? url('/?ref=' . $u->affiliate_code) : null,
                'tx_count' => (int) ($comm->tx_count ?? $u->referred_orders_count ?? 0),
                'total_commission' => (float) ($comm->total_commission ?? 0),
                'wa_url' => filled($normalizedPhone) ? 'https://wa.me/' . $normalizedPhone : null,
            ];
        });

        $kpi = [
            'total' => $rows->count(),
            'active' => $rows->where('status', 'active')->count(),
            'pending_or_inactive' => $rows->whereIn('status', ['pending', 'inactive'])->count(),
            'total_transactions' => (int) $rows->sum('tx_count'),
            'total_commission' => (float) $rows->sum('total_commission'),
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
                    ($row['user']->affiliate_code ?? '')
                );

                return str_contains($haystack, $q);
            }

            return true;
        })->values();

        $pendingPayoutCount = AffiliatePayout::where('status', 'pending')->count();
        $pendingPayoutAmount = (float) AffiliatePayout::where('status', 'pending')->sum('amount');
        $canOpenFinance = Auth::user()?->hasAnyRole(['super_admin', 'finance']) ?? false;

        return [
            'kpi' => $kpi,
            'rows' => $filtered,
            'activeDateLabel' => $this->activeDateFilterLabel(),
            'pendingPayoutCount' => $pendingPayoutCount,
            'pendingPayoutAmount' => $pendingPayoutAmount,
            'canOpenFinance' => $canOpenFinance,
            'financePayoutUrl' => $canOpenFinance ? AffiliatePayoutResource::getUrl('index') : null,
        ];
    }
}
