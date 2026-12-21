<?php

namespace App\Services;

use App\Exceptions\YtMusicUnavailableException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use WpOrg\Requests\Hooks;
use WpOrg\Requests\Requests;
use WpOrg\Requests\Session;
use Ytmusicapi\YTMusic;

class RecommendationService
{
    protected const SEARCH_CACHE_MINUTES = 15;
    protected const MAX_ATTEMPTS = 2;
    protected const RETRY_DELAY_MS = 400;
    protected const REQUEST_TIMEOUT = 15;

    protected ?YTMusic $yt = null;

    /** HTTP status of the last failed YouTube response (the library hides it). */
    protected ?int $lastHttpStatus = null;
    protected string $lastBodySnippet = '';

    /**
     * Parse a proxy string into the format WpOrg\Requests expects.
     *
     * Accepts: host:port, user:pass@host:port, http://user:pass@host:port
     * (HTTP/HTTPS proxies only; user and pass may be URL-encoded).
     *
     * @return array{0:string}|array{0:string,1:string,2:string}|null null when empty/invalid
     */
    public static function parseProxy(?string $raw): ?array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        $pattern = '~^(?:https?://)?(?:(?<user>[^:@/\s]+):(?<pass>[^@/\s]*)@)?(?<host>[A-Za-z0-9.\-]+):(?<port>\d{1,5})/?$~';
        if (!preg_match($pattern, $raw, $m) || (int) $m['port'] < 1 || (int) $m['port'] > 65535) {
            return null;
        }

        $hostPort = $m['host'] . ':' . $m['port'];
        if (($m['user'] ?? '') !== '') {
            return [$hostPort, urldecode($m['user']), urldecode($m['pass'] ?? '')];
        }

        return [$hostPort];
    }

    /**
     * Saved proxy (stored encrypted because it may contain credentials).
     */
    protected function getConfiguredProxy(): ?string
    {
        try {
            return app(SettingsService::class)->getYtmusicProxy();
        } catch (\Throwable $e) {
            Log::warning('YTMusic proxy setting could not be read: ' . $e->getMessage());
            return null;
        }
    }

    protected function proxyLabel(?array $proxy): string
    {
        return $proxy ? $proxy[0] : 'direct';
    }

    protected function buildSession(): Session
    {
        $hooks = new Hooks();
        // The ytmusicapi library throws a confusing "property on null" error for non-JSON
        // error responses. Capture the real HTTP status here so we can log it.
        $hooks->register('requests.after_request', function ($response) {
            if (is_object($response) && isset($response->status_code) && $response->status_code >= 400) {
                $this->lastHttpStatus = (int) $response->status_code;
                $this->lastBodySnippet = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $response->body))), 0, 200);
            }
        });

        $session = new Session();
        $session->options['timeout'] = self::REQUEST_TIMEOUT;
        $session->options['connect_timeout'] = 10;
        $session->options['hooks'] = $hooks;

        return $session;
    }

    protected function getClient(): YTMusic
    {
        if ($this->yt === null) {
            $proxy = self::parseProxy($this->getConfiguredProxy());
            $this->yt = new YTMusic(null, null, $this->buildSession(), $proxy ?? []);
        }
        return $this->yt;
    }

    /**
     * Run a YouTube Music call with one retry (using a fresh client) and detailed logging.
     *
     * @throws YtMusicUnavailableException
     */
    protected function withRetry(string $label, callable $callback)
    {
        $last = null;
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $this->lastHttpStatus = null;
            $this->lastBodySnippet = '';

            try {
                return $callback();
            } catch (\Throwable $e) {
                $last = $e;
                $proxy = self::parseProxy($this->getConfiguredProxy());
                $context = [
                    'attempt' => $attempt,
                    'exception' => get_class($e),
                    'http_status' => $this->lastHttpStatus,
                    'response_snippet' => $this->lastBodySnippet,
                    'via' => $this->proxyLabel($proxy),
                ];

                if ($attempt < self::MAX_ATTEMPTS) {
                    Log::warning("YTMusic {$label} failed, retrying: " . $e->getMessage(), $context);
                    $this->yt = null; // new client => new session / visitor id
                    usleep(self::RETRY_DELAY_MS * 1000);
                } else {
                    Log::error("YTMusic {$label} error: " . $e->getMessage(), $context);
                }
            }
        }

        $status = $this->lastHttpStatus;
        throw new YtMusicUnavailableException(
            $status ? "YouTube Music responded with HTTP {$status}" : 'YouTube Music could not be reached',
            $status,
            $last
        );
    }

    /**
     * Test connectivity to YouTube Music, optionally through a proxy, and measure latency.
     *
     * @return array{ok:bool,via:string,latency_ms:int|null,status:int|null,message:string}
     */
    public function checkConnection(?string $rawProxy = null): array
    {
        $rawProxy = trim((string) $rawProxy);
        $proxy = null;
        if ($rawProxy !== '') {
            $proxy = self::parseProxy($rawProxy);
            if ($proxy === null) {
                return [
                    'ok' => false,
                    'via' => 'invalid',
                    'latency_ms' => null,
                    'status' => null,
                    'message' => 'Invalid proxy format. Use host:port, user:pass@host:port or http://user:pass@host:port.',
                ];
            }
        }

        $options = [
            'timeout' => 15,
            'connect_timeout' => 10,
            'redirects' => 3,
        ];
        if ($proxy) {
            $options['proxy'] = $proxy;
        }

        $start = microtime(true);
        try {
            $response = Requests::get('https://music.youtube.com/', ['Cookie' => 'SOCS=CAI;'], $options);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'via' => $this->proxyLabel($proxy),
                'latency_ms' => null,
                'status' => null,
                'message' => 'Connection failed: ' . $e->getMessage(),
            ];
        }
        $latency = (int) round((microtime(true) - $start) * 1000);
        $status = (int) $response->status_code;

        if ($status === 407) {
            $message = 'Proxy requires valid authentication (HTTP 407).';
        } elseif ($status >= 200 && $status < 400) {
            $message = 'YouTube Music reachable.';
        } elseif ($status === 429 || $status === 403) {
            $message = "Connected, but YouTube is blocking/rate limiting this IP (HTTP {$status}).";
        } else {
            $message = "Connected, but YouTube returned HTTP {$status}.";
        }

        return [
            'ok' => $status >= 200 && $status < 400,
            'via' => $this->proxyLabel($proxy),
            'latency_ms' => $latency,
            'status' => $status,
            'message' => $message,
        ];
    }

    /**
     * Search songs using YouTube Music API.
     *
     * Results are cached; failures are retried once and then thrown so the caller can
     * tell "YouTube failed" apart from "no results".
     *
     * @throws YtMusicUnavailableException
     */
    public function searchSongs(string $query, int $limit = 20): array
    {
        $cacheKey = 'ytmusic:search:' . md5(mb_strtolower(trim($query)) . '|' . $limit);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $songs = $this->withRetry('search', function () use ($query, $limit) {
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
        });

        if (!empty($songs)) {
            Cache::put($cacheKey, $songs, now()->addMinutes(self::SEARCH_CACHE_MINUTES));
        }

        return $songs;
    }

    /**
     * Get recommendations (related tracks) based on a song's ytmusic_id.
     */
    public function getRecommendations(string $ytmusicId, int $limit = 25): array
    {
        try {
            $watchPlaylist = $this->withRetry('recommendation', function () use ($ytmusicId, $limit) {
                return $this->getClient()->get_watch_playlist($ytmusicId, null, $limit);
            });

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
        } catch (YtMusicUnavailableException $e) {
            // Already logged in withRetry(); recommendations degrade to "none".
            return [];
        } catch (\Exception $e) {
            Log::error("YTMusic recommendation parse error: " . $e->getMessage());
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
