<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SaaSTenancyTest extends TestCase
{
    use DatabaseTransactions;

    protected Role $ownerRole;
    protected Role $adminRole;
    protected Role $userRole;
    protected Role $guestRole;

    protected function setUp(): void
    {
        parent::setUp();

        // Fetch or create Roles
        $this->ownerRole = Role::firstOrCreate(['name' => 'OWNER'], ['description' => 'Owner']);
        $this->adminRole = Role::firstOrCreate(['name' => 'ADMIN'], ['description' => 'Admin']);
        $this->userRole = Role::firstOrCreate(['name' => 'USER'], ['description' => 'User']);
        $this->guestRole = Role::firstOrCreate(['name' => 'GUEST_OFFICER'], ['description' => 'Guest']);
    }

    /**
     * Test unauthenticated users are redirected to login.
     */
    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $response = $this->get('/');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /**
     * Test that guest can access the welcome login page.
     */
    public function test_guest_can_access_welcome_login_page(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    /**
     * Test that Owner can access the Business Control Center.
     */
    public function test_owner_can_access_bcc_dashboard(): void
    {
        $owner = User::updateOrCreate(
            ['email' => 'owner_test_bcc@maruka.id'],
            [
                'name' => 'Platform Owner Test',
                'username' => 'owner_admin_test_' . rand(100, 999),
                'password' => bcrypt('password123'),
                'role_id' => $this->ownerRole->id,
            ]
        );

        $response = $this->actingAs($owner)->get('/owner');
        $response->assertStatus(200);
    }

    /**
     * Test that Station Admins/Operators cannot access the BCC dashboard.
     */
    public function test_non_owner_cannot_access_bcc_dashboard(): void
    {
        $station = Station::create([
            'name' => 'Bandung Central',
            'code' => 'BDG',
            'latitude' => -6.9175,
            'longitude' => 107.6191,
            'radius' => 500,
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Station Admin',
            'username' => 'admin_bdg',
            'email' => 'admin@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->adminRole->id,
            'station_id' => $station->id,
        ]);

        $response = $this->actingAs($admin)->get('/owner');
        $response->assertStatus(403);
    }

    /**
     * Test that stations with unpaid invoices or expired subscriptions are redirected to billing.
     */
    public function test_station_with_pending_invoice_is_redirected_to_billing(): void
    {
        $station = Station::create([
            'name' => 'Surabaya Gubeng',
            'code' => 'SGU',
            'latitude' => -7.2654,
            'longitude' => 112.7519,
            'radius' => 500,
            'is_active' => true,
            'license_status' => 'EXPIRED',
        ]);

        $operator = User::create([
            'name' => 'Operator SGU',
            'username' => 'operator_sgu',
            'email' => 'operator@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->userRole->id,
            'station_id' => $station->id,
        ]);

        // Create an unpaid invoice
        Invoice::create([
            'station_id' => $station->id,
            'invoice_number' => 'INV-TEST-001',
            'plan' => 'MONTHLY',
            'amount' => 150000,
            'status' => 'PENDING',
            'due_date' => now()->addDays(7),
        ]);

        // Place operator inside geofence session (bypasses geofence check middleware redirect)
        session(['geofence_verified' => true]);

        $response = $this->actingAs($operator)->get('/');
        
        // Should be redirected to billing due to TenantScopeMiddleware checking license status
        $response->assertStatus(302);
        $response->assertRedirect('/billing');
    }

    /**
     * Test that creating a station automatically provisions a guest officer account,
     * and soft-deleting it marks the station and users as trashed.
     * Restoring the station brings everything back.
     */
    public function test_station_lifecycle_guest_officer_provisioning_and_deletion(): void
    {
        $stationService = app(\App\Services\StationService::class);

        // 1. Create a station
        $station = $stationService->createStation([
            'name' => 'Malang Kota Baru',
            'code' => 'ML',
            'address' => 'Malang, Jawa Timur',
            'latitude' => -7.9782,
            'longitude' => 112.6378,
            'radius_meter' => 300,
            'subscription_plan' => 'MONTHLY',
            'license_status' => 'ACTIVE',
        ]);

        // Assert station exists
        $this->assertDatabaseHas('stations', ['id' => $station->id, 'name' => 'Malang Kota Baru']);

        // Assert location is created
        $this->assertDatabaseHas('station_locations', ['station_id' => $station->id, 'latitude' => -7.9782]);

        // Assert guest officer is automatically created
        $this->assertDatabaseHas('users', [
            'station_id' => $station->id,
            'username' => 'guest_ml',
            'role_id' => $this->guestRole->id
        ]);

        // 2. Soft-delete the station
        $stationService->deleteStation($station);

        // Assert station is soft-deleted (record exists but deleted_at is set)
        $this->assertSoftDeleted('stations', ['id' => $station->id]);

        // Assert location is NOT deleted (stays intact, scoped by station_id)
        $this->assertDatabaseHas('station_locations', ['station_id' => $station->id]);

        // Assert guest officer is soft-deleted
        $this->assertSoftDeleted('users', [
            'station_id' => $station->id,
            'username' => 'guest_ml'
        ]);

        // 3. Restore the station
        $stationService->restoreStation($station);

        // Assert station is restored (deleted_at is null)
        $this->assertDatabaseHas('stations', ['id' => $station->id, 'deleted_at' => null]);

        // Assert guest officer is restored
        $this->assertDatabaseHas('users', [
            'station_id' => $station->id,
            'username' => 'guest_ml',
            'deleted_at' => null
        ]);
    }

    /**
     * Test that Owner can permanently delete a user from the database.
     */
    public function test_owner_can_permanently_delete_user(): void
    {
        $owner = User::create([
            'name' => 'Platform Owner Test',
            'username' => 'owner_test_del',
            'email' => 'owner_del@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->ownerRole->id,
        ]);

        $station = Station::create([
            'name' => 'Bandung Central',
            'code' => 'BDG_DEL',
            'latitude' => -6.9175,
            'longitude' => 107.6191,
            'radius' => 500,
            'is_active' => true,
        ]);

        $userToDelete = User::create([
            'name' => 'User To Delete',
            'username' => 'user_to_delete',
            'email' => 'delete_me@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->userRole->id,
            'station_id' => $station->id,
        ]);

        // Attempt deletion via owner route
        $response = $this->actingAs($owner)->delete(route('owner.users.destroy', $userToDelete));

        $response->assertStatus(302);
        // Verify user is completely removed from database (hard-deleted, not soft-deleted)
        $this->assertDatabaseMissing('users', ['id' => $userToDelete->id]);
    }
}

