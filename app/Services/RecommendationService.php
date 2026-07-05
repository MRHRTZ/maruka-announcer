<?php

namespace App\Services;

use Ytmusicapi\YTMusic;
use Illuminate\Support\Facades\Log;

class RecommendationService
{
    protected ?YTMusic $yt = null;

    protected function getClient(): YTMusic
    {
        if ($this->yt === null) {
            $this->yt = new YTMusic();
        }
        return $this->yt;
    }

    /**
     * Search songs using YouTube Music API.
     */
    public function searchSongs(string $query, int $limit = 20): array
    {
        try {
            $client = $this->getClient();
            $results = $client->search($query, 'songs', null, $limit);
            
            $songs = [];
            if (is_array($results)) {
                foreach ($results as $item) {
                    if (!isset($item->videoId)) {
                        continue;
                    }
                    
                    $durationSec = 0;
                    if (isset($item->duration)) {
                        $durationSec = $this->parseDuration($item->duration);
                    } elseif (isset($item->length)) {
                        $durationSec = $this->parseDuration($item->length);
                    } elseif (isset($item->duration_seconds)) {
                        $durationSec = (int) $item->duration_seconds;
                    } elseif (isset($item->lengthSeconds)) {
                        $durationSec = (int) $item->lengthSeconds;
                    }

                    $artists = [];
                    if (isset($item->artists)) {
                        foreach ($item->artists as $art) {
                            $artists[] = $art->name;
                        }
                    }
                    $artistName = implode(', ', $artists) ?: 'Unknown Artist';

                    $thumbnail = '';
                    if (isset($item->thumbnails) && is_array($item->thumbnails) && count($item->thumbnails) > 0) {
                        $thumbnail = end($item->thumbnails)->url ?? $item->thumbnails[0]->url ?? '';
                    }

                    $songs[] = [
                        'ytmusic_id' => $item->videoId,
                        'title' => $item->title ?? 'Unknown Title',
                        'artist' => $artistName,
                        'album' => $item->album->name ?? null,
                        'thumbnail' => $thumbnail,
                        'duration' => $durationSec,
                        'metadata' => (array) $item
                    ];
                }
            }

            return $songs;
        } catch (\Exception $e) {
            Log::error("YTMusic search error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recommendations (related tracks) based on a song's ytmusic_id.
     */
    public function getRecommendations(string $ytmusicId, int $limit = 25): array
    {
        try {
            $client = $this->getClient();
            $watchPlaylist = $client->get_watch_playlist($ytmusicId, null, $limit);
            
            $tracks = [];
            if (isset($watchPlaylist->tracks) && is_array($watchPlaylist->tracks)) {
                foreach ($watchPlaylist->tracks as $item) {
                    if (!isset($item->videoId)) {
                        continue;
                    }
                    
                    if ($item->videoId === $ytmusicId) {
                        continue;
                    }

                    $durationSec = 0;
                    if (isset($item->duration)) {
                        $durationSec = $this->parseDuration($item->duration);
                    } elseif (isset($item->length)) {
                        $durationSec = $this->parseDuration($item->length);
                    } elseif (isset($item->duration_seconds)) {
                        $durationSec = (int) $item->duration_seconds;
                    } elseif (isset($item->lengthSeconds)) {
                        $durationSec = (int) $item->lengthSeconds;
                    }

                    $artists = [];
                    if (isset($item->artists)) {
                        foreach ($item->artists as $art) {
                            $artists[] = $art->name;
                        }
                    }
                    $artistName = implode(', ', $artists) ?: 'Unknown Artist';

                    $thumbnail = '';
                    $thumbs = null;
                    if (isset($item->thumbnails) && is_array($item->thumbnails)) {
                        $thumbs = $item->thumbnails;
                    } elseif (isset($item->thumbnail) && is_array($item->thumbnail)) {
                        $thumbs = $item->thumbnail;
                    }
                    if ($thumbs && count($thumbs) > 0) {
                        $thumbnail = end($thumbs)->url ?? $thumbs[0]->url ?? '';
                    }

                    $tracks[] = [
                        'ytmusic_id' => $item->videoId,
                        'title' => $item->title ?? 'Unknown Title',
                        'artist' => $artistName,
                        'album' => $item->album->name ?? null,
                        'thumbnail' => $thumbnail,
                        'duration' => $durationSec,
                        'metadata' => (array) $item
                    ];
                }
            }

            return $tracks;
        } catch (\Exception $e) {
            Log::error("YTMusic recommendation error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Helper to parse time strings like "3:45" or "1:05:30" to seconds.
     */
    protected function parseDuration($duration): int
    {
        if (is_numeric($duration)) {
            return (int) $duration;
        }

        if (is_string($duration)) {
            $parts = explode(':', $duration);
            if (count($parts) === 2) {
                return ((int) $parts[0] * 60) + (int) $parts[1];
            } elseif (count($parts) === 3) {
                return ((int) $parts[0] * 3600) + ((int) $parts[1] * 60) + (int) $parts[2];
            }
        }

        return 0;
    }
}
