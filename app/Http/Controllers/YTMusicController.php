<?php

namespace App\Http\Controllers;

use App\Exceptions\YtMusicUnavailableException;
use App\Services\RecommendationService;
use Illuminate\Http\Request;

class YTMusicController extends Controller
{
    protected RecommendationService $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }

    /**
     * Search songs.
     */
    public function search(Request $request)
    {
        $request->validate([
            'query' => 'required|string|min:2',
        ]);

        $query = $request->query('query');
        try {
            $songs = $this->recommendationService->searchSongs($query);
        } catch (YtMusicUnavailableException $e) {
            return response()->json([
                'message' => 'YouTube Music is temporarily unavailable. Please try again in a moment.',
            ], 502);
        }

        return response()->json($songs);
    }

    /**
     * Get recommendations based on song.
     */
    public function recommendations(Request $request, string $ytmusicId)
    {
        $limit = $request->query('limit', 25);
        $recs = $this->recommendationService->getRecommendations($ytmusicId, $limit);

        return response()->json($recs);
    }

    /**
     * Update song duration if not already set.
     */
    public function updateDuration(Request $request, string $ytmusicId)
    {
        $request->validate([
            'duration' => 'required|integer|min:1',
        ]);

        $song = \App\Models\Song::where('ytmusic_id', $ytmusicId)->first();
        if ($song && (!$song->duration || $song->duration === 0)) {
            $song->update(['duration' => $request->input('duration')]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Mark a song as unavailable and delete any queue items referencing it.
     */
    public function markUnavailable(Request $request, string $ytmusicId)
    {
        $song = \App\Models\Song::where('ytmusic_id', $ytmusicId)->first();
        if ($song) {
            $metadata = $song->metadata ?: [];
            $metadata['unavailable'] = true;
            $song->update(['metadata' => $metadata]);
        } else {
            $song = \App\Models\Song::create([
                'ytmusic_id' => $ytmusicId,
                'title' => $request->input('title', 'Unknown Title'),
                'artist' => $request->input('artist', 'Unknown Artist'),
                'metadata' => ['unavailable' => true],
            ]);
        }

        // Delete all queue items referencing this song
        \App\Models\QueueItem::where('song_id', $song->id)->delete();

        return response()->json(['success' => true]);
    }
}
