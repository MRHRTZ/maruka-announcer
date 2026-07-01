<?php

namespace App\Http\Controllers;

use App\Services\AnnouncerService;
use App\Services\PlaylistService;
use App\Services\QueueService;
use App\Services\SoundboardService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected AnnouncerService $announcerService;
    protected PlaylistService $playlistService;
    protected QueueService $queueService;
    protected SoundboardService $soundboardService;
    protected SettingsService $settingsService;

    public function __construct(
        AnnouncerService $announcerService,
        PlaylistService $playlistService,
        QueueService $queueService,
        SoundboardService $soundboardService,
        SettingsService $settingsService
    ) {
        $this->announcerService = $announcerService;
        $this->playlistService = $playlistService;
        $this->queueService = $queueService;
        $this->soundboardService = $soundboardService;
        $this->settingsService = $settingsService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        
        $startAnnouncer = $this->announcerService->getActiveAudio('START_ANNOUNCE');
        $endAnnouncer = $this->announcerService->getActiveAudio('END_ANNOUNCE');
        $departureAnnouncer = $this->announcerService->getActiveAudio('DEPARTURE');

        $playlists = $this->playlistService->getPlaylists($user);
        $queueData = $this->queueService->getQueueDetails($user);
        $soundboards = $this->soundboardService->getSoundboards();
        $safeMode = $this->settingsService->isSafeModeEnabled();
        $theme = $this->settingsService->getTheme();
        $voice = $this->settingsService->getAnnouncerVoice();

        $station = $user->station;
        $invoices = $station ? \App\Models\Invoice::where('station_id', $station->id)->latest()->get() : collect();
        $activeSubscription = $station ? $station->subscriptions()->where('status', 'ACTIVE')->first() : null;

        return view('dashboard', compact(
            'startAnnouncer',
            'endAnnouncer',
            'departureAnnouncer',
            'playlists',
            'queueData',
            'soundboards',
            'safeMode',
            'theme',
            'voice',
            'station',
            'invoices',
            'activeSubscription'
        ));
    }
}
