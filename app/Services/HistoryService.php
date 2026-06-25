<?php

namespace App\Services;

use App\Models\AudioHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class HistoryService
{
    public function log(User $user, string $audioType, string $audioName, ?string $sourceType = null, ?int $sourceId = null): AudioHistory
    {
        return AudioHistory::create([
            'user_id' => $user->id,
            'audio_type' => $audioType,
            'audio_name' => $audioName,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'played_at' => Carbon::now(),
        ]);
    }

    public function getHistory(int $limit = 50): Collection
    {
        return AudioHistory::with('user')
            ->orderBy('played_at', 'desc')
            ->limit($limit)
            ->get();
    }
}
