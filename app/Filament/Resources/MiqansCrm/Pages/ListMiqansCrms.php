<?php

namespace App\Filament\Resources\MiqansCrm\Pages;

use App\Filament\Resources\MiqansCrm\MiqansCrmResource;
use App\Filament\Resources\MiqansCrm\Widgets\MiqansCrmStatsWidget;
use App\Services\Billing\BulkBillingService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListMiqansCrms extends ListRecords
{
    protected static string $resource = MiqansCrmResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            MiqansCrmStatsWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('header_issue_spp')
                ->label('Terbitkan & Tagih SPP Massal')
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->color('primary')
                ->form(MiqansCrmResource::bulkIssueSppFormSchema())
                ->action(function (array $data): void {
                    $result = app(BulkBillingService::class)->issueBulkSppInvoices(
                        productId: isset($data['product_id']) ? (int) $data['product_id'] : null,
                        batchId: isset($data['batch_id']) ? (int) $data['batch_id'] : null,
                        monthNumber: (int) $data['month_number'],
                        amount: (float) $data['amount'],
                        dueDate: (string) $data['due_date'],
                        sendEmail: (bool) ($data['send_email'] ?? true),
                    );

                    Notification::make()
                        ->title('Penagihan SPP Massal Berhasil')
                        ->body("Invoice baru: {$result['created']} • Dilewati (sudah ada): {$result['skipped']} • Email terkirim: {$result['emails_sent']}.")
                        ->success()
                        ->send();
                }),

            Action::make('header_send_unpaid_reminders')
                ->label('Kirim Pengingat Massal (SPP Belum Lunas)')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Kirim Pengingat Massal (SPP Belum Lunas)')
                ->modalDescription('Kirim email pengingat serentak ke seluruh peserta yang saat ini memiliki tagihan SPP belum lunas atau overdue.')
                ->action(function (): void {
                    $result = app(BulkBillingService::class)->sendBulkUnpaidReminders();

                    Notification::make()
                        ->title('Pengingat SPP Massal Selesai')
                        ->body("Total tagihan: {$result['total']} • Berhasil dikirim: {$result['sent']} • Gagal: {$result['failed']}.")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua MIQANS'),

            'batch_class' => Tab::make('Kelas Full Stack')
                ->modifyQueryUsing(fn (Builder $query): Builder => $this->filterByProductType($query, 'batch_class')),

            'short_class' => Tab::make('Short Class')
                ->modifyQueryUsing(fn (Builder $query): Builder => $this->filterByProductType($query, 'short_class')),

            'digital_product' => Tab::make('Produk Digital')
                ->modifyQueryUsing(fn (Builder $query): Builder => $this->filterByProductType($query, 'digital_product')),

            'merchandise' => Tab::make('Produk Fisik')
                ->modifyQueryUsing(fn (Builder $query): Builder => $this->filterByProductType($query, 'merchandise')),

            'spp_due' => Tab::make('Punya Tunggakan SPP')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas(
                    'billingInvoices',
                    fn (Builder $iq) => $iq->whereIn('status', ['unpaid', 'overdue'])
                )),
        ];
    }

    protected function filterByProductType(Builder $query, string $type): Builder
    {
        return $query->where(function (Builder $sub) use ($type): void {
            $sub->whereHas('enrollments.product', fn (Builder $pq) => $pq->where('type', $type))
                ->orWhereHas('orders.items.product', fn (Builder $pq) => $pq->where('type', $type));
        });
    }
}
