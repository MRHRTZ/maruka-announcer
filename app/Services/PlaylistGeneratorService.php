<?php

namespace App\Services;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Song;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PlaylistGeneratorService
{
    protected RecommendationService $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }

    public function generatePlaylist(User $user, array $initialSongData, int $totalCount): Playlist
    {
        return DB::transaction(function () use ($user, $initialSongData, $totalCount) {
            // 1. Save initial song
            $initialSong = Song::updateOrCreate(
                ['ytmusic_id' => $initialSongData['ytmusic_id']],
                [
                    'title' => $initialSongData['title'],
                    'artist' => $initialSongData['artist'],
                    'album' => $initialSongData['album'] ?? null,
                    'thumbnail' => $initialSongData['thumbnail'] ?? null,
                    'duration' => $initialSongData['duration'] ?? null,
                    'metadata' => $initialSongData['metadata'] ?? null,
                ]
            );

            // 2. Create the Playlist record
            $playlistName = 'Auto: ' . $initialSong->title . ' - ' . $initialSong->artist;
            $playlist = Playlist::create([
                'name' => $playlistName,
                'description' => 'Automatically generated chain recommendation starting with ' . $initialSong->title . '.',
                'is_generated' => true,
                'created_by' => $user->id,
            ]);

            // 3. Add initial song to playlist
            PlaylistItem::create([
                'playlist_id' => $playlist->id,
                'song_id' => $initialSong->id,
                'position' => 1,
            ]);

            $addedYtIds = [$initialSong->ytmusic_id];
            $currentYtId = $initialSong->ytmusic_id;
            $pos = 2;
            $maxAttempts = 5;
            $attempts = 0;

            // 4. Generate next songs via bulk/batch recommendations
            while ($pos <= $totalCount && $attempts < $maxAttempts) {
                $recs = $this->recommendationService->getRecommendations($currentYtId, 25);
                
                if (empty($recs)) {
                    // Backtrack to a random song in the playlist to get a new seed
                    if ($pos > 2) {
                        $prevItem = PlaylistItem::where('playlist_id', $playlist->id)
                            ->where('position', rand(1, $pos - 1))
                            ->with('song')
                            ->first();
                        if ($prevItem) {
                            $currentYtId = $prevItem->song->ytmusic_id;
                            $attempts++;
                            continue;
                        }
                    }
                    break;
                }

                $addedInThisBatch = 0;
                $lastAddedYtId = null;

                foreach ($recs as $rec) {
                    if ($pos > $totalCount) {
                        break;
                    }

                    if (!in_array($rec['ytmusic_id'], $addedYtIds)) {
                        // Save song
                        $nextSong = Song::updateOrCreate(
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

                        // Add to playlist
                        PlaylistItem::create([
                            'playlist_id' => $playlist->id,
                            'song_id' => $nextSong->id,
                            'position' => $pos,
                        ]);

                        $addedYtIds[] = $rec['ytmusic_id'];
                        $lastAddedYtId = $rec['ytmusic_id'];
                        $pos++;
                        $addedInThisBatch++;
                    }
                }

                if ($addedInThisBatch > 0) {
                    $currentYtId = $lastAddedYtId;
                    $attempts = 0; // reset attempts since we made progress
                } else {
                    // Backtrack to a random song in the playlist
                    if ($pos > 2) {
                        $prevItem = PlaylistItem::where('playlist_id', $playlist->id)
                            ->where('position', rand(1, $pos - 1))
                            ->with('song')
                            ->first();
                        if ($prevItem) {
                            $currentYtId = $prevItem->song->ytmusic_id;
                            $attempts++;
                            continue;
                        }
                    }
                    break;
                }
            }

            return $playlist;
        });
    }
}
