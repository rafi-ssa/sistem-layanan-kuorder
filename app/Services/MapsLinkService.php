<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MapsLinkService
{
    private const ALLOWED_HOSTS = [
        'maps.app.goo.gl',
        'goo.gl',
        'maps.google.com',
        'google.com',
        'www.google.com',
        'maps.google.co.id',
        'www.google.co.id',
    ];

    private const SHORT_HOSTS = [
        'maps.app.goo.gl',
        'goo.gl',
    ];

    private const AREA_FALLBACK_KM = [
        'Banjarbaru|Banjarbaru' => 4.5,
        'Martapura|Martapura' => 4.5,
        'Banjarmasin|Banjarmasin' => 6.0,
        'Banjarbaru|Martapura' => 8.0,
        'Martapura|Banjarbaru' => 8.0,
        'Banjarbaru|Banjarmasin' => 28.0,
        'Banjarmasin|Banjarbaru' => 28.0,
        'Martapura|Banjarmasin' => 34.0,
        'Banjarmasin|Martapura' => 34.0,
    ];

    public function isAllowedMapsUrl(?string $url): bool
    {
        $url = trim((string) $url);
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        return in_array($host, self::ALLOWED_HOSTS, true);
    }

    public function cleanArea(?string $area): string
    {
        return trim((string) preg_replace('/\s*\(.*\)/', '', (string) $area));
    }

    public function generateSearchUrl(string $alamat, string $area = '', ?float $lat = null, ?float $lng = null): string
    {
        if ($lat !== null && $lng !== null && $this->isValidCoordinate($lat, $lng)) {
            return sprintf('https://www.google.com/maps/search/?api=1&query=%s,%s', $lat, $lng);
        }

        $cleanKota = $this->cleanArea($area);
        $parts = array_filter([
            trim($alamat),
            $cleanKota,
            'Kalimantan Selatan',
            'Indonesia',
        ]);

        return 'https://www.google.com/maps/search/?api=1&query='.urlencode(implode(', ', $parts));
    }

    public function generateDirectionsUrl(
        string $originAlamat,
        string $originArea = '',
        ?float $originLat = null,
        ?float $originLng = null,
        string $destAlamat = '',
        string $destArea = '',
        ?float $destLat = null,
        ?float $destLng = null,
    ): string {
        $origin = ($originLat !== null && $originLng !== null)
            ? $originLat.','.$originLng
            : implode(', ', array_filter([trim($originAlamat), $this->cleanArea($originArea), 'Kalimantan Selatan']));

        $destination = ($destLat !== null && $destLng !== null)
            ? $destLat.','.$destLng
            : implode(', ', array_filter([trim($destAlamat), $this->cleanArea($destArea), 'Kalimantan Selatan']));

        return 'https://www.google.com/maps/dir/?api=1&origin='.urlencode($origin).'&destination='.urlencode($destination);
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    public function extractCoordinatesFromUrl(?string $url): ?array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        $decoded = urldecode($url);

        $patterns = [
            '/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/',
            '/[?&](?:q|query|ll|center|destination|origin)=(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/',
            '/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/',
            '/\/search\/(-?\d+(?:\.\d+)?),\+?(-?\d+(?:\.\d+)?)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $decoded, $matches)) {
                $lat = (float) $matches[1];
                $lng = (float) $matches[2];
                if ($this->isValidCoordinate($lat, $lng)) {
                    return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
                }
            }
        }

        return null;
    }

    /**
     * @return array{url: ?string, lat: ?float, lng: ?float}
     */
    public function resolveAndExtractCoordinates(?string $url, bool $allowNetwork = true): array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return ['url' => null, 'lat' => null, 'lng' => null];
        }

        $coords = $this->extractCoordinatesFromUrl($url);
        if ($coords) {
            return ['url' => $url, 'lat' => $coords['lat'], 'lng' => $coords['lng']];
        }

        if (! $allowNetwork || ! $this->isAllowedMapsUrl($url)) {
            return ['url' => $url, 'lat' => null, 'lng' => null];
        }

        $currentUrl = $url;
        $host = strtolower((string) parse_url($currentUrl, PHP_URL_HOST));
        if (! in_array($host, self::SHORT_HOSTS, true)) {
            return ['url' => $url, 'lat' => null, 'lng' => null];
        }

        for ($hop = 0; $hop < 3; $hop++) {
            try {
                $response = Http::timeout(4)
                    ->withOptions(['allow_redirects' => false])
                    ->withHeaders(['User-Agent' => 'KuorderApp/1.0'])
                    ->get($currentUrl);

                $location = $response->header('Location');
                if (! $location) {
                    $coords = $this->extractCoordinatesFromUrl($response->body());
                    if ($coords) {
                        return ['url' => $currentUrl, 'lat' => $coords['lat'], 'lng' => $coords['lng']];
                    }
                    break;
                }

                if (! $this->isAllowedMapsUrl($location)) {
                    break;
                }

                $currentUrl = $location;
                $coords = $this->extractCoordinatesFromUrl($currentUrl);
                if ($coords) {
                    return ['url' => $currentUrl, 'lat' => $coords['lat'], 'lng' => $coords['lng']];
                }
            } catch (\Throwable) {
                break;
            }
        }

        return ['url' => $currentUrl, 'lat' => null, 'lng' => null];
    }

    /**
     * Hanya mencari koordinat alamat spesifik agar tidak menumpuk ke titik pusat kota yang sama.
     *
     * @return array{lat: float, lng: float}|null
     */
    public function geocodeAddress(string $alamat, string $area = '', bool $allowCityFallback = false): ?array
    {
        $cleanAddr = trim((string) preg_replace('/\bkm\s*\d+(?:\.\d+)?\b/i', '', explode("\n", $alamat)[0] ?? ''));
        $cleanKota = $this->cleanArea($area);

        $queries = [];
        if ($cleanAddr !== '') {
            $queries[] = implode(', ', array_filter([$cleanAddr, $cleanKota, 'Kalimantan Selatan', 'Indonesia']));
        }
        if ($allowCityFallback && $cleanKota !== '') {
            $queries[] = implode(', ', [$cleanKota, 'Kalimantan Selatan', 'Indonesia']);
        }

        $queries = array_values(array_unique(array_filter($queries)));

        foreach ($queries as $q) {
            try {
                $response = Http::timeout(4)
                    ->withHeaders(['User-Agent' => 'KuorderApp/1.0'])
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'format' => 'jsonv2',
                        'limit' => 1,
                        'countrycodes' => 'id',
                        'q' => $q,
                    ]);

                if ($response->ok()) {
                    $json = $response->json();
                    if (is_array($json) && isset($json[0]['lat'], $json[0]['lon'])) {
                        $lat = (float) $json[0]['lat'];
                        $lng = (float) $json[0]['lon'];
                        if ($this->isValidCoordinate($lat, $lng)) {
                            return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
                        }
                    }
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * @return array{maps_url: string, lat: ?float, lng: ?float, source: string}
     */
    public function resolveLocation(
        ?string $mapsUrl,
        string $alamat,
        string $area = '',
        bool $allowNetwork = true,
        bool $forceGenerateUrl = false,
    ): array {
        $rawUrl = trim((string) $mapsUrl);
        $resolved = $this->resolveAndExtractCoordinates($rawUrl, $allowNetwork);
        $lat = $resolved['lat'];
        $lng = $resolved['lng'];
        $source = $lat !== null ? 'maps_link' : 'address_only';

        if ($lat === null && $allowNetwork && trim($alamat) !== '') {
            $geo = $this->geocodeAddress($alamat, $area, false);
            if ($geo) {
                $lat = $geo['lat'];
                $lng = $geo['lng'];
                $source = 'geocoded';
            }
        }

        $finalUrl = ($rawUrl !== '' && ! $forceGenerateUrl)
            ? ($resolved['url'] ?? $rawUrl)
            : $this->generateSearchUrl($alamat, $area, $lat, $lng);

        return [
            'maps_url' => $finalUrl,
            'lat' => $lat,
            'lng' => $lng,
            'source' => $source,
        ];
    }

    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }

    public function fallbackAreaKm(string $originArea, string $destArea): float
    {
        $a = $this->cleanArea($originArea);
        $b = $this->cleanArea($destArea);

        return self::AREA_FALLBACK_KM["{$a}|{$b}"] ?? 5.0;
    }

    /**
     * @return array{km: float, method: string}
     */
    public function calculateDistanceKm(
        ?float $lat1,
        ?float $lng1,
        ?float $lat2,
        ?float $lng2,
        string $originArea = '',
        string $destArea = '',
        bool $allowOsrm = true,
        bool $samePointAllowed = false,
    ): array {
        if ($lat1 !== null && $lng1 !== null && $lat2 !== null && $lng2 !== null) {
            $haversine = $this->haversineKm($lat1, $lng1, $lat2, $lng2);

            if (! $samePointAllowed && $haversine < 0.2) {
                return [
                    'km' => $this->fallbackAreaKm($originArea, $destArea),
                    'method' => 'area_fallback',
                ];
            }

            if ($allowOsrm) {
                try {
                    $url = sprintf(
                        'https://router.project-osrm.org/route/v1/driving/%s,%s;%s,%s?overview=false',
                        $lng1,
                        $lat1,
                        $lng2,
                        $lat2
                    );
                    $response = Http::timeout(4)->get($url);
                    if ($response->ok()) {
                        $dist = $response->json('routes.0.distance');
                        if (is_numeric($dist)) {
                            $km = round(((float) $dist) / 1000, 1);
                            if ($km <= 0 && ! $samePointAllowed) {
                                return [
                                    'km' => $this->fallbackAreaKm($originArea, $destArea),
                                    'method' => 'area_fallback',
                                ];
                            }

                            return [
                                'km' => $km,
                                'method' => 'osrm',
                            ];
                        }
                    }
                } catch (\Throwable) {
                    // Fallback to road-adjusted Haversine distance below.
                }
            }

            $km = round($haversine * 1.25, 1);
            if ($km <= 0 && ! $samePointAllowed) {
                return [
                    'km' => $this->fallbackAreaKm($originArea, $destArea),
                    'method' => 'area_fallback',
                ];
            }

            return [
                'km' => $km,
                'method' => 'haversine',
            ];
        }

        return [
            'km' => $this->fallbackAreaKm($originArea, $destArea),
            'method' => 'area_fallback',
        ];
    }

    private function isValidCoordinate(float $lat, float $lng): bool
    {
        return $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0;
    }
}