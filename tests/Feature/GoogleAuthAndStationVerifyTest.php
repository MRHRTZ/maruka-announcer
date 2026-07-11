<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Station;
use App\Models\StationLocation;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GoogleAuthAndStationVerifyTest extends TestCase
{
    use DatabaseTransactions;

    protected Role $userRole;
    protected Role $ownerRole;
    protected Station $stationBDG;
    protected Station $stationJKT;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRole = Role::firstOrCreate(['name' => 'USER'], ['description' => 'User']);
        $this->ownerRole = Role::firstOrCreate(['name' => 'OWNER'], ['description' => 'Owner']);

        $suffix = uniqid();

        // Create stations
        $this->stationBDG = Station::create([
            'name' => 'Stasiun Bandung Test',
            'code' => 'BD_' . $suffix,
            'is_active' => true,
        ]);
        StationLocation::create([
            'station_id' => $this->stationBDG->id,
            'latitude' => -6.9175,
            'longitude' => 107.6191,
            'radius_meter' => 500,
        ]);

        $this->stationJKT = Station::create([
            'name' => 'Stasiun Gambir Test',
            'code' => 'GMR_' . $suffix,
            'is_active' => true,
        ]);
        StationLocation::create([
            'station_id' => $this->stationJKT->id,
            'latitude' => -6.1768,
            'longitude' => 106.8306,
            'radius_meter' => 500,
        ]);
    }

    /**
     * Test Google login redirect behavior under different modes.
     */
    public function test_google_login_redirects_to_mock_in_development(): void
    {
        // Set setting state to development
        Setting::setValue('google_auth_state', 'development');

        $response = $this->get('/auth/google');
        $response->assertRedirect(route('google_login.mock'));
    }

    /**
     * Test first-time mock Google login redirects to station verify.
     */
    public function test_first_time_google_login_needs_station_verification(): void
    {
        $email = 'new_google_user@gmail.com';
        $name = 'New Google User';
        $avatarUrl = 'https://lh3.googleusercontent.com/a/some-avatar-url';

        $response = $this->post('/auth/google/mock', [
            'email' => $email,
            'name' => $name,
            'avatar_url' => $avatarUrl,
        ]);

        $response->assertRedirect(route('station.verify'));

        // Check if user is created and unverified
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertFalse($user->is_verified);
        $this->assertNull($user->station_id);
        $this->assertEquals($avatarUrl, $user->avatar_url);

        // Accessing dashboard when unverified should redirect back to station verify
        $dashboardResponse = $this->actingAs($user)->get(route('dashboard'));
        $dashboardResponse->assertRedirect(route('station.verify'));
    }

    /**
     * Test station verification with GPS coordinates.
     */
    public function test_station_verification_flows(): void
    {
        $user = User::create([
            'name' => 'Unverified User',
            'username' => 'unverified_user',
            'email' => 'unverified@gmail.com',
            'role_id' => $this->userRole->id,
            'is_verified' => false,
            'station_id' => null,
        ]);

        // 1. Submit coordinates outside any station
        $responseOutside = $this->actingAs($user)->post('/station/verify', [
            'latitude' => -7.5000,
            'longitude' => 110.0000,
        ]);
        $responseOutside->assertSessionHas('error');
        $user->refresh();
        $this->assertFalse($user->is_verified);

        // 2. Submit coordinates inside Stasiun Bandung
        $responseInside = $this->actingAs($user)->post('/station/verify', [
            'latitude' => -6.9175,
            'longitude' => 107.6191,
        ]);
        $responseInside->assertRedirect(route('dashboard'));
        $user->refresh();
        $this->assertTrue($user->is_verified);
        // Station ID should be assigned to any station at the Bandung coordinates
        // (may be an existing station in DB, not just the test-created one)
        $this->assertNotNull($user->station_id);
    }

    /**
     * Test that Google login fails if the user does not approve the YouTube readonly scope.
     */
    public function test_google_login_fails_without_youtube_scope(): void
    {
        $mockUser = \Mockery::mock(\Laravel\Socialite\Two\User::class);
        $mockUser->shouldReceive('getId')->andReturn('mock_123');
        $mockUser->shouldReceive('getEmail')->andReturn('user@gmail.com');
        $mockUser->shouldReceive('getName')->andReturn('Mock User');
        $mockUser->shouldReceive('getAvatar')->andReturn('avatar.jpg');
        $mockUser->token = 'mock_token';
        // approvedScopes is a property on User. Let's make sure it does NOT contain youtube scope:
        $mockUser->approvedScopes = ['email', 'profile']; 

        $mockProvider = \Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $mockProvider->shouldReceive('stateless')->andReturnSelf();
        $mockProvider->shouldReceive('user')->andReturn($mockUser);

        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($mockProvider);

        // Run OAuth callback
        Setting::setValue('google_auth_state', 'production'); // Force OAuth callback path
        $response = $this->get('/auth/google/callback');

        // It should redirect to welcome with an error message
        $response->assertRedirect(route('welcome'));
        $response->assertSessionHas('error', 'Akses YouTube wajib disetujui (dicentang) untuk menggunakan aplikasi ini. Silakan masuk kembali.');
    }

    /**
     * Test that Google login succeeds if the user approves the YouTube readonly scope.
     */
    public function test_google_login_succeeds_with_youtube_scope(): void
    {
        $mockUser = \Mockery::mock(\Laravel\Socialite\Two\User::class);
        $mockUser->shouldReceive('getId')->andReturn('mock_123');
        $mockUser->shouldReceive('getEmail')->andReturn('user@gmail.com');
        $mockUser->shouldReceive('getName')->andReturn('Mock User');
        $mockUser->shouldReceive('getAvatar')->andReturn('avatar.jpg');
        $mockUser->token = 'mock_token';
        // Add required youtube scope
        $mockUser->approvedScopes = ['https://www.googleapis.com/auth/youtube.readonly', 'email', 'profile']; 

        $mockProvider = \Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $mockProvider->shouldReceive('stateless')->andReturnSelf();
        $mockProvider->shouldReceive('user')->andReturn($mockUser);

        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($mockProvider);

        // Run OAuth callback
        Setting::setValue('google_auth_state', 'production');
        $response = $this->get('/auth/google/callback');

        // First-time logins get redirected to station verification page
        $response->assertRedirect(route('station.verify'));
    }
}
