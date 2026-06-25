<?php

namespace App\Services;

use App\Models\Setting;

class SettingsService
{
    public function isSafeModeEnabled(): bool
    {
        return (bool) Setting::getValue('safe_mode', '1');
    }

    public function setSafeMode(bool $enabled): void
    {
        Setting::setValue('safe_mode', $enabled ? '1' : '0');
    }

    public function getStationName(): string
    {
        return Setting::getValue('station_name', 'Maruka Central Station');
    }

    public function setStationName(string $name): void
    {
        Setting::setValue('station_name', $name);
    }

    public function getRecommendationsCount(): int
    {
        return (int) Setting::getValue('recommendations_count', '5');
    }

    public function setRecommendationsCount(int $count): void
    {
        Setting::setValue('recommendations_count', (string) $count);
    }
}
