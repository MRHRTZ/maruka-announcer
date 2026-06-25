<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnouncerAudio extends Model
{
    protected $table = 'announcer_audios';

    protected $fillable = [
        'type',
        'name',
        'file_name',
        'file_path',
        'mime_type',
        'duration',
        'uploaded_by',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
