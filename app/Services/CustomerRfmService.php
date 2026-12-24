<?php

namespace App\Services;

use App\Filament\Resources\MiqansCrm\MiqansCrmResource;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerRfmService
{
    /**
     * Default RFM thresholds.
     *
     * @return array{
     *     recency_active_max: int,
     *     recency_occasional_max: int,
     *     recency_passive_max: int,
     *     frequency_new_max: int,
     *     frequency_warm_max: int,
     *     frequency_loyal_max: int,
     *     monetary_silver_max: int,
     *     monetary_gold_max: int,
     *     monetary_platinum_max: int
     * }
     */
    public static function defaultThresholds(): array
    {
        return [
            'recency_active_max' => 30,
            'recency_occasional_max' => 90,
            'recency_passive_max' => 180,
            'frequency_new_max' => 1,
            'frequency_warm_max' => 3,
            'frequency_loyal_max' => 10,
            'monetary_silver_max' => 100000,
            'monetary_gold_max' => 500000,
            'monetary_platinum_max' => 1000000,
        ];
    }

    /**
     * Load active RFM thresholds from SiteSettingService with safe ascending-order normalization.
     *
     * @return array{
     *     recency_active_max: int,
     *     recency_occasional_max: int,
     *     recency_passive_max: int,
     *     frequency_new_max: int,
     *     frequency_warm_max: int,
     *     frequency_loyal_max: int,
     *     monetary_silver_max: int,
     *     monetary_gold_max: int,
     *     monetary_platinum_max: int
     * }
     */
    public static function thresholds(): array
    {
        $defaults = static::defaultThresholds();
        $settings = app(SiteSettingService::class);

        $r1 = max(1, (int) $settings->get('rfm_recency_active_max', $defaults['recency_active_max']));
        $r2 = max($r1 + 1, (int) $settings->get('rfm_recency_occasional_max', $defaults['recency_occasional_max']));
        $r3 = max($r2 + 1, (int) $settings->get('rfm_recency_passive_max', $defaults['recency_passive_max']));

        $f1 = max(1, (int) $settings->get('rfm_frequency_new_max', $defaults['frequency_new_max']));
        $f2 = max($f1 + 1, (int) $settings->get('rfm_frequency_warm_max', $defaults['frequency_warm_max']));
        $f3 = max($f2 + 1, (int) $settings->get('rfm_frequency_loyal_max', $defaults['frequency_loyal_max']));

        $m1 = max(1000, (int) $settings->get('rfm_monetary_silver_max', $defaults['monetary_silver_max']));
        $m2 = max($m1 + 1000, (int) $settings->get('rfm_monetary_gold_max', $defaults['monetary_gold_max']));
        $m3 = max($m2 + 1000, (int) $settings->get('rfm_monetary_platinum_max', $defaults['monetary_platinum_max']));

        return [
            'recency_active_max' => $r1,
            'recency_occasional_max' => $r2,
            'recency_passive_max' => $r3,
            'frequency_new_max' => $f1,
            'frequency_warm_max' => $f2,
            'frequency_loyal_max' => $f3,
            'monetary_silver_max' => $m1,
            'monetary_gold_max' => $m2,
            'monetary_platinum_max' => $m3,
        ];
    }

    protected static function formatCompactRupiah(int $amount): string
    {
        if ($amount >= 1000000) {
            $jt = $amount / 1000000;
            $str = fmod($jt, 1.0) === 0.0 ? (string) (int) $jt : str_replace('.', ',', (string) round($jt, 1));

            return "Rp {$str}Jt";
        }
        if ($amount >= 1000) {
            $rb = $amount / 1000;
            $str = fmod($rb, 1.0) === 0.0 ? (string) (int) $rb : str_replace('.', ',', (string) round($rb, 1));

            return "Rp {$str}rb";
        }

        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    /**
     * @return array<string, array{title: string, tab_label: string, subtitle: string, buckets: array<string, array{label: string, short: string, hint: string, accent: string, bg: string, text: string}>}>
     */
    public static function pillarDefinitions(?array $thresholds = null): array
    {
        $t = $thresholds ?? static::thresholds();

        $r1 = $t['recency_active_max'];
        $r2 = $t['recency_occasional_max'];
        $r3 = $t['recency_passive_max'];

        $f1 = $t['frequency_new_max'];
        $f2 = $t['frequency_warm_max'];
        $f3 = $t['frequency_loyal_max'];

        $m1Str = static::formatCompactRupiah($t['monetary_silver_max']);
        $m2Str = static::formatCompactRupiah($t['monetary_gold_max']);
        $m3Str = static::formatCompactRupiah($t['monetary_platinum_max']);

        $newLabel = $f1 === 1 ? 'New 1x' : "New 1–{$f1}x";

        return [
            'recency' => [
                'title' => 'Recency (Kebaruan Transaksi)',
                'tab_label' => '⏱️ Recency (Kebaruan)',
                'subtitle' => 'Jarak hari sejak order lunas terakhir',
                'buckets' => [
                    'active' => [
                        'label' => "Aktif 0–{$r1} Hari",
                        'short' => 'Aktif',
                        'hint' => "Order terakhir 0–{$r1} hari lalu",
                        'accent' => '#059669',
                        'bg' => '#ecfdf5',
                        'text' => '#047857',
                    ],
                    'occasional' => [
                        'label' => 'Aktif Jarang ' . ($r1 + 1) . "–{$r2} Hari",
                        'short' => 'Jarang',
                        'hint' => 'Order terakhir ' . ($r1 + 1) . "–{$r2} hari lalu",
                        'accent' => '#2563EB',
                        'bg' => '#eff6ff',
                        'text' => '#1d4ed8',
                    ],
                    'passive' => [
                        'label' => 'Pasif ' . ($r2 + 1) . "–{$r3} Hari",
                        'short' => 'Pasif',
                        'hint' => 'Perlu re-aktivasi & promo',
                        'accent' => '#D97706',
                        'bg' => '#fffbeb',
                        'text' => '#b45309',
                    ],
                    'churn' => [
                        'label' => "Churn / Mati >{$r3} Hari",
                        'short' => 'Churn',
                        'hint' => "Tidak ada transaksi > {$r3} hari",
                        'accent' => '#E11D48',
                        'bg' => '#fff1f2',
                        'text' => '#be123c',
                    ],
                ],
            ],
            'frequency' => [
                'title' => 'Frequency (Intensitas Belanja)',
                'tab_label' => '🔁 Frequency (Intensitas)',
                'subtitle' => 'Total frekuensi pesanan lunas',
                'buckets' => [
                    'new' => [
                        'label' => $newLabel,
                        'short' => 'New',
                        'hint' => $f1 === 1 ? 'Pembeli pertama kali' : "1–{$f1} transaksi lunas",
                        'accent' => '#64748B',
                        'bg' => '#f1f5f9',
                        'text' => '#334155',
                    ],
                    'warm' => [
                        'label' => 'Warm ' . ($f1 + 1) . "–{$f2}x",
                        'short' => 'Warm',
                        'hint' => 'Sudah repeat order awal',
                        'accent' => '#2563EB',
                        'bg' => '#eff6ff',
                        'text' => '#1d4ed8',
                    ],
                    'loyal' => [
                        'label' => 'Loyal ' . ($f2 + 1) . "–{$f3}x",
                        'short' => 'Loyal',
                        'hint' => 'Pelanggan setia MIQA',
                        'accent' => '#061E3A',
                        'bg' => '#eef2f7',
                        'text' => '#061E3A',
                    ],
                    'champion' => [
                        'label' => "Champion >{$f3}x",
                        'short' => 'Champion',
                        'hint' => 'Super loyalis & advokat brand',
                        'accent' => '#D4AF37',
                        'bg' => '#fffbeb',
                        'text' => '#92400e',
                    ],
                ],
            ],
            'monetary' => [
                'title' => 'Monetary (Nominal Belanja)',
                'tab_label' => '💎 Monetary (Nominal Belanja)',
                'subtitle' => 'Total nominal LTV transaksi lunas',
                'buckets' => [
                    'silver' => [
                        'label' => "Silver < {$m1Str}",
                        'short' => 'Silver',
                        'hint' => "Total belanja di bawah {$m1Str}",
                        'accent' => '#64748B',
                        'bg' => '#f1f5f9',
                        'text' => '#334155',
                    ],
                    'gold' => [
                        'label' => "Gold {$m1Str} – {$m2Str}",
                        'short' => 'Gold',
                        'hint' => "{$m1Str} s.d. {$m2Str}",
                        'accent' => '#D97706',
                        'bg' => '#fffbeb',
                        'text' => '#b45309',
                    ],
                    'platinum' => [
                        'label' => "Platinum {$m2Str} – {$m3Str}",
                        'short' => 'Platinum',
                        'hint' => "> {$m2Str} s.d. {$m3Str}",
                        'accent' => '#2563EB',
                        'bg' => '#eff6ff',
                        'text' => '#1d4ed8',
                    ],
                    'diamond' => [
                        'label' => "Diamond > {$m3Str}",
                        'short' => 'Diamond',
                        'hint' => "Top spender di atas {$m3Str}",
                        'accent' => '#059669',
                        'bg' => '#ecfdf5',
                        'text' => '#047857',
                    ],
                ],
            ],
        ];
    }

    public static function classifyRecency(int $days, ?array $thresholds = null): string
    {
        $t = $thresholds ?? static::thresholds();

        if ($days <= $t['recency_active_max']) {
            return 'active';
        }
        if ($days <= $t['recency_occasional_max']) {
            return 'occasional';
        }
        if ($days <= $t['recency_passive_max']) {
            return 'passive';
        }

        return 'churn';
    }

    public static function classifyFrequency(int $orderCount, ?array $thresholds = null): string
    {
        $t = $thresholds ?? static::thresholds();

        if ($orderCount <= $t['frequency_new_max']) {
            return 'new';
        }
        if ($orderCount <= $t['frequency_warm_max']) {
            return 'warm';
        }
        if ($orderCount <= $t['frequency_loyal_max']) {
            return 'loyal';
        }

        return 'champion';
    }

    public static function classifyMonetary(float $totalLtv, ?array $thresholds = null): string
    {
        $t = $thresholds ?? static::thresholds();

        if ($totalLtv < $t['monetary_silver_max']) {
            return 'silver';
        }
        if ($totalLtv <= $t['monetary_gold_max']) {
            return 'gold';
        }
        if ($totalLtv <= $t['monetary_platinum_max']) {
            return 'platinum';
        }

        return 'diamond';
    }

    /**
     * Compute real-time RFM analysis from paid orders of eligible customers
     * (respecting PageDateRangePicker & anti-perebutan crm_pic_id scope).
     *
     * @return array{
     *     thresholds: array<string, int>,
     *     kpi: array{analyzed_count: int, loyal_champion_count: int, loyal_champion_pct: float, at_risk_count: int, at_risk_pct: float, avg_ltv: float, total_revenue: float},
     *     pillars: array<string, array<string, mixed>>,
     *     customers: list<array<string, mixed>>
     * }
     */
    public function analyze(?Carbon $start = null, ?Carbon $end = null): array
    {
        $thresholds = static::thresholds();
        $defs = static::pillarDefinitions($thresholds);
        $counts = [
            'recency' => array_fill_keys(array_keys($defs['recency']['buckets']), 0),
            'frequency' => array_fill_keys(array_keys($defs['frequency']['buckets']), 0),
            'monetary' => array_fill_keys(array_keys($defs['monetary']['buckets']), 0),
        ];

        $eligibleIds = MiqansCrmResource::customerBaseQuery(true)
            ->pluck('users.id')
            ->all();

        $rows = collect();
        if ($eligibleIds !== []) {
            $aggQuery = DB::table('orders')
                ->where('payment_status', 'paid')
                ->whereIn('user_id', $eligibleIds);

            if ($start) {
                $aggQuery->whereRaw('COALESCE(paid_at, created_at) >= ?', [$start->toDateTimeString()]);
            }
            if ($end) {
                $aggQuery->whereRaw('COALESCE(paid_at, created_at) <= ?', [$end->toDateTimeString()]);
            }

            $rows = $aggQuery
                ->selectRaw('user_id, COUNT(id) as order_count, COALESCE(SUM(grand_total), 0) as total_ltv, MAX(COALESCE(paid_at, created_at)) as last_paid_at')
                ->groupBy('user_id')
                ->get();
        }

        $userIds = $rows->pluck('user_id')->all();
        $with = Schema::hasColumn('users', 'crm_pic_id') ? ['crmPic'] : [];
        $users = $userIds !== []
            ? User::query()->with($with)->whereIn('id', $userIds)->get()->keyBy('id')
            : collect();

        $today = now()->startOfDay();
        $customers = [];
        $totalRevenue = 0.0;
        $loyalChampionCount = 0;
        $atRiskCount = 0;

        foreach ($rows as $row) {
            /** @var User|null $user */
            $user = $users->get($row->user_id);
            if (! $user) {
                continue;
            }

            $orderCount = (int) $row->order_count;
            $totalLtv = (float) $row->total_ltv;
            $lastPaidAt = $row->last_paid_at ? Carbon::parse($row->last_paid_at) : $user->created_at;
            $recencyDays = $lastPaidAt
                ? max(0, (int) $lastPaidAt->copy()->startOfDay()->diffInDays($today))
                : 999;

            $rKey = static::classifyRecency($recencyDays, $thresholds);
            $fKey = static::classifyFrequency($orderCount, $thresholds);
            $mKey = static::classifyMonetary($totalLtv, $thresholds);

            $counts['recency'][$rKey]++;
            $counts['frequency'][$fKey]++;
            $counts['monetary'][$mKey]++;

            if (in_array($fKey, ['loyal', 'champion'], true)) {
                $loyalChampionCount++;
            }
            if (in_array($rKey, ['passive', 'churn'], true)) {
                $atRiskCount++;
            }

            $totalRevenue += $totalLtv;

            $waUrl = filled($user->phone)
                ? PhoneNormalizer::whatsappUrl($user->phone, "Assalamu'alaikum {$user->name}, salam hangat dari Tim My MIQANS. Ada program & penawaran spesial yang cocok untuk Anda.")
                : null;

            $customers[] = [
                'id' => (int) $user->id,
                'nim' => $user->nim,
                'name' => (string) $user->name,
                'phone' => $user->phone,
                'email' => (string) $user->email,
                'pic_id' => $user->crm_pic_id ? (int) $user->crm_pic_id : null,
                'pic_name' => $user->crmPic?->name,
                'recency_days' => $recencyDays,
                'last_paid_at' => $lastPaidAt,
                'order_count' => $orderCount,
                'total_ltv' => $totalLtv,
                'recency_key' => $rKey,
                'recency_meta' => $defs['recency']['buckets'][$rKey],
                'frequency_key' => $fKey,
                'frequency_meta' => $defs['frequency']['buckets'][$fKey],
                'monetary_key' => $mKey,
                'monetary_meta' => $defs['monetary']['buckets'][$mKey],
                'detail_url' => MiqansCrmResource::getUrl('view', ['record' => $user]),
                'whatsapp_url' => $waUrl,
            ];
        }

        usort($customers, function (array $a, array $b): int {
            $cmp = $b['total_ltv'] <=> $a['total_ltv'];
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a['recency_days'] <=> $b['recency_days'];
        });

        $analyzedCount = count($customers);
        $avgLtv = $analyzedCount > 0 ? ($totalRevenue / $analyzedCount) : 0.0;
        $loyalChampionPct = $analyzedCount > 0 ? round(($loyalChampionCount / $analyzedCount) * 100, 1) : 0.0;
        $atRiskPct = $analyzedCount > 0 ? round(($atRiskCount / $analyzedCount) * 100, 1) : 0.0;

        $pillars = [];
        foreach ($defs as $pillarKey => $pillarInfo) {
            $bucketsOut = [];
            foreach ($pillarInfo['buckets'] as $bKey => $bMeta) {
                $cnt = $counts[$pillarKey][$bKey] ?? 0;
                $pct = $analyzedCount > 0 ? round(($cnt / $analyzedCount) * 100, 1) : 0.0;
                $bucketsOut[$bKey] = array_merge($bMeta, [
                    'key' => $bKey,
                    'count' => $cnt,
                    'percent' => $pct,
                ]);
            }

            $pillars[$pillarKey] = [
                'key' => $pillarKey,
                'title' => $pillarInfo['title'],
                'tab_label' => $pillarInfo['tab_label'],
                'subtitle' => $pillarInfo['subtitle'],
                'buckets' => $bucketsOut,
            ];
        }

        return [
            'thresholds' => $thresholds,
            'kpi' => [
                'analyzed_count' => $analyzedCount,
                'loyal_champion_count' => $loyalChampionCount,
                'loyal_champion_pct' => $loyalChampionPct,
                'at_risk_count' => $atRiskCount,
                'at_risk_pct' => $atRiskPct,
                'avg_ltv' => $avgLtv,
                'total_revenue' => $totalRevenue,
            ],
            'pillars' => $pillars,
            'customers' => $customers,
        ];
    }
}
