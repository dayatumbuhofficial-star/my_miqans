<?php

namespace App\Services;

use App\Models\AffiliateCommission;
use App\Models\AffiliatePayout;
use App\Models\AffiliateProduct;
use App\Models\AffiliateProfile;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AffiliateCommissionService
{
    public const SESSION_REF_KEY = 'miqa_affiliate_ref';

    public const COOKIE_REF_KEY = 'miqa_affiliate_ref';

    public const SESSION_PROFILE_ID_KEY = 'miqa_affiliate_profile_id';

    public const COOKIE_PROFILE_ID_KEY = 'miqa_affiliate_profile_id';

    public const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];

    public const UTM_SESSION_PREFIX = 'miqa_';

    public const MINIMUM_PAYOUT_AMOUNT = 50000.0;

    /**
     * Resolve full referral + multi-UTM attribution from request/session/cookie while blocking self-referral.
     *
     * @return array{
     *     affiliate_profile: ?AffiliateProfile,
     *     affiliate_profile_id: ?int,
     *     referrer: ?User,
     *     referral_code: ?string,
     *     utm_source: ?string,
     *     utm_medium: ?string,
     *     utm_campaign: ?string,
     *     utm_content: ?string,
     *     utm_term: ?string
     * }
     */
    public function resolveAttributionFromRequest(Request $request, ?User $buyer = null): array
    {
        $utms = [];
        foreach (self::UTM_KEYS as $key) {
            $val = $request->query($key);
            if ($val === null || trim((string) $val) === '') {
                $val = $request->hasSession()
                    ? ($request->session()->get(self::UTM_SESSION_PREFIX . $key) ?? $request->session()->get($key))
                    : null;
            }
            if ($val === null || trim((string) $val) === '') {
                $val = $request->cookie(self::UTM_SESSION_PREFIX . $key);
            }

            $utms[$key] = is_string($val) && trim($val) !== '' ? substr(trim($val), 0, 250) : null;
        }

        $profile = null;
        $referrer = null;
        $referralCode = null;

        $rawCode = $request->query('ref')
            ?? ($request->hasSession() ? $request->session()->get(self::SESSION_REF_KEY) : null)
            ?? $request->cookie(self::COOKIE_REF_KEY);

        $rawProfileId = ($request->hasSession() ? $request->session()->get(self::SESSION_PROFILE_ID_KEY) : null)
            ?? $request->cookie(self::COOKIE_PROFILE_ID_KEY);

        if (Schema::hasTable('affiliate_profiles')) {
            if (is_string($rawCode) && trim($rawCode) !== '') {
                $code = strtoupper(trim($rawCode));
                $profile = AffiliateProfile::with('user')
                    ->where('referral_code', $code)
                    ->where('status', 'active')
                    ->first();
            }

            if (! $profile && is_numeric($rawProfileId)) {
                $profile = AffiliateProfile::with('user')
                    ->where('id', (int) $rawProfileId)
                    ->where('status', 'active')
                    ->first();
            }
        }

        if ($profile) {
            $referrer = $profile->user;
            $referralCode = $profile->referral_code;

            // Strict self-referral rejection (only when profile belongs to a user account)
            if ($buyer && $profile->user_id && (int) $profile->user_id === (int) $buyer->id) {
                $profile = null;
                $referrer = null;
                $referralCode = null;
            }
        } elseif (is_string($rawCode) && trim($rawCode) !== '' && Schema::hasColumn('users', 'affiliate_code')) {
            $code = strtoupper(trim($rawCode));
            $legacyUser = User::where('affiliate_code', $code)
                ->where('affiliate_status', 'active')
                ->first();

            if ($legacyUser && (! $buyer || (int) $legacyUser->id !== (int) $buyer->id)) {
                $referrer = $legacyUser;
                $referralCode = $legacyUser->affiliate_code;
            }
        }

        return array_merge([
            'affiliate_profile' => $profile,
            'affiliate_profile_id' => $profile?->id,
            'referrer' => $referrer,
            'referral_code' => $referralCode,
        ], $utms);
    }

    /**
     * Resolve referrer user and code from request/session/cookie while blocking self-referral.
     *
     * @return array{referrer: ?User, referral_code: ?string, affiliate_profile_id: ?int}
     */
    public function resolveReferrerFromRequest(Request $request, ?User $buyer = null): array
    {
        $attribution = $this->resolveAttributionFromRequest($request, $buyer);

        return [
            'referrer' => $attribution['referrer'],
            'referral_code' => $attribution['referral_code'],
            'affiliate_profile_id' => $attribution['affiliate_profile_id'],
        ];
    }

    /**
     * Idempotently calculate and record affiliate commission when an Order becomes paid.
     */
    public function recordCommissionForPaidOrder(Order $order): ?AffiliateCommission
    {
        if (! Schema::hasTable('affiliate_commissions')) {
            return null;
        }

        if ($order->payment_status !== 'paid') {
            return null;
        }

        $profile = null;
        if (Schema::hasTable('affiliate_profiles')) {
            if ($order->affiliate_profile_id) {
                $profile = AffiliateProfile::find($order->affiliate_profile_id);
            } elseif (filled($order->referral_code)) {
                $profile = AffiliateProfile::where('referral_code', strtoupper(trim((string) $order->referral_code)))->first();
            }
        }

        if ($profile) {
            if ($profile->status !== 'active') {
                return null;
            }

            // Internal Ads / CRM / SEO channels with 0% commission rate track orders without creating commission debt
            if ($profile->commission_rate !== null && (float) $profile->commission_rate <= 0) {
                return null;
            }

            $affiliateUserId = $profile->user_id ?: $order->referred_by_user_id;
        } else {
            $affiliateUserId = $order->referred_by_user_id;
        }

        if (! $affiliateUserId) {
            return null;
        }

        // Reject self-referral
        if ((int) $affiliateUserId === (int) $order->user_id) {
            return null;
        }

        $existing = AffiliateCommission::where('affiliate_user_id', $affiliateUserId)
            ->where('order_id', $order->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $order->loadMissing('items.product');

        $subtotal = (float) $order->subtotal;
        $discount = (float) $order->discount_amount;
        $netRatio = $subtotal > 0 ? max(0.0, ($subtotal - $discount) / $subtotal) : 1.0;

        $customProductRates = $profile && Schema::hasTable('affiliate_products')
            ? AffiliateProduct::where('affiliate_profile_id', $profile->id)
                ->pluck('custom_commission_rate', 'product_id')
            : collect();

        $defaultRate = (float) app(SiteSettingService::class)->get('affiliate_default_commission_rate', 10);

        $totalCommission = 0.0;

        foreach ($order->items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }

            $effectiveItemAmount = (float) $item->subtotal * $netRatio;
            $customProdRate = $customProductRates->get($product->id);

            if ($customProdRate !== null) {
                $pct = (float) $customProdRate;
                if ($pct > 0) {
                    $totalCommission += round($effectiveItemAmount * ($pct / 100), 2);
                }

                continue;
            }

            if ($profile && $profile->commission_rate !== null) {
                $pct = (float) $profile->commission_rate;
                if ($pct > 0) {
                    $totalCommission += round($effectiveItemAmount * ($pct / 100), 2);
                }

                continue;
            }

            $commissionValue = (float) ($product->affiliate_commission_value ?? 0);
            if ($commissionValue > 0) {
                if ($product->affiliate_commission_type === 'fixed') {
                    $totalCommission += $commissionValue * max(1, (int) $item->quantity);
                } else {
                    $totalCommission += round($effectiveItemAmount * ($commissionValue / 100), 2);
                }

                continue;
            }

            if ($defaultRate > 0) {
                $totalCommission += round($effectiveItemAmount * ($defaultRate / 100), 2);
            }
        }

        $totalCommission = round($totalCommission, 2);
        if ($totalCommission <= 0) {
            return null;
        }

        return AffiliateCommission::create([
            'affiliate_user_id' => $affiliateUserId,
            'order_id' => $order->id,
            'buyer_user_id' => $order->user_id,
            'order_amount' => (float) $order->grand_total,
            'commission_amount' => $totalCommission,
            'status' => 'approved',
            'payout_id' => null,
        ]);
    }

    /**
     * Get available withdrawable balance for a user (approved commissions not yet linked to a payout).
     */
    public function getAvailableBalance(User $user): float
    {
        if (! Schema::hasTable('affiliate_commissions')) {
            return 0.0;
        }

        return (float) AffiliateCommission::where('affiliate_user_id', $user->id)
            ->where('status', 'approved')
            ->whereNull('payout_id')
            ->sum('commission_amount');
    }

    /**
     * Create a pending withdrawal request for all currently available approved commissions.
     */
    public function requestPayout(
        User $user,
        string $bankName,
        string $bankAccountNumber,
        string $bankAccountName
    ): AffiliatePayout {
        return DB::transaction(function () use ($user, $bankName, $bankAccountNumber, $bankAccountName): AffiliatePayout {
            $eligibleCommissions = AffiliateCommission::where('affiliate_user_id', $user->id)
                ->where('status', 'approved')
                ->whereNull('payout_id')
                ->lockForUpdate()
                ->get();

            $totalAmount = round((float) $eligibleCommissions->sum('commission_amount'), 2);

            if ($totalAmount < self::MINIMUM_PAYOUT_AMOUNT) {
                $minFormatted = 'Rp ' . number_format(self::MINIMUM_PAYOUT_AMOUNT, 0, ',', '.');
                throw ValidationException::withMessages([
                    'amount' => "Saldo komisi belum mencapai batas minimal pencairan ({$minFormatted}).",
                ]);
            }

            $user->update([
                'bank_name' => trim($bankName),
                'bank_account_number' => trim($bankAccountNumber),
                'bank_account_name' => trim($bankAccountName),
            ]);

            $payout = AffiliatePayout::create([
                'payout_number' => AffiliatePayout::generatePayoutNumber(),
                'user_id' => $user->id,
                'amount' => $totalAmount,
                'bank_name' => trim($bankName),
                'bank_account_number' => trim($bankAccountNumber),
                'bank_account_name' => trim($bankAccountName),
                'status' => 'pending',
            ]);

            AffiliateCommission::whereIn('id', $eligibleCommissions->pluck('id'))
                ->update(['payout_id' => $payout->id]);

            return $payout;
        });
    }

    /**
     * Approve a pending payout, mark linked commissions as paid, and record an expense in Cash Book.
     */
    public function approvePayout(
        AffiliatePayout $payout,
        User $processor,
        ?string $transferProofPath = null,
        ?string $notes = null,
        ?int $cashAccountId = null
    ): AffiliatePayout {
        return DB::transaction(function () use ($payout, $processor, $transferProofPath, $notes, $cashAccountId): AffiliatePayout {
            /** @var AffiliatePayout $locked */
            $locked = AffiliatePayout::lockForUpdate()->findOrFail($payout->id);

            if ($locked->status === 'paid') {
                app(FinanceLedgerService::class)->recordAffiliatePayoutExpense($locked, $cashAccountId);

                return $locked;
            }

            $locked->update([
                'status' => 'paid',
                'transfer_proof_path' => $transferProofPath ?: $locked->transfer_proof_path,
                'notes' => $notes !== null ? $notes : $locked->notes,
                'processed_by' => $processor->id,
                'processed_at' => now(),
            ]);

            AffiliateCommission::where('payout_id', $locked->id)
                ->update(['status' => 'paid']);

            app(FinanceLedgerService::class)->recordAffiliatePayoutExpense($locked->fresh(), $cashAccountId);

            return $locked->fresh();
        });
    }

    /**
     * Reject a pending payout and release linked commissions back to withdrawable balance.
     */
    public function rejectPayout(AffiliatePayout $payout, User $processor, string $reason): AffiliatePayout
    {
        return DB::transaction(function () use ($payout, $processor, $reason): AffiliatePayout {
            /** @var AffiliatePayout $locked */
            $locked = AffiliatePayout::lockForUpdate()->findOrFail($payout->id);

            if ($locked->status !== 'pending') {
                return $locked;
            }

            $locked->update([
                'status' => 'rejected',
                'notes' => trim($reason),
                'processed_by' => $processor->id,
                'processed_at' => now(),
            ]);

            AffiliateCommission::where('payout_id', $locked->id)
                ->update(['payout_id' => null]);

            return $locked->fresh();
        });
    }

    /**
     * Mask buyer name for privacy in the affiliate dashboard (e.g., "Ahmad Fauzan" -> "Ahm*** Fau***").
     */
    public static function maskName(?string $name): string
    {
        if (blank($name)) {
            return 'Peserta MIQANS';
        }

        return collect(preg_split('/\s+/', trim($name)) ?: [])
            ->map(function (string $part): string {
                $len = mb_strlen($part);
                if ($len <= 2) {
                    return mb_substr($part, 0, 1) . '*';
                }

                return mb_substr($part, 0, min(3, $len - 1)) . '***';
            })
            ->implode(' ');
    }
}
