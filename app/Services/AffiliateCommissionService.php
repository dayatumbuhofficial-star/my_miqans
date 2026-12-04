<?php

namespace App\Services;

use App\Models\AffiliateCommission;
use App\Models\AffiliatePayout;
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

    public const MINIMUM_PAYOUT_AMOUNT = 50000.0;

    /**
     * Resolve referrer user and code from request/session/cookie while blocking self-referral.
     *
     * @return array{referrer: ?User, referral_code: ?string}
     */
    public function resolveReferrerFromRequest(Request $request, ?User $buyer = null): array
    {
        if (! Schema::hasColumn('users', 'affiliate_code')) {
            return ['referrer' => null, 'referral_code' => null];
        }

        $rawCode = $request->query('ref')
            ?? $request->session()->get(self::SESSION_REF_KEY)
            ?? $request->cookie(self::COOKIE_REF_KEY);

        if (! is_string($rawCode) || trim($rawCode) === '') {
            return ['referrer' => null, 'referral_code' => null];
        }

        $code = strtoupper(trim($rawCode));
        $referrer = User::where('affiliate_code', $code)->first();

        if (! $referrer) {
            return ['referrer' => null, 'referral_code' => null];
        }

        // Strict self-referral rejection
        if ($buyer && $referrer->id === $buyer->id) {
            return ['referrer' => null, 'referral_code' => null];
        }

        return [
            'referrer' => $referrer,
            'referral_code' => $referrer->affiliate_code,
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

        if ($order->payment_status !== 'paid' || ! $order->referred_by_user_id) {
            return null;
        }

        // Reject self-referral
        if ((int) $order->referred_by_user_id === (int) $order->user_id) {
            return null;
        }

        $existing = AffiliateCommission::where('affiliate_user_id', $order->referred_by_user_id)
            ->where('order_id', $order->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $order->loadMissing('items.product');

        $subtotal = (float) $order->subtotal;
        $discount = (float) $order->discount_amount;
        $netRatio = $subtotal > 0 ? max(0.0, ($subtotal - $discount) / $subtotal) : 1.0;

        $totalCommission = 0.0;

        foreach ($order->items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }

            $commissionValue = (float) ($product->affiliate_commission_value ?? 0);
            if ($commissionValue <= 0) {
                continue;
            }

            if ($product->affiliate_commission_type === 'fixed') {
                $totalCommission += $commissionValue * max(1, (int) $item->quantity);
            } else {
                $effectiveItemAmount = (float) $item->subtotal * $netRatio;
                $totalCommission += round($effectiveItemAmount * ($commissionValue / 100), 2);
            }
        }

        $totalCommission = round($totalCommission, 2);
        if ($totalCommission <= 0) {
            return null;
        }

        return AffiliateCommission::create([
            'affiliate_user_id' => $order->referred_by_user_id,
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
