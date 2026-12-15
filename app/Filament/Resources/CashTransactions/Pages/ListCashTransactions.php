<?php

namespace App\Filament\Resources\CashTransactions\Pages;

use App\Filament\Resources\CashTransactions\CashTransactionResource;
use App\Filament\Resources\CashTransactions\Widgets\CashTransactionStatsWidget;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCashTransactions extends ListRecords
{
    protected static string $resource = CashTransactionResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            CashTransactionStatsWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_csv')
                ->label('Ekspor Buku Kas (CSV)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->url(function (): string {
                    $filters = $this->tableFilters ?? [];
                    $params = array_filter([
                        'from' => $filters['date_range']['from'] ?? null,
                        'until' => $filters['date_range']['until'] ?? null,
                        'type' => $filters['type']['value'] ?? null,
                        'cash_account_id' => $filters['cash_account_id']['value'] ?? null,
                        'financial_category_id' => $filters['financial_category_id']['value'] ?? null,
                    ]);

                    return route('admin.finance.cash-ledger.csv', $params);
                })
                ->openUrlInNewTab(),

            CreateAction::make()->label('Catat Transaksi Kas'),
        ];
    }
}
