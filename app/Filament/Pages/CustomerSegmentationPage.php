<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAdminDateFilter;
use App\Filament\Resources\MiqansCrm\MiqansCrmResource;
use App\Models\User;
use App\Services\AdminPageActivityLogger;
use App\Services\CrmDistributionService;
use App\Services\CustomerRfmService;
use App\Services\SiteSettingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class CustomerSegmentationPage extends Page
{
    use HasAdminDateFilter;

    protected static ?string $slug = 'customer-segmentation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Segmentasi Customer';

    protected static ?string $title = 'Segmentasi Customer (RFM)';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.customer-segmentation-page';

    public string $selectedPillar = 'recency';

    public string $selectedSegment = 'active';

    public string $search = '';

    public int $explorerPage = 1;

    // Quick PIC assignment modal (for Leaders)
    public bool $assignModalOpen = false;

    public ?int $assignCustomerId = null;

    public string $assignCustomerName = '';

    public string $assignPicId = '';

    public static function canAccess(): bool
    {
        return MiqansCrmResource::canAccess();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rfm_thresholds')
                ->label('Atur Ambang RFM')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->visible(fn (): bool => (bool) Auth::user()?->isCrmLeader())
                ->modalHeading('Pengaturan Standarisasi Ambang Batas RFM')
                ->modalDescription('Sesuaikan batas angka Recency, Frequency, dan Monetary. Seluruh hitungan & label segmen otomatis dihitung ulang.')
                ->modalSubmitActionLabel('Simpan & Hitung Ulang')
                ->extraModalFooterActions([
                    Action::make('reset_rfm_defaults')
                        ->label('Reset Default')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Kembalikan Ambang Batas RFM ke Default?')
                        ->action(function (): void {
                            $defaults = CustomerRfmService::defaultThresholds();
                            $payload = [];
                            foreach ($defaults as $k => $v) {
                                $payload["rfm_{$k}"] = (string) $v;
                            }
                            app(SiteSettingService::class)->setMany($payload, 'rfm');

                            app(AdminPageActivityLogger::class)->log(
                                pageKey: 'customer-segmentation',
                                action: 'update',
                                description: 'Mengembalikan ambang batas RFM ke pengaturan default (30/90/180 hari, 1/3/10 order, 100rb/500rb/1Jt).',
                                meta: $defaults,
                            );

                            Notification::make()
                                ->title('Ambang batas RFM dikembalikan ke default.')
                                ->success()
                                ->send();
                        }),
                ])
                ->fillForm(fn (): array => CustomerRfmService::thresholds())
                ->schema([
                    Section::make('Recency (Hari Sejak Order Lunas Terakhir)')
                        ->schema([
                            TextInput::make('recency_active_max')
                                ->label('Batas Maks. Aktif (Hari)')
                                ->helperText('Rentang: 0 – X hari')
                                ->numeric()
                                ->minValue(1)
                                ->required()
                                ->live(),
                            TextInput::make('recency_occasional_max')
                                ->label('Batas Maks. Aktif Jarang (Hari)')
                                ->helperText(fn (Get $get): string => 'Rentang: ' . (((int) ($get('recency_active_max') ?? 30)) + 1) . ' – Y hari')
                                ->numeric()
                                ->minValue(2)
                                ->required()
                                ->live(),
                            TextInput::make('recency_passive_max')
                                ->label('Batas Maks. Pasif (Hari)')
                                ->helperText(fn (Get $get): string => 'Rentang: ' . (((int) ($get('recency_occasional_max') ?? 90)) + 1) . ' – Z hari')
                                ->numeric()
                                ->minValue(3)
                                ->required()
                                ->live(),
                            Placeholder::make('recency_churn_preview')
                                ->label('Churn / Mati')
                                ->content(fn (Get $get): string => 'Otomatis: > ' . ((int) ($get('recency_passive_max') ?? 180)) . ' hari'),
                        ])
                        ->columns(4),

                    Section::make('Frequency (Jumlah Order Lunas)')
                        ->schema([
                            TextInput::make('frequency_new_max')
                                ->label('Batas Maks. New (Order)')
                                ->helperText('Rentang: 1 – X kali')
                                ->numeric()
                                ->minValue(1)
                                ->required()
                                ->live(),
                            TextInput::make('frequency_warm_max')
                                ->label('Batas Maks. Warm (Order)')
                                ->helperText(fn (Get $get): string => 'Rentang: ' . (((int) ($get('frequency_new_max') ?? 1)) + 1) . ' – Y kali')
                                ->numeric()
                                ->minValue(2)
                                ->required()
                                ->live(),
                            TextInput::make('frequency_loyal_max')
                                ->label('Batas Maks. Loyal (Order)')
                                ->helperText(fn (Get $get): string => 'Rentang: ' . (((int) ($get('frequency_warm_max') ?? 3)) + 1) . ' – Z kali')
                                ->numeric()
                                ->minValue(3)
                                ->required()
                                ->live(),
                            Placeholder::make('frequency_champion_preview')
                                ->label('Champion')
                                ->content(fn (Get $get): string => 'Otomatis: > ' . ((int) ($get('frequency_loyal_max') ?? 10)) . ' kali'),
                        ])
                        ->columns(4),

                    Section::make('Monetary (Total Belanja Rupiah)')
                        ->schema([
                            TextInput::make('monetary_silver_max')
                                ->label('Batas Maks. Silver (Rp)')
                                ->helperText('Di bawah Rp X')
                                ->numeric()
                                ->prefix('Rp')
                                ->minValue(1000)
                                ->required()
                                ->live(),
                            TextInput::make('monetary_gold_max')
                                ->label('Batas Maks. Gold (Rp)')
                                ->helperText('Rp X – Rp Y')
                                ->numeric()
                                ->prefix('Rp')
                                ->minValue(2000)
                                ->required()
                                ->live(),
                            TextInput::make('monetary_platinum_max')
                                ->label('Batas Maks. Platinum (Rp)')
                                ->helperText('Rp Y – Rp Z')
                                ->numeric()
                                ->prefix('Rp')
                                ->minValue(3000)
                                ->required()
                                ->live(),
                            Placeholder::make('monetary_diamond_preview')
                                ->label('Diamond')
                                ->content(fn (Get $get): string => 'Otomatis: > Rp ' . number_format((int) ($get('monetary_platinum_max') ?? 1000000), 0, ',', '.')),
                        ])
                        ->columns(4),
                ])
                ->action(function (array $data): void {
                    $r1 = (int) ($data['recency_active_max'] ?? 30);
                    $r2 = (int) ($data['recency_occasional_max'] ?? 90);
                    $r3 = (int) ($data['recency_passive_max'] ?? 180);

                    $f1 = (int) ($data['frequency_new_max'] ?? 1);
                    $f2 = (int) ($data['frequency_warm_max'] ?? 3);
                    $f3 = (int) ($data['frequency_loyal_max'] ?? 10);

                    $m1 = (int) ($data['monetary_silver_max'] ?? 100000);
                    $m2 = (int) ($data['monetary_gold_max'] ?? 500000);
                    $m3 = (int) ($data['monetary_platinum_max'] ?? 1000000);

                    $errors = [];
                    if ($r2 <= $r1) {
                        $errors['data.recency_occasional_max'] = 'Batas Aktif Jarang harus lebih besar dari batas Aktif.';
                    }
                    if ($r3 <= $r2) {
                        $errors['data.recency_passive_max'] = 'Batas Pasif harus lebih besar dari batas Aktif Jarang.';
                    }
                    if ($f2 <= $f1) {
                        $errors['data.frequency_warm_max'] = 'Batas Warm harus lebih besar dari batas New.';
                    }
                    if ($f3 <= $f2) {
                        $errors['data.frequency_loyal_max'] = 'Batas Loyal harus lebih besar dari batas Warm.';
                    }
                    if ($m2 <= $m1) {
                        $errors['data.monetary_gold_max'] = 'Batas Gold harus lebih besar dari batas Silver.';
                    }
                    if ($m3 <= $m2) {
                        $errors['data.monetary_platinum_max'] = 'Batas Platinum harus lebih besar dari batas Gold.';
                    }

                    if ($errors !== []) {
                        throw ValidationException::withMessages($errors);
                    }

                    app(SiteSettingService::class)->setMany([
                        'rfm_recency_active_max' => (string) $r1,
                        'rfm_recency_occasional_max' => (string) $r2,
                        'rfm_recency_passive_max' => (string) $r3,
                        'rfm_frequency_new_max' => (string) $f1,
                        'rfm_frequency_warm_max' => (string) $f2,
                        'rfm_frequency_loyal_max' => (string) $f3,
                        'rfm_monetary_silver_max' => (string) $m1,
                        'rfm_monetary_gold_max' => (string) $m2,
                        'rfm_monetary_platinum_max' => (string) $m3,
                    ], 'rfm');

                    app(AdminPageActivityLogger::class)->log(
                        pageKey: 'customer-segmentation',
                        action: 'update',
                        description: "Memperbarui ambang batas RFM: Recency ({$r1}/{$r2}/{$r3} hari), Frequency ({$f1}/{$f2}/{$f3}x), Monetary (Rp " . number_format($m1, 0, ',', '.') . '/Rp ' . number_format($m2, 0, ',', '.') . '/Rp ' . number_format($m3, 0, ',', '.') . ').',
                        meta: compact('r1', 'r2', 'r3', 'f1', 'f2', 'f3', 'm1', 'm2', 'm3'),
                    );

                    Notification::make()
                        ->title('Ambang batas RFM diperbarui & dihitung ulang.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function selectPillar(string $pillar): void
    {
        $defs = CustomerRfmService::pillarDefinitions();
        if (! isset($defs[$pillar])) {
            return;
        }

        $firstBucket = (string) array_key_first($defs[$pillar]['buckets']);
        $this->selectSegment($pillar, $firstBucket);
    }

    public function selectSegment(string $pillar, string $segment): void
    {
        $defs = CustomerRfmService::pillarDefinitions();
        if (! isset($defs[$pillar]['buckets'][$segment])) {
            return;
        }

        $this->selectedPillar = $pillar;
        $this->selectedSegment = $segment;
        $this->explorerPage = 1;

        $segLabel = $defs[$pillar]['buckets'][$segment]['label'];
        app(AdminPageActivityLogger::class)->log(
            pageKey: 'customer-segmentation',
            action: 'filter',
            description: "Memilih segmen RFM [{$defs[$pillar]['title']} → {$segLabel}].",
            meta: ['pillar' => $pillar, 'segment' => $segment],
        );
    }

    public function updatedSearch(): void
    {
        $this->explorerPage = 1;
    }

    public function prevExplorerPage(): void
    {
        if ($this->explorerPage > 1) {
            $this->explorerPage--;
        }
    }

    public function nextExplorerPage(): void
    {
        $this->explorerPage++;
    }

    public function openAssignPicModal(int $customerId, string $customerName): void
    {
        if (! Auth::user()?->isCrmLeader()) {
            return;
        }

        $this->assignCustomerId = $customerId;
        $this->assignCustomerName = $customerName;
        $this->assignPicId = '';
        $this->assignModalOpen = true;
    }

    public function closeAssignPicModal(): void
    {
        $this->assignModalOpen = false;
        $this->assignCustomerId = null;
        $this->assignCustomerName = '';
        $this->assignPicId = '';
    }

    public function confirmAssignPic(): void
    {
        if (! Auth::user()?->isCrmLeader() || ! $this->assignCustomerId) {
            $this->closeAssignPicModal();

            return;
        }

        $picId = (int) $this->assignPicId;
        if ($picId <= 0) {
            Notification::make()
                ->title('Pilih PIC / CS terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $customer = User::find($this->assignCustomerId);
        $pic = User::find($picId);
        if (! $customer || ! $pic) {
            $this->closeAssignPicModal();

            return;
        }

        $customer->update([
            'crm_pic_id' => $pic->id,
            'crm_assigned_at' => now(),
        ]);

        $desc = "Menugaskan PIC {$pic->name} untuk customer {$customer->name} dari halaman Segmentasi Customer (RFM).";
        $meta = ['customer_id' => $customer->id, 'pic_id' => $pic->id];

        $logger = app(AdminPageActivityLogger::class);
        $logger->log('customer-segmentation', 'update', $desc, $meta);
        $logger->log('miqans-crms', 'update', $desc, $meta);

        $this->closeAssignPicModal();

        Notification::make()
            ->title("PIC {$pic->name} berhasil ditugaskan ke {$customer->name}.")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$start, $end] = $this->resolveDateRange();
        $analysis = app(CustomerRfmService::class)->analyze($start, $end);
        $pillars = $analysis['pillars'];

        if (! isset($pillars[$this->selectedPillar]['buckets'][$this->selectedSegment])) {
            $this->selectedPillar = 'recency';
            $this->selectedSegment = 'active';
        }

        $segmentField = match ($this->selectedPillar) {
            'frequency' => 'frequency_key',
            'monetary' => 'monetary_key',
            default => 'recency_key',
        };

        $kw = mb_strtolower(trim($this->search));
        $filtered = array_values(array_filter(
            $analysis['customers'],
            function (array $row) use ($segmentField, $kw): bool {
                if (($row[$segmentField] ?? null) !== $this->selectedSegment) {
                    return false;
                }

                if ($kw !== '') {
                    $haystack = mb_strtolower(
                        $row['name'] . ' ' . $row['email'] . ' ' . ($row['phone'] ?? '') . ' ' . ($row['nim'] ?? '')
                    );

                    return str_contains($haystack, $kw);
                }

                return true;
            }
        ));

        $perPage = 12;
        $total = count($filtered);
        $lastPage = max(1, (int) ceil($total / $perPage));
        if ($this->explorerPage > $lastPage) {
            $this->explorerPage = $lastPage;
        }
        if ($this->explorerPage < 1) {
            $this->explorerPage = 1;
        }

        $explorerRows = array_slice($filtered, ($this->explorerPage - 1) * $perPage, $perPage);
        $selectedPillarMeta = $pillars[$this->selectedPillar];
        $selectedSegmentMeta = $selectedPillarMeta['buckets'][$this->selectedSegment];

        $isLeader = (bool) Auth::user()?->isCrmLeader();
        $picOptions = $isLeader ? app(CrmDistributionService::class)->picOptions() : [];

        return [
            'thresholds' => $analysis['thresholds'],
            'kpi' => $analysis['kpi'],
            'pillars' => $pillars,
            'selectedPillarMeta' => $selectedPillarMeta,
            'selectedSegmentMeta' => $selectedSegmentMeta,
            'explorerRows' => $explorerRows,
            'explorerTotal' => $total,
            'explorerCurrentPage' => $this->explorerPage,
            'explorerLastPage' => $lastPage,
            'isLeader' => $isLeader,
            'picOptions' => $picOptions,
        ];
    }
}
