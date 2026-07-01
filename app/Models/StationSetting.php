<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StationSetting extends Model
{
    protected $fillable = [
        'station_id',
        'key',
        'value',
    ];

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    /**
     * Get value for a key in a station.
     */
    public static function getValue(int $stationId, string $key, $default = null): ?string
    {
        $setting = self::where('station_id', $stationId)->where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Set value for a key in a station.
     */
    public static function setValue(int $stationId, string $key, ?string $value): self
    {
        return self::updateOrCreate(
            ['station_id' => $stationId, 'key' => $key],
            ['value' => $value]
        );
    }
}
