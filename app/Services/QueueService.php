<?php

namespace App\Services;

use App\Models\Queue;
use App\Models\QueueItem;
use App\Models\Song;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Services\RecommendationService;

class QueueService
{
    protected RecommendationService $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }
    /**
     * Get or create the active queue for a user.
     */
    public function getActiveQueue(User $user): Queue
    {
        return Queue::firstOrCreate(
            [
                'created_by' => $user->id,
                'is_active' => true
            ],
            [
                'name' => 'Active Queue for ' . $user->name,
            ]
        );
    }

    /**
     * Add a song to the active queue.
     */
    public function addSongToQueue(User $user, array $songData): QueueItem
    {
        $existingSong = Song::where('ytmusic_id', $songData['ytmusic_id'])->first();
        if ($existingSong && isset($existingSong->metadata['unavailable']) && $existingSong->metadata['unavailable'] === true) {
            abort(422, 'This track is marked as unavailable and cannot be added.');
        }

        $queue = $this->getActiveQueue($user);
        
        $song = Song::updateOrCreate(
            ['ytmusic_id' => $songData['ytmusic_id']],
            [
                'title' => $songData['title'],
                'artist' => $songData['artist'],
                'album' => $songData['album'] ?? null,
                'thumbnail' => $songData['thumbnail'] ?? null,
                'duration' => $songData['duration'] ?? null,
                'metadata' => $songData['metadata'] ?? null,
            ]
        );

        $nextPos = ($queue->queueItems()->max('position') ?? 0) + 1;

        $existingItem = QueueItem::where('queue_id', $queue->id)
            ->where('song_id', $song->id)
            ->where('is_played', false)
            ->first();

        if ($existingItem) {
            return $existingItem;
        }

        return QueueItem::create([
            'queue_id' => $queue->id,
            'song_id' => $song->id,
            'position' => $nextPos,
            'is_played' => false,
            'is_playlist' => $songData['is_playlist'] ?? false,
        ]);
    }

    /**
     * Get the next unplayed song from the queue.
     */
    public function getNextUnplayed(User $user): ?QueueItem
    {
        $queue = $this->getActiveQueue($user);
        return $queue->queueItems()
            ->where('is_played', false)
            ->orderBy('position', 'asc')
            ->first();
    }

    /**
     * Mark a queue item as played.
     */
    public function markAsPlayed(int $queueItemId): void
    {
        $item = QueueItem::find($queueItemId);
        if ($item) {
            $item->update([
                'is_played' => true,
                'is_recommended' => false,
            ]);

            // Also mark all previous unplayed items in the same queue as played
            QueueItem::where('queue_id', $item->queue_id)
                ->where('position', '<', $item->position)
                ->where('is_played', false)
                ->update(['is_played' => true]);

            // Also mark all subsequent played items in the same queue as unplayed
            QueueItem::where('queue_id', $item->queue_id)
                ->where('position', '>', $item->position)
                ->where('is_played', true)
                ->update(['is_played' => false]);
        }
    }

    /**
     * Mark a queue item as unplayed.
     */
    public function markAsUnplayed(int $queueItemId): void
    {
        $item = QueueItem::find($queueItemId);
        if ($item) {
            $item->update([
                'is_played' => false,
            ]);
        }
    }

    /**
     * Clear the active queue.
     */
    public function clearQueue(User $user): void
    {
        $queue = $this->getActiveQueue($user);
        $queue->queueItems()->delete();
    }

    /**
     * Remove a specific item from the queue.
     */
    public function removeQueueItem(int $queueItemId): void
    {
        QueueItem::destroy($queueItemId);
    }

    /**
     * Reorder queue items.
     */
    public function reorderQueue(User $user, array $itemIds): void
    {
        $queue = $this->getActiveQueue($user);
        
        DB::transaction(function () use ($queue, $itemIds) {
            foreach ($itemIds as $index => $id) {
                QueueItem::where('id', $id)
                    ->where('queue_id', $queue->id)
                    ->update(['position' => $index + 1]);
            }
        });
    }

    /**
     * Check if queue is running low and automatically append recommendations.
     */
    public function checkAndAppendRecommendations(User $user): void
    {
        $queue = $this->getActiveQueue($user);
        
        // Count unplayed items
        $unplayedCount = QueueItem::where('queue_id', $queue->id)
            ->where('is_played', false)
            ->count();
            
        if ($unplayedCount <= 1) {
            // Find the last song in the queue to recommend based on
            $lastItem = QueueItem::where('queue_id', $queue->id)
                ->with('song')
                ->orderBy('position', 'desc')
                ->first();
                
            if ($lastItem && $lastItem->song && !empty($lastItem->song->ytmusic_id)) {
                $limit = (int) \App\Models\Setting::getValue('recommendations_count', '5');
                
                // Fetch recommendations using YTMusic API
                $recs = $this->recommendationService->getRecommendations($lastItem->song->ytmusic_id, $limit);
                
                if (!empty($recs)) {
                    $nextPos = $lastItem->position + 1;
                    $count = 0;
                    
                    foreach ($recs as $rec) {
                        if ($count >= $limit) {
                            break;
                        }
                        
                        // Skip if the song is marked as unavailable
                        $isUnavailable = Song::where('ytmusic_id', $rec['ytmusic_id'])
                            ->where('metadata->unavailable', true)
                            ->exists();
                        if ($isUnavailable) {
                            continue;
                        }

                        // Check if we already have this song in the queue (played or unplayed) to avoid duplicates
                        $alreadyInQueue = QueueItem::where('queue_id', $queue->id)
                            ->whereHas('song', function ($query) use ($rec) {
                                $query->where('ytmusic_id', $rec['ytmusic_id']);
                            })
                            ->exists();
                            
                        if ($alreadyInQueue) {
                            continue;
                        }
                        
                        $song = Song::updateOrCreate(
                            ['ytmusic_id' => $rec['ytmusic_id']],
                            [
                                'title' => $rec['title'],
                                'artist' => $rec['artist'],
                                'album' => $rec['album'] ?? null,
                                'thumbnail' => $rec['thumbnail'] ?? null,
                                'duration' => $rec['duration'] ?? null,
                                'metadata' => $rec['metadata'] ?? null,
                            ]
                        );
                        
                        QueueItem::create([
                            'queue_id' => $queue->id,
                            'song_id' => $song->id,
                            'position' => $nextPos++,
                            'is_played' => false,
                            'is_recommended' => true,
                        ]);
                        
                        $count++;
                    }
                }
            }
        }
    }

    /**
     * Manually append recommendations to the queue based on the last song.
     */
    public function appendManualRecommendations(User $user): bool
    {
        $queue = $this->getActiveQueue($user);
        
        // Find the last song in the queue to recommend based on (played or unplayed)
        $lastItem = QueueItem::where('queue_id', $queue->id)
            ->with('song')
            ->orderBy('position', 'desc')
            ->first();
            
        if (!$lastItem || !$lastItem->song || empty($lastItem->song->ytmusic_id)) {
            return false;
        }

        $limit = (int) \App\Models\Setting::getValue('recommendations_count', '5');
        
        // Fetch recommendations using YTMusic API
        $recs = $this->recommendationService->getRecommendations($lastItem->song->ytmusic_id, $limit);
        
        if (empty($recs)) {
            return false;
        }

        $nextPos = $lastItem->position + 1;
        $count = 0;
        
        foreach ($recs as $rec) {
            if ($count >= $limit) {
                break;
            }
            
            // Skip if the song is marked as unavailable
            $isUnavailable = Song::where('ytmusic_id', $rec['ytmusic_id'])
                ->where('metadata->unavailable', true)
                ->exists();
            if ($isUnavailable) {
                continue;
            }

            // Check if we already have this song in the queue (played or unplayed) to avoid duplicates
            $alreadyInQueue = QueueItem::where('queue_id', $queue->id)
                ->whereHas('song', function ($query) use ($rec) {
                    $query->where('ytmusic_id', $rec['ytmusic_id']);
                })
                ->exists();
                
            if ($alreadyInQueue) {
                continue;
            }
            
            $song = Song::updateOrCreate(
                ['ytmusic_id' => $rec['ytmusic_id']],
                [
                    'title' => $rec['title'],
                    'artist' => $rec['artist'],
                    'album' => $rec['album'] ?? null,
                    'thumbnail' => $rec['thumbnail'] ?? null,
                    'duration' => $rec['duration'] ?? null,
                    'metadata' => $rec['metadata'] ?? null,
                ]
            );
            
            QueueItem::create([
                'queue_id' => $queue->id,
                'song_id' => $song->id,
                'position' => $nextPos++,
                'is_played' => false,
                'is_recommended' => true,
            ]);
            
            $count++;
        }

        return $count > 0;
    }

    /**
     * Get the current now playing and full queue list.
     */
    public function getQueueDetails(User $user): array
    {
        $this->checkAndAppendRecommendations($user);

        $queue = $this->getActiveQueue($user);
        $items = QueueItem::where('queue_id', $queue->id)
            ->with('song')
            ->orderBy('position', 'asc')
            ->get();

        $nowPlaying = $items->where('is_played', true)->sortByDesc('position')->first();
        $nextQueue = $items->where('is_played', false)->values();

        return [
            'now_playing' => $nowPlaying ? $nowPlaying->song : null,
            'now_playing_item_id' => $nowPlaying ? $nowPlaying->id : null,
            'next_queue' => $nextQueue,
            'full_queue' => $items,
            'recommendations_count' => (int) \App\Models\Setting::getValue('recommendations_count', '5'),
        ];
    }
}
