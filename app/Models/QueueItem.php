<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueItem extends Model
{
    protected $fillable = [
        'queue_id',
        'song_id',
        'position',
        'is_played',
        'is_recommended',
        'is_playlist',
    ];

    protected $casts = [
        'is_played' => 'boolean',
        'is_recommended' => 'boolean',
        'is_playlist' => 'boolean',
    ];

    public function queue(): BelongsTo
    {
        return $this->belongsTo(Queue::class);
    }

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }
}
