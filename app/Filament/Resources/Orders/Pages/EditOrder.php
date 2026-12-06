<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\Orders\OrderFulfillmentService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_invoice')
                ->label('Lihat Invoice Digital')
                ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
                ->color('info')
                ->url(fn (): string => route('orders.invoice.view', $this->getRecord()))
                ->openUrlInNewTab(),

            Action::make('download_invoice')
                ->label('Unduh Invoice (PDF)')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->url(fn (): string => route('orders.invoice', $this->getRecord()))
                ->openUrlInNewTab(),

            Action::make('approve_manual_payment')
                ->label('Verifikasi & Setujui Lunas')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->getRecord() instanceof Order && $this->getRecord()->payment_status === 'waiting_verification')
                ->action(function (OrderFulfillmentService $fulfillmentService): void {
                    /** @var Order $record */
                    $record = $this->getRecord();
                    $tx = $record->latestPaymentTransaction;

                    if ($tx) {
                        $fulfillmentService->markAsPaid($tx, Auth::user());
                        $this->refreshFormData(['payment_status', 'fulfillment_status', 'paid_at']);

                        Notification::make()
                            ->title("Order #{$record->order_number} berhasil diverifikasi LUNAS!")
                            ->success()
                            ->send();
                    }
                }),

            Action::make('reject_manual_payment')
                ->label('Tolak Bukti Transfer')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (): bool => $this->getRecord() instanceof Order && $this->getRecord()->payment_status === 'waiting_verification')
                ->schema([
                    Textarea::make('rejection_reason')
                        ->label('Alasan Penolakan Bukti Transfer')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data, OrderFulfillmentService $fulfillmentService): void {
                    /** @var Order $record */
                    $record = $this->getRecord();
                    $tx = $record->latestPaymentTransaction;

                    if ($tx && Auth::user()) {
                        $fulfillmentService->rejectManualPayment($tx, Auth::user(), (string) $data['rejection_reason']);
                        $this->refreshFormData(['payment_status']);

                        Notification::make()
                            ->title("Bukti transfer Order #{$record->order_number} ditolak.")
                            ->warning()
                            ->send();
                    }
                }),

            DeleteAction::make(),
        ];
    }
}
