<?php

namespace App\Services;

use App\Filament\Resources\MiqansCrm\MiqansCrmResource;
use App\Models\Lead;
use App\Models\Order;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class CrmDistributionService
{
    public function __construct(
        protected AdminPageActivityLogger $activityLogger
    ) {}

    /**
     * All internal staff/CS/CRM candidates eligible to be assigned as PIC.
     *
     * @return Collection<int, User>
     */
    public function picCandidates(): Collection
    {
        $roles = array_values(array_unique(array_merge(User::CRM_PIC_ROLES, User::INTERNAL_ROLES)));

        return User::query()
            ->with('roles')
            ->where(function (Builder $q) use ($roles): void {
                $q->whereHas('roles', fn (Builder $rq) => $rq->whereIn('name', $roles));
                if (Schema::hasColumn('users', 'crm_pic_id')) {
                    $q->orWhereHas('assignedCustomers');
                }
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Dropdown options [id => "Nama (Role)"] for PIC selection.
     *
     * @return array<int, string>
     */
    public function picOptions(): array
    {
        $options = [];
        foreach ($this->picCandidates() as $staff) {
            $roleLabel = $this->formatRoles($staff);
            $options[(int) $staff->id] = $roleLabel !== ''
                ? "{$staff->name} ({$roleLabel})"
                : $staff->name;
        }

        return $options;
    }

    public function formatRoles(?User $user): string
    {
        if (! $user) {
            return '';
        }

        return $user->roles
            ->pluck('name')
            ->map(fn (string $role): string => ucwords(str_replace('_', ' ', $role)))
            ->implode(', ');
    }

    /**
     * Unassigned data pool query for customers or leads.
     */
    public function poolQuery(string $poolSource = 'all', string $sortOrder = 'desc'): Builder
    {
        $dir = strtolower($sortOrder) === 'asc' ? 'asc' : 'desc';

        if ($poolSource === 'leads') {
            return Lead::query()
                ->whereNull('crm_pic_id')
                ->orderBy('created_at', $dir)
                ->orderBy('id', $dir);
        }

        $query = MiqansCrmResource::customerBaseQuery(false)
            ->whereNull('crm_pic_id');

        if ($poolSource !== 'all' && $poolSource !== '') {
            if ($poolSource === 'Organik') {
                $query->where(function (Builder $q): void {
                    $q->where('crm_source', 'Organik')
                        ->orWhereNull('crm_source')
                        ->orWhere('crm_source', '');
                });
            } else {
                $query->where('crm_source', $poolSource);
            }
        }

        return $query
            ->orderBy('created_at', $dir)
            ->orderBy('id', $dir);
    }

    public function countPool(string $poolSource = 'all'): int
    {
        if (! Schema::hasColumn('users', 'crm_pic_id')) {
            return 0;
        }

        return $this->poolQuery($poolSource)->count();
    }

    /**
     * Distribute a positional slice (#start .. #end) from unassigned pool to one PIC.
     *
     * @return array{count: int, pic_name: string}
     */
    public function distributeByRange(
        string $poolSource,
        string $sortOrder,
        int $startPos,
        int $endPos,
        int $picId,
        ?string $defaultQuality = null
    ): array {
        $pic = User::findOrFail($picId);
        $startPos = max(1, $startPos);
        $endPos = max($startPos, $endPos);
        $limit = $endPos - $startPos + 1;
        $offset = $startPos - 1;
        $now = now();
        $quality = filled($defaultQuality) ? $defaultQuality : null;

        $assignedCount = DB::transaction(function () use ($poolSource, $sortOrder, $offset, $limit, $pic, $now, $quality): int {
            if ($poolSource === 'leads') {
                $leads = $this->poolQuery('leads', $sortOrder)
                    ->offset($offset)
                    ->limit($limit)
                    ->get();

                foreach ($leads as $lead) {
                    $this->assignLeadAndSyncCustomer($lead, $pic->id, $quality, $now);
                }

                return $leads->count();
            }

            $ids = $this->poolQuery($poolSource, $sortOrder)
                ->offset($offset)
                ->limit($limit)
                ->pluck('users.id')
                ->all();

            if ($ids === []) {
                return 0;
            }

            $payload = [
                'crm_pic_id' => $pic->id,
                'crm_assigned_at' => $now,
            ];
            if ($quality !== null) {
                $payload['crm_quality'] = $quality;
            }

            return User::whereIn('id', $ids)->update($payload);
        });

        $poolLabel = $this->poolLabel($poolSource);
        $desc = "Mendistribusikan {$assignedCount} data dari pool '{$poolLabel}' (urutan #{$startPos} s.d. #{$endPos}) ke PIC {$pic->name}.";
        $meta = [
            'mode' => 'range',
            'pool_source' => $poolSource,
            'range_start' => $startPos,
            'range_end' => $endPos,
            'pic_id' => $pic->id,
            'count' => $assignedCount,
        ];

        $this->activityLogger->log('team-distribution', 'distribute', $desc, $meta);
        $this->activityLogger->log('miqans-crms', 'distribute', $desc, $meta);

        return [
            'count' => $assignedCount,
            'pic_name' => $pic->name,
        ];
    }

    /**
     * Evenly distribute unassigned pool items across selected PICs (Round-Robin).
     *
     * @param  array<int, int|string>  $picIds
     * @return array{total: int, breakdown: array<string, int>}
     */
    public function distributeRoundRobin(
        string $poolSource,
        string $sortOrder,
        array $picIds,
        ?int $maxTotal = null,
        ?string $defaultQuality = null
    ): array {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $picIds), fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return ['total' => 0, 'breakdown' => []];
        }

        $pics = User::whereIn('id', $cleanIds)->get()->keyBy('id');
        $cleanIds = array_values(array_filter($cleanIds, fn (int $id): bool => $pics->has($id)));
        if ($cleanIds === []) {
            return ['total' => 0, 'breakdown' => []];
        }

        $now = now();
        $quality = filled($defaultQuality) ? $defaultQuality : null;
        $breakdown = [];
        foreach ($cleanIds as $id) {
            $breakdown[$pics->get($id)->name] = 0;
        }

        $total = DB::transaction(function () use ($poolSource, $sortOrder, $maxTotal, $cleanIds, $pics, $now, $quality, &$breakdown): int {
            $query = $this->poolQuery($poolSource, $sortOrder);
            if ($maxTotal !== null && $maxTotal > 0) {
                $query->limit($maxTotal);
            }

            $items = $query->get();
            if ($items->isEmpty()) {
                return 0;
            }

            $picCount = count($cleanIds);

            if ($poolSource === 'leads') {
                foreach ($items->values() as $idx => $lead) {
                    $targetId = $cleanIds[$idx % $picCount];
                    $this->assignLeadAndSyncCustomer($lead, $targetId, $quality, $now);
                    $picName = $pics->get($targetId)->name;
                    $breakdown[$picName] = ($breakdown[$picName] ?? 0) + 1;
                }

                return $items->count();
            }

            $buckets = [];
            foreach ($items->values() as $idx => $customer) {
                $targetId = $cleanIds[$idx % $picCount];
                $buckets[$targetId][] = $customer->id;
                $picName = $pics->get($targetId)->name;
                $breakdown[$picName] = ($breakdown[$picName] ?? 0) + 1;
            }

            foreach ($buckets as $targetId => $userIds) {
                $payload = [
                    'crm_pic_id' => $targetId,
                    'crm_assigned_at' => $now,
                ];
                if ($quality !== null) {
                    $payload['crm_quality'] = $quality;
                }
                User::whereIn('id', $userIds)->update($payload);
            }

            return $items->count();
        });

        $poolLabel = $this->poolLabel($poolSource);
        $summaryParts = [];
        foreach ($breakdown as $name => $cnt) {
            $summaryParts[] = "{$name}: {$cnt}";
        }
        $desc = "Distribusi Round-Robin {$total} data dari pool '{$poolLabel}' ke " . count($cleanIds) . ' PIC (' . implode(', ', $summaryParts) . ').';
        $meta = [
            'mode' => 'round_robin',
            'pool_source' => $poolSource,
            'pic_ids' => $cleanIds,
            'total' => $total,
            'breakdown' => $breakdown,
        ];

        $this->activityLogger->log('team-distribution', 'distribute', $desc, $meta);
        $this->activityLogger->log('miqans-crms', 'distribute', $desc, $meta);

        return [
            'total' => $total,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * Atomically transfer (handover) data from one PIC to another PIC or back to unassigned pool (null).
     *
     * @return array{customers: int, leads: int, from_name: string, to_name: string}
     */
    public function handover(
        int $fromPicId,
        ?int $toPicId,
        ?string $filterSource = null,
        ?string $filterQuality = null
    ): array {
        $fromPic = User::findOrFail($fromPicId);
        $toPic = $toPicId ? User::findOrFail($toPicId) : null;
        $now = $toPic ? now() : null;

        [$customersMoved, $leadsMoved] = DB::transaction(function () use ($fromPic, $toPic, $filterSource, $filterQuality, $now): array {
            $customerQuery = User::query()->where('crm_pic_id', $fromPic->id);
            if (filled($filterSource)) {
                $customerQuery->where('crm_source', $filterSource);
            }
            if (filled($filterQuality)) {
                $customerQuery->where('crm_quality', $filterQuality);
            }

            $cCount = $customerQuery->update([
                'crm_pic_id' => $toPic?->id,
                'crm_assigned_at' => $now,
            ]);

            $lCount = 0;
            if (Schema::hasTable('leads') && Schema::hasColumn('leads', 'crm_pic_id')) {
                $leadQuery = Lead::query()->where('crm_pic_id', $fromPic->id);
                if (filled($filterSource)) {
                    $leadQuery->where('crm_source', $filterSource);
                }
                if (filled($filterQuality)) {
                    $leadQuery->where('crm_quality', $filterQuality);
                }

                $lCount = $leadQuery->update([
                    'crm_pic_id' => $toPic?->id,
                    'crm_assigned_at' => $now,
                ]);
            }

            return [$cCount, $lCount];
        });

        $toName = $toPic?->name ?? 'Pool Tanpa PIC';
        $scopeNote = collect([
            filled($filterSource) ? "Sumber: {$filterSource}" : null,
            filled($filterQuality) ? 'Kualitas: ' . ucfirst((string) $filterQuality) : null,
        ])->filter()->implode(', ');

        $desc = "Handover {$customersMoved} customer"
            . ($leadsMoved > 0 ? " & {$leadsMoved} leads" : '')
            . " dari PIC {$fromPic->name} ke {$toName}"
            . ($scopeNote !== '' ? " ({$scopeNote})" : '')
            . '.';

        $meta = [
            'mode' => 'handover',
            'from_pic_id' => $fromPic->id,
            'to_pic_id' => $toPic?->id,
            'filter_source' => $filterSource,
            'filter_quality' => $filterQuality,
            'customers_moved' => $customersMoved,
            'leads_moved' => $leadsMoved,
        ];

        $this->activityLogger->log('team-distribution', 'handover', $desc, $meta);
        $this->activityLogger->log('miqans-crms', 'handover', $desc, $meta);

        return [
            'customers' => $customersMoved,
            'leads' => $leadsMoved,
            'from_name' => $fromPic->name,
            'to_name' => $toName,
        ];
    }

    public function countHandoverCandidates(int $fromPicId, ?string $filterSource = null, ?string $filterQuality = null): int
    {
        if ($fromPicId <= 0 || ! Schema::hasColumn('users', 'crm_pic_id')) {
            return 0;
        }

        $q = User::query()->where('crm_pic_id', $fromPicId);
        if (filled($filterSource)) {
            $q->where('crm_source', $filterSource);
        }
        if (filled($filterQuality)) {
            $q->where('crm_quality', $filterQuality);
        }

        return $q->count();
    }

    /**
     * Build KPI metrics and team workload/performance breakdown for TeamDistributionPage & export.
     *
     * @return array{
     *     unassigned_customers: int,
     *     unassigned_leads: int,
     *     unassigned_total: int,
     *     distributed_customers: int,
     *     distributed_leads: int,
     *     distributed_total: int,
     *     active_team_count: int,
     *     team_revenue: float,
     *     team_paid_orders: int,
     *     team_rows: list<array{
     *         id: int,
     *         name: string,
     *         email: string,
     *         roles_label: string,
     *         total_data: int,
     *         hot_count: int,
     *         warm_count: int,
     *         cold_count: int,
     *         paid_orders_count: int,
     *         paid_revenue: float
     *     }>
     * }
     */
    public function dashboardSummary(?Carbon $start = null, ?Carbon $end = null): array
    {
        $hasPicColumn = Schema::hasColumn('users', 'crm_pic_id');
        $hasLeadPicColumn = Schema::hasTable('leads') && Schema::hasColumn('leads', 'crm_pic_id');

        $unassignedCustomers = $hasPicColumn
            ? MiqansCrmResource::customerBaseQuery(false)->whereNull('crm_pic_id')->count()
            : 0;
        $unassignedLeads = $hasLeadPicColumn
            ? Lead::query()->whereNull('crm_pic_id')->count()
            : 0;

        $distributedCustomers = $hasPicColumn
            ? MiqansCrmResource::customerBaseQuery(false)->whereNotNull('crm_pic_id')->count()
            : 0;
        $distributedLeads = $hasLeadPicColumn
            ? Lead::query()->whereNotNull('crm_pic_id')->count()
            : 0;

        $candidates = $this->picCandidates();
        $candidateIds = $candidates->pluck('id')->all();

        $qualityStats = collect();
        if ($hasPicColumn && $candidateIds !== []) {
            $qualityStats = DB::table('users')
                ->selectRaw("crm_pic_id, COUNT(*) as total_data,
                    SUM(CASE WHEN crm_quality = 'hot' THEN 1 ELSE 0 END) as hot_count,
                    SUM(CASE WHEN crm_quality = 'warm' THEN 1 ELSE 0 END) as warm_count,
                    SUM(CASE WHEN crm_quality = 'cold' THEN 1 ELSE 0 END) as cold_count")
                ->whereIn('crm_pic_id', $candidateIds)
                ->groupBy('crm_pic_id')
                ->get()
                ->keyBy('crm_pic_id');
        }

        $revenueStats = collect();
        if ($hasPicColumn && $candidateIds !== []) {
            $revQuery = Order::query()
                ->join('users as cust', 'cust.id', '=', 'orders.user_id')
                ->where('orders.payment_status', 'paid')
                ->whereIn('cust.crm_pic_id', $candidateIds);

            if ($start) {
                $revQuery->whereRaw('COALESCE(orders.paid_at, orders.created_at) >= ?', [$start->toDateTimeString()]);
            }
            if ($end) {
                $revQuery->whereRaw('COALESCE(orders.paid_at, orders.created_at) <= ?', [$end->toDateTimeString()]);
            }

            $revenueStats = $revQuery
                ->selectRaw('cust.crm_pic_id as pic_id, COUNT(orders.id) as paid_orders_count, COALESCE(SUM(orders.grand_total), 0) as paid_revenue')
                ->groupBy('cust.crm_pic_id')
                ->get()
                ->keyBy('pic_id');
        }

        $teamRows = [];
        $teamRevenue = 0.0;
        $teamPaidOrders = 0;

        foreach ($candidates as $staff) {
            $qRow = $qualityStats->get($staff->id);
            $rRow = $revenueStats->get($staff->id);

            $rev = (float) ($rRow->paid_revenue ?? 0);
            $paidCnt = (int) ($rRow->paid_orders_count ?? 0);

            $teamRevenue += $rev;
            $teamPaidOrders += $paidCnt;

            $teamRows[] = [
                'id' => (int) $staff->id,
                'name' => (string) $staff->name,
                'email' => (string) $staff->email,
                'roles_label' => $this->formatRoles($staff) ?: 'Staf Internal',
                'total_data' => (int) ($qRow->total_data ?? 0),
                'hot_count' => (int) ($qRow->hot_count ?? 0),
                'warm_count' => (int) ($qRow->warm_count ?? 0),
                'cold_count' => (int) ($qRow->cold_count ?? 0),
                'paid_orders_count' => $paidCnt,
                'paid_revenue' => $rev,
            ];
        }

        // Sort team rows: highest total_data or revenue first
        usort($teamRows, function (array $a, array $b): int {
            $cmp = $b['paid_revenue'] <=> $a['paid_revenue'];
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmp = $b['total_data'] <=> $a['total_data'];

            return $cmp !== 0 ? $cmp : strcmp($a['name'], $b['name']);
        });

        return [
            'unassigned_customers' => $unassignedCustomers,
            'unassigned_leads' => $unassignedLeads,
            'unassigned_total' => $unassignedCustomers + $unassignedLeads,
            'distributed_customers' => $distributedCustomers,
            'distributed_leads' => $distributedLeads,
            'distributed_total' => $distributedCustomers + $distributedLeads,
            'active_team_count' => $candidates->count(),
            'team_revenue' => $teamRevenue,
            'team_paid_orders' => $teamPaidOrders,
            'team_rows' => $teamRows,
        ];
    }

    protected function assignLeadAndSyncCustomer(Lead $lead, int $picId, ?string $quality, Carbon $now): void
    {
        $source = $lead->crm_source ?: ($lead->utm_source ?: 'Leads Umum');
        $resolvedQuality = $quality ?: $lead->crm_quality;

        $lead->update([
            'crm_pic_id' => $picId,
            'crm_source' => $source,
            'crm_quality' => $resolvedQuality,
            'crm_assigned_at' => $now,
            'status' => $lead->status === 'new' ? 'converted' : $lead->status,
        ]);

        // Also match or create customer User so the PIC sees it in Customer Master Data
        $customer = null;
        if (filled($lead->email)) {
            $customer = User::where('email', trim((string) $lead->email))->first();
        }
        if (! $customer && filled($lead->phone)) {
            $normalized = PhoneNormalizer::normalize($lead->phone);
            $customer = User::where('phone', $lead->phone)
                ->when(filled($normalized), fn (Builder $q) => $q->orWhere('phone', $normalized))
                ->first();
        }

        if (! $customer) {
            $email = filled($lead->email)
                ? trim((string) $lead->email)
                : ('lead-' . $lead->id . '-' . Str::random(4) . '@lead.miqa.local');

            Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);

            $customer = User::create([
                'name' => $lead->name ?: 'Prospek MIQA',
                'email' => $email,
                'phone' => filled($lead->phone) ? $lead->phone : null,
                'password' => Hash::make(Str::random(16)),
                'crm_pic_id' => $picId,
                'crm_source' => $source,
                'crm_quality' => $resolvedQuality,
                'crm_assigned_at' => $now,
            ]);
            $customer->assignRole('miqans');

            return;
        }

        if ($customer->crm_pic_id === null) {
            $customer->update([
                'crm_pic_id' => $picId,
                'crm_source' => $customer->crm_source ?: $source,
                'crm_quality' => $customer->crm_quality ?: $resolvedQuality,
                'crm_assigned_at' => $now,
            ]);
        }
    }

    public function poolLabel(string $poolSource): string
    {
        return match ($poolSource) {
            'all' => 'Semua Customer Tanpa PIC',
            'leads' => 'Leads Umum (Belum Ada PIC)',
            default => $poolSource,
        };
    }
}
