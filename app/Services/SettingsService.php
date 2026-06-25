<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\StationSetting;
use App\Tenancy\TenantManager;

class SettingsService
{
    protected TenantManager $tenantManager;

    public function __construct(TenantManager $tenantManager)
    {
        $this->tenantManager = $tenantManager;
    }

    public function isSafeModeEnabled(): bool
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return (bool) StationSetting::getValue($tenantId, 'safe_mode', '1');
        }
        return (bool) Setting::getValue('safe_mode', '1');
    }

    public function setSafeMode(bool $enabled): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'safe_mode', $enabled ? '1' : '0');
        } else {
            Setting::setValue('safe_mode', $enabled ? '1' : '0');
        }
    }

    public function getStationName(): string
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            $tenant = $this->tenantManager->getTenant();
            return $tenant ? $tenant->name : 'Maruka Station';
        }
        return Setting::getValue('station_name', 'Maruka Central Station');
    }

    public function setStationName(string $name): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            $tenant = $this->tenantManager->getTenant();
            if ($tenant) {
                $tenant->update(['name' => $name]);
            }
        } else {
            Setting::setValue('station_name', $name);
        }
    }

    public function getRecommendationsCount(): int
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return (int) StationSetting::getValue($tenantId, 'recommendations_count', '5');
        }
        return (int) Setting::getValue('recommendations_count', '5');
    }

    public function setRecommendationsCount(int $count): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'recommendations_count', (string) $count);
        } else {
            Setting::setValue('recommendations_count', (string) $count);
        }
    }

    public function getTheme(): string
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return StationSetting::getValue($tenantId, 'station_theme', 'emerald');
        }
        return 'emerald';
    }

    public function setTheme(string $theme): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'station_theme', $theme);
        }
    }

    public function getAnnouncerVoice(): string
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return StationSetting::getValue($tenantId, 'announcer_voice', 'female');
        }
        return 'female';
    }

    public function setAnnouncerVoice(string $voice): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'announcer_voice', $voice);
        }
    }
}
