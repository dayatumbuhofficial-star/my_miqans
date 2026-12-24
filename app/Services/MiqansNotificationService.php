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
     * Synchronously write a Filament Notification directly to the `notifications` table
     * without queueing (instant bell notification in localhost & shared hosting).
     */
    protected function dispatchInstantDatabaseNotification(User $user, FilamentNotification $notification): bool
    {
        if (! Schema::hasTable('notifications')) {
            return false;
        }

        $user->notifyNow($notification->toDatabase(), ['database']);

        return true;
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

            $title = $cleanCustomTitle ?: "Pengingat Tagihan Biaya Pendidikan — {$invoice->invoice_number}";
            $notifBody = $cleanCustomBody ?: "Tagihan Biaya Pendidikan Bulan ke-{$invoice->month_number} ({$program}{$batchName}) sebesar {$nominal} jatuh tempo pada {$dueDate}.";

            $dmText = "{$title}\n{$notifBody}\nProgram: {$program}{$batchName} • Biaya Pendidikan Bulan ke-{$invoice->month_number} • {$nominal} • Jatuh Tempo: {$dueDate} • {$billingListUrl}";

            $cardPayload = [
                'type' => 'spp_reminder',
                'badge' => 'PENGINGAT BIAYA PENDIDIKAN',
                'title' => $title,
                'body' => $notifBody,
                'program' => "{$program}{$batchName}",
                'month_number' => $invoice->month_number,
                'invoice_number' => $invoice->invoice_number,
                'amount' => $resolvedAmount > 0 ? $resolvedAmount : null,
                'amount_label' => 'Nominal Biaya Pendidikan',
                'due_date' => $dueDate,
                'cta_label' => 'Bayar Biaya Pendidikan',
                'cta_url' => $payUrl,
                'campaign_recipient_id' => $campaignRecipientId,
            ];
        } else {
            $payUrl = $actionUrl ?: $billingListUrl;
            $title = $cleanCustomTitle ?: 'Pengingat Tagihan Biaya Pendidikan Bulanan';
            $notifBody = $cleanCustomBody ?: "Assalamu'alaikum {$miqansUser->name}, mohon cek dan selesaikan tagihan Biaya Pendidikan Anda agar akses belajar tetap lancar.";
            $dmText = "{$title}\n{$notifBody}\n{$billingListUrl}";

            $cardPayload = [
                'type' => 'spp_reminder',
                'badge' => 'PENGINGAT BIAYA PENDIDIKAN',
                'title' => $title,
                'body' => $notifBody,
                'program' => null,
                'month_number' => null,
                'invoice_number' => null,
                'amount' => $resolvedAmount > 0 ? $resolvedAmount : null,
                'amount_label' => 'Nominal Biaya Pendidikan',
                'due_date' => null,
                'cta_label' => 'Bayar Biaya Pendidikan',
                'cta_url' => $payUrl,
                'campaign_recipient_id' => $campaignRecipientId,
            ];
        }

        $dmMessage = $this->sendAdminDmMessage($miqansUser, $dmText, $sender, $cardPayload);
        $dmGroup = $dmMessage->group;

        $databaseSent = $this->dispatchInstantDatabaseNotification(
            $miqansUser,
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
        );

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
        $order->loadMissing(['user', 'items.product', 'latestPaymentTransaction']);
        $user = $order->user;
        if (! $user) {
            return false;
        }

        $nominal = 'Rp ' . number_format((float) $order->grand_total, 0, ',', '.');
        $productNames = $order->items->map(fn ($i) => $i->product?->name)->filter()->implode(', ') ?: 'Produk MIQA';
        $payUrl = $order->latestPaymentTransaction?->payment_url ?: url('/miqans/orders');

        $title = "Pesanan #{$order->order_number} Berhasil Dibuat";
        $dmBody = "Produk: {$productNames}\nTotal Tagihan: {$nominal}\nStatus: Menunggu Pembayaran\nSilakan selesaikan pembayaran melalui tautan resmi berikut: {$payUrl}";

        if (Schema::hasTable('community_groups') && Schema::hasColumn('community_groups', 'direct_user_id')) {
            $this->sendAdminDmMessage(
                miqansUser: $user,
                body: "{$title}\n{$dmBody}",
                cardPayload: [
                    'type' => 'order_created',
                    'badge' => 'PESANAN BARU',
                    'invoice_number' => $order->order_number,
                    'title' => $title,
                    'body' => "Produk: {$productNames}\nStatus: Menunggu Pembayaran\nSegera selesaikan pembayaran agar pesanan Anda langsung diproses.",
                    'amount' => (float) $order->grand_total,
                    'amount_label' => 'Total Tagihan',
                    'cta_label' => 'Selesaikan Pembayaran',
                    'cta_url' => $payUrl,
                ]
            );
        }

        return $this->dispatchInstantDatabaseNotification(
            $user,
            FilamentNotification::make()
                ->title($title)
                ->body("Total tagihan {$nominal} untuk {$productNames}. Segera selesaikan pembayaran Anda.")
                ->info()
                ->actions([
                    FilamentNotificationAction::make('complete_payment')
                        ->label('Selesaikan Pembayaran')
                        ->url($payUrl)
                        ->markAsRead(),
                ])
        );
    }

    /**
     * Event 2: Manual / QRIS Payment Proof Uploaded for an Order.
     */
    public function notifyPaymentProofUploaded(Order $order): bool
    {
        $order->loadMissing(['user', 'items.product']);
        $user = $order->user;
        if (! $user) {
            return false;
        }

        $nominal = 'Rp ' . number_format((float) $order->grand_total, 0, ',', '.');
        $productNames = $order->items->map(fn ($i) => $i->product?->name)->filter()->implode(', ') ?: 'Produk MIQA';
        $ordersUrl = url('/miqans/orders');
        $title = "Bukti Pembayaran #{$order->order_number} Diterima";
        $dmBody = "Produk: {$productNames}\nNominal: {$nominal}\nStatus: Menunggu Verifikasi Tim Finance MIQA\nPantau status pesanan Anda di: {$ordersUrl}";

        if (Schema::hasTable('community_groups') && Schema::hasColumn('community_groups', 'direct_user_id')) {
            $this->sendAdminDmMessage(
                miqansUser: $user,
                body: "{$title}\n{$dmBody}",
                cardPayload: [
                    'type' => 'payment_proof_uploaded',
                    'badge' => 'MENUNGGU VERIFIKASI',
                    'invoice_number' => $order->order_number,
                    'title' => $title,
                    'body' => "Produk: {$productNames}\nStatus: Menunggu Verifikasi Tim Finance MIQA\nBukti transfer Anda telah kami terima dan sedang diverifikasi.",
                    'amount' => (float) $order->grand_total,
                    'amount_label' => 'Nominal Pembayaran',
                    'cta_label' => 'Lihat Status Pesanan',
                    'cta_url' => $ordersUrl,
                ]
            );
        }

        return $this->dispatchInstantDatabaseNotification(
            $user,
            FilamentNotification::make()
                ->title($title)
                ->body('Bukti transfer Anda telah diterima — Menunggu Verifikasi Finance MIQA.')
                ->warning()
                ->actions([
                    FilamentNotificationAction::make('view_order')
                        ->label('Lihat Status Pesanan')
                        ->url($ordersUrl)
                        ->markAsRead(),
                ])
        );
    }

    /**
     * Event 2b: Manual / QRIS Payment Proof Uploaded for a BillingInvoice (Biaya Pendidikan).
     */
    public function notifyBillingProofUploaded(BillingInvoice $invoice): bool
    {
        $invoice->loadMissing('user');
        $user = $invoice->user;
        if (! $user) {
            return false;
        }

        return $this->dispatchInstantDatabaseNotification(
            $user,
            FilamentNotification::make()
                ->title("Bukti Pembayaran Biaya Pendidikan #{$invoice->invoice_number} Diterima")
                ->body("Bukti pembayaran Biaya Pendidikan Bulan ke-{$invoice->month_number} Anda sedang menunggu verifikasi Tim Finance MIQA.")
                ->warning()
                ->actions([
                    FilamentNotificationAction::make('view_spp')
                        ->label('Lihat Tagihan Biaya Pendidikan')
                        ->url(url('/miqans/billing-invoices'))
                        ->markAsRead(),
                ])
        );
    }

    /**
     * Event 3: Order Paid / Verified Lunas.
     */
    public function notifyOrderPaid(Order $order): bool
    {
        $order->loadMissing(['user', 'items.product']);
        $user = $order->user;
        if (! $user) {
            return false;
        }

        $nominal = 'Rp ' . number_format((float) $order->grand_total, 0, ',', '.');
        $productNames = $order->items->map(fn ($i) => $i->product?->name)->filter()->implode(', ') ?: 'Program MIQA';
        $hasLearningItem = $order->items->contains(fn ($i) => in_array($i->product?->type, ['batch_class', 'short_class', 'digital_product'], true));
        $accessUrl = $hasLearningItem ? url('/miqans/enrollments') : url('/miqans/orders');
        $accessLabel = $hasLearningItem ? 'Buka Kelas & Materi' : 'Lihat Pesanan Saya';
        $invoiceViewUrl = route('orders.invoice.view', $order);
        $invoicePdfUrl = route('orders.invoice', $order);

        $title = "Pembayaran #{$order->order_number} LUNAS";

        if (Schema::hasTable('community_groups') && Schema::hasColumn('community_groups', 'direct_user_id')) {
            $dmGroup = $this->getOrCreateAdminDmGroup($user);
            $alreadySentPaidDm = CommunityMessage::where('community_group_id', $dmGroup->id)
                ->where('body', 'like', "%Pembayaran #{$order->order_number} LUNAS%")
                ->exists();

            if (! $alreadySentPaidDm) {
                $dmBody = "Produk: {$productNames}\nTotal Lunas: {$nominal}\nStatus: Lunas (Paid)\nAkses Portal: {$accessUrl}\nInvoice Digital: {$invoiceViewUrl}";
                $this->sendAdminDmMessage(
                    miqansUser: $user,
                    body: "{$title}\n{$dmBody}",
                    cardPayload: [
                        'type' => 'order_paid',
                        'badge' => 'PEMBAYARAN LUNAS',
                        'invoice_number' => $order->order_number,
                        'title' => $title,
                        'body' => "Produk: {$productNames}\nStatus: Terverifikasi Lunas\nInvoice Digital resmi telah terbit ({$invoiceViewUrl}) dan akses Anda kini telah aktif.",
                        'amount' => (float) $order->grand_total,
                        'amount_label' => 'Total Lunas',
                        'cta_label' => $accessLabel,
                        'cta_url' => $accessUrl,
                    ]
                );
            }
        }

        return $this->dispatchInstantDatabaseNotification(
            $user,
            FilamentNotification::make()
                ->title($title)
                ->body("Pembayaran untuk {$productNames} ({$nominal}) telah terverifikasi lunas. Akses kelas dan Invoice Digital kini tersedia.")
                ->success()
                ->actions([
                    FilamentNotificationAction::make('open_classes')
                        ->label($accessLabel)
                        ->url($accessUrl)
                        ->markAsRead(),
                    FilamentNotificationAction::make('view_invoice')
                        ->label('Lihat Invoice Digital')
                        ->url($invoicePdfUrl),
                ])
        );
    }

    /**
     * Event 4: New Biaya Pendidikan BillingInvoice Issued.
     */
    public function notifyBillingInvoiceCreated(BillingInvoice $invoice): bool
    {
        $invoice->loadMissing(['user', 'enrollment.product']);
        $user = $invoice->user;
        if (! $user) {
            return false;
        }

        $nominal = 'Rp ' . number_format((float) $invoice->amount, 0, ',', '.');
        $dueDate = $invoice->due_date?->format('d M Y') ?? '-';
        $program = $invoice->enrollment?->product?->name ?? 'Program Intensive MIQA';

        return $this->dispatchInstantDatabaseNotification(
            $user,
            FilamentNotification::make()
                ->title("Tagihan Biaya Pendidikan Bulan ke-{$invoice->month_number} Terbit")
                ->body("Tagihan Biaya Pendidikan {$program} sebesar {$nominal} jatuh tempo pada {$dueDate} (Invoice #{$invoice->invoice_number}).")
                ->warning()
                ->actions([
                    FilamentNotificationAction::make('pay_spp')
                        ->label('Bayar Biaya Pendidikan')
                        ->url(route('billing.pay', $invoice))
                        ->markAsRead(),
                ])
        );
    }

    /**
     * Event 5: Biaya Pendidikan BillingInvoice Paid / Verified.
     */
    public function notifyBillingInvoicePaid(BillingInvoice $invoice): bool
    {
        $invoice->loadMissing(['user', 'enrollment.product']);
        $user = $invoice->user;
        if (! $user) {
            return false;
        }

        $nominal = 'Rp ' . number_format((float) $invoice->amount, 0, ',', '.');
        $program = $invoice->enrollment?->product?->name ?? 'Program Intensive MIQA';

        return $this->dispatchInstantDatabaseNotification(
            $user,
            FilamentNotification::make()
                ->title("Pembayaran Biaya Pendidikan Bulan ke-{$invoice->month_number} Lunas — Terima Kasih!")
                ->body("Pembayaran Biaya Pendidikan {$program} sebesar {$nominal} (Invoice #{$invoice->invoice_number}) telah terverifikasi LUNAS.")
                ->success()
                ->actions([
                    FilamentNotificationAction::make('view_spp_history')
                        ->label('Lihat Riwayat Biaya Pendidikan')
                        ->url(url('/miqans/billing-invoices'))
                        ->markAsRead(),
                ])
        );
    }

    /**
     * Event 6: Merchandise Shipped (tracking_number set on Order).
     */
    public function notifyOrderShipped(Order $order): bool
    {
        $order->loadMissing('user');
        $user = $order->user;
        if (! $user) {
            return false;
        }

        $courier = filled($order->courier) ? $order->courier : 'Ekspedisi MIQA';
        $resi = filled($order->tracking_number) ? $order->tracking_number : '-';

        return $this->dispatchInstantDatabaseNotification(
            $user,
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
        );
    }
}
