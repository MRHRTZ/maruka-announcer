<?php

namespace App\Services;

use App\Models\GoogleAccount;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\YoutubePlaylist;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class YouTubeService
{
    protected GoogleAuthService $googleAuthService;

    public function __construct(GoogleAuthService $googleAuthService)
    {
        $this->googleAuthService = $googleAuthService;
    }

    /**
     * Fetch user's YouTube playlists.
     */
    public function fetchPlaylists(GoogleAccount $account): array
    {
        try {
            $token = $this->googleAuthService->getValidToken($account);

            $response = Http::withToken($token)
                ->get('https://www.googleapis.com/youtube/v3/playlists', [
                    'mine' => 'true',
                    'part' => 'snippet',
                    'maxResults' => 50,
                ]);

            if ($response->successful()) {
                return $response->json()['items'] ?? [];
            }

            Log::error('Gagal mengambil playlist dari YouTube', ['body' => $response->body()]);
            return [];
        } catch (\Exception $e) {
            Log::error('YouTube Service Error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Sync a specific YouTube playlist to the platform database.
     */
    public function syncPlaylist(GoogleAccount $account, string $youtubePlaylistId, int $stationId): Playlist
    {
        $token = $this->googleAuthService->getValidToken($account);

        // 1. Fetch Playlist Details
        $playlistResponse = Http::withToken($token)
            ->get('https://www.googleapis.com/youtube/v3/playlists', [
                'id' => $youtubePlaylistId,
                'part' => 'snippet',
            ]);

        if (!$playlistResponse->successful() || empty($playlistResponse->json()['items'])) {
            throw new \Exception('Playlist YouTube tidak ditemukan atau tidak dapat diakses.');
        }

        $ytPlaylistData = $playlistResponse->json()['items'][0];
        $title = $ytPlaylistData['snippet']['title'] ?? 'YouTube Playlist';
        $thumbnailUrl = $ytPlaylistData['snippet']['thumbnails']['default']['url'] ?? null;

        // 2. Fetch Playlist Items (Videos)
        $items = [];
        $nextPageToken = null;

        do {
            $params = [
                'playlistId' => $youtubePlaylistId,
                'part' => 'snippet',
                'maxResults' => 50,
            ];

            if ($nextPageToken) {
                $params['pageToken'] = $nextPageToken;
            }

            $itemsResponse = Http::withToken($token)
                ->get('https://www.googleapis.com/youtube/v3/playlistItems', $params);

            if ($itemsResponse->successful()) {
                $resData = $itemsResponse->json();
                $items = array_merge($items, $resData['items'] ?? []);
                $nextPageToken = $resData['nextPageToken'] ?? null;
            } else {
                $nextPageToken = null;
            }
        } while ($nextPageToken);

        // 3. Process Sync inside Transaction
        return DB::transaction(function () use ($account, $youtubePlaylistId, $title, $thumbnailUrl, $items, $stationId) {
            // Find or create local playlist linked to this station
            $localPlaylist = Playlist::updateOrCreate(
                [
                    'station_id' => $stationId,
                    'name' => '[YouTube] ' . $title,
                ],
                [
                    'description' => 'Disinkronkan secara otomatis (read-only) dari YouTube.',
                    'is_generated' => true, // marks as read-only/generated
                    'created_by' => $account->user_id,
                ]
            );

            // Sync YoutubePlaylist tracking record
            YoutubePlaylist::updateOrCreate(
                [
                    'google_account_id' => $account->id,
                    'youtube_playlist_id' => $youtubePlaylistId,
                ],
                [
                    'title' => $title,
                    'thumbnail_url' => $thumbnailUrl,
                    'sync_status' => 'success',
                ]
            );

            // Delete old items
            $localPlaylist->playlistItems()->delete();

            $position = 1;
            foreach ($items as $item) {
                $snippet = $item['snippet'] ?? null;
                if (!$snippet) continue;

                $videoId = $snippet['resourceId']['videoId'] ?? null;
                if (!$videoId) continue;

                $videoTitle = $snippet['title'] ?? 'Unknown Title';
                $videoArtist = $snippet['videoOwnerChannelTitle'] ?? $snippet['channelTitle'] ?? 'Unknown Artist';
                $videoThumbnail = $snippet['thumbnails']['default']['url'] ?? null;

                // Create or find song in global songs catalog
                $song = Song::updateOrCreate(
                    ['ytmusic_id' => $videoId],
                    [
                        'title' => $videoTitle,
                        'artist' => $videoArtist,
                        'thumbnail' => $videoThumbnail,
                        'duration' => null, // YouTube items api does not return duration directly
                        'metadata' => json_encode(['source' => 'youtube_playlist_sync']),
                    ]
                );

                // Add to playlist
                $localPlaylist->playlistItems()->create([
                    'song_id' => $song->id,
                    'position' => $position++,
                ]);
            }

            return $localPlaylist;
        });
    }
}
