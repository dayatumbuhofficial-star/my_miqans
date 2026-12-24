<?php

namespace App\Filament\Resources\MiqansCrm\Pages;

use App\Filament\Resources\MiqansCrm\MiqansCrmResource;
use App\Filament\Resources\MiqansCrm\Widgets\MiqansCrmStatsWidget;
use App\Models\User;
use App\Support\AdminDateFilter;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class ListMiqansCrms extends ListRecords
{
    protected static string $resource = MiqansCrmResource::class;

    /** @var array<string, array{selected: array<int, string>, search: string}> */
    public array $excelFilters = [];

    public ?string $excelSortColumn = null;

    public string $excelSortDirection = 'desc';

    /** @var array<string, array<string, string>>|null */
    protected ?array $cachedExcelOptions = null;

    public function mount(): void
    {
        parent::mount();

        $picParam = trim((string) request()->query('pic', ''));
        if ($picParam !== '') {
            $this->excelFilters['crm_pic'] = [
                'selected' => [$picParam],
                'search' => '',
            ];
        }
    }

    public function setExcelFilter(string $key, mixed $payload = null): void
    {
        if ($payload === null || $payload === '') {
            unset($this->excelFilters[$key]);
            $this->resetPage();

            return;
        }

        if (is_array($payload)) {
            $selected = array_values(array_unique(array_filter(
                array_map('strval', (array) ($payload['selected'] ?? [])),
                fn (string $v): bool => $v !== ''
            )));
            $search = trim((string) ($payload['search'] ?? ''));

            if ($selected === [] && $search === '') {
                unset($this->excelFilters[$key]);
            } else {
                $this->excelFilters[$key] = [
                    'selected' => $selected,
                    'search' => $search,
                ];
            }
        } else {
            $strVal = trim((string) $payload);
            if ($strVal === '') {
                unset($this->excelFilters[$key]);
            } else {
                $this->excelFilters[$key] = [
                    'selected' => [$strVal],
                    'search' => '',
                ];
            }
        }

        $this->resetPage();
    }

    public function setExcelSort(string $column, string $direction = 'asc'): void
    {
        $this->excelSortColumn = $column;
        $this->excelSortDirection = strtolower($direction) === 'asc' ? 'asc' : 'desc';
        $this->resetPage();
    }

    public function resetExcelFilters(): void
    {
        $this->excelFilters = [];
        $this->excelSortColumn = null;
        $this->excelSortDirection = 'desc';
        $this->resetPage();
    }

    public function hasActiveExcelFilters(): bool
    {
        if (filled($this->excelSortColumn)) {
            return true;
        }

        foreach ($this->excelFilters as $f) {
            if (! is_array($f)) {
                if (filled($f)) {
                    return true;
                }

                continue;
            }
            if (! empty($f['selected']) || filled($f['search'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build dynamic unique filter options from the full base customer dataset (independent of active column filters).
     *
     * @return array<string, string>
     */
    public function getExcelOptionsFor(string $filterKey): array
    {
        if ($this->cachedExcelOptions === null) {
            $with = ['enrollments.product', 'enrollments.batch', 'orders.items.product'];
            $hasPicCols = Schema::hasColumn('users', 'crm_pic_id');
            if ($hasPicCols) {
                $with[] = 'crmPic';
            }

            $users = AdminDateFilter::applyCurrentToQuery(
                MiqansCrmResource::customerBaseQuery(),
                'created_at',
                false,
                'miqans-crms'
            )
                ->with($with)
                ->withCount('orders')
                ->get();

            $nameOpts = [];
            $phoneOpts = [];
            $emailOpts = [];
            $picOpts = ['__unassigned__' => 'Belum Ada PIC'];
            $sourceOpts = ['source:__none__' => 'Sumber: Belum diatur'];
            $orderCountOpts = [];
            $programOpts = [];
            $ltvOpts = [];
            $dateOpts = [];

            foreach ($users as $u) {
                /** @var User $u */
                if (filled($u->name)) {
                    $nameOpts[(string) $u->name] = $u->nim
                        ? "{$u->name} ({$u->nim})"
                        : (string) $u->name;
                }

                if (filled($u->phone)) {
                    $phoneOpts[(string) $u->phone] = (string) $u->phone;
                } else {
                    $phoneOpts['__empty__'] = 'Belum diisi (-)';
                }

                if (filled($u->email)) {
                    $emailOpts[(string) $u->email] = (string) $u->email;
                }

                if ($hasPicCols && $u->crm_pic_id && $u->crmPic) {
                    $picOpts[(string) $u->crm_pic_id] = (string) $u->crmPic->name;
                }

                if ($hasPicCols && filled($u->crm_source)) {
                    $src = trim((string) $u->crm_source);
                    $sourceOpts['source:' . $src] = 'Sumber: ' . $src;
                }

                $cnt = (int) ($u->orders_count ?? 0);
                $orderCountOpts[(string) $cnt] = "{$cnt}x Order";

                $progs = MiqansCrmResource::deduplicatedProgramsFor($u);
                if ($progs === []) {
                    $programOpts['__none__'] = 'Belum ada transaksi';
                } else {
                    foreach ($progs as $p) {
                        $base = preg_replace('/\s*\([^)]+\)$/', '', $p) ?: $p;
                        $programOpts[$base] = $base;
                    }
                }

                $ltv = (float) $u->orders->where('payment_status', 'paid')->sum('grand_total');
                $ltvKey = (string) (int) round($ltv);
                $ltvOpts[$ltvKey] = 'Rp ' . number_format((float) $ltv, 0, ',', '.');

                if ($u->created_at) {
                    $dKey = $u->created_at->format('Y-m-d');
                    $dateOpts[$dKey] = $u->created_at->format('d M Y');
                }
            }

            $unassignedOpt = $picOpts['__unassigned__'];
            unset($picOpts['__unassigned__']);
            asort($picOpts);
            $picOpts = ['__unassigned__' => $unassignedOpt] + $picOpts;

            asort($sourceOpts);
            $sourceQualityOpts = $sourceOpts + [
                'quality:hot' => 'Kualitas: Hot',
                'quality:warm' => 'Kualitas: Warm',
                'quality:cold' => 'Kualitas: Cold',
                'quality:__none__' => 'Kualitas: Belum diatur',
            ];

            asort($nameOpts);
            asort($phoneOpts);
            asort($emailOpts);
            ksort($orderCountOpts, SORT_NUMERIC);
            asort($programOpts);
            ksort($ltvOpts, SORT_NUMERIC);
            krsort($dateOpts);

            $this->cachedExcelOptions = [
                'name' => $nameOpts,
                'phone' => $phoneOpts,
                'email' => $emailOpts,
                'crm_pic' => $picOpts,
                'crm_source_quality' => $sourceQualityOpts,
                'orders_count' => $orderCountOpts,
                'programs_summary' => $programOpts,
                'ltv_total' => $ltvOpts,
                'created_at' => $dateOpts,
            ];
        }

        return $this->cachedExcelOptions[$filterKey] ?? [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            MiqansCrmStatsWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @return array{selected: array<int, string>, search: string}
     */
    protected function extractFilter(string $key): array
    {
        $raw = $this->excelFilters[$key] ?? null;
        if (is_array($raw)) {
            return [
                'selected' => array_values(array_filter(
                    array_map('strval', (array) ($raw['selected'] ?? [])),
                    fn (string $v): bool => $v !== ''
                )),
                'search' => trim((string) ($raw['search'] ?? '')),
            ];
        }

        $str = trim((string) $raw);

        return [
            'selected' => $str !== '' ? [$str] : [],
            'search' => '',
        ];
    }

    protected function getTableQuery(): ?Builder
    {
        $query = parent::getTableQuery();
        if (! $query) {
            return null;
        }

        // 1. Nama & NIM (multi-select OR + custom search)
        $fName = $this->extractFilter('name');
        if ($fName['selected'] !== []) {
            $query->whereIn('name', $fName['selected']);
        } elseif ($fName['search'] !== '') {
            $kw = $fName['search'];
            $query->where(function (Builder $sub) use ($kw): void {
                $sub->where('name', 'like', "%{$kw}%")
                    ->orWhere('nim', 'like', "%{$kw}%");
            });
        }

        // 2a. No. WA (phone)
        $fPhone = $this->extractFilter('phone');
        if ($fPhone['selected'] !== []) {
            $selectedPhones = $fPhone['selected'];
            $includeEmpty = in_array('__empty__', $selectedPhones, true);
            $exactPhones = array_values(array_diff($selectedPhones, ['__empty__']));

            $query->where(function (Builder $sub) use ($includeEmpty, $exactPhones): void {
                if ($includeEmpty) {
                    $sub->whereNull('phone')->orWhere('phone', '');
                }
                if ($exactPhones !== []) {
                    if ($includeEmpty) {
                        $sub->orWhereIn('phone', $exactPhones);
                    } else {
                        $sub->whereIn('phone', $exactPhones);
                    }
                }
            });
        } elseif ($fPhone['search'] !== '') {
            $query->where('phone', 'like', '%' . $fPhone['search'] . '%');
        }

        // 2b. Email
        $fEmail = $this->extractFilter('email');
        if ($fEmail['selected'] !== []) {
            $query->whereIn('email', $fEmail['selected']);
        } elseif ($fEmail['search'] !== '') {
            $query->where('email', 'like', '%' . $fEmail['search'] . '%');
        }

        // 3. Jml Order (multi-select OR / custom search)
        $fOrders = $this->extractFilter('orders_count');
        $orderNums = [];
        if ($fOrders['selected'] !== []) {
            foreach ($fOrders['selected'] as $val) {
                $d = preg_replace('/\D+/', '', $val);
                if ($d !== '') {
                    $orderNums[] = (int) $d;
                }
            }
        } elseif ($fOrders['search'] !== '') {
            $d = preg_replace('/\D+/', '', $fOrders['search']);
            if ($d !== '') {
                $orderNums[] = (int) $d;
            }
        }
        if ($orderNums !== []) {
            $orderNums = array_values(array_unique($orderNums));
            $placeholders = implode(',', array_fill(0, count($orderNums), '?'));
            $query->whereRaw(
                "(select count(*) from orders where orders.user_id = users.id) in ({$placeholders})",
                $orderNums
            );
        }

        // 4. Program / Produk Diikuti (multi-select OR + custom search)
        $fProg = $this->extractFilter('programs_summary');
        $progTerms = $fProg['selected'] !== []
            ? $fProg['selected']
            : ($fProg['search'] !== '' ? [$fProg['search']] : []);
        if ($progTerms !== []) {
            $query->where(function (Builder $outer) use ($progTerms): void {
                foreach ($progTerms as $term) {
                    if ($term === '__none__') {
                        $outer->orWhere(function (Builder $noneQ): void {
                            $noneQ->whereDoesntHave('enrollments')
                                ->whereDoesntHave('orders', fn (Builder $oq) => $oq->where('payment_status', 'paid'));
                        });
                    } else {
                        $outer->orWhere(function (Builder $sub) use ($term): void {
                            $sub->whereHas('enrollments.product', fn (Builder $pq) => $pq->where('name', 'like', "%{$term}%"))
                                ->orWhereHas('enrollments.batch', fn (Builder $bq) => $bq->where('name', 'like', "%{$term}%"))
                                ->orWhereHas('orders', function (Builder $oq) use ($term): void {
                                    $oq->where('payment_status', 'paid')
                                        ->whereHas('items.product', fn (Builder $pq) => $pq->where('name', 'like', "%{$term}%"));
                                });
                        });
                    }
                }
            });
        }

        // 5. Total Transaksi / LTV (multi-select OR + custom search)
        $fLtv = $this->extractFilter('ltv_total');
        $ltvTargets = [];
        if ($fLtv['selected'] !== []) {
            foreach ($fLtv['selected'] as $val) {
                $d = preg_replace('/\D+/', '', $val);
                if ($d !== '') {
                    $ltvTargets[] = (int) $d;
                }
            }
        } elseif ($fLtv['search'] !== '') {
            $d = preg_replace('/\D+/', '', $fLtv['search']);
            if ($d !== '') {
                $ltvTargets[] = (int) $d;
            }
        }
        if ($ltvTargets !== []) {
            $ltvTargets = array_values(array_unique($ltvTargets));
            $matchingIds = MiqansCrmResource::customerBaseQuery()
                ->with(['orders' => fn ($oq) => $oq->where('payment_status', 'paid')])
                ->get(['id'])
                ->filter(fn (User $u): bool => in_array((int) round((float) $u->orders->sum('grand_total')), $ltvTargets, true))
                ->pluck('id')
                ->all();

            $query->whereIn('users.id', $matchingIds !== [] ? $matchingIds : [0]);
        }

        // 6. Bergabung (created_at) (multi-select OR + custom search)
        $fDate = $this->extractFilter('created_at');
        $dateTerms = $fDate['selected'] !== []
            ? $fDate['selected']
            : ($fDate['search'] !== '' ? [$fDate['search']] : []);
        if ($dateTerms !== []) {
            $query->where(function (Builder $outer) use ($dateTerms): void {
                foreach ($dateTerms as $term) {
                    try {
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $term)) {
                            $outer->orWhereDate('created_at', $term);
                        } else {
                            $parsed = Carbon::parse($term);
                            $outer->orWhereDate('created_at', $parsed->toDateString());
                        }
                    } catch (\Throwable) {
                        $outer->orWhere('created_at', 'like', "%{$term}%");
                    }
                }
            });
        }

        if (Schema::hasColumn('users', 'crm_pic_id')) {
            // 7. PIC / CS filter
            $fPic = $this->extractFilter('crm_pic');
            if ($fPic['selected'] !== []) {
                $includeUnassigned = in_array('__unassigned__', $fPic['selected'], true);
                $picIds = array_values(array_filter(
                    array_map('intval', array_diff($fPic['selected'], ['__unassigned__'])),
                    fn (int $id): bool => $id > 0
                ));

                $query->where(function (Builder $sub) use ($includeUnassigned, $picIds): void {
                    if ($includeUnassigned) {
                        $sub->whereNull('crm_pic_id');
                    }
                    if ($picIds !== []) {
                        if ($includeUnassigned) {
                            $sub->orWhereIn('crm_pic_id', $picIds);
                        } else {
                            $sub->whereIn('crm_pic_id', $picIds);
                        }
                    }
                });
            } elseif ($fPic['search'] !== '') {
                $kw = $fPic['search'];
                if (stripos('Belum Ada PIC', $kw) !== false) {
                    $query->whereNull('crm_pic_id');
                } else {
                    $query->whereHas('crmPic', fn (Builder $pq) => $pq->where('name', 'like', "%{$kw}%"));
                }
            }

            // 8. Sumber & Kualitas filter
            $fSq = $this->extractFilter('crm_source_quality');
            if ($fSq['selected'] !== []) {
                $sources = [];
                $qualities = [];
                $sourceEmpty = false;
                $qualityEmpty = false;

                foreach ($fSq['selected'] as $token) {
                    if ($token === 'source:__none__') {
                        $sourceEmpty = true;
                    } elseif (str_starts_with($token, 'source:')) {
                        $sources[] = substr($token, 7);
                    } elseif ($token === 'quality:__none__') {
                        $qualityEmpty = true;
                    } elseif (str_starts_with($token, 'quality:')) {
                        $qualities[] = substr($token, 8);
                    }
                }

                if ($sources !== [] || $sourceEmpty) {
                    $query->where(function (Builder $sq) use ($sources, $sourceEmpty): void {
                        if ($sourceEmpty) {
                            $sq->whereNull('crm_source')->orWhere('crm_source', '');
                        }
                        if ($sources !== []) {
                            $sq->orWhereIn('crm_source', $sources);
                        }
                    });
                }

                if ($qualities !== [] || $qualityEmpty) {
                    $query->where(function (Builder $qq) use ($qualities, $qualityEmpty): void {
                        if ($qualityEmpty) {
                            $qq->whereNull('crm_quality')->orWhere('crm_quality', '');
                        }
                        if ($qualities !== []) {
                            $qq->orWhereIn('crm_quality', $qualities);
                        }
                    });
                }
            } elseif ($fSq['search'] !== '') {
                $kw = $fSq['search'];
                $query->where(function (Builder $sub) use ($kw): void {
                    $sub->where('crm_source', 'like', "%{$kw}%")
                        ->orWhere('crm_quality', 'like', "%{$kw}%");
                });
            }
        }

        // Apply Excel Column Sorting
        $dir = $this->excelSortDirection === 'asc' ? 'asc' : 'desc';
        if ($this->excelSortColumn === 'name') {
            $query->reorder()->orderBy('name', $dir);
        } elseif ($this->excelSortColumn === 'phone') {
            $query->reorder()->orderBy('phone', $dir);
        } elseif ($this->excelSortColumn === 'email') {
            $query->reorder()->orderBy('email', $dir);
        } elseif ($this->excelSortColumn === 'crm_pic' && Schema::hasColumn('users', 'crm_pic_id')) {
            $query->reorder()->orderByRaw(
                "(SELECT COALESCE(pic.name, 'zzzz') FROM users as pic WHERE pic.id = users.crm_pic_id LIMIT 1) {$dir}"
            );
        } elseif ($this->excelSortColumn === 'crm_source' && Schema::hasColumn('users', 'crm_source')) {
            $query->reorder()->orderByRaw("COALESCE(crm_source, 'zzzz') {$dir}");
        } elseif ($this->excelSortColumn === 'orders_count') {
            $query->reorder()->orderBy('orders_count', $dir);
        } elseif ($this->excelSortColumn === 'ltv_total') {
            $query->withSum(['orders as ltv_sum' => fn (Builder $oq) => $oq->where('payment_status', 'paid')], 'grand_total')
                ->reorder()
                ->orderByRaw("COALESCE(ltv_sum, 0) {$dir}");
        } elseif ($this->excelSortColumn === 'programs') {
            $query->reorder()->orderByRaw(
                "(SELECT COALESCE(MIN(p.name), 'zzz') FROM enrollments e INNER JOIN products p ON p.id = e.product_id WHERE e.user_id = users.id) {$dir}"
            );
        } elseif ($this->excelSortColumn === 'created_at') {
            $query->reorder()->orderBy('created_at', $dir);
        } else {
            $query->reorder()->orderByDesc('created_at');
        }

        return $query;
    }
}
