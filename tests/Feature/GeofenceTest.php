<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Station;
use App\Models\StationLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GeofenceTest extends TestCase
{
    use DatabaseTransactions;

    protected Role $adminRole;
    protected Role $userRole;
    protected Station $station;
    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(['name' => 'ADMIN'], ['description' => 'Admin']);
        $this->userRole = Role::firstOrCreate(['name' => 'GUEST_OFFICER'], ['description' => 'Guest Officer']);

        // Create a test station with Bandung Central coordinates
        $this->station = Station::create([
            'name' => 'Bandung Central',
            'code' => 'BDG',
            'is_active' => true,
        ]);

        // Create the location for the station (radius: 500 meters)
        StationLocation::create([
            'station_id' => $this->station->id,
            'latitude' => -6.9175,
            'longitude' => 107.6191,
            'radius_meter' => 500,
        ]);

        $this->operator = User::create([
            'name' => 'Operator BDG',
            'username' => 'operator_bdg',
            'email' => 'operator_bdg@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->userRole->id,
            'station_id' => $this->station->id,
        ]);
    }

    /**
     * Test when the operator is inside the station's geofence.
     */
    public function test_operator_inside_geofence(): void
    {
        // Coordinates very close to Bandung Central (within 100 meters)
        $response = $this->actingAs($this->operator)
            ->postJson('/geofence/status', [
                'latitude' => -6.9170,
                'longitude' => 107.6190,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'inside' => true,
            'requires_logout' => false,
        ]);
    }

    /**
     * Test when the operator is outside the station's geofence.
     */
    public function test_operator_outside_geofence(): void
    {
        // Coordinates far away from Bandung Central (Jakarta area)
        $response = $this->actingAs($this->operator)
            ->postJson('/geofence/status', [
                'latitude' => -6.2088,
                'longitude' => 106.8456,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'inside' => false,
        ]);
    }

    /**
     * Test when the operator is outside the station's geofence and grace period has expired.
     */
    public function test_operator_outside_geofence_expired(): void
    {
        // Place outside since timestamp 2 hours ago (expired)
        session([
            'geofence_verified' => true,
            'geofence_outside_since' => now()->subHours(2)->timestamp,
        ]);

        $response = $this->actingAs($this->operator)
            ->postJson('/geofence/status', [
                'latitude' => -6.2088,
                'longitude' => 106.8456,
            ]);

        $response->assertStatus(403);
        $response->assertJson([
            'inside' => false,
            'requires_logout' => true,
        ]);

        $this->assertFalse(session('geofence_verified'));
    }
}
