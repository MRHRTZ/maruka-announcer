<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'username',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function playlists(): HasMany
    {
        return $this->hasMany(Playlist::class, 'created_by');
    }

    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class, 'created_by');
    }

    public function soundboards(): HasMany
    {
        return $this->hasMany(Soundboard::class, 'created_by');
    }

    public function audioHistories(): HasMany
    {
        return $this->hasMany(AudioHistory::class, 'user_id');
    }

    public function announcerAudios(): HasMany
    {
        return $this->hasMany(AnnouncerAudio::class, 'uploaded_by');
    }

    // Role checks
    public function isAdmin(): bool
    {
        return $this->role && $this->role->name === 'admin';
    }

    public function isOperator(): bool
    {
        return $this->role && in_array($this->role->name, ['admin', 'operator']);
    }

    public function isGuest(): bool
    {
        return $this->role && $this->role->name === 'guest';
    }
}
