<?php

namespace App\Services;

use App\Models\BugReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class BugReportService
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Submit a bug report.
     */
    public function createReport(User $user, array $data, ?UploadedFile $screenshot = null): BugReport
    {
        $screenshotPath = null;
        if ($screenshot) {
            $screenshotPath = $screenshot->store('screenshots', 'public');
        }

        $report = BugReport::create([
            'station_id' => $user->station_id,
            'user_id' => $user->id,
            'title' => $data['title'],
            'description' => $data['description'],
            'priority' => $data['priority'] ?? 'MEDIUM',
            'screenshot_path' => $screenshotPath,
            'status' => 'OPEN',
        ]);

        // Send a notification to the owner about a new bug report
        $owner = User::whereHas('role', function($q) { $q->where('name', 'OWNER'); })->first();
        if ($owner) {
            $this->notificationService->sendNotification(
                $owner,
                'Bug Report',
                'Laporan Bug Baru',
                "Laporan bug baru '" . substr($report->title, 0, 30) . "...' telah dikirim oleh {$user->name} dari stasiun " . ($user->station ? $user->station->name : 'Global') . ".",
                null
            );
        }

        return $report;
    }
}
