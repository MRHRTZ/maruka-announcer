<?php

namespace App\Services;

use App\Models\Station;
use App\Models\User;

class SubscriptionService
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Check all stations and mark expired ones as EXPIRED.
     */
    public function checkExpiredSubscriptions(): void
    {
        $expiredStations = Station::where('license_status', 'ACTIVE')
            ->whereNotNull('license_expired_at')
            ->where('license_expired_at', '<', now())
            ->get();

        foreach ($expiredStations as $station) {
            $station->update([
                'license_status' => 'EXPIRED',
            ]);

            // Set all active subscriptions for this station as EXPIRED
            $station->subscriptions()->where('status', 'ACTIVE')->update(['status' => 'EXPIRED']);

            // Notify station admins
            $admins = User::where('station_id', $station->id)
                ->whereHas('role', function($q) { $q->where('name', 'ADMIN'); })
                ->get();

            foreach ($admins as $admin) {
                $this->notificationService->sendNotification(
                    $admin,
                    'License',
                    'Lisensi Kedaluwarsa',
                    "Lisensi operasional stasiun {$station->name} telah kedaluwarsa. Silakan lakukan perpanjangan lisensi agar stasiun dapat beroperasi kembali."
                );
            }
        }
    }
}
