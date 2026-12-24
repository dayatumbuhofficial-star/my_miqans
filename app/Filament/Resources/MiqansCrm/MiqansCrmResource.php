<?php

namespace App\Filament\Resources\MiqansCrm;

use App\Filament\Resources\MiqansCrm\Pages\ListMiqansCrms;
use App\Filament\Resources\MiqansCrm\Pages\ViewMiqansCrm;
use App\Models\User;
use App\Services\AdminPageActivityLogger;
use App\Services\CrmDistributionService;
use App\Support\AdminDateFilter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use UnitEnum;

class MiqansCrmResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'miqans-crms';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Customer Master Data';

    protected static ?string $modelLabel = 'Customer';

    protected static ?string $pluralModelLabel = 'Customer Master Data';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * Internal staff roles excluded unless they also have orders or enrollments.
     *
     * @var array<int, string>
     */
    public const INTERNAL_STAFF_ROLES = [
        'super_admin',
        'admin_internal',
        'finance',
        'marketing',
        'ketua_protokoler',
        'protokoler',
        'mentor',
    ];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && (
            $user->hasAnyRole([
                'super_admin',
                'admin_internal',
                'admin',
                'manager',
                'tim_leader',
                'team_leader',
                'finance',
                'marketing',
                'cs',
                'crm',
                'sales',
                'ketua_protokoler',
                'mentor',
            ])
            || $user->can('ViewAny:MiqansCrm')
        );
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canView(Model $record): bool
    {
        if (! static::canAccess()) {
            return false;
        }

        $user = Auth::user();
        if ($user && ! $user->isCrmLeader() && Schema::hasColumn('users', 'crm_pic_id')) {
            return (int) $record->crm_pic_id === (int) $user->id;
        }

        return true;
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

    /**
     * Base query covering ALL customers (all non-staff users + anyone with orders or enrollments),
     * scoped to current PIC when logged-in staff is not a CRM Leader (Anti-Perebutan Data).
     */
    public static function customerBaseQuery(bool $applyPicScope = true): Builder
    {
        $query = User::query()->where(function (Builder $query): void {
            $query->whereDoesntHave('roles', fn (Builder $rq) => $rq->whereIn('name', self::INTERNAL_STAFF_ROLES))
                ->orWhereHas('orders')
                ->orWhereHas('enrollments');
        });

        if ($applyPicScope && Schema::hasColumn('users', 'crm_pic_id')) {
            $auth = Auth::user();
            if ($auth && ! $auth->isCrmLeader()) {
                $query->where('users.crm_pic_id', $auth->id);
            }
        }

        return $query;
    }

    public static function getEloquentQuery(): Builder
    {
        $with = [
            'roles',
            'enrollments.product',
            'enrollments.batch',
            'orders.items.product',
            'orders.latestPaymentTransaction.paymentChannel',
            'orders.latestPaymentTransaction.paymentGateway',
            'alumniProfile',
        ];

        if (Schema::hasColumn('users', 'crm_pic_id')) {
            $with[] = 'crmPic';
        }

        $query = static::customerBaseQuery()
            ->with($with)
            ->withCount('orders');

        return AdminDateFilter::applyCurrentToQuery($query, 'created_at', false, trim((string) static::getSlug(), '/'));
    }

    /**
     * Build deduplicated list of program & product names owned/purchased by a customer.
     *
     * @return array<int, string>
     */
    public static function deduplicatedProgramsFor(User $record): array
    {
        $byBaseKey = [];

        foreach ($record->enrollments as $enrollment) {
            if (! $enrollment->product) {
                continue;
            }
            $baseName = trim((string) $enrollment->product->name);
            $key = mb_strtolower($baseName);
            $label = $enrollment->batch
                ? "{$baseName} ({$enrollment->batch->name})"
                : $baseName;

            // Enrollment with batch takes priority over plain product name
            if (! isset($byBaseKey[$key]) || $enrollment->batch) {
                $byBaseKey[$key] = $label;
            }
        }

        foreach ($record->orders->where('payment_status', 'paid') as $order) {
            foreach ($order->items as $item) {
                if (! $item->product) {
                    continue;
                }
                $baseName = trim((string) $item->product->name);
                $key = mb_strtolower($baseName);
                if (! isset($byBaseKey[$key])) {
                    $byBaseKey[$key] = $baseName;
                }
            }
        }

        return array_values($byBaseKey);
    }

    /**
     * Compute customer's most frequently used payment method label & count.
     *
     * @return array{label: string, count: int, display: string}
     */
    public static function favoritePaymentMethodFor(User $record): array
    {
        $counts = [];

        foreach ($record->orders as $order) {
            $tx = $order->latestPaymentTransaction;
            if (! $tx) {
                continue;
            }
            $method = trim((string) ($tx->paymentChannel?->name ?: $tx->paymentGateway?->name ?: ''));
            if ($method === '') {
                continue;
            }
            $counts[$method] = ($counts[$method] ?? 0) + 1;
        }

        if ($counts === []) {
            return [
                'label' => 'Belum Ada',
                'count' => 0,
                'display' => 'Belum Ada',
            ];
        }

        arsort($counts);
        $topMethod = (string) array_key_first($counts);
        $topCount = (int) $counts[$topMethod];

        return [
            'label' => $topMethod,
            'count' => $topCount,
            'display' => "{$topMethod} ({$topCount}x)",
        ];
    }

    /**
     * Render a compact Excel-style AutoFilter header label for a table column.
     */
    protected static function excelHeaderLabel(
        TextColumn $column,
        string $label,
        string $filterKey,
        string $sortColumn,
        string $sortType = 'text'
    ): HtmlString {
        $livewire = $column->getTable()->getLivewire();
        $activeFilter = (is_object($livewire) && property_exists($livewire, 'excelFilters'))
            ? ($livewire->excelFilters[$filterKey] ?? null)
            : null;
        $activeSortColumn = (is_object($livewire) && property_exists($livewire, 'excelSortColumn'))
            ? $livewire->excelSortColumn
            : null;
        $activeSortDirection = (is_object($livewire) && property_exists($livewire, 'excelSortDirection'))
            ? $livewire->excelSortDirection
            : 'desc';

        $options = (is_object($livewire) && method_exists($livewire, 'getExcelOptionsFor'))
            ? $livewire->getExcelOptionsFor($filterKey)
            : [];

        return new HtmlString(view('filament.components.excel-column-filter', [
            'label' => $label,
            'filterKey' => $filterKey,
            'sortColumn' => $sortColumn,
            'sortType' => $sortType,
            'options' => $options,
            'activeFilter' => $activeFilter,
            'activeSortColumn' => $activeSortColumn,
            'activeSortDirection' => $activeSortDirection,
        ])->render());
    }

    /**
     * @return array{label: string, bg: string, color: string, border: string}
     */
    public static function qualityBadgeMeta(?string $quality): array
    {
        return match (strtolower((string) $quality)) {
            'hot' => ['label' => 'Hot', 'bg' => '#fef2f2', 'color' => '#dc2626', 'border' => '#fecaca'],
            'warm' => ['label' => 'Warm', 'bg' => '#fffbeb', 'color' => '#d97706', 'border' => '#fde68a'],
            'cold' => ['label' => 'Cold', 'bg' => '#f1f5f9', 'color' => '#475569', 'border' => '#cbd5e1'],
            default => ['label' => 'Belum diatur', 'bg' => '#f8fafc', 'color' => '#94a3b8', 'border' => '#e2e8f0'],
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                        $column,
                        'Nama & NIM',
                        'name',
                        'name',
                        'text'
                    ))
                    ->searchable(['name', 'nim', 'email', 'phone'])
                    ->toggleable()
                    ->weight('bold')
                    ->extraAttributes(['style' => 'max-width: 170px;'])
                    ->description(fn (User $record): string => $record->nim ? "NIM: {$record->nim}" : 'Customer Umum'),

                TextColumn::make('phone')
                    ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                        $column,
                        'No. WA',
                        'phone',
                        'phone',
                        'text'
                    ))
                    ->searchable(['phone'])
                    ->toggleable()
                    ->placeholder('-')
                    ->copyable()
                    ->description(fn (User $record): string => filled($record->email) ? \Illuminate\Support\Str::limit((string) $record->email, 26) : '-')
                    ->extraAttributes(['style' => 'white-space: nowrap; max-width: 175px;']),

                TextColumn::make('email')
                    ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                        $column,
                        'Email',
                        'email',
                        'email',
                        'text'
                    ))
                    ->searchable(['email'])
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->copyable()
                    ->html()
                    ->formatStateUsing(fn (?string $state): HtmlString => new HtmlString(
                        filled($state)
                            ? '<span title="' . e($state) . '" style="display:inline-block;max-width:175px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#334155;">' . e($state) . '</span>'
                            : '<span style="color:#94a3b8;">-</span>'
                    )),

                TextColumn::make('crm_pic_id')
                    ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                        $column,
                        'PIC / CS',
                        'crm_pic',
                        'crm_pic',
                        'text'
                    ))
                    ->toggleable()
                    ->html()
                    ->state(function (User $record): HtmlString {
                        if ($record->crmPic) {
                            $picName = e($record->crmPic->name);

                            return new HtmlString(
                                '<span style="display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:9999px;font-size:11px;font-weight:700;background:#061E3A;color:#F4D57B;white-space:nowrap;max-width:140px;overflow:hidden;text-overflow:ellipsis;" title="' . $picName . '">' . $picName . '</span>'
                            );
                        }

                        return new HtmlString(
                            '<span style="display:inline-flex;align-items:center;padding:3px 9px;border-radius:9999px;font-size:11px;font-weight:700;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;white-space:nowrap;">Belum Ada PIC</span>'
                        );
                    }),

                TextColumn::make('crm_source_quality')
                    ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                        $column,
                        'Sumber & Kualitas',
                        'crm_source_quality',
                        'crm_source',
                        'text'
                    ))
                    ->toggleable()
                    ->html()
                    ->state(function (User $record): HtmlString {
                        $source = filled($record->crm_source) ? e($record->crm_source) : 'Belum diatur';
                        $qMeta = static::qualityBadgeMeta($record->crm_quality);

                        $html = '<div style="display:inline-flex;align-items:center;gap:5px;flex-wrap:wrap;max-width:165px;">';
                        $html .= '<span style="display:inline-block;padding:2px 7px;border-radius:6px;font-size:10.5px;font-weight:700;background:#eff6ff;color:#1e3a8a;border:1px solid #dbeafe;white-space:nowrap;">' . $source . '</span>';
                        $html .= '<span style="display:inline-block;padding:2px 7px;border-radius:9999px;font-size:10.5px;font-weight:800;background:' . $qMeta['bg'] . ';color:' . $qMeta['color'] . ';border:1px solid ' . $qMeta['border'] . ';white-space:nowrap;">' . $qMeta['label'] . '</span>';
                        $html .= '</div>';

                        return new HtmlString($html);
                    }),

                TextColumn::make('orders_count')
                    ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                        $column,
                        'Jml Order',
                        'orders_count',
                        'orders_count',
                        'number'
                    ))
                    ->badge()
                    ->toggleable()
                    ->color(fn (int $state): string => $state > 1 ? 'success' : ($state === 1 ? 'info' : 'gray'))
                    ->suffix('x'),

                TextColumn::make('programs_summary')
                    ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                        $column,
                        'Program / Produk',
                        'programs_summary',
                        'programs',
                        'text'
                    ))
                    ->toggleable()
                    ->html()
                    ->state(function (User $record): HtmlString {
                        $programs = static::deduplicatedProgramsFor($record);
                        $count = count($programs);

                        if ($count === 0) {
                            return new HtmlString(
                                '<span style="display:inline-flex;align-items:center;padding:3px 10px;border-radius:9999px;font-size:11px;font-weight:600;background:#f1f5f9;color:#64748b;">Belum ada transaksi</span>'
                            );
                        }

                        $first = e($programs[0]);
                        $tooltip = e(implode("\n• ", $programs));
                        $moreCount = $count - 1;

                        $html = '<div title="• ' . $tooltip . '" style="display:inline-flex;align-items:center;gap:5px;max-width:190px;cursor:help;">';
                        $html .= '<span style="display:inline-block;max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;padding:3px 9px;border-radius:9999px;font-size:11px;font-weight:700;background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;">' . $first . '</span>';

                        if ($moreCount > 0) {
                            $html .= '<span style="flex-shrink:0;padding:2px 7px;border-radius:9999px;font-size:10.5px;font-weight:800;background:#061e3a;color:#f4d57b;">+' . $moreCount . '</span>';
                        }

                        $html .= '</div>';

                        return new HtmlString($html);
                    }),

                TextColumn::make('ltv_total')
                    ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                        $column,
                        'Total LTV',
                        'ltv_total',
                        'ltv_total',
                        'number'
                    ))
                    ->toggleable()
                    ->state(fn (User $record): float => (float) $record->orders->where('payment_status', 'paid')->sum('grand_total'))
                    ->formatStateUsing(fn ($state): HtmlString => new HtmlString(
                        ((float) $state > 0)
                            ? '<span style="color:#059669;font-weight:800;white-space:nowrap;">Rp ' . number_format((float) $state, 0, ',', '.') . '</span>'
                            : '<span style="color:#64748b;font-weight:600;white-space:nowrap;">Rp 0</span>'
                    )),

                TextColumn::make('favorite_payment')
                    ->label('Metode Bayar Favorit')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->state(fn (User $record): string => static::favoritePaymentMethodFor($record)['display'])
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Belum Ada' ? 'gray' : 'primary'),

                TextColumn::make('created_at')
                    ->label(fn (TextColumn $column): HtmlString => static::excelHeaderLabel(
                        $column,
                        'Bergabung',
                        'created_at',
                        'created_at',
                        'date'
                    ))
                    ->date('d M Y')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                Action::make('assign_pic_classification')
                    ->label('Atur PIC / Klasifikasi')
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->color('primary')
                    ->modalHeading(fn (User $record): string => "Atur PIC & Klasifikasi — {$record->name}")
                    ->fillForm(fn (User $record): array => [
                        'crm_pic_id' => $record->crm_pic_id,
                        'crm_source' => $record->crm_source,
                        'crm_quality' => $record->crm_quality,
                    ])
                    ->schema([
                        Select::make('crm_pic_id')
                            ->label('PIC / CS Penanggung Jawab')
                            ->options(fn (): array => app(CrmDistributionService::class)->picOptions())
                            ->placeholder('Belum Ada PIC (Kembalikan ke Pool)')
                            ->searchable()
                            ->nullable()
                            ->visible(fn (): bool => (bool) Auth::user()?->isCrmLeader()),
                        Select::make('crm_source')
                            ->label('Sumber Masuk Data')
                            ->options(User::CRM_SOURCE_OPTIONS)
                            ->placeholder('Pilih Sumber Data')
                            ->searchable()
                            ->nullable(),
                        Select::make('crm_quality')
                            ->label('Kualitas Lead')
                            ->options(User::CRM_QUALITY_OPTIONS)
                            ->placeholder('Pilih Kualitas')
                            ->nullable(),
                    ])
                    ->action(function (User $record, array $data): void {
                        $auth = Auth::user();
                        $isLeader = (bool) $auth?->isCrmLeader();
                        $oldPicName = $record->crmPic?->name ?? 'Belum Ada PIC';

                        $updates = [
                            'crm_source' => filled($data['crm_source'] ?? null) ? $data['crm_source'] : null,
                            'crm_quality' => filled($data['crm_quality'] ?? null) ? $data['crm_quality'] : null,
                        ];

                        if ($isLeader && array_key_exists('crm_pic_id', $data)) {
                            $newPicId = filled($data['crm_pic_id']) ? (int) $data['crm_pic_id'] : null;
                            if ($newPicId !== $record->crm_pic_id) {
                                $updates['crm_pic_id'] = $newPicId;
                                $updates['crm_assigned_at'] = $newPicId ? now() : null;
                            }
                        }

                        $record->update($updates);
                        $record->refresh();
                        $newPicName = $record->crmPic?->name ?? 'Belum Ada PIC';
                        $qLabel = $record->crm_quality ? ucfirst($record->crm_quality) : '-';
                        $srcLabel = $record->crm_source ?: '-';

                        app(AdminPageActivityLogger::class)->log(
                            pageKey: 'miqans-crms',
                            action: 'update',
                            description: "Mengubah PIC/Klasifikasi {$record->name}: PIC [{$oldPicName} → {$newPicName}], Sumber [{$srcLabel}], Kualitas [{$qLabel}].",
                            meta: [
                                'customer_id' => $record->id,
                                'old_pic' => $oldPicName,
                                'new_pic' => $newPicName,
                                'crm_source' => $record->crm_source,
                                'crm_quality' => $record->crm_quality,
                            ],
                        );

                        Notification::make()
                            ->title("PIC & klasifikasi {$record->name} diperbarui.")
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_assign_pic')
                        ->label('Tugaskan / Pindahkan PIC')
                        ->icon(Heroicon::OutlinedUserGroup)
                        ->color('primary')
                        ->visible(fn (): bool => (bool) Auth::user()?->isCrmLeader())
                        ->modalHeading('Tugaskan / Pindahkan PIC Massal')
                        ->schema([
                            Select::make('crm_pic_id')
                                ->label('PIC Tujuan')
                                ->options(fn (): array => app(CrmDistributionService::class)->picOptions())
                                ->placeholder('Kembalikan ke Pool Tanpa PIC')
                                ->searchable()
                                ->nullable(),
                        ])
                        ->action(function (EloquentCollection $records, array $data): void {
                            $newPicId = filled($data['crm_pic_id'] ?? null) ? (int) $data['crm_pic_id'] : null;
                            $pic = $newPicId ? User::find($newPicId) : null;
                            $ids = $records->pluck('id')->all();

                            DB::transaction(function () use ($ids, $pic): void {
                                User::whereIn('id', $ids)->update([
                                    'crm_pic_id' => $pic?->id,
                                    'crm_assigned_at' => $pic ? now() : null,
                                ]);
                            });

                            $targetName = $pic?->name ?? 'Pool Tanpa PIC';
                            $count = count($ids);

                            app(AdminPageActivityLogger::class)->log(
                                pageKey: 'miqans-crms',
                                action: 'update',
                                description: "Memindahkan {$count} customer terpilih secara massal ke PIC: {$targetName}.",
                                meta: ['customer_ids' => $ids, 'new_pic_id' => $pic?->id],
                            );

                            Notification::make()
                                ->title("{$count} customer berhasil dipindahkan ke {$targetName}.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulk_classify')
                        ->label('Ubah Klasifikasi Sumber/Kualitas')
                        ->icon(Heroicon::OutlinedTag)
                        ->modalHeading('Ubah Klasifikasi Sumber & Kualitas Massal')
                        ->schema([
                            Select::make('crm_source')
                                ->label('Sumber Masuk Data (kosongkan jika tidak diubah)')
                                ->options(User::CRM_SOURCE_OPTIONS)
                                ->placeholder('Biarkan sesuai data masing-masing')
                                ->searchable()
                                ->nullable(),
                            Select::make('crm_quality')
                                ->label('Kualitas Lead (kosongkan jika tidak diubah)')
                                ->options(User::CRM_QUALITY_OPTIONS)
                                ->placeholder('Biarkan sesuai data masing-masing')
                                ->nullable(),
                        ])
                        ->action(function (EloquentCollection $records, array $data): void {
                            $updates = [];
                            if (filled($data['crm_source'] ?? null)) {
                                $updates['crm_source'] = $data['crm_source'];
                            }
                            if (filled($data['crm_quality'] ?? null)) {
                                $updates['crm_quality'] = $data['crm_quality'];
                            }

                            if ($updates === []) {
                                Notification::make()
                                    ->title('Tidak ada perubahan yang dipilih.')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $ids = $records->pluck('id')->all();
                            DB::transaction(function () use ($ids, $updates): void {
                                User::whereIn('id', $ids)->update($updates);
                            });

                            $count = count($ids);
                            app(AdminPageActivityLogger::class)->log(
                                pageKey: 'miqans-crms',
                                action: 'update',
                                description: "Memperbarui klasifikasi {$count} customer terpilih (" . implode(', ', array_map(fn ($k, $v) => "{$k}: {$v}", array_keys($updates), $updates)) . ').',
                                meta: ['customer_ids' => $ids, 'updates' => $updates],
                            );

                            Notification::make()
                                ->title("Klasifikasi {$count} customer diperbarui.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->emptyStateHeading('Belum Ada Data Customer')
            ->emptyStateDescription('Belum ada customer yang cocok dengan filter atau rentang tanggal yang dipilih.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMiqansCrms::route('/'),
            'view' => ViewMiqansCrm::route('/{record}'),
        ];
    }
}
