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

        if (filled($apiKey) && in_array($provider, ['rajaongkir', 'biteship'], true)) {
            $liveRates = $this->fetchLiveProviderRates($provider, $apiKey, $weightGrams, $destKey, $weightKg);
            if (! empty($liveRates)) {
                return $liveRates;
            }
        }

        return $this->calculateFallbackRates($weightKg, $destKey);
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
    protected function calculateFallbackRates(int $weightKg, string $destKey): array
    {
        $destinations = self::destinationOptions();
        $multiplier = (float) ($destinations[$destKey]['zone_multiplier'] ?? 1.0);

        $baseCouriers = [
            'JNE REG' => ['label' => 'JNE REG (2-3 Hari)', 'eta' => '2-3 Hari', 'base_per_kg' => 15000],
            'J&T Express' => ['label' => 'J&T Express (2-3 Hari)', 'eta' => '2-3 Hari', 'base_per_kg' => 18000],
            'SiCepat REG' => ['label' => 'SiCepat REG (2-3 Hari)', 'eta' => '2-3 Hari', 'base_per_kg' => 16000],
            'AnterAja' => ['label' => 'AnterAja Reguler (2-4 Hari)', 'eta' => '2-4 Hari', 'base_per_kg' => 14000],
            'Pickup MIQA' => ['label' => 'Ambil di Sekretariat MIQA (Gratis Ongkir)', 'eta' => 'Ambil Sendiri', 'base_per_kg' => 0],
        ];

        $rates = [];

        foreach ($baseCouriers as $code => $meta) {
            $rawCost = (float) $meta['base_per_kg'] * $multiplier * $weightKg;
            $cost = $rawCost > 0 ? round($rawCost / 500) * 500 : 0.0;

            $rates[$code] = [
                'code' => $code,
                'label' => $meta['label'],
                'eta' => $meta['eta'],
                'cost' => (float) $cost,
                'weight_kg' => $weightKg,
                'source' => 'fallback',
            ];
        }

        return $rates;
    }

    /**
     * Attempt live rate retrieval from RajaOngkir or Biteship when API key is configured.
     *
     * @return array<string, array{code: string, label: string, eta: string, cost: float, weight_kg: int, source: string}>
     */
    protected function fetchLiveProviderRates(
        string $provider,
        string $apiKey,
        int $weightGrams,
        string $destKey,
        int $weightKg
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
