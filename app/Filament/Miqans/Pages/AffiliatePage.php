<?php

namespace App\Filament\Miqans\Pages;

use App\Models\AffiliateCommission;
use App\Models\AffiliatePayout;
use App\Models\AffiliateProfile;
use App\Models\AffiliateVisit;
use App\Models\Product;
use App\Services\AffiliateCommissionService;
use App\Services\SiteSettingService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;
use UnitEnum;

class AffiliatePage extends Page
{
    use WithFileUploads;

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

    // Affiliate Registration Form Fields
    public mixed $ktp_file = null;

    public string $nik = '';

    public string $social_instagram = '';

    public string $social_tiktok = '';

    public string $social_youtube = '';

    public string $social_other = '';

    public bool $agree_rules = false;

    public bool $agree_commission = false;

    public bool $reapplyMode = false;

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

        $this->bank_name = (string) ($user->bank_name ?? '');
        $this->bank_account_number = (string) ($user->bank_account_number ?? '');
        $this->bank_account_name = (string) ($user->bank_account_name ?? '');

        if (Schema::hasTable('affiliate_profiles')) {
            $profile = AffiliateProfile::where('user_id', $user->id)->first();
            if ($profile) {
                $socials = (array) ($profile->social_media_accounts ?? []);
                $this->nik = (string) ($profile->nik ?? '');
                $this->social_instagram = (string) ($socials['instagram'] ?? '');
                $this->social_tiktok = (string) ($socials['tiktok'] ?? '');
                $this->social_youtube = (string) ($socials['youtube'] ?? '');
                $this->social_other = (string) ($socials['other'] ?? '');
            }
        }
    }

    public function submitAffiliateRegistration(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $existing = Schema::hasTable('affiliate_profiles')
            ? AffiliateProfile::where('user_id', $user->id)->first()
            : null;

        if ($existing && in_array($existing->status, ['active', 'pending'], true)) {
            Notification::make()
                ->title('Pendaftaran Sudah Tercatat')
                ->body('Status affiliate Anda saat ini adalah ' . ($existing->status === 'active' ? 'Aktif' : 'Menunggu Verifikasi Admin') . '.')
                ->info()
                ->send();

            return;
        }

        $ktpRules = ($existing && filled($existing->ktp_path))
            ? ['nullable', 'image', 'max:4096']
            : ['required', 'image', 'max:4096'];

        $validated = $this->validate([
            'ktp_file' => $ktpRules,
            'nik' => ['nullable', 'string', 'max:32'],
            'social_instagram' => ['nullable', 'string', 'max:255'],
            'social_tiktok' => ['nullable', 'string', 'max:255'],
            'social_youtube' => ['nullable', 'string', 'max:255'],
            'social_other' => ['nullable', 'string', 'max:255'],
            'agree_rules' => ['accepted'],
            'agree_commission' => ['accepted'],
        ], [
            'ktp_file.required' => 'Foto KTP wajib diunggah untuk verifikasi identitas.',
            'ktp_file.image' => 'File KTP harus berupa gambar (JPG, PNG, atau WebP).',
            'ktp_file.max' => 'Ukuran maksimal foto KTP adalah 4 MB.',
            'agree_rules.accepted' => 'Anda wajib menyetujui Peraturan Program Affiliate MIQANS.',
            'agree_commission.accepted' => 'Anda wajib menyetujui skema perhitungan & pencairan komisi.',
        ]);

        $socials = array_filter([
            'instagram' => trim((string) ($validated['social_instagram'] ?? '')),
            'tiktok' => trim((string) ($validated['social_tiktok'] ?? '')),
            'youtube' => trim((string) ($validated['social_youtube'] ?? '')),
            'other' => trim((string) ($validated['social_other'] ?? '')),
        ], fn (string $val): bool => $val !== '');

        if ($socials === []) {
            $this->addError('social_instagram', 'Minimal cantumkan 1 akun media sosial aktif (Instagram, TikTok, YouTube, atau lainnya).');

            return;
        }

        $ktpPath = $existing?->ktp_path;
        if ($this->ktp_file) {
            $ktpPath = $this->ktp_file->store('affiliate-ktp', 'public');
        }

        $code = $existing?->referral_code ?: AffiliateProfile::generateUniqueCode($user->name);

        AffiliateProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'channel_type' => 'user_affiliate',
                'is_manual' => false,
                'referral_code' => $code,
                'status' => 'pending',
                'ktp_path' => $ktpPath,
                'nik' => filled($validated['nik'] ?? null) ? trim((string) $validated['nik']) : null,
                'social_media_accounts' => $socials,
                'agreed_rules_at' => now(),
                'agreed_commission_at' => now(),
                'notes' => null,
            ]
        );

        // Keep user table columns synchronized for compatibility
        $userUpdates = ['affiliate_status' => 'pending'];
        if (blank($user->affiliate_code)) {
            $userUpdates['affiliate_code'] = $code;
        }
        $user->update($userUpdates);

        $this->reapplyMode = false;
        $this->ktp_file = null;

        Notification::make()
            ->title('Pendaftaran Affiliate Terkirim')
            ->body('Data verifikasi KTP & media sosial Anda telah diterima dan sedang menunggu persetujuan Tim Admin MIQA.')
            ->success()
            ->send();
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

        $settings = app(SiteSettingService::class);
        $rulesText = (string) $settings->get('affiliate_rules_text', '');
        $defaultCommissionRate = (float) $settings->get('affiliate_default_commission_rate', 10);

        $profile = Schema::hasTable('affiliate_profiles')
            ? AffiliateProfile::with('products')->where('user_id', $user->id)->first()
            : null;

        if (! $profile || $profile->status !== 'active') {
            return [
                'profile' => $profile,
                'rulesText' => $rulesText,
                'defaultCommissionRate' => $defaultCommissionRate,
                'minPayout' => AffiliateCommissionService::MINIMUM_PAYOUT_AMOUNT,
            ];
        }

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

        $totalClicks = Schema::hasTable('affiliate_visits')
            ? AffiliateVisit::where('affiliate_profile_id', $profile->id)->count()
            : 0;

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

        $assignedProducts = $profile->products->where('is_active', true)->values();
        if ($assignedProducts->isNotEmpty()) {
            $products = $assignedProducts;
        } else {
            $products = Product::where('is_active', true)
                ->orderBy('type')
                ->orderBy('name')
                ->get();
        }

        return [
            'profile' => $profile,
            'rulesText' => $rulesText,
            'defaultCommissionRate' => $defaultCommissionRate,
            'affiliateCode' => (string) $profile->referral_code,
            'mainReferralLink' => url('/?ref=' . $profile->referral_code),
            'totalClicks' => $totalClicks,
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
