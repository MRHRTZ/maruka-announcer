<?php

namespace App\Http\Controllers;

use App\Services\PlaylistService;
use App\Services\PlaylistGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlaylistController extends Controller
{
    protected PlaylistService $playlistService;
    protected PlaylistGeneratorService $playlistGeneratorService;

    public function __construct(
        PlaylistService $playlistService,
        PlaylistGeneratorService $playlistGeneratorService
    ) {
        $this->playlistService = $playlistService;
        $this->playlistGeneratorService = $playlistGeneratorService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $playlists = $this->playlistService->getPlaylists($user);
        
        // if ($request->wantsJson()) {
        //     return response()->json($playlists);
        // }
        
        return view('playlists', compact('playlists'));
    }

    public function show(int $id)
    {
        $user = Auth::user();
        $playlist = $this->playlistService->getPlaylist($id, $user);
        if (!$playlist) {
            return response()->json(['error' => 'Playlist not found'], 404);
        }
        return response()->json($playlist);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $user = Auth::user();
        $playlist = $this->playlistService->createPlaylist(
            $user,
            $request->input('name'),
            $request->input('description')
        );

        return response()->json([
            'success' => true,
            'message' => 'Playlist created successfully',
            'playlist' => $playlist
        ]);
    }

    public function update(Request $request, int $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $this->playlistService->renamePlaylist(
            $id,
            $request->input('name'),
            $request->input('description')
        );

        return response()->json([
            'success' => true,
            'message' => 'Playlist updated successfully'
        ]);
    }

    public function destroy(int $id)
    {
        $this->playlistService->deletePlaylist($id);
        return response()->json([
            'success' => true,
            'message' => 'Playlist deleted successfully'
        ]);
    }

    public function duplicate(int $id)
    {
        $user = Auth::user();
        $duplicate = $this->playlistService->duplicatePlaylist($id, $user);
        
        return response()->json([
            'success' => true,
            'message' => 'Playlist duplicated successfully',
            'playlist' => $duplicate
        ]);
    }

    public function addSong(Request $request, int $id)
    {
        $request->validate([
            'ytmusic_id' => 'required|string',
            'title' => 'required|string',
            'artist' => 'required|string',
            'album' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'duration' => 'nullable|integer',
            'metadata' => 'nullable|array',
        ]);

        $item = $this->playlistService->addSongToPlaylist($id, $request->all());

        return response()->json([
            'success' => true,
            'message' => 'Song added to playlist successfully',
            'item' => $item
        ]);
    }

    public function removeSong(int $id, int $songId)
    {
        $this->playlistService->removeSongFromPlaylist($id, $songId);
        
        return response()->json([
            'success' => true,
            'message' => 'Song removed from playlist successfully'
        ]);
    }

    public function reorder(Request $request, int $id)
    {
        $request->validate([
            'song_ids' => 'required|array',
        ]);

        $this->playlistService->reorderPlaylist($id, $request->input('song_ids'));

        return response()->json([
            'success' => true,
            'message' => 'Playlist reordered successfully'
        ]);
    }

    public function randomize(int $id)
    {
        $this->playlistService->randomizePlaylist($id);
        return response()->json([
            'success' => true,
            'message' => 'Playlist randomized successfully'
        ]);
    }

    public function generate(Request $request)
    {
        $request->validate([
            'ytmusic_id' => 'required|string',
            'title' => 'required|string',
            'artist' => 'required|string',
            'album' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'duration' => 'nullable|integer',
            'metadata' => 'nullable|array',
            'count' => 'required|integer|min:5|max:100',
        ]);

        $user = Auth::user();
        $songData = $request->only(['ytmusic_id', 'title', 'artist', 'album', 'thumbnail', 'duration', 'metadata']);
        
        $playlist = $this->playlistGeneratorService->generatePlaylist(
            $user,
            $songData,
            $request->input('count')
        );

        return response()->json([
            'success' => true,
            'message' => 'Playlist generated successfully',
            'playlist' => $playlist
        ]);
    }

    public function generateStart(Request $request)
    {
        $request->validate([
            'ytmusic_id' => 'required|string',
            'title' => 'required|string',
            'artist' => 'required|string',
            'album' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'duration' => 'nullable|integer',
            'metadata' => 'nullable|array',
            'count' => 'required|integer|min:5|max:100',
        ]);

        $user = Auth::user();
        $songData = $request->only(['ytmusic_id', 'title', 'artist', 'album', 'thumbnail', 'duration', 'metadata']);
        
        $result = $this->playlistGeneratorService->generatePlaylistStart(
            $user,
            $songData,
            $request->input('count')
        );

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }

    public function generateStep(Request $request)
    {
        $request->validate([
            'playlist_id' => 'required|integer',
            'current_ytmusic_id' => 'required|string',
            'added_ytmusic_ids' => 'required|array',
            'next_position' => 'required|integer',
        ]);

        $result = $this->playlistGeneratorService->generatePlaylistStep(
            $request->input('playlist_id'),
            $request->input('current_ytmusic_id'),
            $request->input('added_ytmusic_ids'),
            $request->input('next_position')
        );

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }
}
