<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Models\GoogleAccount;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\YoutubePlaylist;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class YouTubePlaylistSyncTest extends TestCase
{
    use DatabaseTransactions;

    protected Role $userRole;
    protected Station $station;
    protected User $operator;
    protected GoogleAccount $googleAccount;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure user role exists
        $this->userRole = Role::firstOrCreate(['name' => 'USER'], ['description' => 'User']);

        // Create a station
        $this->station = Station::firstOrCreate(
            ['code' => 'BDG_SYNC'],
            [
                'name' => 'Bandung Sync Station',
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'radius' => 500,
                'is_active' => true,
            ]
        );

        // Create an operator user
        $this->operator = User::create([
            'name' => 'Sync Operator',
            'username' => 'sync_operator',
            'email' => 'sync_operator@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->userRole->id,
            'station_id' => $this->station->id,
            'is_verified' => true,
        ]);

        // Place operator inside geofence session and set active tenant
        session(['geofence_verified' => true]);
        app(\App\Tenancy\TenantManager::class)->setTenant($this->station);
    }

    /**
     * Test fetching YouTube playlists fails if no Google account is connected.
     */
    public function test_fetching_playlists_fails_without_google_account(): void
    {
        $response = $this->actingAs($this->operator)
            ->getJson('/api/youtube/playlists');

        $response->assertStatus(400);
        $response->assertJsonFragment(['error' => 'Akun Google belum terhubung.']);
    }

    /**
     * Test fetching YouTube playlists returns mock playlists when connected with a mock token.
     */
    public function test_fetching_playlists_succeeds_with_connected_google_account(): void
    {
        // Connect a mock Google account
        GoogleAccount::create([
            'user_id' => $this->operator->id,
            'google_id' => '1234567890',
            'email' => 'sync_operator@gmail.com',
            'access_token' => 'mock_access_token_123',
            'token_expires_at' => now()->addHour(),
        ]);

        $response = $this->actingAs($this->operator)
            ->getJson('/api/youtube/playlists');

        $response->assertStatus(200);
        $response->assertJsonCount(2);
        $response->assertJsonPath('0.id', 'PL_MOCK_PLAYLIST_1');
        $response->assertJsonPath('1.id', 'PL_MOCK_PLAYLIST_2');
    }

    /**
     * Test syncing a playlist from YouTube successfully creates local records and tracks.
     */
    public function test_syncing_youtube_playlist_saves_songs_and_playlist(): void
    {
        // Connect a mock Google account
        $account = GoogleAccount::create([
            'user_id' => $this->operator->id,
            'google_id' => '1234567890',
            'email' => 'sync_operator@gmail.com',
            'access_token' => 'mock_access_token_123',
            'token_expires_at' => now()->addHour(),
        ]);

        $response = $this->actingAs($this->operator)
            ->postJson('/api/youtube/playlists/sync', [
                'youtube_playlist_id' => 'PL_MOCK_PLAYLIST_1'
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verify local playlist is created
        $this->assertDatabaseHas('playlists', [
            'station_id' => $this->station->id,
            'name' => '[YouTube] Mock YouTube Rock Playlist',
            'is_generated' => true,
        ]);

        $localPlaylist = Playlist::where('station_id', $this->station->id)
            ->where('name', '[YouTube] Mock YouTube Rock Playlist')
            ->first();

        $this->assertNotNull($localPlaylist);

        // Verify tracker record
        $this->assertDatabaseHas('youtube_playlists', [
            'google_account_id' => $account->id,
            'youtube_playlist_id' => 'PL_MOCK_PLAYLIST_1',
            'title' => 'Mock YouTube Rock Playlist',
            'sync_status' => 'success',
        ]);

        // Verify songs cataloged
        $this->assertDatabaseHas('songs', [
            'ytmusic_id' => 'mock_vid_1',
            'title' => 'Mock Rock Song 1',
        ]);

        $this->assertDatabaseHas('songs', [
            'ytmusic_id' => 'mock_vid_2',
            'title' => 'Mock Rock Song 2',
        ]);

        // Verify playlist items
        $this->assertCount(2, $localPlaylist->songs);
    }
}
