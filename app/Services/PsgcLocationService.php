<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PsgcLocationService
{
    private const BASE_URL = 'https://psgc.cloud/api';

    /**
     * @return list<array{code: string, name: string}>
     */
    public function provinces(): array
    {
        return Cache::remember('psgc.v2.provinces', now()->addDay(), function () {
            return $this->fetchItems('/provinces');
        });
    }

    /**
     * @return list<array{code: string, name: string, type?: string|null}>
     */
    public function citiesAndMunicipalities(string $provinceCode): array
    {
        $cacheKey = "psgc.v2.province.{$provinceCode}.places";

        return Cache::remember($cacheKey, now()->addDay(), function () use ($provinceCode) {
            return array_map(
                fn (array $item): array => $this->normalizePlace($item),
                $this->fetchItems("/provinces/{$provinceCode}/cities-municipalities"),
            );
        });
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function barangays(string $placeCode, ?string $placeType = null): array
    {
        if ($placeType !== null && $placeType !== '') {
            return $this->fetchBarangaysForType($placeCode, $placeType);
        }

        $municipalityBarangays = $this->fetchBarangaysForType($placeCode, 'Municipality');
        if ($municipalityBarangays !== []) {
            return $municipalityBarangays;
        }

        return $this->fetchBarangaysForType($placeCode, 'City');
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    private function fetchBarangaysForType(string $placeCode, string $placeType): array
    {
        $segment = $this->placeTypeSegment($placeType);
        $cacheKey = "psgc.v2.{$segment}.{$placeCode}.barangays";

        return Cache::remember($cacheKey, now()->addDay(), function () use ($segment, $placeCode) {
            return $this->fetchItems("/{$segment}/{$placeCode}/barangays");
        });
    }

    /**
     * @param  array<string, mixed>  $place
     * @return array<string, mixed>
     */
    private function normalizePlace(array $place): array
    {
        if (isset($place['type'])) {
            $place['type'] = $this->normalizePlaceTypeLabel((string) $place['type']);
        }

        return $place;
    }

    private function normalizePlaceTypeLabel(string $placeType): string
    {
        return match (strtolower(trim($placeType))) {
            'city' => 'City',
            'mun', 'municipality' => 'Municipality',
            default => 'Municipality',
        };
    }

    private function placeTypeSegment(string $placeType): string
    {
        return strtolower(trim($placeType)) === 'city' ? 'cities' : 'municipalities';
    }

    /**
     * @return list<array{code: string, name: string, type?: string|null}>
     */
    public function search(string $query, int $limit = 25): array
    {
        $needle = mb_strtolower(trim($query));
        if ($needle === '') {
            return [];
        }

        $results = [];

        foreach ($this->provinces() as $province) {
            if (str_contains(mb_strtolower($province['name']), $needle)) {
                $results[] = [
                    'code' => $province['code'],
                    'name' => $province['name'],
                    'type' => 'Province',
                    'label' => $province['name'],
                ];
            }

            if (count($results) >= $limit) {
                return $results;
            }
        }

        foreach ($this->provinces() as $province) {
            foreach ($this->citiesAndMunicipalities($province['code']) as $place) {
                if (! str_contains(mb_strtolower($place['name']), $needle)) {
                    continue;
                }

                $results[] = [
                    'code' => $place['code'],
                    'name' => $place['name'],
                    'type' => $place['type'] ?? 'Municipality',
                    'province_code' => $province['code'],
                    'province_name' => $province['name'],
                    'label' => "{$place['name']}, {$province['name']}",
                ];

                if (count($results) >= $limit) {
                    return $results;
                }
            }
        }

        return $results;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchItems(string $path): array
    {
        $response = Http::timeout(20)->acceptJson()->get(self::BASE_URL.$path);

        if (! $response->successful()) {
            throw new RuntimeException("Unable to load Philippine locations from PSGC ({$response->status()}).");
        }

        $items = $response->json();

        if (! is_array($items)) {
            return [];
        }

        return array_values(array_map(
            static fn (array $item): array => $item,
            array_filter($items, static fn ($item): bool => is_array($item)),
        ));
    }
}
