<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Queue extends Model
{
    use \App\Tenancy\BelongsToStation;

    protected $fillable = [
        'station_id',
        'name',
        'created_by',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function queueItems(): HasMany
    {
        return $this->hasMany(QueueItem::class)->orderBy('position');
    }

    public function songs(): BelongsToMany
    {
        return $this->belongsToMany(Song::class, 'queue_items')
                    ->withPivot('id', 'position', 'is_played')
                    ->withTimestamps()
                    ->orderBy('queue_items.position');
    }
}
