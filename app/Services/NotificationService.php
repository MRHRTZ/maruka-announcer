<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Send internal notification.
     */
    public function sendNotification(?User $user, string $category, string $title, string $message, ?int $stationId = null): Notification
    {
        return Notification::create([
            'station_id' => $stationId ?? ($user ? $user->station_id : null),
            'user_id' => $user ? $user->id : null,
            'category' => $category,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ]);
    }

    /**
     * Get unread notifications for a user/station.
     */
    public function getUnreadForUser(User $user)
    {
        if ($user->isOwner()) {
            return Notification::whereNull('station_id')
                ->where('is_read', false)
                ->latest()
                ->get();
        }

        return Notification::where('station_id', $user->station_id)
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhereNull('user_id');
            })
            ->where('is_read', false)
            ->latest()
            ->get();
    }
}
