<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Song extends Model
{
    protected $fillable = [
        'ytmusic_id',
        'title',
        'artist',
        'album',
        'thumbnail',
        'duration',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'duration' => 'integer',
    ];

    public function playlists(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class, 'playlist_items')
                    ->withPivot('position')
                    ->withTimestamps();
    }

    public function queues(): BelongsToMany
    {
        return $this->belongsToMany(Queue::class, 'queue_items')
                    ->withPivot('position', 'is_played')
                    ->withTimestamps();
    }
}
