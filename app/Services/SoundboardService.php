<?php

namespace App\Services;

use App\Models\Soundboard;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SoundboardService
{
    /**
     * Get all soundboards. Can filter by category.
     */
    public function getSoundboards(?string $category = null)
    {
        $query = Soundboard::query();
        if ($category && $category !== 'All') {
            $query->where('category', $category);
        }
        return $query->orderBy('name', 'asc')->get();
    }

    /**
     * Save an uploaded soundboard audio file.
     */
    public function uploadSoundboard(User $user, string $name, string $icon, string $category, UploadedFile $file): Soundboard
    {
        $extension = $file->getClientOriginalExtension();
        $fileName = Str::slug($name) . '_' . time() . '.' . $extension;
        
        $filePath = $file->storeAs('soundboards', $fileName, 'public');

        return Soundboard::create([
            'name' => $name,
            'icon' => $icon,
            'category' => $category,
            'file_path' => '/storage/' . $filePath,
            'duration' => null,
            'created_by' => $user->id,
        ]);
    }

    /**
     * Save a recorded soundboard audio file.
     */
    public function saveRecordedSoundboard(User $user, string $name, string $icon, string $category, UploadedFile $file): Soundboard
    {
        $extension = $file->getClientOriginalExtension() ?: 'wav';
        $fileName = 'recorded_' . Str::slug($name) . '_' . time() . '.' . $extension;
        
        $filePath = $file->storeAs('soundboards', $fileName, 'public');

        return Soundboard::create([
            'name' => $name,
            'icon' => $icon,
            'category' => $category,
            'file_path' => '/storage/' . $filePath,
            'duration' => null,
            'created_by' => $user->id,
        ]);
    }

    /**
     * Delete a soundboard.
     */
    public function deleteSoundboard(int $id): void
    {
        $soundboard = Soundboard::findOrFail($id);
        
        $relativePath = str_replace('/storage/', '', $soundboard->file_path);
        if (Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }

        $soundboard->delete();
    }
}
