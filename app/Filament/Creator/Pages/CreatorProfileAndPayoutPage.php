<?php

namespace App\Filament\Creator\Pages;

use App\Models\CreatorEarning;
use App\Models\CreatorPayout;
use App\Services\CreatorMarketplaceService;
use App\Services\SiteSettingService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;

class CreatorProfileAndPayoutPage extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'profile-and-payouts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $navigationLabel = 'Profil, Bank & Pencairan';

    protected static ?string $title = 'Profil Kreator, Rekening Bank & Pencairan Bagi Hasil';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.creator.pages.creator-profile-and-payout-page';

    // Creator Profile State
    public string $name = '';

    public string $creator_specialty = '';

    public string $creator_bio = '';

    public string $ktp_number = '';

    public $avatar = null;

    public $ktp_image = null;

    // Bank & Payout State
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

        $this->name = (string) $user->name;
        $this->creator_specialty = (string) ($user->creator_specialty ?? '');
        $this->creator_bio = (string) ($user->creator_bio ?? '');
        $this->ktp_number = (string) ($user->ktp_number ?? '');
        $this->bank_name = (string) ($user->bank_name ?? '');
        $this->bank_account_number = (string) ($user->bank_account_number ?? '');
        $this->bank_account_name = (string) ($user->bank_account_name ?? '');
    }

    public function saveProfile(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $requireKtp = app(SiteSettingService::class)->bool('creator_require_ktp', false);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'creator_specialty' => ['nullable', 'string', 'max:160'],
            'creator_bio' => ['nullable', 'string', 'max:2000'],
            'avatar' => ['nullable', 'image', 'max:4096'],
            'ktp_number' => $requireKtp ? ['required', 'string', 'min:10', 'max:64'] : ['nullable', 'string', 'max:64'],
            'ktp_image' => ($requireKtp && blank($user->ktp_image_path))
                ? ['required', 'image', 'max:4096']
                : ['nullable', 'image', 'max:4096'],
        ];

        $validated = $this->validate($rules);

        $avatarPath = $user->avatar_path;
        if ($this->avatar) {
            $avatarPath = $this->avatar->store('avatars', 'public');
        }

        $ktpImagePath = $user->ktp_image_path;
        if ($this->ktp_image) {
            $ktpImagePath = $this->ktp_image->store('creator/ktp', 'public');
        }

        $user->update([
            'name' => trim($validated['name']),
            'creator_specialty' => filled($validated['creator_specialty'] ?? null) ? trim((string) $validated['creator_specialty']) : null,
            'creator_bio' => filled($validated['creator_bio'] ?? null) ? trim((string) $validated['creator_bio']) : null,
            'avatar_path' => $avatarPath,
            'ktp_number' => filled($validated['ktp_number'] ?? null) ? trim((string) $validated['ktp_number']) : null,
            'ktp_image_path' => $ktpImagePath,
        ]);

        $this->avatar = null;
        $this->ktp_image = null;

        Notification::make()
            ->title('Profil Kreator Berhasil Disimpan!')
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
            ->title('Rekening Bank Kreator Disimpan')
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
            $payout = app(CreatorMarketplaceService::class)->requestPayout(
                creator: $user,
                bankName: $validated['bank_name'],
                bankAccountNumber: $validated['bank_account_number'],
                bankAccountName: $validated['bank_account_name'],
            );

            Notification::make()
                ->title('Pengajuan Pencairan Berhasil!')
                ->body("Pengajuan {$payout->payout_number} senilai Rp " . number_format((float) $payout->amount, 0, ',', '.') . ' sedang diproses Tim Keuangan MIQA.')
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

        $requireKtp = app(SiteSettingService::class)->bool('creator_require_ktp', false);
        $availableBalance = app(CreatorMarketplaceService::class)->getAvailableBalance($user);

        $earnings = CreatorEarning::with(['product', 'payout'])
            ->where('creator_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $payouts = CreatorPayout::where('creator_id', $user->id)
            ->orderByDesc('id')
            ->get();

        return [
            'user' => $user->fresh(),
            'requireKtp' => $requireKtp,
            'availableBalance' => $availableBalance,
            'earnings' => $earnings,
            'payouts' => $payouts,
            'minPayout' => CreatorMarketplaceService::MINIMUM_PAYOUT_AMOUNT,
        ];
    }
}
