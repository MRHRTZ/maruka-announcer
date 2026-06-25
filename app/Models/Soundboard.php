<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Soundboard extends Model
{
    use SoftDeletes, \App\Tenancy\BelongsToStation;

    protected $fillable = [
        'station_id',
        'name',
        'icon',
        'category',
        'file_path',
        'duration',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
