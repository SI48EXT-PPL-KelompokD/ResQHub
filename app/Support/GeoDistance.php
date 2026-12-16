<?php

namespace App\Support;

/**
 * Perhitungan jarak antar koordinat (haversine) untuk rekomendasi relawan
 * dan validasi lokasi laporan tugas.
 */
class GeoDistance
{
    public static function kilometers(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        $km = self::haversine($lat1, $lng1, $lat2, $lng2, 6371);

        return $km === null ? null : round($km, 1);
    }

    public static function meters(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        $meters = self::haversine($lat1, $lng1, $lat2, $lng2, 6371000);

        return $meters === null ? null : round($meters, 0);
    }

    public static function formatMeters(?float $meters): string
    {
        if ($meters === null) {
            return '-';
        }

        if ($meters >= 1000) {
            return number_format($meters / 1000, 1, ',', '.').' km';
        }

        return number_format($meters, 0, ',', '.').' m';
    }

    private static function haversine(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2, float $earth): ?float
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return null;
        }

        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLng / 2) ** 2;

        return 2 * $earth * asin(min(1, sqrt($a)));
    }
}
