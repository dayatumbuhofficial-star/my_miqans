<?php

namespace App\Filament\Miqans\Widgets;

use App\Models\BillingInvoice;
use App\Models\CommunityGroup;
use App\Models\CommunityMessage;
use App\Models\Enrollment;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MiqansBillingPageReminderWidget extends Widget
{
    protected string $view = 'filament.miqans.widgets.miqans-billing-page-reminder-widget';

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function createAndPayCurrentSpp(): mixed
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        $existingUnpaid = BillingInvoice::where('user_id', $user->id)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->orderBy('due_date')
            ->first();

        if ($existingUnpaid) {
            return redirect()->to(route('billing.pay', $existingUnpaid));
        }

        $enrollment = Enrollment::with(['product', 'batch'])
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if (! $enrollment) {
            Notification::make()
                ->title('Belum ada program aktif untuk diterbitkan tagihan Biaya Pendidikan.')
                ->warning()
                ->send();

            return null;
        }

        $dmGroup = CommunityGroup::where('type', CommunityGroup::TYPE_DIRECT_ADMIN)
            ->where('direct_user_id', $user->id)
            ->first();

        $latestCardAmount = 0.0;
        if ($dmGroup) {
            $latestMsg = CommunityMessage::where('community_group_id', $dmGroup->id)
                ->whereNotNull('card_payload')
                ->latest('id')
                ->first();
            $latestCardAmount = (float) ($latestMsg?->card_payload['amount'] ?? 0);
        }

        $amount = $latestCardAmount > 0
            ? $latestCardAmount
            : ((float) ($enrollment->product?->monthly_fee ?? 0) > 0
                ? (float) $enrollment->product->monthly_fee
                : (float) ($enrollment->product?->price ?? 0));

        if ($amount <= 0) {
            Notification::make()
                ->title('Nominal Biaya Pendidikan belum ditentukan untuk program ini. Hubungi Admin MIQA.')
                ->warning()
                ->send();

            return null;
        }

        $nextMonth = ((int) BillingInvoice::where('enrollment_id', $enrollment->id)->max('month_number')) + 1;

        $invoice = BillingInvoice::create([
            'invoice_number' => sprintf('INV-SPP-%d-M%02d-%s', $enrollment->id, $nextMonth, strtoupper(Str::random(4))),
            'enrollment_id' => $enrollment->id,
            'user_id' => $user->id,
            'month_number' => $nextMonth,
            'amount' => $amount,
            'due_date' => now()->toDateString(),
            'status' => 'unpaid',
        ]);

        return redirect()->to(route('billing.pay', $invoice));
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        if (! $user) {
            return ['shouldDisplay' => false];
        }

        $unpaidInvoices = BillingInvoice::with(['enrollment.product', 'enrollment.batch'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->orderBy('due_date')
            ->get();

        $dmGroup = CommunityGroup::where('type', CommunityGroup::TYPE_DIRECT_ADMIN)
            ->where('direct_user_id', $user->id)
            ->first();

        $latestReminderCard = null;
        if ($dmGroup) {
            $msgs = CommunityMessage::where('community_group_id', $dmGroup->id)
                ->whereNotNull('card_payload')
                ->latest('id')
                ->limit(10)
                ->get();

            foreach ($msgs as $m) {
                if (($m->card_payload['type'] ?? null) === 'spp_reminder') {
                    $latestReminderCard = $m->card_payload;
                    break;
                }
            }
        }

        $activeEnrollment = Enrollment::with(['product', 'batch'])
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        $primaryInvoice = $unpaidInvoices->first();
        $shouldDisplay = $primaryInvoice !== null || $latestReminderCard !== null;

        if (! $shouldDisplay) {
            return ['shouldDisplay' => false];
        }

        $resolvedAmount = $primaryInvoice
            ? (float) $primaryInvoice->amount
            : (float) ($latestReminderCard['amount'] ?? ($activeEnrollment?->product?->monthly_fee ?? 0));

        $title = $latestReminderCard['title']
            ?? ($primaryInvoice
                ? "Tagihan Biaya Pendidikan Bulan ke-{$primaryInvoice->month_number} — {$primaryInvoice->invoice_number}"
                : 'Pengingat Pembayaran Biaya Pendidikan Bulanan');

        $subtitle = $latestReminderCard['body']
            ?? 'Segera selesaikan tagihan Biaya Pendidikan Anda agar akses belajar di kelas tetap lancar.';

        $programLabel = $primaryInvoice?->enrollment?->product?->name
            ?? $activeEnrollment?->product?->name
            ?? ($latestReminderCard['program'] ?? 'Program Intensive MIQA');

        $batchLabel = $primaryInvoice?->enrollment?->batch?->name
            ?? $activeEnrollment?->batch?->name
            ?? null;

        $dueDateLabel = $primaryInvoice?->due_date?->format('d M Y')
            ?? ($latestReminderCard['due_date'] ?? null);

        return [
            'shouldDisplay' => true,
            'primaryInvoice' => $primaryInvoice,
            'unpaidCount' => $unpaidInvoices->count(),
            'title' => $title,
            'subtitle' => $subtitle,
            'programLabel' => $programLabel,
            'batchLabel' => $batchLabel,
            'dueDateLabel' => $dueDateLabel,
            'resolvedAmount' => $resolvedAmount,
            'hasActiveEnrollment' => $activeEnrollment !== null,
        ];
    }
}
