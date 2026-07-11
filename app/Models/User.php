<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'role_id',
        'station_id',
        'name',
        'username',
        'email',
        'password',
        'is_verified',
        'avatar_url',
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
            'is_verified' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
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

    public function googleAccounts(): HasMany
    {
        return $this->hasMany(GoogleAccount::class);
    }

    // Role checks
    public function isOwner(): bool
    {
        return $this->role && strtolower($this->role->name) === 'owner';
    }

    public function isAdmin(): bool
    {
        return $this->role && strtolower($this->role->name) === 'admin';
    }

    public function isUser(): bool
    {
        return $this->role && strtolower($this->role->name) === 'user';
    }

    public function isGuestOfficer(): bool
    {
        return $this->role && strtolower($this->role->name) === 'guest_officer';
    }

    public function hasRole(string|array $roles): bool
    {
        if ($this->isOwner()) {
            return true; // Owner has all permissions
        }

        $rolesArray = is_array($roles) ? array_map('strtolower', $roles) : [strtolower($roles)];
        $userRole = strtolower($this->role->name ?? '');

        // Define role hierarchy from lowest to highest privilege
        $hierarchy = ['guest_officer', 'user', 'admin', 'owner'];

        // Find the minimum required level from the allowed roles list
        $minRequiredLevel = PHP_INT_MAX;
        foreach ($rolesArray as $r) {
            $level = array_search($r, $hierarchy);
            if ($level !== false && $level < $minRequiredLevel) {
                $minRequiredLevel = $level;
            }
        }

        // Find the user's level
        $userLevel = array_search($userRole, $hierarchy);

        // If user role is in the hierarchy, allow if their level >= minimum required
        if ($userLevel !== false && $minRequiredLevel !== PHP_INT_MAX) {
            return $userLevel >= $minRequiredLevel;
        }

        // Fallback: direct match
        return in_array($userRole, $rolesArray);
    }
}
