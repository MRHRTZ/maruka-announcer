<?php

namespace App\Http\Controllers;

use App\Services\SoundboardService;
use App\Services\HistoryService;
use App\Models\Soundboard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SoundboardController extends Controller
{
    protected SoundboardService $soundboardService;
    protected HistoryService $historyService;

    public function __construct(SoundboardService $soundboardService, HistoryService $historyService)
    {
        $this->soundboardService = $soundboardService;
        $this->historyService = $historyService;
    }

    public function index()
    {
        $soundboards = $this->soundboardService->getSoundboards();
        return view('soundboards', compact('soundboards'));
    }

    public function listJson(Request $request)
    {
        $category = $request->query('category');
        $soundboards = $this->soundboardService->getSoundboards($category);
        return response()->json($soundboards);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'required|string|max:255',
            'category' => 'required|string|in:Information,Warning,Announcement,Custom',
            'audio' => 'required|file|mimes:mp3,wav,ogg|max:10240',
        ]);

        $user = Auth::user();
        $this->soundboardService->uploadSoundboard(
            $user,
            $request->input('name'),
            $request->input('icon'),
            $request->input('category'),
            $request->file('audio')
        );

        return redirect()->back()->with('success', 'Soundboard uploaded successfully.');
    }

    public function record(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'required|string|max:255',
            'category' => 'required|string|in:Information,Warning,Announcement,Custom',
            'audio' => 'required|file|max:10240',
        ]);

        $user = Auth::user();
        $this->soundboardService->saveRecordedSoundboard(
            $user,
            $request->input('name'),
            $request->input('icon'),
            $request->input('category'),
            $request->file('audio')
        );

        return response()->json([
            'success' => true,
            'message' => 'Recorded soundboard saved successfully.'
        ]);
    }

    public function triggerPlay(int $id)
    {
        $soundboard = Soundboard::findOrFail($id);
        $user = Auth::user();

        $this->historyService->log(
            $user,
            'SOUNDBOARD',
            $soundboard->name,
            Soundboard::class,
            $soundboard->id
        );

        return response()->json([
            'success' => true,
            'name' => $soundboard->name,
            'file_path' => $soundboard->file_path
        ]);
    }

    public function destroy(int $id)
    {
        $this->soundboardService->deleteSoundboard($id);
        return response()->json([
            'success' => true,
            'message' => 'Soundboard deleted successfully'
        ]);
    }
}
