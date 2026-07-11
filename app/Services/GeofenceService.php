<?php

namespace App\Services;

use App\Models\Station;

class GeofenceService
{
    /**
     * Verify if the coordinates are within the station's geofence radius.
     */
    public function verifyLocation(Station $station, float $latitude, float $longitude): bool
    {
        $location = $station->location;
        if (!$location || $location->latitude === null || $location->longitude === null) {
            // If station has no coordinate set, bypass check (fail-safe)
            return true;
        }

        $distance = $this->haversineDistance(
            $latitude,
            $longitude,
            (float) $location->latitude,
            (float) $location->longitude
        );

        // Convert distance from km to meters
        $distanceInMeters = $distance * 1000;

        return $distanceInMeters <= (int) $location->radius_meter;
    }

    /**
     * Search and return a station if the coordinates are within its geofence radius.
     */
    public function findStationByLocation(float $latitude, float $longitude): ?Station
    {
        $stations = Station::with('location')->get();
        foreach ($stations as $station) {
            $location = $station->location;
            if (!$location || $location->latitude === null || $location->longitude === null) {
                continue;
            }
            if ($this->verifyLocation($station, $latitude, $longitude)) {
                return $station;
            }
        }
        return null;
    }

    /**
     * Calculate distance between two coordinates using Haversine formula (returns km).
     */
    private function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
