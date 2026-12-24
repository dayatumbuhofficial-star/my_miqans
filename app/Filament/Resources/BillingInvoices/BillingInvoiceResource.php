<?php

namespace App\Filament\Resources\BillingInvoices;

use App\Filament\Concerns\AppliesGlobalDateFilter;

use App\Filament\Resources\BillingInvoices\Pages\CreateBillingInvoice;
use App\Filament\Resources\BillingInvoices\Pages\EditBillingInvoice;
use App\Filament\Resources\BillingInvoices\Pages\ListBillingInvoices;
use App\Models\BillingInvoice;
use App\Services\Notifications\BillingNotificationService;
use App\Services\Orders\OrderFulfillmentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class BillingInvoiceResource extends Resource
{
    use AppliesGlobalDateFilter;

    protected static function globalDateFilterColumn(): string
    {
        return 'due_date';
    }

    protected static function globalDateFilterIsDateOnly(): bool
    {
        return true;
    }
    protected static ?string $model = BillingInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Tagihan Biaya Pendidikan';

    protected static ?string $modelLabel = 'Tagihan Biaya Pendidikan';

    protected static ?string $pluralModelLabel = 'Tagihan Biaya Pendidikan Bulanan';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'invoice_number';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Tagihan Biaya Pendidikan Bulanan')
                    ->schema([
                        TextInput::make('invoice_number')
                            ->label('Nomor Invoice')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Select::make('user_id')
                            ->label('Murid (MIQANS)')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('enrollment_id')
                            ->label('Enrollment Kelas')
                            ->relationship('enrollment', 'id')
                            ->searchable()
                            ->preload()
                            ->required(),

                        TextInput::make('month_number')
                            ->label('Biaya Pendidikan Bulan ke-N')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(36)
                            ->required(),

                        TextInput::make('amount')
                            ->label('Nominal Tagihan (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),

                        DatePicker::make('due_date')
                            ->label('Tanggal Jatuh Tempo')
                            ->required(),

                        Select::make('status')
                            ->label('Status Tagihan')
                            ->options([
                                'unpaid' => 'Unpaid (Belum Dibayar)',
                                'waiting_verification' => 'Waiting Verification (Menunggu Verifikasi Manual)',
                                'overdue' => 'Overdue (Melewati Jatuh Tempo)',
                                'paid' => 'Paid (Lunas)',
                                'waived' => 'Waived (Dibebaskan)',
                            ])
                            ->default('unpaid')
                            ->required(),

                        DateTimePicker::make('paid_at')
                            ->label('Waktu Lunas')
                            ->nullable(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('invoice_number')
            ->defaultSort('due_date', 'asc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. Invoice')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('user.name')
                    ->label('Murid (MIQANS)')
                    ->searchable()
                    ->sortable()
                    ->description(fn (BillingInvoice $record): string => $record->user?->email ?? '-'),

                TextColumn::make('enrollment.product.name')
                    ->label('Kelas / Batch')
                    ->placeholder('-')
                    ->description(fn (BillingInvoice $record): ?string => $record->enrollment?->batch?->name),

                TextColumn::make('month_number')
                    ->label('Periode')
                    ->formatStateUsing(fn (int $state): string => "Bulan ke-{$state}")
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state): string => $state !== null && $state !== '' ? 'Rp ' . number_format((float) $state, 0, ',', '.') : 'Rp 0')
                    ->sortable(),

                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'unpaid' => 'Unpaid',
                        'waiting_verification' => 'Menunggu Verifikasi',
                        'overdue' => 'Overdue',
                        'paid' => 'Lunas (Paid)',
                        'waived' => 'Waived',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'unpaid' => 'gray',
                        'waiting_verification' => 'warning',
                        'overdue' => 'danger',
                        'paid' => 'success',
                        'waived' => 'info',
                        default => 'gray',
                    }),

                ImageColumn::make('latestPaymentTransaction.proof_image_path')
                    ->label('Bukti Transfer')
                    ->disk('public')
                    ->square(),

                TextColumn::make('reminder_indicators')
                    ->label('Pengingat Email')
                    ->state(function (BillingInvoice $record): string {
                        $sent = [];
                        if ($record->reminded_h3_at) {
                            $sent[] = 'H-3 ✓';
                        }
                        if ($record->reminded_h0_at) {
                            $sent[] = 'Hari H ✓';
                        }
                        if ($record->reminded_hplus3_at) {
                            $sent[] = 'H+3 ✓';
                        }

                        return empty($sent) ? 'Belum Dikirim' : implode(' • ', $sent);
                    })
                    ->badge()
                    ->color(fn (BillingInvoice $record): string => ($record->reminded_h3_at || $record->reminded_h0_at || $record->reminded_hplus3_at) ? 'info' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'waiting_verification' => 'Menunggu Verifikasi Manual',
                        'overdue' => 'Overdue',
                        'paid' => 'Paid (Lunas)',
                        'waived' => 'Waived',
                    ]),

                SelectFilter::make('month_number')
                    ->label('Periode Bulan ke-N')
                    ->options([
                        1 => 'Bulan ke-1',
                        2 => 'Bulan ke-2',
                        3 => 'Bulan ke-3',
                        4 => 'Bulan ke-4',
                        5 => 'Bulan ke-5',
                        6 => 'Bulan ke-6',
                    ]),
            ])
            ->recordActions([
                Action::make('approve_manual_spp')
                    ->label('Verifikasi & Setujui Lunas')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Verifikasi & Setujui Lunas Tagihan Biaya Pendidikan')
                    ->visible(fn (BillingInvoice $record): bool => $record->status === 'waiting_verification')
                    ->action(function (BillingInvoice $record, OrderFulfillmentService $fulfillmentService): void {
                        $tx = $record->latestPaymentTransaction;
                        if ($tx) {
                            $fulfillmentService->markAsPaid($tx, Auth::user());
                        } else {
                            $record->update(['status' => 'paid', 'paid_at' => now()]);
                        }

                        Notification::make()
                            ->title("Invoice Biaya Pendidikan #{$record->invoice_number} berhasil diverifikasi LUNAS!")
                            ->success()
                            ->send();
                    }),

                Action::make('reject_manual_spp')
                    ->label('Tolak Bukti')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->modalHeading('Tolak Bukti Transfer Biaya Pendidikan')
                    ->visible(fn (BillingInvoice $record): bool => $record->status === 'waiting_verification')
                    ->schema([
                        Textarea::make('rejection_reason')
                            ->label('Alasan Penolakan Bukti Transfer')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (BillingInvoice $record, array $data, OrderFulfillmentService $fulfillmentService): void {
                        $tx = $record->latestPaymentTransaction;
                        if ($tx && Auth::user()) {
                            $fulfillmentService->rejectManualPayment($tx, Auth::user(), (string) $data['rejection_reason']);
                        }

                        Notification::make()
                            ->title("Bukti transfer Biaya Pendidikan #{$record->invoice_number} ditolak.")
                            ->warning()
                            ->send();
                    }),

                Action::make('send_reminder_now')
                    ->label('Kirim Pengingat Biaya Pendidikan (DM + In-App + Email)')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (BillingInvoice $record): bool => in_array($record->status, ['unpaid', 'overdue'], true))
                    ->action(function (BillingInvoice $record, BillingNotificationService $notificationService): void {
                        $log = $notificationService->sendBillingReminder($record, 'billing_reminder_manual', sendEmail: true, sendInApp: true);

                        if ($log->status === 'sent') {
                            Notification::make()
                                ->title("Pengingat Biaya Pendidikan #{$record->invoice_number} terkirim via DM Admin, In-App & Email ({$log->recipient})!")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title("Pengingat DM & In-App terkirim; email gagal: {$log->error_message}")
                                ->warning()
                                ->send();
                        }
                    }),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBillingInvoices::route('/'),
            'create' => CreateBillingInvoice::route('/create'),
            'edit' => EditBillingInvoice::route('/{record}/edit'),
        ];
    }
}
