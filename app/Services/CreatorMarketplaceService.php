<?php

namespace App\Services;

use App\Models\CreatorEarning;
use App\Models\CreatorPayout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CreatorMarketplaceService
{
    public const MINIMUM_PAYOUT_AMOUNT = 50000.0;

    /**
     * Approve a creator course, publish it, set platform fee percent, and auto-create its community group.
     */
    public function approveCourse(Product $product, float $platformFeePercent = 20.0): Product
    {
        $feePercent = round(max(0.0, min(100.0, $platformFeePercent)), 2);

        $product->update([
            'approval_status' => 'approved',
            'is_active' => true,
            'platform_fee_percent' => $feePercent,
            'rejection_reason' => null,
        ]);

        if (Schema::hasTable('community_groups') && Schema::hasTable('community_group_members')) {
            $community = app(CommunityMembershipService::class);
            $group = $community->ensureProductGroup($product);

            if ($product->creator) {
                $community->addOrUpdateMemberRole($group, $product->creator, 'moderator');
                $lobby = $community->ensureGlobalLobby();
                $community->addMember($lobby, $product->creator, 'member');
            }
        }

        return $product->fresh();
    }

    /**
     * Reject a creator course with a reason so the creator can revise and resubmit.
     */
    public function rejectCourse(Product $product, string $reason): Product
    {
        $product->update([
            'approval_status' => 'rejected',
            'is_active' => false,
            'rejection_reason' => trim($reason),
        ]);

        return $product->fresh();
    }

    /**
     * Idempotently calculate and record creator revenue-sharing earnings when an Order becomes paid.
     */
    public function recordEarningsForPaidOrder(Order $order): void
    {
        if (! Schema::hasTable('creator_earnings') || ! Schema::hasColumn('products', 'creator_id')) {
            return;
        }

        if ($order->payment_status !== 'paid') {
            return;
        }

        $order->loadMissing('items.product');

        $subtotal = (float) $order->subtotal;
        $discount = (float) $order->discount_amount;
        $netRatio = $subtotal > 0 ? max(0.0, ($subtotal - $discount) / $subtotal) : 1.0;

        $groupedByProduct = $order->items
            ->filter(fn ($item) => $item->product && $item->product->creator_id !== null)
            ->groupBy('product_id');

        foreach ($groupedByProduct as $productId => $items) {
            /** @var Product|null $product */
            $product = $items->first()?->product;
            if (! $product || ! $product->creator_id) {
                continue;
            }

            $existing = CreatorEarning::where('creator_id', $product->creator_id)
                ->where('product_id', $product->id)
                ->where('order_id', $order->id)
                ->exists();

            if ($existing) {
                continue;
            }

            $itemsSubtotal = (float) $items->sum('subtotal');
            $grossAmount = round($itemsSubtotal * $netRatio, 2);
            if ($grossAmount <= 0) {
                continue;
            }

            $feePercent = round(max(0.0, min(100.0, (float) ($product->platform_fee_percent ?? 20.0))), 2);
            $platformFeeAmount = round($grossAmount * ($feePercent / 100), 2);
            $netCreatorAmount = round(max(0.0, $grossAmount - $platformFeeAmount), 2);

            CreatorEarning::create([
                'creator_id' => $product->creator_id,
                'product_id' => $product->id,
                'order_id' => $order->id,
                'buyer_user_id' => $order->user_id,
                'gross_amount' => $grossAmount,
                'platform_fee_percent' => $feePercent,
                'platform_fee_amount' => $platformFeeAmount,
                'net_creator_amount' => $netCreatorAmount,
                'status' => 'approved',
                'payout_id' => null,
            ]);
        }
    }

    /**
     * Get available withdrawable revenue-share balance for a creator.
     */
    public function getAvailableBalance(User $creator): float
    {
        if (! Schema::hasTable('creator_earnings')) {
            return 0.0;
        }

        return (float) CreatorEarning::where('creator_id', $creator->id)
            ->where('status', 'approved')
            ->whereNull('payout_id')
            ->sum('net_creator_amount');
    }

    /**
     * Create a pending withdrawal request for all available creator earnings.
     */
    public function requestPayout(
        User $creator,
        string $bankName,
        string $bankAccountNumber,
        string $bankAccountName
    ): CreatorPayout {
        return DB::transaction(function () use ($creator, $bankName, $bankAccountNumber, $bankAccountName): CreatorPayout {
            $eligibleEarnings = CreatorEarning::where('creator_id', $creator->id)
                ->where('status', 'approved')
                ->whereNull('payout_id')
                ->lockForUpdate()
                ->get();

            $totalAmount = round((float) $eligibleEarnings->sum('net_creator_amount'), 2);

            if ($totalAmount < self::MINIMUM_PAYOUT_AMOUNT) {
                $minFormatted = 'Rp ' . number_format(self::MINIMUM_PAYOUT_AMOUNT, 0, ',', '.');
                throw ValidationException::withMessages([
                    'amount' => "Saldo bagi hasil kreator belum mencapai minimal pencairan ({$minFormatted}).",
                ]);
            }

            $creator->update([
                'bank_name' => trim($bankName),
                'bank_account_number' => trim($bankAccountNumber),
                'bank_account_name' => trim($bankAccountName),
            ]);

            $payout = CreatorPayout::create([
                'payout_number' => CreatorPayout::generatePayoutNumber(),
                'creator_id' => $creator->id,
                'amount' => $totalAmount,
                'bank_name' => trim($bankName),
                'bank_account_number' => trim($bankAccountNumber),
                'bank_account_name' => trim($bankAccountName),
                'status' => 'pending',
            ]);

            CreatorEarning::whereIn('id', $eligibleEarnings->pluck('id'))
                ->update(['payout_id' => $payout->id]);

            return $payout;
        });
    }

    /**
     * Approve a pending creator payout, mark earnings paid, and record expense in Cash Book.
     */
    public function approvePayout(
        CreatorPayout $payout,
        User $processor,
        ?string $transferProofPath = null,
        ?string $notes = null,
        ?int $cashAccountId = null
    ): CreatorPayout {
        return DB::transaction(function () use ($payout, $processor, $transferProofPath, $notes, $cashAccountId): CreatorPayout {
            /** @var CreatorPayout $locked */
            $locked = CreatorPayout::lockForUpdate()->findOrFail($payout->id);

            if ($locked->status === 'paid') {
                app(FinanceLedgerService::class)->recordCreatorPayoutExpense($locked, $cashAccountId);

                return $locked;
            }

            $locked->update([
                'status' => 'paid',
                'transfer_proof_path' => $transferProofPath ?: $locked->transfer_proof_path,
                'notes' => $notes !== null ? $notes : $locked->notes,
                'processed_by' => $processor->id,
                'processed_at' => now(),
            ]);

            CreatorEarning::where('payout_id', $locked->id)
                ->update(['status' => 'paid']);

            app(FinanceLedgerService::class)->recordCreatorPayoutExpense($locked->fresh(), $cashAccountId);

            return $locked->fresh();
        });
    }

    /**
     * Reject a pending creator payout and release linked earnings back to withdrawable balance.
     */
    public function rejectPayout(CreatorPayout $payout, User $processor, string $reason): CreatorPayout
    {
        return DB::transaction(function () use ($payout, $processor, $reason): CreatorPayout {
            /** @var CreatorPayout $locked */
            $locked = CreatorPayout::lockForUpdate()->findOrFail($payout->id);

            if ($locked->status !== 'pending') {
                return $locked;
            }

            $locked->update([
                'status' => 'rejected',
                'notes' => trim($reason),
                'processed_by' => $processor->id,
                'processed_at' => now(),
            ]);

            CreatorEarning::where('payout_id', $locked->id)
                ->update(['payout_id' => null]);

            return $locked->fresh();
        });
    }

    /**
     * Build unified per-product analytics for a creator so top KPI cards and the
     * product performance table stay 100% consistent.
     *
     * @return Collection<int, array{
     *   product: Product,
     *   buyers_count: int,
     *   buyer_ids: list<int>,
     *   gross_revenue: float,
     *   net_creator: float,
     *   edit_url: string
     * }>
     */
    public function getCreatorProductAnalytics(User $creator): Collection
    {
        $products = Product::with('category')
            ->withCount('learningSessions')
            ->where('creator_id', $creator->id)
            ->where('type', 'digital_product')
            ->orderByDesc('id')
            ->get();

        if ($products->isEmpty()) {
            return collect();
        }

        $productIds = $products->pluck('id')->all();

        $earningsByProduct = Schema::hasTable('creator_earnings')
            ? CreatorEarning::where('creator_id', $creator->id)
                ->whereIn('product_id', $productIds)
                ->whereIn('status', ['approved', 'paid'])
                ->get()
                ->groupBy('product_id')
            : collect();

        $paidOrderItemsByProduct = OrderItem::with('order')
            ->whereIn('product_id', $productIds)
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid'))
            ->get()
            ->groupBy('product_id');

        return $products->map(function (Product $product) use ($earningsByProduct, $paidOrderItemsByProduct): array {
            /** @var Collection<int, CreatorEarning> $earnings */
            $earnings = $earningsByProduct->get($product->id, collect());
            /** @var Collection<int, OrderItem> $paidItems */
            $paidItems = $paidOrderItemsByProduct->get($product->id, collect());

            $recordedOrderIds = $earnings->pluck('order_id')->filter()->map(fn ($id): int => (int) $id)->unique()->all();

            $gross = (float) $earnings->sum('gross_amount');
            $net = (float) $earnings->sum('net_creator_amount');

            $buyerIds = $earnings->pluck('buyer_user_id')
                ->filter()
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $unrecordedCount = 0;
            $feePercent = $product->platform_fee_percent !== null ? (float) $product->platform_fee_percent : 20.0;
            $creatorRatio = max(0.0, 1.0 - ($feePercent / 100.0));

            foreach ($paidItems->groupBy('order_id') as $orderId => $orderItems) {
                $firstOrder = $orderItems->first()?->order;
                if ($firstOrder && $firstOrder->user_id) {
                    $buyerIds[] = (int) $firstOrder->user_id;
                }

                if (in_array((int) $orderId, $recordedOrderIds, true)) {
                    continue;
                }

                $unrecordedCount++;
                $itemsSubtotal = (float) $orderItems->sum('subtotal');
                $orderSubtotal = (float) ($firstOrder?->subtotal ?? 0);
                $orderDiscount = (float) ($firstOrder?->discount_amount ?? 0);
                $netRatio = $orderSubtotal > 0 ? max(0.0, ($orderSubtotal - $orderDiscount) / $orderSubtotal) : 1.0;

                $itemGross = round($itemsSubtotal * $netRatio, 2);
                $itemNet = round($itemGross * $creatorRatio, 2);

                $gross += $itemGross;
                $net += $itemNet;
            }

            $uniqueBuyerIds = array_values(array_unique($buyerIds));
            $buyersCount = count($uniqueBuyerIds);
            if ($buyersCount === 0) {
                $buyersCount = $earnings->count() + $unrecordedCount;
            }

            return [
                'product' => $product,
                'buyers_count' => $buyersCount,
                'buyer_ids' => $uniqueBuyerIds,
                'gross_revenue' => round($gross, 2),
                'net_creator' => round($net, 2),
                'edit_url' => url("/creator/products/{$product->id}/edit"),
            ];
        });
    }
}
