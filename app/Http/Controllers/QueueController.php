<?php

namespace App\Http\Controllers;

use App\Services\QueueService;
use App\Services\HistoryService;
use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QueueController extends Controller
{
    protected QueueService $queueService;
    protected HistoryService $historyService;

    public function __construct(QueueService $queueService, HistoryService $historyService)
    {
        $this->queueService = $queueService;
        $this->historyService = $historyService;
    }

    public function index()
    {
        $user = Auth::user();
        $details = $this->queueService->getQueueDetails($user);
        return response()->json($details);
    }

    public function store(Request $request)
    {
        $metadata = $request->input('metadata');
        if (is_string($metadata) && trim($metadata) !== '') {
            $decodedMetadata = json_decode($metadata, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $request->merge(['metadata' => $decodedMetadata]);
            }
        } elseif ($metadata === '') {
            $request->merge(['metadata' => null]);
        }

        $request->validate([
            'ytmusic_id' => 'required|string',
            'title' => 'required|string',
            'artist' => 'required|string',
            'album' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'duration' => 'nullable|integer',
            'metadata' => 'nullable|array',
            'is_playlist' => 'nullable|boolean',
        ]);

        $user = Auth::user();
        $item = $this->queueService->addSongToQueue($user, $request->all());

        return response()->json([
            'success' => true,
            'message' => 'Song added to queue successfully',
            'item' => $item
        ]);
    }

    public function markAsPlayed(Request $request, int $id)
    {
        $user = Auth::user();
        $this->queueService->markAsPlayed($id);

        $item = \App\Models\QueueItem::with('song')->find($id);
        if ($item && $item->song) {
            $this->historyService->log(
                $user,
                'SONG',
                $item->song->title . ' - ' . $item->song->artist,
                Song::class,
                $item->song->id
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Song marked as played'
        ]);
    }

    public function markAsUnplayed(Request $request, int $id)
    {
        $this->queueService->markAsUnplayed($id);
        return response()->json([
            'success' => true,
            'message' => 'Song marked as unplayed'
        ]);
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'item_ids' => 'required|array',
        ]);

        $user = Auth::user();
        $this->queueService->reorderQueue($user, $request->input('item_ids'));

        return response()->json([
            'success' => true,
            'message' => 'Queue reordered successfully'
        ]);
    }

    public function destroy(int $id)
    {
        $this->queueService->removeQueueItem($id);
        return response()->json([
            'success' => true,
            'message' => 'Song removed from queue'
        ]);
    }

    public function clear()
    {
        $user = Auth::user();
        $this->queueService->clearQueue($user);
        return response()->json([
            'success' => true,
            'message' => 'Queue cleared successfully'
        ]);
    }

    public function appendRecommendations()
    {
        $user = Auth::user();
        $success = $this->queueService->appendManualRecommendations($user);

        if ($success) {
            return response()->json([
                'success' => true,
                'message' => 'Recommendations added manually.'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'No recommendations could be added (check if queue is empty or recommendations already exist).'
            ], 400);
        }
    }
}
