<?php

namespace App\Services;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Song;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PlaylistService
{
    public function getPlaylists(User $user)
    {
        return Playlist::where('created_by', $user->id)
            ->withCount('songs')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getPlaylist(int $id, User $user): ?Playlist
    {
        return Playlist::where('id', $id)
            ->where('created_by', $user->id)
            ->with('songs')
            ->first();
    }

    public function createPlaylist(User $user, string $name, ?string $description = null): Playlist
    {
        return Playlist::create([
            'name' => $name,
            'description' => $description,
            'is_generated' => false,
            'created_by' => $user->id,
        ]);
    }

    public function renamePlaylist(int $id, string $name, ?string $description = null): void
    {
        Playlist::where('id', $id)->update([
            'name' => $name,
            'description' => $description,
        ]);
    }

    public function deletePlaylist(int $id): void
    {
        Playlist::destroy($id);
    }

    public function duplicatePlaylist(int $id, User $user): Playlist
    {
        $source = Playlist::where('id', $id)->with('playlistItems')->firstOrFail();
        
        return DB::transaction(function () use ($source, $user) {
            $duplicate = Playlist::create([
                'name' => $source->name . ' (Copy)',
                'description' => $source->description,
                'is_generated' => $source->is_generated,
                'created_by' => $user->id,
            ]);

            foreach ($source->playlistItems as $item) {
                PlaylistItem::create([
                    'playlist_id' => $duplicate->id,
                    'song_id' => $item->song_id,
                    'position' => $item->position,
                ]);
            }

            return $duplicate;
        });
    }

    public function addSongToPlaylist(int $playlistId, array $songData): PlaylistItem
    {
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

        $nextPos = (PlaylistItem::where('playlist_id', $playlistId)->max('position') ?? 0) + 1;

        return PlaylistItem::create([
            'playlist_id' => $playlistId,
            'song_id' => $song->id,
            'position' => $nextPos,
        ]);
    }

    public function removeSongFromPlaylist(int $playlistId, int $songId): void
    {
        PlaylistItem::where('playlist_id', $playlistId)
            ->where('song_id', $songId)
            ->delete();

        $items = PlaylistItem::where('playlist_id', $playlistId)
            ->orderBy('position', 'asc')
            ->get();

        foreach ($items as $index => $item) {
            $item->update(['position' => $index + 1]);
        }
    }

    public function reorderPlaylist(int $playlistId, array $songIds): void
    {
        DB::transaction(function () use ($playlistId, $songIds) {
            foreach ($songIds as $index => $songId) {
                PlaylistItem::where('playlist_id', $playlistId)
                    ->where('song_id', $songId)
                    ->update(['position' => $index + 1]);
            }
        });
    }

    public function randomizePlaylist(int $playlistId): void
    {
        $items = PlaylistItem::where('playlist_id', $playlistId)->get();
        if ($items->isEmpty()) {
            return;
        }

        $shuffled = $items->shuffle();
        
        DB::transaction(function () use ($shuffled) {
            foreach ($shuffled as $index => $item) {
                $item->update(['position' => $index + 1]);
            }
        });
    }
}
