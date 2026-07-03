<?php

namespace App\Http\Controllers;

use App\Services\SettingsService;
use App\Services\HistoryService;
use App\Services\AudioManagerService;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingsController extends Controller
{
    protected SettingsService $settingsService;
    protected HistoryService $historyService;
    protected AudioManagerService $audioManagerService;

    public function __construct(
        SettingsService $settingsService,
        HistoryService $historyService,
        AudioManagerService $audioManagerService
    ) {
        $this->settingsService = $settingsService;
        $this->historyService = $historyService;
        $this->audioManagerService = $audioManagerService;
    }

    public function index()
    {
        $safeMode = $this->settingsService->isSafeModeEnabled();
        $stationName = $this->settingsService->getStationName();
        $recommendationsCount = $this->settingsService->getRecommendationsCount();
        $stationTheme = $this->settingsService->getTheme();
        $announcerVoice = $this->settingsService->getAnnouncerVoice();
        $audioFadeInDuration = $this->settingsService->getAudioFadeInDuration();
        $audioFadeOutDuration = $this->settingsService->getAudioFadeOutDuration();
        return view('settings', compact(
            'safeMode',
            'stationName',
            'recommendationsCount',
            'stationTheme',
            'announcerVoice',
            'audioFadeInDuration',
            'audioFadeOutDuration'
        ));
    }

    /**
     * Update settings (Safe Mode, Station Name, Theme, Voice, Audio Fade).
     */
    public function update(Request $request)
    {
        $request->validate([
            'station_name' => 'required|string|max:255',
            'recommendations_count' => 'required|integer|min:1|max:20',
            'station_theme' => 'required|string|in:emerald,ocean,sunset,dark',
            'announcer_voice' => 'required|string|in:female,male',
            'audio_fade_in_duration' => 'required|numeric|min:0|max:10',
            'audio_fade_out_duration' => 'required|numeric|min:0|max:10',
        ]);

        $this->settingsService->setStationName($request->input('station_name'));
        
        $safeMode = $request->has('safe_mode') ? true : false;
        $this->settingsService->setSafeMode($safeMode);

        $this->settingsService->setRecommendationsCount((int) $request->input('recommendations_count'));
        $this->settingsService->setTheme($request->input('station_theme'));
        $this->settingsService->setAnnouncerVoice($request->input('announcer_voice'));
        $this->settingsService->setAudioFadeInDuration((float) $request->input('audio_fade_in_duration'));
        $this->settingsService->setAudioFadeOutDuration((float) $request->input('audio_fade_out_duration'));

        return redirect()->back()->with('success', 'Pengaturan stasiun berhasil diperbarui.');
    }


    /**
     * Toggle Safe Mode via AJAX API.
     */
    public function toggleSafeMode(Request $request)
    {
        $request->validate([
            'safe_mode' => 'required|boolean'
        ]);

        $safeMode = (bool) $request->input('safe_mode');
        $this->settingsService->setSafeMode($safeMode);

        return response()->json([
            'success' => true,
            'safe_mode' => $safeMode,
            'message' => 'Safe Mode berhasil diubah menjadi ' . ($safeMode ? 'AKTIF' : 'NON-AKTIF')
        ]);
    }

    /**
     * Show play audit history page.
     */
    public function history()
    {
        $history = $this->historyService->getHistory(100);
        return view('history', compact('history'));
    }

    /**
     * Show user management page (Admin Only).
     */
    public function users()
    {
        $user = Auth::user();
        if (!$user->isAdmin()) {
            abort(403, 'Aksi tidak diizinkan.');
        }

        $users = User::where('station_id', $user->station_id)->with('role')->get();
        $roles = Role::where('name', '!=', 'OWNER')->get();

        return view('users', compact('users', 'roles'));
    }

    /**
     * Update user role (Admin Only).
     */
    public function updateUserRole(Request $request, int $id)
    {
        $request->validate([
            'role_id' => 'required|exists:roles,id',
        ]);

        $currentUser = Auth::user();
        if (!$currentUser->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $user = User::where('station_id', $currentUser->station_id)->findOrFail($id);
        
        if (str_starts_with($user->username, 'guest_')) {
            return response()->json(['error' => 'Akun Petugas Tamu tidak dapat diubah.'], 400);
        }

        $user->update(['role_id' => $request->input('role_id')]);

        return response()->json([
            'success' => true,
            'message' => 'Peran pengguna berhasil diperbarui'
        ]);
    }

    /**
     * Trigger Emergency Stop.
     */
    public function emergencyStop()
    {
        $user = Auth::user();
        $this->audioManagerService->emergencyStop($user);

        return response()->json([
            'success' => true,
            'message' => 'Emergency Stop triggered. Playback halted and active queues cleared.'
        ]);
    }
}
