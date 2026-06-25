<?php

namespace App\Services;

use App\Models\Station;
use App\Models\StationLocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StationService
{
    /**
     * Create a new station and initialize its location and default settings.
     */
    public function createStation(array $data): Station
    {
        return DB::transaction(function () use ($data) {
            $station = Station::create([
                'name' => $data['name'],
                'code' => strtoupper($data['code']),
                'license_status' => $data['license_status'] ?? 'INACTIVE', // default inactive for manual approval, e.g. permanent plan
                'subscription_plan' => $data['subscription_plan'] ?? 'MONTHLY',
                'license_expired_at' => $data['license_expired_at'] ?? null,
            ]);

            StationLocation::create([
                'station_id' => $station->id,
                'address' => $data['address'] ?? '',
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'radius_meter' => $data['radius_meter'] ?? 500,
            ]);

            // Set default settings
            $station->setSetting('safe_mode', '1');
            $station->setSetting('station_theme', 'emerald');
            $station->setSetting('announcer_voice', 'female');

            return $station;
        });
    }

    /**
     * Update an existing station.
     */
    public function updateStation(Station $station, array $data): Station
    {
        return DB::transaction(function () use ($station, $data) {
            $station->update([
                'name' => $data['name'],
                'code' => strtoupper($data['code']),
                'license_status' => $data['license_status'] ?? $station->license_status,
                'subscription_plan' => $data['subscription_plan'] ?? $station->subscription_plan,
                'license_expired_at' => $data['license_expired_at'] ?? $station->license_expired_at,
            ]);

            if ($station->location) {
                $station->location->update([
                    'address' => $data['address'] ?? $station->location->address,
                    'latitude' => $data['latitude'] ?? $station->location->latitude,
                    'longitude' => $data['longitude'] ?? $station->location->longitude,
                    'radius_meter' => $data['radius_meter'] ?? $station->location->radius_meter,
                ]);
            } else {
                StationLocation::create([
                    'station_id' => $station->id,
                    'address' => $data['address'] ?? '',
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'radius_meter' => $data['radius_meter'] ?? 500,
                ]);
            }

            return $station;
        });
    }

    /**
     * Set station theme or safe mode settings.
     */
    public function updateSettings(Station $station, array $settings): void
    {
        foreach ($settings as $key => $value) {
            $station->setSetting($key, $value);
        }
    }
}
