<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Class OsrmService
 *
 * Layanan kalkulasi jarak tempuh rute jalan raya riil menggunakan
 * Open Source Routing Machine (OSRM) Route API (`driving`) dengan mekanisme:
 * 1. Caching persisten per pasangan koordinat (30 hari) agar respons cepat & konsisten.
 * 2. Pengambilan paralel (HTTP Pool) untuk batch alternatif Mode 1 & Mode 2 TOPSIS.
 * 3. Failover otomatis ke HaversineService apabila server OSRM tidak terjangkau.
 *
 * FORMULASI KONVERSI METRIK OSRM (BAB 3 & BAB 4 SKRIPSI):
 * -------------------------------------------------------------------------
 *   Endpoint : GET https://router.project-osrm.org/route/v1/driving/{lng1},{lat1};{lng2},{lat2}?overview=false
 *   Jarak    : d_OSRM (km) = round(routes[0].distance / 1000, 2)
 *   Durasi   : t_OSRM (mnt) = round(routes[0].duration / 60)
 *
 * @package App\Services
 */
class OsrmService
{
    private const BASE_URL = 'https://router.project-osrm.org/route/v1/driving';
    private const CACHE_TTL_DAYS = 30;
    private const HTTP_TIMEOUT_SEC = 8;

    public function __construct(
        protected HaversineService $haversine
    ) {}

    /**
     * Menentukan opsi verifikasi SSL cURL (menggunakan system CA bundle jika tersedia,
     * atau fallback aman untuk Laragon/XAMPP Windows tanpa cacert.pem).
     *
     * @return string|bool
     */
    protected function resolveVerifyOption(): string|bool
    {
        foreach ([
            '/etc/ssl/cert.pem',
            '/etc/ssl/certs/ca-certificates.crt',
            '/opt/homebrew/etc/openssl@3/cert.pem',
            '/usr/local/etc/openssl@3/cert.pem',
        ] as $caPath) {
            if (@is_file($caPath) && @is_readable($caPath)) {
                return $caPath;
            }
        }

        $iniCa = ini_get('curl.cainfo') ?: ini_get('openssl.cafile');
        if ($iniCa && @is_file($iniCa)) {
            return $iniCa;
        }

        return false;
    }

    /**
     * Membuat cache key deterministik berbasis pasangan koordinat (6 desimal).
     */
    protected function makeCacheKey(float $lat1, float $lng1, float $lat2, float $lng2): string
    {
        return sprintf(
            'osrm_route_v1_%.6f_%.6f_%.6f_%.6f',
            $lat1,
            $lng1,
            $lat2,
            $lng2
        );
    }

    /**
     * Menghitung jarak rute jalan raya OSRM antara 2 titik koordinat (km).
     * Apabila layanan OSRM tidak dapat dijangkau, otomatis fallback ke Haversine.
     *
     * @return array{jarak_km: float, durasi_menit: int|null, sumber: string, haversine_km: float}
     */
    public function calculateRoute(float $lat1, float $lng1, float $lat2, float $lng2): array
    {
        $results = $this->calculateBatchRoutes([
            'single' => [
                'lat1' => $lat1,
                'lng1' => $lng1,
                'lat2' => $lat2,
                'lng2' => $lng2,
            ],
        ]);

        return $results['single'];
    }

    /**
     * Menghitung jarak rute jalan raya OSRM secara paralel untuk banyak pasangan koordinat sekaligus.
     *
     * @param array<string|int, array{lat1: float, lng1: float, lat2: float, lng2: float}> $pairs
     * @return array<string|int, array{jarak_km: float, durasi_menit: int|null, sumber: string, haversine_km: float}>
     */
    public function calculateBatchRoutes(array $pairs): array
    {
        $results = [];
        $uncached = [];

        // Langkah 1: Cek cache persisten untuk setiap pasangan koordinat
        foreach ($pairs as $key => $p) {
            $lat1 = (float)$p['lat1'];
            $lng1 = (float)$p['lng1'];
            $lat2 = (float)$p['lat2'];
            $lng2 = (float)$p['lng2'];

            $havKm = $this->haversine->calculateDistance($lat1, $lng1, $lat2, $lng2);

            if ($lat1 == 0.0 || $lng1 == 0.0 || $lat2 == 0.0 || $lng2 == 0.0) {
                $results[$key] = [
                    'jarak_km' => $havKm,
                    'durasi_menit' => null,
                    'sumber' => 'haversine',
                    'haversine_km' => $havKm,
                ];
                continue;
            }

            $cacheKey = $this->makeCacheKey($lat1, $lng1, $lat2, $lng2);
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && isset($cached['jarak_km']) && ($cached['sumber'] ?? '') === 'osrm') {
                $results[$key] = [
                    'jarak_km' => (float)$cached['jarak_km'],
                    'durasi_menit' => isset($cached['durasi_menit']) ? (int)$cached['durasi_menit'] : null,
                    'sumber' => 'osrm',
                    'haversine_km' => $havKm,
                ];
                continue;
            }

            $uncached[$key] = [
                'lat1' => $lat1,
                'lng1' => $lng1,
                'lat2' => $lat2,
                'lng2' => $lng2,
                'cache_key' => $cacheKey,
                'haversine_km' => $havKm,
            ];
        }

        if (empty($uncached)) {
            return $results;
        }

        // Langkah 2: Kirim permintaan HTTP paralel (chunk 8 per batch) ke OSRM Route API
        $verifyOpt = $this->resolveVerifyOption();
        $chunks = array_chunk($uncached, 8, true);
        foreach ($chunks as $chunk) {
            $responses = [];
            try {
                $responses = Http::pool(function (Pool $pool) use ($chunk, $verifyOpt) {
                    foreach ($chunk as $key => $item) {
                        $url = sprintf(
                            '%s/%.6f,%.6f;%.6f,%.6f?overview=false',
                            self::BASE_URL,
                            $item['lng1'],
                            $item['lat1'],
                            $item['lng2'],
                            $item['lat2']
                        );
                        $pool->as((string)$key)
                            ->timeout(self::HTTP_TIMEOUT_SEC)
                            ->withOptions(['verify' => $verifyOpt])
                            ->withHeaders(['User-Agent' => 'SIMUTASI-GIS/1.0'])
                            ->get($url);
                    }
                });
            } catch (\Throwable $e) {
                $responses = [];
            }

            // Langkah 3: Parse respons OSRM (meter -> km, detik -> menit) & simpan cache, fallback ke Haversine jika gagal
            foreach ($chunk as $key => $item) {
                $resp = $responses[(string)$key] ?? null;
                $parsed = $this->extractOsrmMetrics($resp);

                // Retry 1x secara sinkron (dengan fallback SSL bila CA bundle tidak tersedia di Windows Laragon)
                if ($parsed === null) {
                    try {
                        $url = sprintf(
                            '%s/%.6f,%.6f;%.6f,%.6f?overview=false',
                            self::BASE_URL,
                            $item['lng1'],
                            $item['lat1'],
                            $item['lng2'],
                            $item['lat2']
                        );
                        $retryResp = Http::timeout(self::HTTP_TIMEOUT_SEC)
                            ->withoutVerifying()
                            ->withHeaders(['User-Agent' => 'SIMUTASI-GIS/1.0'])
                            ->get($url);
                        $parsed = $this->extractOsrmMetrics($retryResp);
                    } catch (\Throwable $e) {
                        $parsed = null;
                    }
                }

                if ($parsed !== null) {
                    Cache::put($item['cache_key'], [
                        'jarak_km' => $parsed['jarak_km'],
                        'durasi_menit' => $parsed['durasi_menit'],
                        'sumber' => 'osrm',
                    ], now()->addDays(self::CACHE_TTL_DAYS));

                    $results[$key] = [
                        'jarak_km' => $parsed['jarak_km'],
                        'durasi_menit' => $parsed['durasi_menit'],
                        'sumber' => 'osrm',
                        'haversine_km' => $item['haversine_km'],
                    ];
                } else {
                    // Failover aman ke Haversine (tidak di-cache permanen agar percobaan berikutnya tetap coba OSRM)
                    $results[$key] = [
                        'jarak_km' => $item['haversine_km'],
                        'durasi_menit' => null,
                        'sumber' => 'haversine',
                        'haversine_km' => $item['haversine_km'],
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * Mengekstrak jarak (km) dan durasi (menit) dari objek respons HTTP OSRM.
     *
     * @param mixed $response
     * @return array{jarak_km: float, durasi_menit: int|null}|null
     */
    protected function extractOsrmMetrics($response): ?array
    {
        if (!$response || !method_exists($response, 'successful') || !$response->successful()) {
            return null;
        }

        $data = $response->json();
        if (!is_array($data) || ($data['code'] ?? '') !== 'Ok' || empty($data['routes'][0])) {
            return null;
        }

        $route = $data['routes'][0];
        if (!isset($route['distance'])) {
            return null;
        }

        $jarakKm = round(((float)$route['distance']) / 1000.0, 2);
        $durasiMenit = isset($route['duration']) ? (int)round(((float)$route['duration']) / 60.0) : null;

        return [
            'jarak_km' => $jarakKm,
            'durasi_menit' => $durasiMenit,
        ];
    }
}
