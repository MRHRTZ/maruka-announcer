<?php

namespace App\Services;

use App\Models\Station;
use App\Models\StationLocation;
use App\Models\User;
use App\Models\Role;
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
            $station->setSetting('geofence_grace_minutes', (string) ($data['geofence_grace_minutes'] ?? 60));

            // Automatically provision a GUEST_OFFICER account
            $guestRole = Role::where('name', 'GUEST_OFFICER')->first();
            if ($guestRole) {
                User::create([
                    'role_id' => $guestRole->id,
                    'station_id' => $station->id,
                    'name' => 'Petugas Tamu ' . $station->name,
                    'username' => 'guest_' . strtolower($station->code),
                    'email' => 'guest_' . strtolower($station->code) . '@maruka.local',
                    'password' => null, // Guest has no password
                ]);
            }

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

    /**
     * Soft-delete a station and its associated users.
     * Related data (playlists, settings, etc.) stays intact — it's scoped by station_id
     * and won't appear in tenant-scoped queries once the station is trashed.
     */
    public function deleteStation(Station $station): void
    {
        DB::transaction(function () use ($station) {
            // Soft-delete all users belonging to this station
            $station->users()->delete();

            // Soft-delete the station itself
            $station->delete();
        });
    }

    /**
     * Restore a previously soft-deleted station and its associated users.
     */
    public function restoreStation(Station $station): void
    {
        DB::transaction(function () use ($station) {
            // Restore the station
            $station->restore();

            // Restore all users that belonged to this station
            User::onlyTrashed()->where('station_id', $station->id)->restore();
        });
    }
}

