<?php

declare(strict_types=1);

namespace App\Support;

final class Geo
{
    private const EARTH_RADIUS_KM = 6371.0;

    public static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public static function withinRadiusKm(
        float $lat,
        float $lng,
        float $centerLat,
        float $centerLng,
        int $radiusMeter,
    ): bool {
        return self::haversineKm($lat, $lng, $centerLat, $centerLng) * 1000 <= $radiusMeter;
    }
}
