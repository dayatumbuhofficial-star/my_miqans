<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAdminDateFilter;
use App\Filament\Resources\MiqansCrm\MiqansCrmResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\CrmDistributionService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class TeamDistributionPage extends Page
{
    use HasAdminDateFilter;

    protected static ?string $slug = 'team-distribution';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing & CRM';

    protected static ?string $navigationLabel = 'Tim & Distribusi Data';

    protected static ?string $title = 'Tim & Distribusi Data';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.team-distribution-page';

    public string $activeTab = 'assign';

    // Mode A — Distribusi Data Baru (Range Nomor & Round-Robin)
    public string $poolSource = 'all';

    public string $sortOrder = 'desc';

    public int $rangeStart = 1;

    public int $rangeEnd = 100;

    public string $targetPicId = '';

    public string $defaultQuality = '';

    /** @var array<int, string> */
    public array $roundRobinPicIds = [];

    public ?int $roundRobinLimit = null;

    // Mode B — Handover / Oper Data Antar PIC
    public string $handoverFromPicId = '';

    public string $handoverToPicId = '';

    public string $handoverFilterSource = '';

    public string $handoverFilterQuality = '';

    // Quick Row Handover Modal
    public bool $quickHandoverModalOpen = false;

    public ?int $quickHandoverFromId = null;

    public string $quickHandoverFromName = '';

    public string $quickHandoverToId = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->isCrmLeader();
    }

    public function setActiveTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['assign', 'handover'], true) ? $tab : 'assign';
    }

    public function selectAllRoundRobinPics(CrmDistributionService $service): void
    {
        $this->roundRobinPicIds = array_map('strval', array_keys($service->picOptions()));
    }

    public function clearRoundRobinPics(): void
    {
        $this->roundRobinPicIds = [];
    }

    public function executeRangeDistribution(CrmDistributionService $service): void
    {
        $picId = (int) $this->targetPicId;
        if ($picId <= 0) {
            Notification::make()
                ->title('Pilih PIC Tujuan terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $start = max(1, (int) $this->rangeStart);
        $end = max($start, (int) $this->rangeEnd);

        $result = $service->distributeByRange(
            $this->poolSource,
            $this->sortOrder,
            $start,
            $end,
            $picId,
            filled($this->defaultQuality) ? $this->defaultQuality : null,
        );

        if ($result['count'] === 0) {
            Notification::make()
                ->title('Tidak ada data tersedia pada urutan yang dipilih.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title("Berhasil menugaskan {$result['count']} data (#{$start} s.d. #{$end}) ke {$result['pic_name']}.")
            ->success()
            ->send();
    }

    public function executeRoundRobin(CrmDistributionService $service): void
    {
        $picIds = array_values(array_filter(array_map('intval', $this->roundRobinPicIds), fn (int $id): bool => $id > 0));
        if ($picIds === []) {
            Notification::make()
                ->title('Centang minimal 1 anggota tim PIC untuk pembagian Round-Robin.')
                ->warning()
                ->send();

            return;
        }

        $result = $service->distributeRoundRobin(
            $this->poolSource,
            $this->sortOrder,
            $picIds,
            $this->roundRobinLimit && $this->roundRobinLimit > 0 ? (int) $this->roundRobinLimit : null,
            filled($this->defaultQuality) ? $this->defaultQuality : null,
        );

        if ($result['total'] === 0) {
            Notification::make()
                ->title('Pool data kosong tidak memiliki data yang siap dibagi.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title("Round-Robin selesai: {$result['total']} data dibagikan merata ke " . count($picIds) . ' anggota tim.')
            ->success()
            ->send();

        $this->roundRobinLimit = null;
    }

    public function executeHandover(CrmDistributionService $service): void
    {
        $fromId = (int) $this->handoverFromPicId;
        $toId = $this->handoverToPicId === '__pool__' || $this->handoverToPicId === ''
            ? null
            : (int) $this->handoverToPicId;

        if ($fromId <= 0) {
            Notification::make()
                ->title('Pilih PIC Lama terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        if ($toId !== null && $fromId === $toId) {
            Notification::make()
                ->title('PIC Lama dan PIC Baru tidak boleh sama.')
                ->warning()
                ->send();

            return;
        }

        $result = $service->handover(
            $fromId,
            $toId,
            filled($this->handoverFilterSource) ? $this->handoverFilterSource : null,
            filled($this->handoverFilterQuality) ? $this->handoverFilterQuality : null,
        );

        Notification::make()
            ->title("Handover selesai: {$result['customers']} customer" . ($result['leads'] > 0 ? " & {$result['leads']} leads" : '') . " dipindahkan dari {$result['from_name']} ke {$result['to_name']}.")
            ->success()
            ->send();
    }

    public function openQuickHandoverModal(int $picId, string $picName): void
    {
        $this->quickHandoverFromId = $picId;
        $this->quickHandoverFromName = $picName;
        $this->quickHandoverToId = '';
        $this->quickHandoverModalOpen = true;
    }

    public function closeQuickHandoverModal(): void
    {
        $this->quickHandoverModalOpen = false;
        $this->quickHandoverFromId = null;
        $this->quickHandoverFromName = '';
        $this->quickHandoverToId = '';
    }

    public function confirmQuickHandover(CrmDistributionService $service): void
    {
        $fromId = (int) ($this->quickHandoverFromId ?? 0);
        if ($fromId <= 0) {
            $this->closeQuickHandoverModal();

            return;
        }

        $toId = $this->quickHandoverToId === '__pool__' || $this->quickHandoverToId === ''
            ? null
            : (int) $this->quickHandoverToId;

        if ($toId !== null && $toId === $fromId) {
            Notification::make()
                ->title('PIC tujuan tidak boleh sama dengan PIC asal.')
                ->warning()
                ->send();

            return;
        }

        $result = $service->handover($fromId, $toId);
        $this->closeQuickHandoverModal();

        Notification::make()
            ->title("Berhasil oper {$result['customers']} data dari {$result['from_name']} ke {$result['to_name']}.")
            ->success()
            ->send();
    }

    public function pullPicToPool(int $picId, CrmDistributionService $service): void
    {
        $result = $service->handover($picId, null);

        Notification::make()
            ->title("{$result['customers']} data milik {$result['from_name']} ditarik kembali ke Pool Tanpa PIC.")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $service = app(CrmDistributionService::class);
        [$start, $end] = $this->resolveDateRange();

        $summary = $service->dashboardSummary($start, $end);
        $picOptions = $service->picOptions();

        $poolAvailableCount = $service->countPool($this->poolSource);
        $s = max(1, (int) $this->rangeStart);
        $e = max($s, (int) $this->rangeEnd);
        $previewRangeCount = $poolAvailableCount >= $s
            ? min($poolAvailableCount - $s + 1, $e - $s + 1)
            : 0;

        $selectedRrCount = count(array_filter(array_map('intval', $this->roundRobinPicIds), fn (int $id): bool => $id > 0));
        $rrPoolEffective = ($this->roundRobinLimit && $this->roundRobinLimit > 0)
            ? min($poolAvailableCount, (int) $this->roundRobinLimit)
            : $poolAvailableCount;

        $handoverFromId = (int) $this->handoverFromPicId;
        $previewHandoverCount = $handoverFromId > 0
            ? $service->countHandoverCandidates(
                $handoverFromId,
                filled($this->handoverFilterSource) ? $this->handoverFilterSource : null,
                filled($this->handoverFilterQuality) ? $this->handoverFilterQuality : null,
            )
            : 0;

        $targetPicLabel = $picOptions[(int) $this->targetPicId] ?? 'PIC Tujuan';

        $poolOptions = [
            'all' => 'Semua Data Customer Tanpa PIC',
            'leads' => 'Leads Umum (Otomatis Konversi & Tugaskan)',
        ] + User::CRM_SOURCE_OPTIONS;

        $distributedRatio = ($summary['distributed_total'] + $summary['unassigned_total']) > 0
            ? round(($summary['distributed_total'] / ($summary['distributed_total'] + $summary['unassigned_total'])) * 100, 1)
            : 0.0;
        $unassignedRatio = ($summary['distributed_total'] + $summary['unassigned_total']) > 0
            ? round(($summary['unassigned_total'] / ($summary['distributed_total'] + $summary['unassigned_total'])) * 100, 1)
            : 0.0;

        return [
            'summary' => $summary,
            'picOptions' => $picOptions,
            'poolOptions' => $poolOptions,
            'sourceOptions' => User::CRM_SOURCE_OPTIONS,
            'qualityOptions' => User::CRM_QUALITY_OPTIONS,
            'poolAvailableCount' => $poolAvailableCount,
            'previewRangeCount' => $previewRangeCount,
            'targetPicLabel' => $targetPicLabel,
            'selectedRrCount' => $selectedRrCount,
            'rrPoolEffective' => $rrPoolEffective,
            'previewHandoverCount' => $previewHandoverCount,
            'distributedRatio' => $distributedRatio,
            'unassignedRatio' => $unassignedRatio,
            'crmListUrl' => MiqansCrmResource::getUrl('index'),
            'usersManageUrl' => UserResource::getUrl('index'),
        ];
    }
}
