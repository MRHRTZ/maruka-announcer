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

    /**
     * Get all owner/platform billing settings with defaults.
     */
    public function getOwnerBillingSettings(): array
    {
        return [
            'planPrices' => $this->getPlanPrices(),
            'adminWhatsappNumber' => $this->getAdminWhatsappNumber(),
            'invoiceDueDays' => $this->getInvoiceDueDays(),
            'paymentNote' => Setting::getValue(
                'payment_note',
                'Silakan transfer ke rekening yang tersedia dan konfirmasi pembayaran melalui WhatsApp admin.'
            ),
            'bankAccounts' => $this->getBankAccounts(),
            'ownerEmail' => Setting::getValue('owner_email', 'owner@maruka.test'),
            'googleAuthState' => Setting::getValue('google_auth_state', 'development'),
        ];
    }

    /**
     * Persist owner/platform billing settings.
     */
    public function setOwnerBillingSettings(array $settings): void
    {
        $fields = [
            'subscription_price_monthly',
            'subscription_price_quarterly',
            'subscription_price_half_year',
            'subscription_price_yearly',
            'subscription_price_permanent',
            'admin_whatsapp_number',
            'owner_email',
            'invoice_due_days',
            'payment_note',
            'bank_1_name',
            'bank_1_type',
            'bank_1_account_number',
            'bank_1_account_holder',
            'bank_2_name',
            'bank_2_type',
            'bank_2_account_number',
            'bank_2_account_holder',
            'google_auth_state',
        ];

        foreach ($fields as $field) {
            $value = $settings[$field] ?? null;
            $value = $value !== null && $value !== '' ? (string) $value : null;

            Setting::setValue($field, $value);
        }
    }

    /**
     * Get subscription plan prices from owner settings.
     */
    public function getPlanPrices(): array
    {
        return [
            'MONTHLY' => (float) Setting::getValue('subscription_price_monthly', '150000'),
            'QUARTERLY' => (float) Setting::getValue('subscription_price_quarterly', '400000'),
            'HALF_YEAR' => (float) Setting::getValue('subscription_price_half_year', '750000'),
            'YEARLY' => (float) Setting::getValue('subscription_price_yearly', '1400000'),
            'PERMANENT' => (float) Setting::getValue('subscription_price_permanent', '5000000'),
        ];
    }

    /**
     * Get configured bank accounts for manual payment.
     */
    public function getBankAccounts(): array
    {
        return array_values(array_filter([
            [
                'name' => Setting::getValue('bank_1_name', 'BCA'),
                'type' => Setting::getValue('bank_1_type', 'Bank'),
                'account_number' => Setting::getValue('bank_1_account_number', '8720-394-811'),
                'account_holder' => Setting::getValue('bank_1_account_holder', 'Maruka Announcer Owner'),
            ],
            [
                'name' => Setting::getValue('bank_2_name', 'Mandiri'),
                'type' => Setting::getValue('bank_2_type', 'Bank'),
                'account_number' => Setting::getValue('bank_2_account_number', '132-00-294811-0'),
                'account_holder' => Setting::getValue('bank_2_account_holder', 'Maruka Announcer Owner'),
            ],
        ], fn (array $bank) => collect($bank)->filter(fn ($value) => filled($value))->isNotEmpty()));
    }

    /**
     * Get the number of days before invoice becomes due.
     */
    public function getInvoiceDueDays(): int
    {
        return max(1, (int) Setting::getValue('invoice_due_days', '7'));
    }

    /**
     * Get owner/admin WhatsApp contact number.
     */
    public function getAdminWhatsappNumber(): string
    {
        return (string) Setting::getValue('admin_whatsapp_number', '6285559038021');
    }

    public function getAudioFadeInDuration(): float
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return (float) StationSetting::getValue($tenantId, 'audio_fade_in_duration', '2.0');
        }
        return (float) Setting::getValue('audio_fade_in_duration', '2.0');
    }

    public function setAudioFadeInDuration(float $duration): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'audio_fade_in_duration', (string) $duration);
        } else {
            Setting::setValue('audio_fade_in_duration', (string) $duration);
        }
    }

    public function getAudioFadeOutDuration(): float
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return (float) StationSetting::getValue($tenantId, 'audio_fade_out_duration', '2.0');
        }
        return (float) Setting::getValue('audio_fade_out_duration', '2.0');
    }

    public function setAudioFadeOutDuration(float $duration): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'audio_fade_out_duration', (string) $duration);
        } else {
            Setting::setValue('audio_fade_out_duration', (string) $duration);
        }
    }
}

