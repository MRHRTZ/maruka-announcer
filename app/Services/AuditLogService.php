<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogService
{
    /**
     * Log a user action.
     */
    public function log(string $action, string $description, ?int $stationId = null): AuditLog
    {
        $userId = Auth::id();
        $userStationId = Auth::check() ? Auth::user()->station_id : null;

        return AuditLog::create([
            'station_id' => $stationId ?? $userStationId,
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'ip_address' => Request::ip(),
        ]);
    }
}
