<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RajaOngkirService
{
    protected ?string $apiKey;
    protected string $baseUrl = 'https://rajaongkir.komerce.id/api/v1';

    public function __construct()
    {
        $this->apiKey = config('services.rajaongkir.api_key');
    }

    public function getProvinces(): array
    {
        if (!$this->apiKey) return [];

        return Cache::remember('rajaongkir.provinces', 86400, function () {
            $response = Http::withHeaders(['Key' => $this->apiKey])
                ->get("{$this->baseUrl}/destination/province");

            return $response->json('data', []);
        });
    }

    public function getCities(string $provinceId): array
    {
        if (!$this->apiKey) return [];

        return Cache::remember("rajaongkir.cities.{$provinceId}", 86400, function () use ($provinceId) {
            $response = Http::withHeaders(['Key' => $this->apiKey])
                ->get("{$this->baseUrl}/destination/city/{$provinceId}");

            return $response->json('data', []);
        });
    }

    public function calculateShipping(string $origin, string $destination, int $weight, string $courier): array
    {
        if (!$this->apiKey) return [];

        $cacheKey = "rajaongkir.shipping.{$origin}.{$destination}.{$weight}.{$courier}";

        return Cache::remember($cacheKey, 3600, function () use ($origin, $destination, $weight, $courier) {
            $response = Http::withHeaders(['Key' => $this->apiKey])
                ->asForm()
                ->post("{$this->baseUrl}/calculate/domestic-cost", [
                    'origin'      => $origin,
                    'destination' => $destination,
                    'weight'      => $weight,
                    'courier'     => $courier,
                ]);

            $costs = $response->json('data', []);

            return collect($costs)->map(fn($cost) => [
                'service'     => $cost['service'] ?? '-',
                'description' => $cost['description'] ?? '-',
                'etd'         => $cost['etd'] ?? '-',
                'cost'        => $cost['cost'] ?? 0,
            ])->toArray();
        });
    }
}