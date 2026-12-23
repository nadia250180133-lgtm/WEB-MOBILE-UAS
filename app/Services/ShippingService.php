<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShippingService
{
    protected string $apiKey;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = (string) config('services.rajaongkir.api_key', '');
        $this->baseUrl = rtrim((string) config('services.rajaongkir.base_url', 'https://api.rajaongkir.com/starter'), '/');
    }

    public function isConfigured(): bool
    {
        return trim($this->apiKey) !== '';
    }

    /**
     * Daftar kota Indonesia (dari RajaOngkir API jika key tersedia, atau referensi kota standar).
     */
    public function getCities(): array
    {
        if ($this->isConfigured()) {
            try {
                $response = Http::withHeaders(['key' => $this->apiKey])
                    ->timeout(12)
                    ->get($this->baseUrl . '/city');

                $results = $response->json('rajaongkir.results');
                if ($response->successful() && is_array($results) && count($results) > 0) {
                    return [
                        'source' => 'rajaongkir',
                        'cities' => array_map(fn ($c) => [
                            'city_id' => (string) $c['city_id'],
                            'city_name' => (string) $c['city_name'],
                            'type' => (string) ($c['type'] ?? ''),
                            'province' => (string) ($c['province'] ?? ''),
                            'postal_code' => (string) ($c['postal_code'] ?? ''),
                        ], $results),
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('RajaOngkir cities fallback: ' . $e->getMessage());
            }
        }

        return [
            'source' => 'reference',
            'cities' => [
                ['city_id' => '237', 'city_name' => 'Lhokseumawe', 'type' => 'Kota', 'province' => 'Nanggroe Aceh Darussalam', 'postal_code' => '24351'],
                ['city_id' => '20', 'city_name' => 'Banda Aceh', 'type' => 'Kota', 'province' => 'Nanggroe Aceh Darussalam', 'postal_code' => '23116'],
                ['city_id' => '278', 'city_name' => 'Medan', 'type' => 'Kota', 'province' => 'Sumatera Utara', 'postal_code' => '20111'],
                ['city_id' => '151', 'city_name' => 'Jakarta Barat', 'type' => 'Kota', 'province' => 'DKI Jakarta', 'postal_code' => '11220'],
                ['city_id' => '152', 'city_name' => 'Jakarta Pusat', 'type' => 'Kota', 'province' => 'DKI Jakarta', 'postal_code' => '10540'],
                ['city_id' => '153', 'city_name' => 'Jakarta Selatan', 'type' => 'Kota', 'province' => 'DKI Jakarta', 'postal_code' => '12230'],
                ['city_id' => '23', 'city_name' => 'Bandung', 'type' => 'Kota', 'province' => 'Jawa Barat', 'postal_code' => '40111'],
                ['city_id' => '399', 'city_name' => 'Semarang', 'type' => 'Kota', 'province' => 'Jawa Tengah', 'postal_code' => '50135'],
                ['city_id' => '501', 'city_name' => 'Yogyakarta', 'type' => 'Kota', 'province' => 'DI Yogyakarta', 'postal_code' => '55111'],
                ['city_id' => '444', 'city_name' => 'Surabaya', 'type' => 'Kota', 'province' => 'Jawa Timur', 'postal_code' => '60119'],
                ['city_id' => '114', 'city_name' => 'Denpasar', 'type' => 'Kota', 'province' => 'Bali', 'postal_code' => '80227'],
                ['city_id' => '254', 'city_name' => 'Makassar', 'type' => 'Kota', 'province' => 'Sulawesi Selatan', 'postal_code' => '90111'],
            ],
        ];
    }

    /**
     * Cek ongkos kirim (RajaOngkir /cost API jika key tersedia, atau kalkulasi tarif kurir standar).
     */
    public function calculateCost(string $originId, string $destinationId, int $weightGrams, string $courier): array
    {
        $courierLower = strtolower(trim($courier));
        $supportedRajaOngkir = in_array($courierLower, ['jne', 'pos', 'tiki'], true);

        if ($this->isConfigured() && $supportedRajaOngkir) {
            try {
                $response = Http::withHeaders(['key' => $this->apiKey])
                    ->asForm()
                    ->timeout(15)
                    ->post($this->baseUrl . '/cost', [
                        'origin' => $originId,
                        'destination' => $destinationId,
                        'weight' => max(100, $weightGrams),
                        'courier' => $courierLower,
                    ]);

                $results = $response->json('rajaongkir.results.0.costs');
                if ($response->successful() && is_array($results) && count($results) > 0) {
                    $services = [];
                    foreach ($results as $item) {
                        $costObj = $item['cost'][0] ?? [];
                        $services[] = [
                            'courier' => strtoupper($courierLower),
                            'service' => (string) ($item['service'] ?? 'REG'),
                            'description' => (string) ($item['description'] ?? ''),
                            'cost' => (float) ($costObj['value'] ?? 0),
                            'etd' => (string) ($costObj['etd'] ?? '2-3'),
                        ];
                    }
                    return [
                        'source' => 'rajaongkir',
                        'services' => $services,
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('RajaOngkir cost fallback: ' . $e->getMessage());
            }
        }

        // Kalkulasi tarif terstruktur berdasarkan berat & jarak ID kota
        $kg = max(1, (int) ceil($weightGrams / 1000));
        $distanceFactor = ($originId === $destinationId) ? 1.0 : 1.8;
        $baseByCourier = match ($courierLower) {
            'jne' => [
                ['service' => 'REG', 'description' => 'Layanan Reguler', 'base' => 14000, 'etd' => '2-3 Hari'],
                ['service' => 'YES', 'description' => 'Yakin Esok Sampai', 'base' => 26000, 'etd' => '1 Hari'],
            ],
            'jnt' => [
                ['service' => 'EZ', 'description' => 'Reguler J&T Express', 'base' => 13500, 'etd' => '2-3 Hari'],
                ['service' => 'SUPER', 'description' => 'J&T Super Express', 'base' => 24000, 'etd' => '1-2 Hari'],
            ],
            'sicepat' => [
                ['service' => 'REG', 'description' => 'SiCepat Reguler', 'base' => 13000, 'etd' => '2-3 Hari'],
                ['service' => 'BEST', 'description' => 'Besok Sampai Tujuan', 'base' => 25000, 'etd' => '1 Hari'],
            ],
            'pos' => [
                ['service' => 'Pos Reguler', 'description' => 'Pos Indonesia Reguler', 'base' => 12000, 'etd' => '3-4 Hari'],
                ['service' => 'Pos Nextday', 'description' => 'Pos Express Nextday', 'base' => 22000, 'etd' => '1-2 Hari'],
            ],
            'tiki' => [
                ['service' => 'REG', 'description' => 'TIKI Reguler', 'base' => 14500, 'etd' => '2-4 Hari'],
                ['service' => 'ONS', 'description' => 'Over Night Service', 'base' => 27000, 'etd' => '1 Hari'],
            ],
            default => [
                ['service' => 'REG', 'description' => 'Layanan Reguler', 'base' => 15000, 'etd' => '2-3 Hari'],
            ],
        };

        $services = array_map(fn ($s) => [
            'courier' => strtoupper($courierLower),
            'service' => $s['service'],
            'description' => $s['description'],
            'cost' => (float) (round(($s['base'] * $distanceFactor * $kg) / 500) * 500),
            'etd' => $s['etd'],
        ], $baseByCourier);

        return [
            'source' => 'calculated',
            'services' => $services,
        ];
    }
}
