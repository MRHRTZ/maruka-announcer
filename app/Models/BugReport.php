<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BugReport extends Model
{
    protected $fillable = [
        'station_id',
        'user_id',
        'title',
        'description',
        'priority', // LOW, MEDIUM, HIGH, CRITICAL
        'screenshot_path',
        'status', // OPEN, IN_PROGRESS, RESOLVED, CLOSED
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
