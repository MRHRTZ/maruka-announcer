<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class DefaultSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settingsService = app(\App\Services\SettingsService::class);
        $settings = [
            [
                'key' => 'safe_mode',
                'value' => '1',
                'description' => 'Enables/disables operator protection logic (seek protection, lock workflow, restricted queue actions).'
            ],
            [
                'key' => 'station_name',
                'value' => 'Maruka Central Station',
                'description' => 'Name of the current active railway station.'
            ],
            [
                'key' => 'system_version',
                'value' => '1.1.0',
                'description' => 'Application version code.'
            ],
            [
                'key' => 'terms_of_service_en',
                'value' => $settingsService->getDefaultTermsOfServiceEn(),
                'description' => 'Terms of service content in English.'
            ],
            [
                'key' => 'terms_of_service_id',
                'value' => $settingsService->getDefaultTermsOfServiceId(),
                'description' => 'Terms of service content in Indonesian.'
            ],
            [
                'key' => 'privacy_policy_en',
                'value' => $settingsService->getDefaultPrivacyPolicyEn(),
                'description' => 'Privacy policy content in English.'
            ],
            [
                'key' => 'privacy_policy_id',
                'value' => $settingsService->getDefaultPrivacyPolicyId(),
                'description' => 'Privacy policy content in Indonesian.'
            ],
            [
                'key' => 'terms_last_updated',
                'value' => now()->format('Y-m-d'),
                'description' => 'Last updated date for terms of service.'
            ],
            [
                'key' => 'privacy_last_updated',
                'value' => now()->format('Y-m-d'),
                'description' => 'Last updated date for privacy policy.'
            ],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // Seed Station Settings
        $mri = \App\Models\Station::where('code', 'MRI')->first();
        if ($mri) {
            \App\Models\StationSetting::updateOrCreate(['station_id' => $mri->id, 'key' => 'safe_mode'], ['value' => '1']);
            \App\Models\StationSetting::updateOrCreate(['station_id' => $mri->id, 'key' => 'station_theme'], ['value' => 'emerald']);
            \App\Models\StationSetting::updateOrCreate(['station_id' => $mri->id, 'key' => 'announcer_voice'], ['value' => 'female']);
        }

        $gmr = \App\Models\Station::where('code', 'GMR')->first();
        if ($gmr) {
            \App\Models\StationSetting::updateOrCreate(['station_id' => $gmr->id, 'key' => 'safe_mode'], ['value' => '0']);
            \App\Models\StationSetting::updateOrCreate(['station_id' => $gmr->id, 'key' => 'station_theme'], ['value' => 'indigo']);
            \App\Models\StationSetting::updateOrCreate(['station_id' => $gmr->id, 'key' => 'announcer_voice'], ['value' => 'male']);
        }
    }
}
