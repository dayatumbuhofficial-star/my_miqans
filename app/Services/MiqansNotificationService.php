<?php

namespace App\Services;

use App\Models\BillingInvoice;
use App\Models\CommunityGroup;
use App\Models\CommunityGroupMember;
use App\Models\CommunityMessage;
use App\Models\Enrollment;
use App\Models\NotificationCampaignRecipient;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Action as FilamentNotificationAction;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MiqansNotificationService
{
    /**
     * Get or create the strictly private 1-on-1 DM room between Admin MIQA and a specific MIQANS user.
     */
    public function getOrCreateAdminDmGroup(User $miqansUser, ?User $creator = null): CommunityGroup
    {
        if (! Schema::hasColumn('community_groups', 'direct_user_id')) {
            throw new \RuntimeException('Kolom direct_user_id pada tabel community_groups belum tersedia. Jalankan php artisan migrate.');
        }

        $group = CommunityGroup::where('type', CommunityGroup::TYPE_DIRECT_ADMIN)
            ->where('direct_user_id', $miqansUser->id)
            ->first();

        if (! $group) {
            $group = CommunityGroup::create([
                'name' => 'Admin MIQA (Resmi)',
                'slug' => 'dm-admin-' . $miqansUser->id,
                'type' => CommunityGroup::TYPE_DIRECT_ADMIN,
                'direct_user_id' => $miqansUser->id,
                'description' => 'Ruang pesan pribadi resmi antara Admin / Tim Finance MIQA dengan ' . $miqansUser->name . '.',
                'is_active' => true,
                'is_locked' => false,
                'created_by' => $creator?->id ?? $this->resolveAdminSender()?->id,
            ]);
        }

        // Ensure the MIQANS user is registered as a member so unread counts track cleanly
        CommunityGroupMember::firstOrCreate(
            [
                'community_group_id' => $group->id,
                'user_id' => $miqansUser->id,
            ],
            [
                'role' => 'member',
                'joined_at' => now(),
            ]
        );

        return $group;
    }

    /**
     * Resolve an Admin / Finance user to act as the sender of official Admin MIQA DM messages.
     */
    public function resolveAdminSender(?User $preferred = null, ?int $excludeUserId = null): User
    {
        if ($preferred && (int) $preferred->id !== (int) $excludeUserId) {
            return $preferred;
        }

        $authUser = Auth::user();
        if (
            $authUser instanceof User
            && (int) $authUser->id !== (int) $excludeUserId
            && $authUser->hasAnyRole(['super_admin', 'admin_internal', 'finance', 'ketua_protokoler', 'protokoler', 'mentor'])
        ) {
            return $authUser;
        }

        $staff = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'admin_internal', 'finance']))
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->orderBy('id')
            ->first();

        if ($staff) {
            return $staff;
        }

        $systemAdmin = User::firstOrCreate(
            ['email' => 'admin-official@miqa.web.id'],
            [
                'name' => 'Admin MIQA (Resmi)',
                'password' => Hash::make(Str::random(32)),
            ]
        );

        if (class_exists(\Spatie\Permission\Models\Role::class)) {
            $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin_internal', 'guard_name' => 'web']);
            if (! $systemAdmin->hasRole('admin_internal')) {
                $systemAdmin->assignRole($role);
            }
        }

        return $systemAdmin;
    }

    /**
     * Resolve SPP nominal (Rp) for a user from override, unpaid invoice, or active enrollment product.
     */
    public function resolveSppAmountForUser(User $user, ?BillingInvoice $invoice = null, ?float $overrideAmount = null): float
    {
        if ($overrideAmount !== null && $overrideAmount > 0) {
            return $overrideAmount;
        }

        if ($invoice && (float) $invoice->amount > 0) {
            return (float) $invoice->amount;
        }

        $enrollment = Enrollment::with('product')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('product', fn ($q) => $q->where('monthly_fee', '>', 0))
            ->orderByDesc('id')
            ->first();

        return (float) ($enrollment?->product?->monthly_fee ?? 0);
    }

    /**
     * Post a private DM message from Admin MIQA into a MIQANS user's personal DM room.
     *
     * @param  array<string, mixed>|null  $cardPayload
     */
    public function sendAdminDmMessage(
        User $miqansUser,
        string $body,
        ?User $sender = null,
        ?array $cardPayload = null
    ): CommunityMessage {
        $adminSender = $this->resolveAdminSender($sender, $miqansUser->id);
        $dmGroup = $this->getOrCreateAdminDmGroup($miqansUser, $adminSender);

        return CommunityMessage::create([
            'community_group_id' => $dmGroup->id,
            'user_id' => $adminSender->id,
            'body' => trim($body),
            'card_payload' => $cardPayload,
            'is_pinned' => false,
        ]);
    }

    /**
     * Mark Push Campaign recipients as read when a MIQANS user opens the Admin MIQA DM channel.
     */
    public function markCampaignRecipientsReadForGroup(User $user, int $groupId): void
    {
        if (! Schema::hasTable('notification_campaign_recipients') || ! Schema::hasColumn('community_messages', 'card_payload')) {
            return;
        }

        $recipientIds = CommunityMessage::where('community_group_id', $groupId)
            ->whereNotNull('card_payload')
            ->get(['id', 'card_payload'])
            ->map(fn (CommunityMessage $m) => $m->card_payload['campaign_recipient_id'] ?? null)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($recipientIds === []) {
            return;
        }

        $unreadRecipients = NotificationCampaignRecipient::with('campaign')
            ->whereIn('id', $recipientIds)
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->get();

        if ($unreadRecipients->isEmpty()) {
            return;
        }

        $now = now();
        $campaigns = collect();
        foreach ($unreadRecipients as $rec) {
            $rec->update(['read_at' => $now]);
            if ($rec->campaign) {
                $campaigns->put($rec->campaign->id, $rec->campaign);
            }
        }

        foreach ($campaigns as $campaign) {
            $campaign->refreshAnalyticsCounts();
        }
    }

    /**
     * Unified SPP reminder dispatcher:
     * 1. Sends a structured Rich Card DM into the user's "Admin MIQA (Resmi)" chat room
     * 2. Sends a Filament Database Notification (appears in /miqans bell & Dashboard)
     *
     * @return array{dm_group: CommunityGroup, dm_message: CommunityMessage, database_sent: bool}
     */
    public function sendSppReminder(
        User $miqansUser,
        ?BillingInvoice $invoice = null,
        ?string $customTitle = null,
        ?string $customBody = null,
        ?User $sender = null,
        ?string $actionUrl = null,
        ?float $overrideAmount = null,
        ?int $campaignRecipientId = null
    ): array {
        $billingListUrl = url('/miqans/billing-invoices');
        $resolvedAmount = $this->resolveSppAmountForUser($miqansUser, $invoice, $overrideAmount);

        $cleanCustomTitle = filled($customTitle) ? trim(str_replace('*', '', $customTitle)) : null;
        $cleanCustomBody = filled($customBody) ? trim(str_replace('*', '', $customBody)) : null;

        if ($invoice) {
            $invoice->loadMissing(['enrollment.product', 'enrollment.batch']);
            $nominal = 'Rp ' . number_format($resolvedAmount, 0, ',', '.');
            $dueDate = $invoice->due_date?->format('d M Y') ?? '-';
            $program = $invoice->enrollment?->product?->name ?? 'Program Intensive MIQA';
            $batchName = $invoice->enrollment?->batch?->name ? " ({$invoice->enrollment->batch->name})" : '';
            $payUrl = $actionUrl ?: route('billing.pay', $invoice);

            $title = $cleanCustomTitle ?: "Pengingat Tagihan SPP — {$invoice->invoice_number}";
            $notifBody = $cleanCustomBody ?: "Tagihan SPP Bulan ke-{$invoice->month_number} ({$program}{$batchName}) sebesar {$nominal} jatuh tempo pada {$dueDate}.";

            $dmText = "{$title}\n{$notifBody}\nProgram: {$program}{$batchName} • SPP Bulan ke-{$invoice->month_number} • {$nominal} • Jatuh Tempo: {$dueDate} • {$billingListUrl}";

            $cardPayload = [
                'type' => 'spp_reminder',
                'badge' => 'PENGINGAT SPP',
                'title' => $title,
                'body' => $notifBody,
                'program' => "{$program}{$batchName}",
                'month_number' => $invoice->month_number,
                'invoice_number' => $invoice->invoice_number,
                'amount' => $resolvedAmount > 0 ? $resolvedAmount : null,
                'due_date' => $dueDate,
                'cta_label' => '💳 Bayar SPP Sekarang',
                'cta_url' => $payUrl,
                'campaign_recipient_id' => $campaignRecipientId,
            ];
        } else {
            $payUrl = $actionUrl ?: $billingListUrl;
            $title = $cleanCustomTitle ?: 'Pengingat Tagihan SPP Bulanan';
            $notifBody = $cleanCustomBody ?: "Assalamu'alaikum {$miqansUser->name}, mohon cek dan selesaikan tagihan SPP Anda agar akses belajar tetap lancar.";
            $dmText = "{$title}\n{$notifBody}\n{$billingListUrl}";

            $cardPayload = [
                'type' => 'spp_reminder',
                'badge' => 'PENGINGAT SPP',
                'title' => $title,
                'body' => $notifBody,
                'program' => null,
                'month_number' => null,
                'invoice_number' => null,
                'amount' => $resolvedAmount > 0 ? $resolvedAmount : null,
                'due_date' => null,
                'cta_label' => '💳 Bayar SPP Sekarang',
                'cta_url' => $payUrl,
                'campaign_recipient_id' => $campaignRecipientId,
            ];
        }

        $dmMessage = $this->sendAdminDmMessage($miqansUser, $dmText, $sender, $cardPayload);
        $dmGroup = $dmMessage->group;

        $databaseSent = false;
        if (Schema::hasTable('notifications')) {
            FilamentNotification::make()
                ->title($title)
                ->body($notifBody)
                ->warning()
                ->actions([
                    FilamentNotificationAction::make('pay_spp_now')
                        ->label('Bayar Sekarang')
                        ->url($payUrl)
                        ->markAsRead(),
                ])
                ->sendToDatabase($miqansUser);

            $databaseSent = true;
        }

        return [
            'dm_group' => $dmGroup,
            'dm_message' => $dmMessage,
            'database_sent' => $databaseSent,
        ];
    }

    /**
     * Event 1: Order Created (after checkout).
     */
    public function notifyOrderCreated(Order $order): bool
    {
        if (! Schema::hasTable('notifications')) {
            return false;
        }

        $order->loadMissing(['user', 'items.product', 'latestPaymentTransaction']);
        $user = $order->user;
        if (! $user) {
            return false;
        }

        $nominal = 'Rp ' . number_format((float) $order->grand_total, 0, ',', '.');
        $productNames = $order->items->map(fn ($i) => $i->product?->name)->filter()->implode(', ') ?: 'Produk MIQA';
        $payUrl = $order->latestPaymentTransaction?->payment_url ?: url('/miqans/orders');

        FilamentNotification::make()
            ->title("Pesanan #{$order->order_number} Berhasil Dibuat")
            ->body("Total tagihan {$nominal} untuk {$productNames}. Segera selesaikan pembayaran Anda.")
            ->info()
            ->actions([
                FilamentNotificationAction::make('complete_payment')
                    ->label('Selesaikan Pembayaran')
                    ->url($payUrl)
                    ->markAsRead(),
            ])
            ->sendToDatabase($user);

        return true;
    }

    /**
     * Event 2: Manual / QRIS Payment Proof Uploaded for an Order.
     */
    public function notifyPaymentProofUploaded(Order $order): bool
    {
        if (! Schema::hasTable('notifications')) {
            return false;
        }

        $order->loadMissing('user');
        $user = $order->user;
        if (! $user) {
            return false;
        }

        FilamentNotification::make()
            ->title("Bukti Pembayaran #{$order->order_number} Diterima")
            ->body('Bukti transfer Anda telah diterima — Menunggu Verifikasi Finance MIQA.')
            ->warning()
            ->actions([
                FilamentNotificationAction::make('view_order')
                    ->label('Lihat Status Pesanan')
                    ->url(url('/miqans/orders'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($user);

        return true;
    }

    /**
     * Event 2b: Manual / QRIS Payment Proof Uploaded for a BillingInvoice (SPP).
     */
    public function notifyBillingProofUploaded(BillingInvoice $invoice): bool
    {
        if (! Schema::hasTable('notifications')) {
            return false;
        }

        $invoice->loadMissing('user');
        $user = $invoice->user;
        if (! $user) {
            return false;
        }

        FilamentNotification::make()
            ->title("Bukti Pembayaran SPP #{$invoice->invoice_number} Diterima")
            ->body("Bukti pembayaran SPP Bulan ke-{$invoice->month_number} Anda sedang menunggu verifikasi Tim Finance MIQA.")
            ->warning()
            ->actions([
                FilamentNotificationAction::make('view_spp')
                    ->label('Lihat Tagihan SPP')
                    ->url(url('/miqans/billing-invoices'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($user);

        return true;
    }

    /**
     * Event 3: Order Paid / Verified Lunas.
     */
    public function notifyOrderPaid(Order $order): bool
    {
        if (! Schema::hasTable('notifications')) {
            return false;
        }

        $order->loadMissing(['user', 'items.product']);
        $user = $order->user;
        if (! $user) {
            return false;
        }

        $productNames = $order->items->map(fn ($i) => $i->product?->name)->filter()->implode(', ') ?: 'Program MIQA';
        $invoiceUrl = route('orders.invoice', $order);

        FilamentNotification::make()
            ->title("Pembayaran #{$order->order_number} LUNAS!")
            ->body("Pembayaran untuk {$productNames} telah terverifikasi lunas. Akses kelas dan Invoice Digital kini tersedia.")
            ->success()
            ->actions([
                FilamentNotificationAction::make('open_classes')
                    ->label('Buka Kelas')
                    ->url(url('/miqans/enrollments'))
                    ->markAsRead(),
                FilamentNotificationAction::make('view_invoice')
                    ->label('Lihat Invoice Digital')
                    ->url($invoiceUrl),
            ])
            ->sendToDatabase($user);

        return true;
    }

    /**
     * Event 4: New SPP BillingInvoice Issued.
     */
    public function notifyBillingInvoiceCreated(BillingInvoice $invoice): bool
    {
        if (! Schema::hasTable('notifications')) {
            return false;
        }

        $invoice->loadMissing(['user', 'enrollment.product']);
        $user = $invoice->user;
        if (! $user) {
            return false;
        }

        $nominal = 'Rp ' . number_format((float) $invoice->amount, 0, ',', '.');
        $dueDate = $invoice->due_date?->format('d M Y') ?? '-';
        $program = $invoice->enrollment?->product?->name ?? 'Program Intensive MIQA';

        FilamentNotification::make()
            ->title("Tagihan SPP Bulan ke-{$invoice->month_number} Terbit")
            ->body("Tagihan SPP {$program} sebesar {$nominal} jatuh tempo pada {$dueDate} (Invoice #{$invoice->invoice_number}).")
            ->warning()
            ->actions([
                FilamentNotificationAction::make('pay_spp')
                    ->label('Bayar SPP')
                    ->url(route('billing.pay', $invoice))
                    ->markAsRead(),
            ])
            ->sendToDatabase($user);

        return true;
    }

    /**
     * Event 5: SPP BillingInvoice Paid / Verified.
     */
    public function notifyBillingInvoicePaid(BillingInvoice $invoice): bool
    {
        if (! Schema::hasTable('notifications')) {
            return false;
        }

        $invoice->loadMissing(['user', 'enrollment.product']);
        $user = $invoice->user;
        if (! $user) {
            return false;
        }

        $nominal = 'Rp ' . number_format((float) $invoice->amount, 0, ',', '.');
        $program = $invoice->enrollment?->product?->name ?? 'Program Intensive MIQA';

        FilamentNotification::make()
            ->title("Pembayaran SPP Bulan ke-{$invoice->month_number} Lunas — Terima Kasih!")
            ->body("Pembayaran SPP {$program} sebesar {$nominal} (Invoice #{$invoice->invoice_number}) telah terverifikasi LUNAS.")
            ->success()
            ->actions([
                FilamentNotificationAction::make('view_spp_history')
                    ->label('Lihat Riwayat SPP')
                    ->url(url('/miqans/billing-invoices'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($user);

        return true;
    }

    /**
     * Event 6: Merchandise Shipped (tracking_number set on Order).
     */
    public function notifyOrderShipped(Order $order): bool
    {
        if (! Schema::hasTable('notifications')) {
            return false;
        }

        $order->loadMissing('user');
        $user = $order->user;
        if (! $user) {
            return false;
        }

        $courier = filled($order->courier) ? $order->courier : 'Ekspedisi MIQA';
        $resi = filled($order->tracking_number) ? $order->tracking_number : '-';

        FilamentNotification::make()
            ->title("Pesanan #{$order->order_number} Sedang Dikirim")
            ->body("Pesanan merchandise Anda telah dikirim via {$courier}. Nomor Resi: {$resi}.")
            ->info()
            ->actions([
                FilamentNotificationAction::make('track_order')
                    ->label('Lihat Detail Pengiriman')
                    ->url(url('/miqans/orders'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($user);

        return true;
    }
}
