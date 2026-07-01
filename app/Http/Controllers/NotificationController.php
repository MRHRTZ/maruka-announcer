<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * List all user/station notifications.
     */
    public function index()
    {
        $user = Auth::user();
        if ($user->isOwner()) {
            $notifications = Notification::whereNull('station_id')
                ->latest()
                ->paginate(15);
        } else {
            $notifications = Notification::where('station_id', $user->station_id)
                ->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->orWhereNull('user_id');
                })
                ->latest()
                ->paginate(15);
        }

        return view('notifications.index', compact('notifications'));
    }

    /**
     * Mark a notification as read.
     */
    public function read(Notification $notification)
    {
        $user = Auth::user();
        
        // Security check
        if (!$user->isOwner() && $notification->station_id !== $user->station_id) {
            abort(403);
        }

        $notification->update(['is_read' => true]);

        return back()->with('success', 'Notifikasi ditandai sebagai dibaca.');
    }

    /**
     * Mark all notifications as read.
     */
    public function readAll()
    {
        $user = Auth::user();

        if ($user->isOwner()) {
            Notification::whereNull('station_id')->update(['is_read' => true]);
        } else {
            Notification::where('station_id', $user->station_id)
                ->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->orWhereNull('user_id');
                })
                ->update(['is_read' => true]);
        }

        return back()->with('success', 'Semua notifikasi ditandai sebagai dibaca.');
    }
}
