<?php

namespace App\Http\Controllers;

use App\Services\AnnouncerService;
use App\Services\AudioManagerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnnouncerController extends Controller
{
    protected AnnouncerService $announcerService;
    protected AudioManagerService $audioManagerService;

    public function __construct(
        AnnouncerService $announcerService,
        AudioManagerService $audioManagerService
    ) {
        $this->announcerService = $announcerService;
        $this->audioManagerService = $audioManagerService;
    }

    /**
     * Show announcer configuration dashboard settings.
     */
    public function index()
    {
        $startHistory = $this->announcerService->getVersionHistory('START_ANNOUNCE');
        $endHistory = $this->announcerService->getVersionHistory('END_ANNOUNCE');
        $departureHistory = $this->announcerService->getVersionHistory('DEPARTURE');

        $activeStart = $this->announcerService->getActiveAudio('START_ANNOUNCE');
        $activeEnd = $this->announcerService->getActiveAudio('END_ANNOUNCE');
        $activeDeparture = $this->announcerService->getActiveAudio('DEPARTURE');

        return view('announcers', compact(
            'startHistory', 'endHistory', 'departureHistory',
            'activeStart', 'activeEnd', 'activeDeparture'
        ));
    }

    /**
     * Upload a new announcer audio clip.
     */
    public function upload(Request $request)
    {
        $request->validate([
            'type' => 'required|in:START_ANNOUNCE,END_ANNOUNCE,DEPARTURE',
            'name' => 'required|string|max:255',
            'audio' => 'required|file|mimes:mp3,wav,ogg|max:20480',
        ]);

        $user = Auth::user();
        $this->announcerService->uploadAnnouncerAudio(
            $user,
            $request->input('type'),
            $request->input('name'),
            $request->file('audio')
        );

        return redirect()->back()->with('success', 'Announcer audio uploaded and activated successfully.');
    }

    /**
     * Restore a previous announcer version.
     */
    public function restore(int $id)
    {
        $this->announcerService->restoreVersion($id);
        return redirect()->back()->with('success', 'Announcer audio version restored successfully.');
    }

    /**
     * Play trigger API endpoint.
     */
    public function triggerPlay(string $type)
    {
        if (!in_array($type, ['START_ANNOUNCE', 'END_ANNOUNCE', 'DEPARTURE'])) {
            return response()->json(['error' => 'Invalid announcer type'], 400);
        }

        try {
            $user = Auth::user();
            $audio = $this->audioManagerService->playAnnouncer($user, $type);

            return response()->json([
                'success' => true,
                'name' => $audio->name,
                'file_path' => $audio->file_path,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Delete an announcer audio version.
     */
    public function destroy(int $id)
    {
        $this->announcerService->deleteAnnouncerAudio($id);
        return redirect()->back()->with('success', 'Announcer audio deleted successfully.');
    }
}
