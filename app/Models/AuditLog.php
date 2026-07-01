<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use \App\Tenancy\BelongsToStation;

    protected $fillable = [
        'station_id',
        'user_id',
        'action', // Login, Logout, Audio Play, Playlist Changes, Queue Changes, User Changes, Station Changes, Invoice Actions, Settings Changes
        'description',
        'ip_address',
    ];

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
