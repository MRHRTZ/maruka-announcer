<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Playlist extends Model
{
    use SoftDeletes, \App\Tenancy\BelongsToStation;

    protected $fillable = [
        'station_id',
        'name',
        'description',
        'is_generated',
        'created_by',
    ];

    protected $casts = [
        'is_generated' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function playlistItems(): HasMany
    {
        return $this->hasMany(PlaylistItem::class)->orderBy('position');
    }

    public function songs(): BelongsToMany
    {
        return $this->belongsToMany(Song::class, 'playlist_items')
                    ->withPivot('id', 'position')
                    ->withTimestamps()
                    ->orderBy('playlist_items.position');
    }
}
