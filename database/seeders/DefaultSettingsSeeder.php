<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class DefaultSettingsSeeder extends Seeder
{
    public function run(): void
    {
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
                'value' => '1.0.0',
                'description' => 'Application version code.'
            ]
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
