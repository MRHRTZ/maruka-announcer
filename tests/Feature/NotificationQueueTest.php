<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\Station;
use App\Models\User;
use App\Mail\NewStationRegistrationMail;
use App\Mail\StationStatusChangedMail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationQueueTest extends TestCase
{
    use DatabaseTransactions;

    protected Role $ownerRole;
    protected Role $adminRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ownerRole = Role::firstOrCreate(['name' => 'OWNER'], ['description' => 'Owner']);
        $this->adminRole = Role::firstOrCreate(['name' => 'ADMIN'], ['description' => 'Admin']);
    }

    /**
     * Test that new station registration queues a NewStationRegistrationMail.
     */
    public function test_new_station_registration_queues_email(): void
    {
        Mail::fake();

        // Set owner email setting
        Setting::setValue('owner_email', 'owner@maruka.test');

        $response = $this->post('/register', [
            'station_name' => 'Test Station Unique',
            'station_code' => 'UNIQREG',
            'latitude' => 0.0,
            'longitude' => 0.0,
            'radius_meter' => 100,
            'subscription_plan' => 'MONTHLY',
            'admin_name' => 'Test Admin Unique',
            'admin_username' => 'uniq_admin_username',
            'admin_email' => 'uniq_admin@maruka.test',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/');

        Mail::assertQueued(NewStationRegistrationMail::class, function ($mail) {
            return $mail->hasTo('owner@maruka.test');
        });
    }

    /**
     * Test that changing station license status queues StationStatusChangedMail to admin and owner.
     */
    public function test_station_license_status_change_queues_email(): void
    {
        Mail::fake();

        // Set owner email setting
        Setting::setValue('owner_email', 'owner@maruka.test');

        $suffix = uniqid();
        $station = Station::create([
            'name' => 'Test Station B',
            'code' => 'TSB_' . $suffix,
            'latitude' => 0.0,
            'longitude' => 0.0,
            'radius' => 100,
            'license_status' => 'TRIAL',
        ]);

        $admin = User::create([
            'name' => 'Admin User B',
            'username' => 'admin_user_b',
            'email' => 'admin_b@maruka.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->adminRole->id,
            'station_id' => $station->id,
        ]);

        // Change license status to ACTIVE to trigger the booted updated event
        $station->license_status = 'ACTIVE';
        $station->save();

        Mail::assertQueued(StationStatusChangedMail::class, function ($mail) {
            return $mail->hasTo('owner@maruka.test') && $mail->recipientRole === 'OWNER';
        });

        Mail::assertQueued(StationStatusChangedMail::class, function ($mail) {
            return $mail->hasTo('admin_b@maruka.test') && $mail->recipientRole === 'ADMIN';
        });
    }
}
