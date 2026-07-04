<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Song;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PlaylistGeneratorTest extends TestCase
{
    use DatabaseTransactions;

    protected Role $ownerRole;
    protected Role $adminRole;
    protected Role $userRole;
    protected Station $station;
    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure roles exist
        $this->ownerRole = Role::firstOrCreate(['name' => 'OWNER'], ['description' => 'Owner']);
        $this->adminRole = Role::firstOrCreate(['name' => 'ADMIN'], ['description' => 'Admin']);
        $this->userRole = Role::firstOrCreate(['name' => 'USER'], ['description' => 'User']);

        // Create a station
        $this->station = Station::firstOrCreate(
            ['code' => 'BDG'],
            [
                'name' => 'Bandung Central',
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'radius' => 500,
                'is_active' => true,
            ]
        );

        // Create an operator user
        $this->operator = User::create([
            'name' => 'Operator BDG',
            'username' => 'operator_bdg_test',
            'email' => 'operator_bdg_test@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->userRole->id,
            'station_id' => $this->station->id,
        ]);
    }

    /**
     * Test bulk playlist generation endpoint.
     */
    public function test_playlist_generation_generates_correct_amount_of_tracks(): void
    {
        // Place operator inside geofence session
        session(['geofence_verified' => true]);

        // Mock the RecommendationService
        $this->mock(RecommendationService::class, function ($mock) {
            // First call (with seed seed_123) returns rec_1 and rec_2
            $mock->shouldReceive('getRecommendations')
                ->with('seed_123', 25)
                ->andReturn([
                    [
                        'ytmusic_id' => 'rec_1',
                        'title' => 'Recommendation Song 1',
                        'artist' => 'Artist 1',
                        'album' => 'Album 1',
                        'thumbnail' => 'http://example.com/thumb1.jpg',
                        'duration' => 180,
                        'metadata' => []
                    ],
                    [
                        'ytmusic_id' => 'rec_2',
                        'title' => 'Recommendation Song 2',
                        'artist' => 'Artist 2',
                        'album' => 'Album 2',
                        'thumbnail' => 'http://example.com/thumb2.jpg',
                        'duration' => 200,
                        'metadata' => []
                    ]
                ]);

            // Second call (with seed rec_2) returns rec_3 and rec_4
            $mock->shouldReceive('getRecommendations')
                ->with('rec_2', 25)
                ->andReturn([
                    [
                        'ytmusic_id' => 'rec_3',
                        'title' => 'Recommendation Song 3',
                        'artist' => 'Artist 3',
                        'album' => 'Album 3',
                        'thumbnail' => 'http://example.com/thumb3.jpg',
                        'duration' => 220,
                        'metadata' => []
                    ],
                    [
                        'ytmusic_id' => 'rec_4',
                        'title' => 'Recommendation Song 4',
                        'artist' => 'Artist 4',
                        'album' => 'Album 4',
                        'thumbnail' => 'http://example.com/thumb4.jpg',
                        'duration' => 240,
                        'metadata' => []
                    ]
                ]);
        });

        $payload = [
            'ytmusic_id' => 'seed_123',
            'title' => 'Seed Song Title',
            'artist' => 'Seed Song Artist',
            'album' => 'Seed Song Album',
            'thumbnail' => 'http://example.com/seed.jpg',
            'duration' => 150,
            'count' => 5
        ];

        $response = $this->actingAs($this->operator)
            ->postJson('/api/playlists/generate', $payload);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verify database records
        $playlistId = $response->json('playlist.id');
        $this->assertNotNull($playlistId);

        $playlist = Playlist::with('songs')->find($playlistId);
        $this->assertNotNull($playlist);
        
        // Playlist should contain: 1 seed + 2 recommendations from first call + 2 recommendations from second call = 5 songs
        $this->assertCount(5, $playlist->songs);

        $this->assertEquals('Auto: Seed Song Title - Seed Song Artist', $playlist->name);
        $this->assertEquals('seed_123', $playlist->songs[0]->ytmusic_id);
        $this->assertEquals('rec_1', $playlist->songs[1]->ytmusic_id);
        $this->assertEquals('rec_2', $playlist->songs[2]->ytmusic_id);
        $this->assertEquals('rec_3', $playlist->songs[3]->ytmusic_id);
        $this->assertEquals('rec_4', $playlist->songs[4]->ytmusic_id);
    }
}
