<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Models\Song;
use App\Models\QueueItem;
use App\Services\QueueService;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class QueueRecommendationLoopTest extends TestCase
{
    use DatabaseTransactions;

    protected Role $userRole;
    protected Station $station;
    protected User $operator;
    protected QueueService $queueService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRole = Role::firstOrCreate(['name' => 'USER'], ['description' => 'User']);
        $this->station = Station::firstOrCreate(
            ['code' => 'BDG_REC'],
            [
                'name' => 'Bandung Central Rec',
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'radius' => 500,
                'is_active' => true,
            ]
        );

        $this->operator = User::create([
            'name' => 'Operator Test',
            'username' => 'operator_test_rec',
            'email' => 'operator_test_rec@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->userRole->id,
            'station_id' => $this->station->id,
        ]);

        // Set active tenant for database seeding / preparation in test
        app(\App\Tenancy\TenantManager::class)->setTenant($this->station);

        $this->queueService = app(QueueService::class);
    }

    /**
     * Test auto recommendation filters out duplicate songs.
     */
    public function test_auto_recommendation_filters_duplicates(): void
    {
        session(['geofence_verified' => true]);

        $song = Song::create([
            'ytmusic_id' => 'song_123',
            'title' => 'Test Repeating Song',
            'artist' => 'Test Artist',
            'duration' => 200,
        ]);

        // Setup 1 song in queue
        $queue = $this->queueService->getActiveQueue($this->operator);
        $queueItem = QueueItem::create([
            'queue_id' => $queue->id,
            'song_id' => $song->id,
            'position' => 1,
            'is_played' => true,
        ]);

        // Mock the RecommendationService
        $this->mock(RecommendationService::class, function ($mock) use ($song) {
            $mock->shouldReceive('getRecommendations')
                ->with('song_123', 5)
                ->andReturn([
                    [
                        'ytmusic_id' => 'song_123', // Already in queue
                        'title' => 'Test Repeating Song',
                        'artist' => 'Test Artist',
                        'album' => 'Test Album',
                        'thumbnail' => 'http://example.com/thumb.jpg',
                        'duration' => 200,
                        'metadata' => []
                    ],
                    [
                        'ytmusic_id' => 'rec_unique_1', // Unique
                        'title' => 'Unique Recommendation',
                        'artist' => 'Unique Artist',
                        'album' => 'Unique Album',
                        'thumbnail' => 'http://example.com/thumb2.jpg',
                        'duration' => 180,
                        'metadata' => []
                    ]
                ]);
        });

        // Get details (which triggers checkAndAppendRecommendations)
        $response = $this->actingAs($this->operator)
            ->getJson('/api/queue');

        $response->assertStatus(200);

        // Verify that checkAndAppendRecommendations only appended the unique recommendation
        $items = QueueItem::where('queue_id', $queue->id)->get();
        // Should contain original song + unique recommended song (total 2)
        $this->assertCount(2, $items);
        $this->assertEquals('song_123', $items[0]->song->ytmusic_id);
        $this->assertEquals('rec_unique_1', $items[1]->song->ytmusic_id);
        $this->assertTrue($items[1]->is_recommended);
        $this->assertFalse($items[1]->is_played);
    }

    /**
     * Test manual recommendations filters out duplicate songs.
     */
    public function test_manual_recommendations_filters_duplicates(): void
    {
        session(['geofence_verified' => true]);

        $song = Song::create([
            'ytmusic_id' => 'song_456',
            'title' => 'Manual Rec Test',
            'artist' => 'Manual Artist',
            'duration' => 150,
        ]);

        $queue = $this->queueService->getActiveQueue($this->operator);
        QueueItem::create([
            'queue_id' => $queue->id,
            'song_id' => $song->id,
            'position' => 1,
            'is_played' => false,
        ]);

        // Mock the RecommendationService
        $this->mock(RecommendationService::class, function ($mock) {
            $mock->shouldReceive('getRecommendations')
                ->with('song_456', 5)
                ->andReturn([
                    [
                        'ytmusic_id' => 'song_456', // Already in queue
                        'title' => 'Manual Rec Test',
                        'artist' => 'Manual Artist',
                        'album' => 'Manual Album',
                        'thumbnail' => 'http://example.com/thumb.jpg',
                        'duration' => 150,
                        'metadata' => []
                    ],
                    [
                        'ytmusic_id' => 'rec_unique_2', // Unique
                        'title' => 'Unique Manual Recommendation',
                        'artist' => 'Unique Artist 2',
                        'album' => 'Unique Album 2',
                        'thumbnail' => 'http://example.com/thumb2.jpg',
                        'duration' => 220,
                        'metadata' => []
                    ]
                ]);
        });

        // Post to append manual recommendations
        $response = $this->actingAs($this->operator)
            ->postJson('/api/queue/recommendations');

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verify only unique rec was added
        $items = QueueItem::where('queue_id', $queue->id)->get();
        $this->assertCount(2, $items);
        $this->assertEquals('song_456', $items[0]->song->ytmusic_id);
        $this->assertEquals('rec_unique_2', $items[1]->song->ytmusic_id);
    }

    /**
     * Test that adding a song already in the queue (unplayed) does not create duplicates,
     * but adding a song that was already played is allowed.
     */
    public function test_add_song_avoids_duplicates_for_unplayed_songs_but_allows_readding_played_songs(): void
    {
        session(['geofence_verified' => true]);

        $song = Song::create([
            'ytmusic_id' => 'song_dup_789',
            'title' => 'Duplicate Prevention Test',
            'artist' => 'Dup Artist',
            'duration' => 180,
        ]);

        $queue = $this->queueService->getActiveQueue($this->operator);

        // 1. Add song first time (unplayed)
        $item1 = $this->queueService->addSongToQueue($this->operator, [
            'ytmusic_id' => $song->ytmusic_id,
            'title' => $song->title,
            'artist' => $song->artist,
            'duration' => $song->duration,
        ]);

        // 2. Add the exact same song again (while unplayed)
        $item2 = $this->queueService->addSongToQueue($this->operator, [
            'ytmusic_id' => $song->ytmusic_id,
            'title' => $song->title,
            'artist' => $song->artist,
            'duration' => $song->duration,
        ]);

        // Verify it returned the same database row ID because it was unplayed
        $this->assertEquals($item1->id, $item2->id);
        $this->assertEquals(1, QueueItem::where('queue_id', $queue->id)->count());

        // 3. Mark it as played
        $this->queueService->markAsPlayed($item1->id);
        $this->assertTrue($item1->fresh()->is_played);

        // 4. Add the exact same song again (since it is now played, we can add it again)
        $item3 = $this->queueService->addSongToQueue($this->operator, [
            'ytmusic_id' => $song->ytmusic_id,
            'title' => $song->title,
            'artist' => $song->artist,
            'duration' => $song->duration,
        ]);

        // Verify it returned a new queue item
        $this->assertNotEquals($item1->id, $item3->id);
        $this->assertEquals(2, QueueItem::where('queue_id', $queue->id)->count());
        $this->assertFalse($item3->fresh()->is_played);
    }
}
