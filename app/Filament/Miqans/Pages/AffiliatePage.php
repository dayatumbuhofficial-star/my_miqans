<?php

namespace App\Filament\Miqans\Pages;

use App\Models\AffiliateCommission;
use App\Models\AffiliatePayout;
use App\Models\Product;
use App\Services\AffiliateCommissionService;
use App\Services\NimGeneratorService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class AffiliatePage extends Page
{
    protected static ?string $slug = 'affiliate';

    protected static string|UnitEnum|null $navigationGroup = 'Transaksi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static ?string $navigationLabel = 'Affiliate';

    protected static ?string $title = 'Program Affiliate MIQANS';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.miqans.pages.affiliate-page';

    public string $bank_name = '';

    public string $bank_account_number = '';

    public string $bank_account_name = '';

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        app(NimGeneratorService::class)->ensureAssigned($user);

        $this->bank_name = (string) ($user->bank_name ?? '');
        $this->bank_account_number = (string) ($user->bank_account_number ?? '');
        $this->bank_account_name = (string) ($user->bank_account_name ?? '');
    }

    public function saveBankAccount(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $validated = $this->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:60'],
            'bank_account_name' => ['required', 'string', 'max:120'],
        ]);

        $user->update([
            'bank_name' => trim($validated['bank_name']),
            'bank_account_number' => trim($validated['bank_account_number']),
            'bank_account_name' => trim($validated['bank_account_name']),
        ]);

        Notification::make()
            ->title('Rekening Pencairan Disimpan')
            ->body('Data rekening bank Anda berhasil diperbarui.')
            ->success()
            ->send();
    }

    public function requestWithdraw(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $validated = $this->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:60'],
            'bank_account_name' => ['required', 'string', 'max:120'],
        ]);

        try {
            $payout = app(AffiliateCommissionService::class)->requestPayout(
                user: $user,
                bankName: $validated['bank_name'],
                bankAccountNumber: $validated['bank_account_number'],
                bankAccountName: $validated['bank_account_name'],
            );

            Notification::make()
                ->title('Pengajuan Pencairan Berhasil!')
                ->body("Nomor pengajuan {$payout->payout_number} senilai Rp " . number_format((float) $payout->amount, 0, ',', '.') . ' sedang menunggu proses transfer Tim Keuangan.')
                ->success()
                ->send();
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Saldo belum mencukupi untuk pencairan.';

            Notification::make()
                ->title('Pengajuan Belum Dapat Diproses')
                ->body($message)
                ->warning()
                ->send();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        if (! $user) {
            return [];
        }

        app(NimGeneratorService::class)->ensureAssigned($user);
        $user->refresh();

        $service = app(AffiliateCommissionService::class);

        $commissions = AffiliateCommission::with(['order.items.product', 'buyerUser', 'payout'])
            ->where('affiliate_user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $payouts = AffiliatePayout::where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $totalEarned = (float) $commissions
            ->whereIn('status', ['approved', 'paid'])
            ->sum('commission_amount');

        $availableBalance = $service->getAvailableBalance($user);

        $totalBuyers = $commissions
            ->whereIn('status', ['approved', 'paid'])
            ->pluck('buyer_user_id')
            ->filter()
            ->unique()
            ->count();

        if ($totalBuyers === 0) {
            $totalBuyers = $commissions->whereIn('status', ['approved', 'paid'])->count();
        }

        $totalPaidOut = (float) $payouts
            ->where('status', 'paid')
            ->sum('amount');

        $products = Product::where('is_active', true)
            ->where('affiliate_commission_value', '>', 0)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return [
            'affiliateCode' => (string) $user->affiliate_code,
            'mainReferralLink' => url('/?ref=' . $user->affiliate_code),
            'totalEarned' => $totalEarned,
            'availableBalance' => $availableBalance,
            'totalBuyers' => $totalBuyers,
            'totalPaidOut' => $totalPaidOut,
            'products' => $products,
            'commissions' => $commissions,
            'payouts' => $payouts,
            'minPayout' => AffiliateCommissionService::MINIMUM_PAYOUT_AMOUNT,
        ];
    }
}
