<?php

namespace App\Services;

use App\Models\AnnouncerAudio;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AnnouncerService
{
    /**
     * Get the active announcer audio of a specific type.
     */
    public function getActiveAudio(string $type): ?AnnouncerAudio
    {
        return AnnouncerAudio::where('type', $type)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Upload new announcer audio. Sets it to active, making the old one inactive.
     */
    public function uploadAnnouncerAudio(User $user, string $type, string $name, UploadedFile $file): AnnouncerAudio
    {
        $extension = $file->getClientOriginalExtension();
        $fileName = Str::slug($type) . '_' . time() . '.' . $extension;
        
        $filePath = $file->storeAs('announcer', $fileName, 'public');

        return DB::transaction(function () use ($user, $type, $name, $fileName, $filePath, $file) {
            // Deactivate existing active announcer audios of this type
            AnnouncerAudio::where('type', $type)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            // Save new announcer audio
            return AnnouncerAudio::create([
                'type' => $type,
                'name' => $name,
                'file_name' => $fileName,
                'file_path' => '/storage/' . $filePath,
                'mime_type' => $file->getClientMimeType(),
                'duration' => null,
                'uploaded_by' => $user->id,
                'is_active' => true,
            ]);
        });
    }

    /**
     * Activate a specific history version of an announcer audio.
     */
    public function restoreVersion(int $id): void
    {
        $announcer = AnnouncerAudio::findOrFail($id);
        
        DB::transaction(function () use ($announcer) {
            AnnouncerAudio::where('type', $announcer->type)
                ->update(['is_active' => false]);

            $announcer->update(['is_active' => true]);
        });
    }

    /**
     * Get the history of uploads for a specific announcer type.
     */
    public function getVersionHistory(string $type)
    {
        return AnnouncerAudio::where('type', $type)
            ->with('uploader')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Delete an announcer audio version and its physical file.
     */
    public function deleteAnnouncerAudio(int $id): void
    {
        $announcer = AnnouncerAudio::findOrFail($id);
        $type = $announcer->type;
        $isActive = $announcer->is_active;

        DB::transaction(function () use ($announcer, $type, $isActive) {
            $relativePath = str_replace('/storage/', '', $announcer->file_path);
            if (Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->delete($relativePath);
            }

            $announcer->delete();

            // If the deleted announcer audio was active, activate the next most recent one if available
            if ($isActive) {
                $nextActive = AnnouncerAudio::where('type', $type)
                    ->orderBy('created_at', 'desc')
                    ->first();
                if ($nextActive) {
                    $nextActive->update(['is_active' => true]);
                }
            }
        });
    }
}
