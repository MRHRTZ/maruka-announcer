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

            // 4. Generate next songs via chain recommendations
            for ($pos = 2; $pos <= $totalCount; $pos++) {
                $recs = $this->recommendationService->getRecommendations($currentYtId, 25);
                
                $nextSongData = null;
                if (!empty($recs)) {
                    // Try to find a song that hasn't been added yet
                    foreach ($recs as $rec) {
                        if (!in_array($rec['ytmusic_id'], $addedYtIds)) {
                            $nextSongData = $rec;
                            break;
                        }
                    }

                    // If all recommendations are already added, fallback to the first recommendation
                    if (!$nextSongData) {
                        $nextSongData = $recs[0];
                    }
                }

                // If we absolutely couldn't get any recommendations, backtrack to a random song in the list
                if (!$nextSongData) {
                    if ($pos > 2) {
                        $prevItem = PlaylistItem::where('playlist_id', $playlist->id)
                            ->where('position', rand(1, $pos - 1))
                            ->with('song')
                            ->first();
                        if ($prevItem) {
                            $currentYtId = $prevItem->song->ytmusic_id;
                            $pos--;
                            continue;
                        }
                    }
                    break;
                }

                // Save next song
                $nextSong = Song::updateOrCreate(
                    ['ytmusic_id' => $nextSongData['ytmusic_id']],
                    [
                        'title' => $nextSongData['title'],
                        'artist' => $nextSongData['artist'],
                        'album' => $nextSongData['album'] ?? null,
                        'thumbnail' => $nextSongData['thumbnail'] ?? null,
                        'duration' => $nextSongData['duration'] ?? null,
                        'metadata' => $nextSongData['metadata'] ?? null,
                    ]
                );

                // Add to playlist
                PlaylistItem::create([
                    'playlist_id' => $playlist->id,
                    'song_id' => $nextSong->id,
                    'position' => $pos,
                ]);

                $addedYtIds[] = $nextSong->ytmusic_id;
                $currentYtId = $nextSong->ytmusic_id;
            }

            return $playlist;
        });
    }

    public function generatePlaylistStart(User $user, array $initialSongData, int $totalCount): array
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

            return [
                'playlist_id' => $playlist->id,
                'current_ytmusic_id' => $initialSong->ytmusic_id,
                'added_ytmusic_ids' => [$initialSong->ytmusic_id],
                'total_count' => $totalCount,
                'next_position' => 2,
            ];
        });
    }

    public function generatePlaylistStep(int $playlistId, string $currentYtId, array $addedYtIds, int $nextPosition): array
    {
        $recs = $this->recommendationService->getRecommendations($currentYtId, 25);
        
        $nextSongData = null;
        if (!empty($recs)) {
            // Try to find a song that hasn't been added yet
            foreach ($recs as $rec) {
                if (!in_array($rec['ytmusic_id'], $addedYtIds)) {
                    $nextSongData = $rec;
                    break;
                }
            }

            // If all recommendations are already added, fallback to the first recommendation
            if (!$nextSongData) {
                $nextSongData = $recs[0];
            }
        }

        // If we absolutely couldn't get any recommendations, backtrack to a random song in the list
        if (!$nextSongData) {
            if ($nextPosition > 2) {
                $prevItem = PlaylistItem::where('playlist_id', $playlistId)
                    ->where('position', rand(1, $nextPosition - 1))
                    ->with('song')
                    ->first();
                if ($prevItem) {
                    return [
                        'playlist_id' => $playlistId,
                        'current_ytmusic_id' => $prevItem->song->ytmusic_id,
                        'added_ytmusic_ids' => $addedYtIds,
                        'next_position' => $nextPosition,
                    ];
                }
            }
            throw new \Exception("Could not find any recommendations to continue the chain.");
        }

        // Save next song
        $nextSong = Song::updateOrCreate(
            ['ytmusic_id' => $nextSongData['ytmusic_id']],
            [
                'title' => $nextSongData['title'],
                'artist' => $nextSongData['artist'],
                'album' => $nextSongData['album'] ?? null,
                'thumbnail' => $nextSongData['thumbnail'] ?? null,
                'duration' => $nextSongData['duration'] ?? null,
                'metadata' => $nextSongData['metadata'] ?? null,
            ]
        );

        // Add to playlist
        PlaylistItem::create([
            'playlist_id' => $playlistId,
            'song_id' => $nextSong->id,
            'position' => $nextPosition,
        ]);

        $addedYtIds[] = $nextSong->ytmusic_id;

        return [
            'playlist_id' => $playlistId,
            'current_ytmusic_id' => $nextSong->ytmusic_id,
            'added_ytmusic_ids' => $addedYtIds,
            'next_position' => $nextPosition + 1,
        ];
    }
}
