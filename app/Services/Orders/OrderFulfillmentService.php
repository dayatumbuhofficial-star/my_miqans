<?php

namespace App\Services\Orders;

use App\Models\BillingInvoice;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AffiliateCommissionService;
use App\Services\CommunityMembershipService;
use App\Services\CreatorMarketplaceService;
use App\Services\FinanceLedgerService;
use App\Services\Notifications\BillingNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderFulfillmentService
{
    /**
     * Guard against re-entrant recursive observer calls for the same Order ID.
     *
     * @var array<int, bool>
     */
    protected static array $fulfillingOrderIds = [];

    /**
     * Mark a PaymentTransaction as paid and fulfill its associated Order or BillingInvoice idempotently.
     */
    public function markAsPaid(PaymentTransaction $transaction, ?User $verifier = null): void
    {
        $shouldSendConfirmation = false;
        $payableToNotify = null;
        $txToNotify = null;

        DB::transaction(function () use ($transaction, $verifier, &$shouldSendConfirmation, &$payableToNotify, &$txToNotify): void {
            /** @var PaymentTransaction $tx */
            $tx = PaymentTransaction::lockForUpdate()->findOrFail($transaction->id);

            $wasAlreadyPaid = ($tx->status === 'paid');

            $tx->update([
                'status' => 'paid',
                'paid_at' => $tx->paid_at ?? now(),
                'verified_by' => $verifier ? $verifier->id : $tx->verified_by,
                'verified_at' => $verifier ? now() : $tx->verified_at,
                'rejection_reason' => null,
            ]);

            $payable = $tx->payable;

            if ($payable instanceof Order) {
                $isFirstPaid = ($payable->payment_status !== 'paid');
                $this->fulfillOrder($payable, $wasAlreadyPaid, $verifier);
                if ($isFirstPaid || ! $wasAlreadyPaid) {
                    $shouldSendConfirmation = true;
                    $payableToNotify = $payable->fresh();
                    $txToNotify = $tx;
                }
            } elseif ($payable instanceof BillingInvoice) {
                $isFirstPaid = ($payable->status !== 'paid');
                $payable->update([
                    'status' => 'paid',
                    'paid_at' => $payable->paid_at ?? now(),
                ]);
                app(FinanceLedgerService::class)->recordBillingIncome($payable->fresh());
                if ($isFirstPaid || ! $wasAlreadyPaid) {
                    $shouldSendConfirmation = true;
                    $payableToNotify = $payable->fresh();
                    $txToNotify = $tx;
                }
            }
        });

        if ($shouldSendConfirmation && $payableToNotify && $txToNotify) {
            app(BillingNotificationService::class)->sendPaymentConfirmation($payableToNotify, $txToNotify);
        }
    }

    /**
     * Idempotently fulfill an Order:
     * - Create active Enrollments for ALL learning types (batch_class, short_class, digital_product)
     * - Auto-join community groups
     * - Generate monthly SPP schedule if installment
     * - Deduct merchandise stock once
     * - Sync Cash Book income, Affiliate commission, and Creator revenue share
     */
    public function fulfillOrder(Order $order, bool $wasTransactionAlreadyPaid = false, ?User $verifier = null, bool $forceNotifyPaid = false): void
    {
        if (isset(self::$fulfillingOrderIds[$order->id])) {
            return;
        }

        self::$fulfillingOrderIds[$order->id] = true;

        try {
            DB::transaction(function () use ($order, $verifier, $forceNotifyPaid): void {
                /** @var Order $lockedOrder */
                $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);

                $isFirstTimeOrderPaid = ($lockedOrder->payment_status !== 'paid') || $forceNotifyPaid;

                $lockedOrder->load(['items.product', 'items.productVariant']);

                $hasMerchandise = false;

                foreach ($lockedOrder->items as $item) {
                    $product = $item->product;

                    if (! $product) {
                        continue;
                    }

                    // 1. Class Enrollment (Kelas Full Stack & Short Class) & Flexible Installment / SPP Schedule
                    if (in_array($product->type, ['batch_class', 'short_class'], true)) {
                        $enrollment = Enrollment::firstOrCreate(
                            [
                                'user_id' => $lockedOrder->user_id,
                                'product_id' => $product->id,
                                'batch_id' => $item->batch_id,
                                'order_id' => $lockedOrder->id,
                            ],
                            [
                                'status' => 'active',
                                'enrolled_at' => now(),
                            ]
                        );

                        app(CommunityMembershipService::class)->syncUserAfterEnrollment($enrollment);

                        $isInstallment = ($item->payment_scheme === 'installment');
                        $batchModel = $item->batch_id ? \App\Models\Batch::find($item->batch_id) : null;
                        $lockedSchedule = is_array($batchModel?->tuition_schedule) ? collect($batchModel->tuition_schedule)->keyBy('month') : collect();
                        $months = $batchModel ? $batchModel->effectiveDurationMonths() : $product->effectiveBillingMonths();
                        $defaultMonthlyFee = $batchModel ? $batchModel->effectiveMonthlyTuitionFee() : (float) $product->monthly_fee;

                        if (
                            $isInstallment
                            && ($product->supportsInstallment() || $defaultMonthlyFee > 0)
                            && $months > 0
                            && $defaultMonthlyFee > 0
                        ) {
                            for ($month = 1; $month <= $months; $month++) {
                                $sched = $lockedSchedule->get($month);
                                $invAmount = is_array($sched) && isset($sched['amount']) ? (float) $sched['amount'] : $defaultMonthlyFee;
                                $invDueDate = is_array($sched) && ! empty($sched['due_date']) ? (string) $sched['due_date'] : now()->addMonths($month)->toDateString();

                                BillingInvoice::firstOrCreate(
                                    [
                                        'enrollment_id' => $enrollment->id,
                                        'month_number' => $month,
                                    ],
                                    [
                                        'invoice_number' => sprintf(
                                            'INV-BP-%d-M%02d-%s',
                                            $enrollment->id,
                                            $month,
                                            strtoupper(Str::random(4))
                                        ),
                                        'user_id' => $lockedOrder->user_id,
                                        'amount' => $invAmount,
                                        'due_date' => $invDueDate,
                                        'status' => 'unpaid',
                                    ]
                                );
                            }
                        }
                    }

                    // 1b. Digital Product / E-Learning Instant Auto-Fulfillment (Active Enrollment in /miqans)
                    if ($product->type === 'digital_product') {
                        $digitalEnrollment = Enrollment::firstOrCreate(
                            [
                                'user_id' => $lockedOrder->user_id,
                                'product_id' => $product->id,
                                'batch_id' => null,
                                'order_id' => $lockedOrder->id,
                            ],
                            [
                                'status' => 'active',
                                'enrolled_at' => now(),
                            ]
                        );

                        app(CommunityMembershipService::class)->syncUserAfterEnrollment($digitalEnrollment);
                    }

                    // 2. Merchandise Stock Deduction & StockMovement Log (idempotent per order + variant)
                    if ($product->type === 'merchandise') {
                        $hasMerchandise = true;

                        if ($item->productVariant) {
                            $alreadyRecorded = StockMovement::where('order_id', $lockedOrder->id)
                                ->where('product_variant_id', $item->product_variant_id)
                                ->where('type', 'out')
                                ->exists();

                            if (! $alreadyRecorded) {
                                $item->productVariant->decrement('stock', $item->quantity);

                                StockMovement::create([
                                    'product_variant_id' => $item->product_variant_id,
                                    'order_id' => $lockedOrder->id,
                                    'type' => 'out',
                                    'quantity' => -abs((int) $item->quantity),
                                    'notes' => "Fulfillment Order #{$lockedOrder->order_number}",
                                    'created_by' => $verifier?->id ?? $lockedOrder->user_id,
                                ]);
                            }
                        }
                    }
                }

                if ($isFirstTimeOrderPaid && $lockedOrder->coupon_id) {
                    Coupon::where('id', $lockedOrder->coupon_id)->increment('used_count');
                }

                $newFulfillmentStatus = $lockedOrder->fulfillment_status;
                if ($hasMerchandise && $newFulfillmentStatus === 'not_required') {
                    $newFulfillmentStatus = 'unfulfilled';
                }

                $lockedOrder->payment_status = 'paid';
                $lockedOrder->fulfillment_status = $newFulfillmentStatus;
                $lockedOrder->paid_at = $lockedOrder->paid_at ?? now();
                $lockedOrder->saveQuietly();

                // Sync all linked PaymentTransactions to 'paid' so manual/pending payment views never stay stuck in PENDING
                $lockedOrder->paymentTransactions()
                    ->where('status', '!=', 'paid')
                    ->get()
                    ->each(function (PaymentTransaction $tx) use ($verifier): void {
                        $tx->update([
                            'status' => 'paid',
                            'paid_at' => $tx->paid_at ?? now(),
                            'verified_by' => $verifier?->id ?? $tx->verified_by,
                            'verified_at' => $verifier ? now() : ($tx->verified_at ?? now()),
                            'rejection_reason' => null,
                        ]);
                    });

                $freshOrder = $lockedOrder->fresh();
                app(FinanceLedgerService::class)->recordOrderIncome($freshOrder);
                app(AffiliateCommissionService::class)->recordCommissionForPaidOrder($freshOrder);
                app(CreatorMarketplaceService::class)->recordEarningsForPaidOrder($freshOrder);

                if ($isFirstTimeOrderPaid) {
                    app(\App\Services\MiqansNotificationService::class)->notifyOrderPaid($freshOrder);
                }
            });
        } finally {
            unset(self::$fulfillingOrderIds[$order->id]);
        }
    }

    /**
     * Mark a PaymentTransaction and its Order as expired.
     */
    public function markAsExpired(PaymentTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction): void {
            if ($transaction->status === 'paid') {
                return;
            }

            $transaction->update(['status' => 'expired']);

            $payable = $transaction->payable;
            if ($payable instanceof Order && $payable->payment_status !== 'paid') {
                $payable->update(['payment_status' => 'expired']);
            } elseif ($payable instanceof BillingInvoice && $payable->status !== 'paid') {
                $isOverdue = $payable->due_date && $payable->due_date->lt(today());
                $payable->update(['status' => $isOverdue ? 'overdue' : 'unpaid']);
            }
        });
    }

    /**
     * Reject a manual transfer proof and allow the customer to re-upload.
     */
    public function rejectManualPayment(PaymentTransaction $transaction, User $verifier, string $reason): void
    {
        DB::transaction(function () use ($transaction, $verifier, $reason): void {
            $transaction->update([
                'status' => 'pending',
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $payable = $transaction->payable;
            if ($payable instanceof Order && $payable->payment_status !== 'paid') {
                $payable->update([
                    'payment_status' => 'pending',
                ]);
            } elseif ($payable instanceof BillingInvoice && $payable->status !== 'paid') {
                $isOverdue = $payable->due_date && $payable->due_date->lt(today());
                $payable->update([
                    'status' => $isOverdue ? 'overdue' : 'unpaid',
                ]);
            }
        });
    }
}
