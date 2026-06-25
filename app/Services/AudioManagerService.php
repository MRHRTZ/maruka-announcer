<?php

namespace App\Services;

use App\Models\AnnouncerAudio;
use App\Models\User;
use Exception;

class AudioManagerService
{
    protected AnnouncerService $announcerService;
    protected HistoryService $historyService;
    protected QueueService $queueService;

    public function __construct(
        AnnouncerService $announcerService,
        HistoryService $historyService,
        QueueService $queueService
    ) {
        $this->announcerService = $announcerService;
        $this->historyService = $historyService;
        $this->queueService = $queueService;
    }

    /**
     * Trigger play for an announcer audio type.
     * Logs the play event.
     */
    public function playAnnouncer(User $user, string $type): AnnouncerAudio
    {
        $activeAudio = $this->announcerService->getActiveAudio($type);
        if (!$activeAudio) {
            throw new Exception("No active announcer audio found for type " . $type);
        }

        $auditType = 'ANNOUNCE_START';
        if ($type === 'END_ANNOUNCE') {
            $auditType = 'ANNOUNCE_END';
        } elseif ($type === 'DEPARTURE') {
            $auditType = 'DEPARTURE';
        }

        $this->historyService->log(
            $user,
            $auditType,
            $activeAudio->name,
            AnnouncerAudio::class,
            $activeAudio->id
        );

        return $activeAudio;
    }

    /**
     * Perform emergency stop.
     */
    public function emergencyStop(User $user): void
    {
        $this->queueService->clearQueue($user);

        $this->historyService->log(
            $user,
            'EMERGENCY_STOP',
            'Emergency Stop Activated'
        );
    }
}
