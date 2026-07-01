<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Station extends Model
{
    use SoftDeletes;

    protected static function booted()
    {
        static::updated(function ($station) {
            if ($station->isDirty('license_status')) {
                $oldStatus = $station->getOriginal('license_status');
                $newStatus = $station->license_status;

                // Send email to Owner and station ADMIN
                try {
                    $ownerEmail = \App\Models\Setting::getValue('owner_email', 'owner@maruka.test');
                    
                    // Find ADMIN user for this station
                    $adminUser = $station->users()
                        ->whereHas('role', function ($q) {
                            $q->where('name', 'ADMIN');
                        })->first();

                    // Send to Owner
                    if ($ownerEmail) {
                        \Illuminate\Support\Facades\Mail::to($ownerEmail)->queue(
                            new \App\Mail\StationStatusChangedMail($station, $oldStatus, $newStatus, 'OWNER')
                        );
                    }

                    // Send to ADMIN
                    if ($adminUser && $adminUser->email) {
                        \Illuminate\Support\Facades\Mail::to($adminUser->email)->queue(
                            new \App\Mail\StationStatusChangedMail($station, $oldStatus, $newStatus, 'ADMIN')
                        );
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Failed to send station status changed email: ' . $e->getMessage());
                }
            }
        });
    }

    protected $fillable = [
        'name',
        'code',
        'license_status',
        'subscription_plan',
        'license_expired_at',
    ];

    protected $casts = [
        'license_expired_at' => 'datetime',
    ];

    public function location(): HasOne
    {
        return $this->hasOne(StationLocation::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(StationSubscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(StationSetting::class);
    }

    public function playlists(): HasMany
    {
        return $this->hasMany(Playlist::class);
    }

    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class);
    }

    public function soundboards(): HasMany
    {
        return $this->hasMany(Soundboard::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function bugReports(): HasMany
    {
        return $this->hasMany(BugReport::class);
    }

    public function audioHistories(): HasMany
    {
        return $this->hasMany(AudioHistory::class);
    }

    public function announcerAudios(): HasMany
    {
        return $this->hasMany(AnnouncerAudio::class);
    }

    /**
     * Get setting value for this station.
     */
    public function getSetting(string $key, $default = null): ?string
    {
        $setting = $this->settings()->where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Set setting value for this station.
     */
    public function setSetting(string $key, ?string $value): StationSetting
    {
        return $this->settings()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }
}
