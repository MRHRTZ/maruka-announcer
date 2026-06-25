<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YoutubePlaylist extends Model
{
    protected $fillable = [
        'google_account_id',
        'youtube_playlist_id',
        'title',
        'thumbnail_url',
        'sync_status',
    ];

    public function googleAccount(): BelongsTo
    {
        return $this->belongsTo(GoogleAccount::class);
    }
}
