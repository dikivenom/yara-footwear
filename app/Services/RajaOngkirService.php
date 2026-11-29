<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RajaOngkirService
{
    protected ?string $apiKey;
   protected string $baseUrl;



    public function __construct()
    {
        $this->apiKey = config('services.rajaongkir.api_key');
         $this->baseUrl = config('services.rajaongkir.base_url');
    }

    public function getProvinces(): array
    {
        if (!$this->apiKey) {
            return [];
        }

        return Cache::remember('rajaongkir.provinces', 86400, function () {
            $response = Http::withHeaders([
                'Key' => $this->apiKey,
            ])->get("{$this->baseUrl}/destination/province");

            return $response->json('data', []);
        });
    }

    public function getCities(string $provinceId): array
    {
        if (!$this->apiKey) {
            return [];
        }

        return Cache::remember(
            "rajaongkir.cities.{$provinceId}",
            86400,
            function () use ($provinceId) {
                $response = Http::withHeaders([
                    'Key' => $this->apiKey,
                ])->get(
                    "{$this->baseUrl}/destination/city/{$provinceId}"
                );

                return $response->json('data', []);
            }
        );
    }

    /**
     * Cari data wilayah berdasarkan kode pos.
     */
    public function searchByPostalCode(string $postalCode): ?array
    {
        if (!$this->apiKey) {
            return null;
        }

        $postalCode = trim($postalCode);

        $cacheKey = "rajaongkir.search.{$postalCode}";

        return Cache::remember(
            $cacheKey,
            86400,
            function () use ($postalCode) {
                $response = Http::withHeaders([
                    'Key' => $this->apiKey,
                ])->get(
                    "{$this->baseUrl}/destination/domestic-destination",
                    [
                        'search' => $postalCode,
                    ]
                );

                $results = $response->json('data', []);

                $match = collect($results)->first(
                    fn ($item) =>
                        ($item['zip_code'] ?? null) === $postalCode
                );

                if (!$match) {
                    return null;
                }

                return [
                    'destination_id'   => $match['id'] ?? null,
                    'province_name'    => $match['province_name'] ?? null,
                    'city_name'        => $match['city_name'] ?? null,
                    'district_name'    => $match['district_name'] ?? null,
                    'subdistrict_name' => $match['subdistrict_name'] ?? null,
                    'zip_code'         => $match['zip_code'] ?? null,
                ];
            }
        );
    }
public function findCityById(int $cityId): ?array
{
    foreach ($this->getProvinces() as $province) {
        $cities = $this->getCities((string) $province['id']);

        $city = collect($cities)->first(
            fn ($item) => (int) ($item['id'] ?? 0) === $cityId
        );

        if ($city) {
            return [
                'province' => $province,
                'city' => $city,
            ];
        }
    }

    return null;
}
    /**
     * Cari provinsi berdasarkan nama.
     */
    public function findProvinceByName(string $provinceName): ?array
    {
        return collect($this->getProvinces())->first(
            fn ($province) =>
                strcasecmp(
                    trim($province['name'] ?? ''),
                    trim($provinceName)
                ) === 0
        );
    }

    /**
     * Cari kota berdasarkan ID provinsi dan nama kota.
     */
    public function findCityByName(
        string $provinceId,
        string $cityName
    ): ?array {
        return collect($this->getCities($provinceId))->first(
            fn ($city) =>
                strcasecmp(
                    trim($city['name'] ?? ''),
                    trim($cityName)
                ) === 0
        );
    }

    public function calculateShipping(
        string $origin,
        string $destination,
        int $weight,
        string $courier
    ): array {
        if (!$this->apiKey) {
            return [];
        }

        $cacheKey = "rajaongkir.shipping.{$origin}.{$destination}.{$weight}.{$courier}";

        return Cache::remember(
            $cacheKey,
            3600,
            function () use (
                $origin,
                $destination,
                $weight,
                $courier
            ) {
                $response = Http::withHeaders([
                    'Key' => $this->apiKey,
                ])
                    ->asForm()
                    ->post(
                        "{$this->baseUrl}/calculate/domestic-cost",
                        [
                            'origin'      => $origin,
                            'destination' => $destination,
                            'weight'      => $weight,
                            'courier'     => $courier,
                        ]
                    );

                $costs = $response->json('data', []);

                return collect($costs)
                    ->map(fn ($cost) => [
                        'service'     => $cost['service'] ?? '-',
                        'description' => $cost['description'] ?? '-',
                        'etd'         => $cost['etd'] ?? '-',
                        'cost'        => $cost['cost'] ?? 0,
                    ])
                    ->toArray();
            }
        );
    }
}