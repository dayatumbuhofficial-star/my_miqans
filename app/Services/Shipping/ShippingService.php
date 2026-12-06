<?php

namespace App\Services\Shipping;

use App\Services\SiteSettingService;
use Illuminate\Support\Facades\Http;
use Throwable;

class ShippingService
{
    public function __construct(
        protected SiteSettingService $settings
    ) {}

    /**
     * Supported shipping providers.
     *
     * @return array<string, string>
     */
    public static function availableProviders(): array
    {
        return [
            'fallback' => 'Kalkulator Berat & Zona Lokal (Tanpa API Key)',
            'rajaongkir' => 'RajaOngkir API',
            'biteship' => 'Biteship API',
            'kiriminaja' => 'KiriminAja API',
            'komship' => 'Komship API',
            'instant' => 'Kurir Instan / Same Day (GoSend / GrabExpress / Lalamove)',
        ];
    }

    /**
     * Complete catalog of Indonesian couriers (Reguler/Ekonomi, Kargo, Instan/Same Day).
     *
     * @return array<string, array{code: string, name: string, category: string, label: string, eta: string, base_per_kg: int, min_cost?: int, instant?: bool}>
     */
    public static function availableCouriers(): array
    {
        return [
            // Reguler / Ekonomi
            'jne' => ['code' => 'JNE REG', 'name' => 'JNE', 'category' => 'Reguler/Ekonomi', 'label' => 'JNE REG (2-3 Hari)', 'eta' => '2-3 Hari', 'base_per_kg' => 15000],
            'jnt' => ['code' => 'J&T Express', 'name' => 'J&T Express', 'category' => 'Reguler/Ekonomi', 'label' => 'J&T Express (2-3 Hari)', 'eta' => '2-3 Hari', 'base_per_kg' => 18000],
            'sicepat' => ['code' => 'SiCepat REG', 'name' => 'SiCepat', 'category' => 'Reguler/Ekonomi', 'label' => 'SiCepat REG (2-3 Hari)', 'eta' => '2-3 Hari', 'base_per_kg' => 16000],
            'anteraja' => ['code' => 'AnterAja', 'name' => 'AnterAja', 'category' => 'Reguler/Ekonomi', 'label' => 'AnterAja Reguler (2-4 Hari)', 'eta' => '2-4 Hari', 'base_per_kg' => 14000],
            'pos' => ['code' => 'Pos Indonesia', 'name' => 'Pos Indonesia', 'category' => 'Reguler/Ekonomi', 'label' => 'Pos Indonesia Reguler (3-5 Hari)', 'eta' => '3-5 Hari', 'base_per_kg' => 13000],
            'tiki' => ['code' => 'TIKI REG', 'name' => 'TIKI', 'category' => 'Reguler/Ekonomi', 'label' => 'TIKI REG (2-4 Hari)', 'eta' => '2-4 Hari', 'base_per_kg' => 15000],
            'ninja' => ['code' => 'Ninja Xpress', 'name' => 'Ninja Xpress', 'category' => 'Reguler/Ekonomi', 'label' => 'Ninja Xpress (2-4 Hari)', 'eta' => '2-4 Hari', 'base_per_kg' => 14500],
            'lion' => ['code' => 'Lion Parcel', 'name' => 'Lion Parcel', 'category' => 'Reguler/Ekonomi', 'label' => 'Lion Parcel REGPACK (2-4 Hari)', 'eta' => '2-4 Hari', 'base_per_kg' => 14000],
            'idx' => ['code' => 'ID Express', 'name' => 'ID Express', 'category' => 'Reguler/Ekonomi', 'label' => 'ID Express Reguler (2-4 Hari)', 'eta' => '2-4 Hari', 'base_per_kg' => 14000],
            'wahana' => ['code' => 'Wahana', 'name' => 'Wahana', 'category' => 'Reguler/Ekonomi', 'label' => 'Wahana Ekonomis (3-6 Hari)', 'eta' => '3-6 Hari', 'base_per_kg' => 10000],
            'sap' => ['code' => 'SAP Express', 'name' => 'SAP Express', 'category' => 'Reguler/Ekonomi', 'label' => 'SAP Express Reguler (2-4 Hari)', 'eta' => '2-4 Hari', 'base_per_kg' => 13500],
            'spx' => ['code' => 'SPX Express', 'name' => 'SPX Express', 'category' => 'Reguler/Ekonomi', 'label' => 'SPX Express Standard (2-4 Hari)', 'eta' => '2-4 Hari', 'base_per_kg' => 13000],

            // Kargo
            'jtr' => ['code' => 'JNE Trucking (JTR)', 'name' => 'JNE Trucking (JTR)', 'category' => 'Kargo', 'label' => 'JNE Trucking (JTR) (4-7 Hari)', 'eta' => '4-7 Hari', 'base_per_kg' => 8000, 'min_cost' => 25000],
            'sicepat_gokil' => ['code' => 'SiCepat Gokil', 'name' => 'SiCepat Gokil', 'category' => 'Kargo', 'label' => 'SiCepat Gokil Kargo (4-7 Hari)', 'eta' => '4-7 Hari', 'base_per_kg' => 8500, 'min_cost' => 25000],
            'jnt_cargo' => ['code' => 'J&T Cargo', 'name' => 'J&T Cargo', 'category' => 'Kargo', 'label' => 'J&T Cargo (4-7 Hari)', 'eta' => '4-7 Hari', 'base_per_kg' => 8500, 'min_cost' => 25000],

            // Instan / Same Day
            'gosend' => ['code' => 'GoSend', 'name' => 'GoSend', 'category' => 'Instan / Same Day', 'label' => 'GoSend Instant / Same Day (3-6 Jam)', 'eta' => '3-6 Jam', 'base_per_kg' => 25000, 'instant' => true],
            'grabexpress' => ['code' => 'GrabExpress', 'name' => 'GrabExpress', 'category' => 'Instan / Same Day', 'label' => 'GrabExpress Instant / Same Day (3-6 Jam)', 'eta' => '3-6 Jam', 'base_per_kg' => 25000, 'instant' => true],
            'lalamove' => ['code' => 'Lalamove', 'name' => 'Lalamove', 'category' => 'Instan / Same Day', 'label' => 'Lalamove Instant (2-5 Jam)', 'eta' => '2-5 Jam', 'base_per_kg' => 28000, 'instant' => true],
            'paxel' => ['code' => 'Paxel', 'name' => 'Paxel', 'category' => 'Instan / Same Day', 'label' => 'Paxel Same Day (Hari Ini / 1 Hari)', 'eta' => 'Same Day / 1 Hari', 'base_per_kg' => 20000, 'instant' => true],
        ];
    }

    /**
     * Default active courier keys.
     *
     * @return list<string>
     */
    public static function defaultEnabledCouriers(): array
    {
        return ['jne', 'jnt', 'sicepat', 'anteraja'];
    }

    /**
     * Courier options formatted for Admin CheckboxList [key => "Name (Category)"].
     *
     * @return array<string, string>
     */
    public static function courierChecklistOptions(): array
    {
        $options = [];
        foreach (self::availableCouriers() as $key => $meta) {
            $options[$key] = "{$meta['name']} ({$meta['category']})";
        }

        return $options;
    }

    /**
     * Resolve currently enabled courier keys from settings.
     *
     * @return list<string>
     */
    public function enabledCourierKeys(): array
    {
        $configured = $this->settings->array('shipping_enabled_couriers', self::defaultEnabledCouriers());
        $validKeys = array_keys(self::availableCouriers());
        $filtered = array_values(array_intersect(array_map('strval', $configured), $validKeys));

        return $filtered !== [] ? $filtered : self::defaultEnabledCouriers();
    }

    /**
     * Supported Indonesian shipping destination zones/cities.
     *
     * @return array<string, array{label: string, zone_multiplier: float, rajaongkir_city_id: string, postal_code: string}>
     */
    public static function destinationOptions(): array
    {
        return [
            'bandung' => [
                'label' => 'Bandung / Jawa Barat',
                'zone_multiplier' => 1.0,
                'rajaongkir_city_id' => '23',
                'postal_code' => '40111',
            ],
            'jakarta' => [
                'label' => 'DKI Jakarta / Jabodetabek',
                'zone_multiplier' => 1.0,
                'rajaongkir_city_id' => '152',
                'postal_code' => '10110',
            ],
            'semarang' => [
                'label' => 'Semarang / Jawa Tengah & DIY',
                'zone_multiplier' => 1.25,
                'rajaongkir_city_id' => '399',
                'postal_code' => '50132',
            ],
            'surabaya' => [
                'label' => 'Surabaya / Jawa Timur',
                'zone_multiplier' => 1.4,
                'rajaongkir_city_id' => '444',
                'postal_code' => '60111',
            ],
            'sumatera' => [
                'label' => 'Sumatera (Medan, Palembang, Pekanbaru, dll.)',
                'zone_multiplier' => 1.8,
                'rajaongkir_city_id' => '278',
                'postal_code' => '20111',
            ],
            'kalimantan_sulawesi' => [
                'label' => 'Kalimantan / Sulawesi / Bali / Nusa Tenggara',
                'zone_multiplier' => 2.2,
                'rajaongkir_city_id' => '254',
                'postal_code' => '90111',
            ],
            'papua_maluku' => [
                'label' => 'Maluku & Papua',
                'zone_multiplier' => 3.0,
                'rajaongkir_city_id' => '157',
                'postal_code' => '99111',
            ],
        ];
    }

    /**
     * Calculate courier rates for the given total weight in grams and destination key.
     * Uses real-time RajaOngkir / Biteship API if API key is configured; otherwise falls back to weight+zone rates.
     *
     * @return array<string, array{code: string, label: string, eta: string, cost: float, weight_kg: int, source: string}>
     */
    public function calculateRates(int $totalWeightGrams, ?string $destinationKey = 'bandung'): array
    {
        $weightGrams = max(1, $totalWeightGrams);
        $weightKg = (int) max(1, ceil($weightGrams / 1000));
        $destKey = $destinationKey && isset(self::destinationOptions()[$destinationKey])
            ? $destinationKey
            : 'bandung';

        $provider = (string) $this->settings->get('shipping_provider', 'fallback');
        $apiKey = (string) $this->settings->get('shipping_api_key', '');
        $enabledKeys = $this->enabledCourierKeys();

        if (filled($apiKey) && in_array($provider, ['rajaongkir', 'biteship', 'kiriminaja', 'komship'], true)) {
            $liveRates = $this->fetchLiveProviderRates($provider, $apiKey, $weightGrams, $destKey, $weightKg, $enabledKeys);
            if (! empty($liveRates)) {
                return $liveRates;
            }
        }

        return $this->calculateFallbackRates($weightKg, $destKey, $enabledKeys, $provider);
    }

    /**
     * Resolve exact shipping cost for a chosen courier code, weight in grams, and destination.
     */
    public function resolveCourierCost(string $courierCode, int $totalWeightGrams, ?string $destinationKey = 'bandung'): float
    {
        $rates = $this->calculateRates($totalWeightGrams, $destinationKey);

        if (isset($rates[$courierCode])) {
            return (float) $rates[$courierCode]['cost'];
        }

        $first = reset($rates);

        return is_array($first) ? (float) $first['cost'] : 0.0;
    }

    /**
     * Precompute courier rates across all destinations for instant frontend switching.
     *
     * @return array<string, array<string, array{code: string, label: string, eta: string, cost: float, weight_kg: int, source: string}>>
     */
    public function ratesMatrix(int $totalWeightGrams): array
    {
        $matrix = [];

        foreach (array_keys(self::destinationOptions()) as $destKey) {
            $matrix[$destKey] = $this->calculateRates($totalWeightGrams, $destKey);
        }

        return $matrix;
    }

    /**
     * Localhost / fallback weight + zone rate calculator.
     *
     * @return array<string, array{code: string, label: string, eta: string, cost: float, weight_kg: int, source: string}>
     */
    protected function calculateFallbackRates(int $weightKg, string $destKey, array $enabledKeys = [], string $provider = 'fallback'): array
    {
        $destinations = self::destinationOptions();
        $multiplier = (float) ($destinations[$destKey]['zone_multiplier'] ?? 1.0);
        $catalog = self::availableCouriers();

        if ($enabledKeys === []) {
            $enabledKeys = $this->enabledCourierKeys();
        }

        // If provider is explicitly 'instant' and user has instant couriers checked, prioritize them; otherwise use all enabled couriers
        if ($provider === 'instant') {
            $instantEnabled = array_values(array_filter(
                $enabledKeys,
                fn (string $key): bool => (bool) ($catalog[$key]['instant'] ?? false)
            ));
            if ($instantEnabled !== []) {
                $enabledKeys = $instantEnabled;
            }
        }

        $rates = [];

        foreach ($enabledKeys as $key) {
            if (! isset($catalog[$key])) {
                continue;
            }

            $meta = $catalog[$key];
            $rawCost = (float) $meta['base_per_kg'] * $multiplier * $weightKg;
            if (isset($meta['min_cost'])) {
                $rawCost = max((float) $meta['min_cost'], $rawCost);
            }
            $cost = $rawCost > 0 ? round($rawCost / 500) * 500 : 0.0;

            $code = $meta['code'];
            $rates[$code] = [
                'code' => $code,
                'label' => $meta['label'],
                'eta' => $meta['eta'],
                'cost' => (float) $cost,
                'weight_kg' => $weightKg,
                'source' => $provider === 'instant' ? 'instant' : 'fallback',
            ];
        }

        $rates['Pickup MIQA'] = [
            'code' => 'Pickup MIQA',
            'label' => 'Ambil di Sekretariat MIQA (Gratis Ongkir)',
            'eta' => 'Ambil Sendiri',
            'cost' => 0.0,
            'weight_kg' => $weightKg,
            'source' => 'fallback',
        ];

        return $rates;
    }

    /**
     * Attempt live rate retrieval from RajaOngkir or Biteship when API key is configured.
     *
     * @param  list<string>  $enabledKeys
     * @return array<string, array{code: string, label: string, eta: string, cost: float, weight_kg: int, source: string}>
     */
    protected function fetchLiveProviderRates(
        string $provider,
        string $apiKey,
        int $weightGrams,
        string $destKey,
        int $weightKg,
        array $enabledKeys = []
    ): array {
        $destMeta = self::destinationOptions()[$destKey] ?? null;
        if (! $destMeta) {
            return [];
        }

        try {
            if ($provider === 'biteship') {
                $originPostal = (int) $this->settings->get('shipping_origin_postal_code', '40111');
                $response = Http::timeout(5)
                    ->withHeaders([
                        'Authorization' => $apiKey,
                        'Content-Type' => 'application/json',
                    ])
                    ->post('https://api.biteship.com/v1/rates/couriers', [
                        'origin_postal_code' => $originPostal,
                        'destination_postal_code' => (int) $destMeta['postal_code'],
                        'couriers' => 'jne,jnt,sicepat,anteraja',
                        'items' => [
                            [
                                'name' => 'Produk Fisik MIQANS',
                                'value' => 150000,
                                'weight' => $weightGrams,
                                'quantity' => 1,
                            ],
                        ],
                    ]);

                if ($response->successful() && is_array($response->json('pricing'))) {
                    $rates = [];
                    foreach ($response->json('pricing') as $row) {
                        $code = strtoupper((string) ($row['courier_name'] ?? 'KURIR')) . ' ' . strtoupper((string) ($row['courier_service_name'] ?? 'REG'));
                        $rates[$code] = [
                            'code' => $code,
                            'label' => $code . ' (' . ($row['duration'] ?? '2-4 Hari') . ')',
                            'eta' => (string) ($row['duration'] ?? '2-4 Hari'),
                            'cost' => (float) ($row['price'] ?? 0),
                            'weight_kg' => $weightKg,
                            'source' => 'biteship',
                        ];
                    }

                    if (! empty($rates)) {
                        $rates['Pickup MIQA'] = [
                            'code' => 'Pickup MIQA',
                            'label' => 'Ambil di Sekretariat MIQA (Gratis Ongkir)',
                            'eta' => 'Ambil Sendiri',
                            'cost' => 0.0,
                            'weight_kg' => $weightKg,
                            'source' => 'biteship',
                        ];

                        return $rates;
                    }
                }
            }

            if ($provider === 'rajaongkir') {
                $originCityId = (string) $this->settings->get('shipping_origin_city_id', '23');
                $response = Http::timeout(5)
                    ->asForm()
                    ->withHeaders(['key' => $apiKey])
                    ->post('https://api.rajaongkir.com/starter/cost', [
                        'origin' => $originCityId,
                        'destination' => $destMeta['rajaongkir_city_id'],
                        'weight' => $weightGrams,
                        'courier' => 'jne',
                    ]);

                if ($response->successful() && is_array($response->json('rajaongkir.results.0.costs'))) {
                    $rates = [];
                    foreach ($response->json('rajaongkir.results.0.costs') as $costRow) {
                        $service = (string) ($costRow['service'] ?? 'REG');
                        $val = (float) ($costRow['cost'][0]['value'] ?? 0);
                        $etd = (string) ($costRow['cost'][0]['etd'] ?? '2-3');
                        $code = 'JNE ' . $service;
                        $rates[$code] = [
                            'code' => $code,
                            'label' => "{$code} ({$etd} Hari)",
                            'eta' => "{$etd} Hari",
                            'cost' => $val,
                            'weight_kg' => $weightKg,
                            'source' => 'rajaongkir',
                        ];
                    }

                    if (! empty($rates)) {
                        $rates['Pickup MIQA'] = [
                            'code' => 'Pickup MIQA',
                            'label' => 'Ambil di Sekretariat MIQA (Gratis Ongkir)',
                            'eta' => 'Ambil Sendiri',
                            'cost' => 0.0,
                            'weight_kg' => $weightKg,
                            'source' => 'rajaongkir',
                        ];

                        return $rates;
                    }
                }
            }
        } catch (Throwable) {
            // Gracefully fall back to local weight+zone calculator
        }

        return [];
    }
}
