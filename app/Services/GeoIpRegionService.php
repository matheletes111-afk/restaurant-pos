<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeoIpRegionService
{
    /**
     * European country codes (EU + EEA + UK + wider Europe) for /eu redirect.
     */
    private const EU_COUNTRIES = [
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
        'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL',
        'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'GB', 'UK', 'NO',
        'CH', 'IS', 'LI', 'AD', 'MC', 'SM', 'VA', 'AL', 'BA', 'BY',
        'MD', 'ME', 'MK', 'RS', 'UA',
    ];

    /**
     * Resolve redirect target ('/us', '/eu', or null for default homepage) from request IP/headers.
     */
    public function resolveRedirectPath(Request $request): ?string
    {
        $headerCountry = $this->extractHeaderCountry($request);
        if ($headerCountry !== null) {
            return $this->mapLocationToPath($headerCountry, null);
        }

        $ip = $this->extractPublicClientIp($request);
        if ($ip === null) {
            return null;
        }

        $location = Cache::remember("geo_ip_location_{$ip}", now()->addHours(24), function () use ($ip) {
            return $this->lookupIpLocation($ip);
        });

        if (!is_array($location)) {
            return null;
        }

        return $this->mapLocationToPath(
            $location['countryCode'] ?? null,
            $location['continentCode'] ?? null
        );
    }

    private function extractHeaderCountry(Request $request): ?string
    {
        foreach (['CF-IPCountry', 'CloudFront-Viewer-Country', 'X-Vercel-IP-Country'] as $header) {
            $value = strtoupper(trim((string) $request->header($header, '')));
            if ($value !== '' && $value !== 'XX' && $value !== 'T1' && strlen($value) === 2) {
                return $value;
            }
        }

        return null;
    }

    private function extractPublicClientIp(Request $request): ?string
    {
        $candidates = [];

        if ($cfIp = $request->header('CF-Connecting-IP')) {
            $candidates[] = trim($cfIp);
        }

        if ($forwarded = $request->header('X-Forwarded-For')) {
            foreach (explode(',', $forwarded) as $part) {
                $candidates[] = trim($part);
            }
        }

        if ($realIp = $request->header('X-Real-IP')) {
            $candidates[] = trim($realIp);
        }

        if ($requestIp = $request->ip()) {
            $candidates[] = trim($requestIp);
        }

        foreach ($candidates as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                return $ip;
            }
        }

        return null;
    }

    private function lookupIpLocation(string $ip): ?array
    {
        try {
            $response = Http::timeout(2)->get("http://ip-api.com/json/{$ip}", [
                'fields' => 'status,countryCode,continentCode',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (is_array($data) && ($data['status'] ?? '') === 'success') {
                    return [
                        'countryCode' => strtoupper((string) ($data['countryCode'] ?? '')),
                        'continentCode' => strtoupper((string) ($data['continentCode'] ?? '')),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Fall back to default homepage if geo lookup fails or times out.
        }

        return null;
    }

    private function mapLocationToPath(?string $countryCode, ?string $continentCode): ?string
    {
        $countryCode = strtoupper((string) $countryCode);
        $continentCode = strtoupper((string) $continentCode);

        if ($countryCode === 'US') {
            return '/us';
        }

        if ($continentCode === 'EU' || in_array($countryCode, self::EU_COUNTRIES, true)) {
            return '/eu';
        }

        return null;
    }
}
