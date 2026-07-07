<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GeocodingService
{
    public function reverseGeocode(float $latitude, float $longitude): ?string
    {
        $key = config('services.google.maps_api_key');

        if (empty($key)) {
            return null;
        }

        $response = Http::timeout(10)->get(
            'https://maps.googleapis.com/maps/api/geocode/json',
            [
                'latlng' => "{$latitude},{$longitude}",
                'key' => $key,
            ],
        );

        if (! $response->successful()) {
            return null;
        }

        $results = $response->json('results');

        if (! is_array($results) || $results === []) {
            return null;
        }

        $address = $results[0]['formatted_address'] ?? null;

        return is_string($address) && $address !== '' ? $address : null;
    }
}
