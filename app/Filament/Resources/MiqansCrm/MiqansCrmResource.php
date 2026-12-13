<?php

namespace App\Filament\Resources\MiqansCrm;

use App\Filament\Filters\DatePeriodFilter;
use App\Support\AdminDateFilter;

use App\Filament\Resources\MiqansCrm\Pages\ListMiqansCrms;
use App\Filament\Resources\MiqansCrm\Pages\ViewMiqansCrm;
use App\Models\Batch;
use App\Models\Product;
use App\Models\User;
use App\Services\Billing\BulkBillingService;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class MiqansCrmResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'miqans-crms';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'CRM Database MIQANS';

    protected static ?string $modelLabel = 'MIQANS / Pembeli';

    protected static ?string $pluralModelLabel = 'CRM Database MIQANS Terpusat';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'admin_internal', 'finance', 'marketing', 'ketua_protokoler', 'mentor'])
            || $user->can('ViewAny:MiqansCrm')
        );
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canView(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->where(function (Builder $query): void {
                $query->whereHas('roles', fn (Builder $rq) => $rq->where('name', 'miqans'))
                    ->orWhereHas('orders')
                    ->orWhereHas('enrollments');
            })
            ->with([
                'enrollments.product',
                'enrollments.batch',
                'orders.items.product',
                'billingInvoices',
                'alumniProfile',
            ])
            ->withCount('orders');

        return AdminDateFilter::applyCurrentToQuery($query, 'created_at', false, trim((string) static::getSlug(), '/'));
    }

    /**
     * Reusable modal schema for "Terbitkan & Tagih SPP Massal".
     *
     * @return array<int, mixed>
     */
    public static function bulkIssueSppFormSchema(): array
    {
        return [
            Select::make('product_id')
                ->label('Program / Produk')
                ->options(fn (): array => Product::whereIn('type', ['batch_class', 'short_class'])
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->live()
                ->afterStateUpdated(function (Set $set, $state): void {
                    $set('batch_id', null);
                    if ($state) {
                        $product = Product::find($state);
                        if ($product && (float) $product->monthly_fee > 0) {
                            $set('amount', (float) $product->monthly_fee);
                        }
                    }
                }),

            Select::make('batch_id')
                ->label('Batch Kelas (Opsional)')
                ->options(function (Get $get): array {
                    $productId = $get('product_id');

                    return Batch::query()
                        ->when($productId, fn ($q) => $q->where('product_id', $productId))
                        ->orderByDesc('id')
                        ->pluck('name', 'id')
                        ->all();
                })
                ->searchable()
                ->preload()
                ->nullable(),

            TextInput::make('month_number')
                ->label('Tagihan Bulan ke-N')
                ->numeric()
                ->minValue(1)
                ->maxValue(36)
                ->default(1)
                ->required(),

            TextInput::make('amount')
                ->label('Nominal SPP (Rp)')
                ->numeric()
                ->prefix('Rp')
                ->required(),

            DatePicker::make('due_date')
                ->label('Tanggal Jatuh Tempo')
                ->default(now()->addDays(7)->toDateString())
                ->required(),

            Toggle::make('send_email')
                ->label('Langsung Kirim Email Tagihan ke Peserta')
                ->default(true),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama & NIM')
                    ->searchable(['name', 'nim', 'email', 'phone'])
                    ->sortable()
                    ->toggleable()
                    ->weight('bold')
                    ->description(fn (User $record): string => $record->nim ? "NIM: {$record->nim}" : 'Belum ada NIM'),

                TextColumn::make('phone')
                    ->label('No. WA / Email')
                    ->searchable(['phone', 'email'])
                    ->sortable()
                    ->toggleable()
                    ->placeholder('HP belum diisi')
                    ->copyable()
                    ->description(fn (User $record): string => (string) $record->email),

                TextColumn::make('orders_count')
                    ->label('Jml Order')
                    ->badge()
                    ->sortable()
                    ->toggleable()
                    ->color(fn (int $state): string => $state > 1 ? 'success' : 'gray')
                    ->suffix('x'),

                TextColumn::make('programs_summary')
                    ->label('Program / Produk Diikuti')
                    ->badge()
                    ->separator(',')
                    ->toggleable()
                    ->state(function (User $record): array {
                        $names = collect();

                        foreach ($record->enrollments as $enrollment) {
                            if ($enrollment->product) {
                                $label = $enrollment->product->name;
                                if ($enrollment->batch) {
                                    $label .= " ({$enrollment->batch->name})";
                                }
                                $names->push($label);
                            }
                        }

                        foreach ($record->orders->where('payment_status', 'paid') as $order) {
                            foreach ($order->items as $item) {
                                if ($item->product) {
                                    $names->push($item->product->name);
                                }
                            }
                        }

                        $unique = $names->unique()->values()->take(5)->all();

                        return empty($unique) ? ['Belum ada transaksi'] : $unique;
                    })
                    ->color('info'),

                TextColumn::make('ltv_total')
                    ->label('Total Transaksi / LTV')
                    ->toggleable()
                    ->state(function (User $record): float {
                        $paidOrders = (float) $record->orders->where('payment_status', 'paid')->sum('grand_total');
                        $paidSpp = (float) $record->billingInvoices->where('status', 'paid')->sum('amount');

                        return $paidOrders + $paidSpp;
                    })
                    ->money('IDR')
                    ->weight('bold'),

                TextColumn::make('spp_status')
                    ->label('Status SPP')
                    ->badge()
                    ->toggleable()
                    ->state(function (User $record): string {
                        if ($record->billingInvoices->contains('status', 'overdue')) {
                            return 'Overdue';
                        }

                        if ($record->billingInvoices->contains('status', 'unpaid')) {
                            return 'Ada Tagihan';
                        }

                        return 'Lunas';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Overdue' => 'danger',
                        'Ada Tagihan' => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('created_at')
                    ->label('Bergabung')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
            ->filters([
                DatePeriodFilter::make('created_at', 'Periode Pendaftaran'),
                SelectFilter::make('parent_type')
                    ->label('Induk Produk')
                    ->options(Product::parentTypeOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $type = $data['value'] ?? null;
                        if (blank($type)) {
                            return $query;
                        }

                        return $query->where(function (Builder $sub) use ($type): void {
                            $sub->whereHas('enrollments.product', fn (Builder $pq) => $pq->where('type', $type))
                                ->orWhereHas('orders.items.product', fn (Builder $pq) => $pq->where('type', $type));
                        });
                    }),

                SelectFilter::make('product_id')
                    ->label('Produk Spesifik')
                    ->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $productId = $data['value'] ?? null;
                        if (blank($productId)) {
                            return $query;
                        }

                        return $query->where(function (Builder $sub) use ($productId): void {
                            $sub->whereHas('enrollments', fn (Builder $eq) => $eq->where('product_id', $productId))
                                ->orWhereHas('orders.items', fn (Builder $iq) => $iq->where('product_id', $productId));
                        });
                    }),

                SelectFilter::make('batch_id')
                    ->label('Batch Kelas')
                    ->options(fn (): array => Batch::orderByDesc('id')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $batchId = $data['value'] ?? null;
                        if (blank($batchId)) {
                            return $query;
                        }

                        return $query->whereHas('enrollments', fn (Builder $eq) => $eq->where('batch_id', $batchId));
                    }),

                SelectFilter::make('spp_status')
                    ->label('Status SPP')
                    ->options([
                        'overdue' => 'Overdue (Terlambat)',
                        'unpaid' => 'Ada Tagihan Belum Lunas',
                        'paid' => 'Lunas / Tidak Ada Tunggakan',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;
                        if ($val === 'overdue') {
                            return $query->whereHas('billingInvoices', fn (Builder $iq) => $iq->where('status', 'overdue'));
                        }
                        if ($val === 'unpaid') {
                            return $query->whereHas('billingInvoices', fn (Builder $iq) => $iq->whereIn('status', ['unpaid', 'overdue']));
                        }
                        if ($val === 'paid') {
                            return $query->whereDoesntHave('billingInvoices', fn (Builder $iq) => $iq->whereIn('status', ['unpaid', 'overdue']));
                        }

                        return $query;
                    }),

                TernaryFilter::make('is_alumni')
                    ->label('Status Alumni')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->where(function (Builder $sub): void {
                            $sub->whereHas('alumniProfile')
                                ->orWhereHas('enrollments', fn (Builder $eq) => $eq->where('status', 'graduated'));
                        }),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('alumniProfile')
                            ->whereDoesntHave('enrollments', fn (Builder $eq) => $eq->where('status', 'graduated')),
                    ),

                Filter::make('registered_between')
                    ->label('Rentang Tanggal Daftar')
                    ->form([
                        DatePicker::make('from')->label('Daftar Dari'),
                        DatePicker::make('until')->label('Daftar Sampai'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail CRM'),
            ])
            ->toolbarActions([
                BulkAction::make('bulk_issue_spp')
                    ->label('Terbitkan & Tagih SPP Massal')
                    ->icon(Heroicon::OutlinedDocumentPlus)
                    ->color('primary')
                    ->form(static::bulkIssueSppFormSchema())
                    ->action(function (Collection $records, array $data): void {
                        $result = app(BulkBillingService::class)->issueBulkSppInvoices(
                            productId: isset($data['product_id']) ? (int) $data['product_id'] : null,
                            batchId: isset($data['batch_id']) ? (int) $data['batch_id'] : null,
                            monthNumber: (int) $data['month_number'],
                            amount: (float) $data['amount'],
                            dueDate: (string) $data['due_date'],
                            sendEmail: (bool) ($data['send_email'] ?? true),
                            userIds: $records->pluck('id')->map(fn ($id) => (int) $id)->all(),
                        );

                        Notification::make()
                            ->title('Penagihan SPP Massal Selesai')
                            ->body("Invoice baru: {$result['created']} • Dilewati (sudah ada): {$result['skipped']} • Email terkirim: {$result['emails_sent']}.")
                            ->success()
                            ->send();
                    }),

                BulkAction::make('bulk_send_unpaid_reminders')
                    ->label('Kirim Pengingat Massal (SPP Belum Lunas)')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Pengingat Email SPP Massal')
                    ->modalDescription('Sistem akan mengirim email pengingat ke seluruh peserta terpilih yang memiliki tagihan SPP berstatus unpaid atau overdue.')
                    ->action(function (Collection $records): void {
                        $result = app(BulkBillingService::class)->sendBulkUnpaidReminders(
                            userIds: $records->pluck('id')->map(fn ($id) => (int) $id)->all()
                        );

                        Notification::make()
                            ->title('Pengingat SPP Massal Diproses')
                            ->body("Total tagihan: {$result['total']} • Berhasil dikirim: {$result['sent']} • Gagal: {$result['failed']}.")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMiqansCrms::route('/'),
            'view' => ViewMiqansCrm::route('/{record}'),
        ];
    }
}
