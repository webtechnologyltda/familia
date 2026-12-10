<?php

namespace App\Support\Campistas;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class FamilyAddressMap
{
    public static function embedUrl(array $address): ?string
    {
        $cep = self::normalizeCep($address['cep'] ?? null);
        $street = self::normalize($address['rua'] ?? null);
        $city = self::normalize($address['cidade'] ?? null);
        $state = self::normalize($address['estado'] ?? null);

        if ($cep === null || $street === '' || $city === '' || $state === '') {
            return null;
        }

        // Send only the public postal code. Compare the saved street and locality locally.
        foreach (['awesomeapi', 'brasilapi'] as $provider) {
            $result = self::lookup($provider, $cep);
            if (self::normalizeCep($result['cep'] ?? null) === $cep
                && self::normalize($result['street'] ?? null) === $street
                && self::normalize($result['city'] ?? null) === $city
                && self::normalize($result['state'] ?? null) === $state) {
                return self::openStreetMapUrl($result['latitude'], $result['longitude']);
            }
        }

        return null;
    }

    private static function openStreetMapUrl(float $latitude, float $longitude): string
    {
        $latitudeOffset = 0.003;
        $longitudeOffset = $latitudeOffset / cos(deg2rad($latitude));

        return 'https://www.openstreetmap.org/export/embed.html?'.http_build_query([
            'bbox' => implode(',', [
                $longitude - $longitudeOffset,
                $latitude - $latitudeOffset,
                $longitude + $longitudeOffset,
                $latitude + $latitudeOffset,
            ]),
            'layer' => 'mapnik',
            'marker' => $latitude.','.$longitude,
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    private static function lookup(string $provider, string $cep): array
    {
        $key = "family-address-map:{$provider}:{$cep}";
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $primary = $provider === 'awesomeapi';
        $url = $primary
            ? 'https://cep.awesomeapi.com.br/json/'.$cep
            : 'https://brasilapi.com.br/api/cep/v2/'.$cep;

        try {
            $response = Http::acceptJson()->withoutRedirecting()
                ->connectTimeout(1)->timeout(2)
                ->get($url);
        } catch (ConnectionException) {
            Cache::put($key, [], now()->addMinute());

            return [];
        }

        $result = $response->successful() ? $response->json() : null;
        $data = [];
        if (is_array($result)) {
            $latitude = $primary ? ($result['lat'] ?? null) : data_get($result, 'location.coordinates.latitude');
            $longitude = $primary ? ($result['lng'] ?? null) : data_get($result, 'location.coordinates.longitude');

            if (is_numeric($latitude) && is_numeric($longitude)
                && is_finite((float) $latitude) && is_finite((float) $longitude)
                && $latitude >= -35 && $latitude <= 6 && $longitude >= -75 && $longitude <= -25) {
                $data = [
                    'cep' => $result['cep'] ?? null,
                    'street' => $result[$primary ? 'address' : 'street'] ?? null,
                    'city' => $result['city'] ?? null,
                    'state' => $result['state'] ?? null,
                    'latitude' => (float) $latitude,
                    'longitude' => (float) $longitude,
                ];
            }
        }

        Cache::put($key, $data, $data === [] ? now()->addMinute() : now()->addDay());

        return $data;
    }

    private static function normalizeCep(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/\A[0-9]{5}-?[0-9]{3}\z/', trim($value))) {
            return null;
        }

        return str_replace('-', '', trim($value));
    }

    private static function normalize(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value))));
    }
}
