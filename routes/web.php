<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AnnouncerController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\SoundboardController;
use App\Http\Controllers\YTMusicController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BugReportController;
use App\Http\Controllers\NotificationController;

// Welcome / Login / Register (No Auth)
Route::get('/welcome', [AuthController::class, 'index'])->name('welcome');
Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/guest-login', [AuthController::class, 'guestLogin'])->name('guest_login');
Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::view('/privacy-policy', 'privacy-policy')->name('privacy.policy');
Route::view('/terms-of-service', 'terms-of-service')->name('terms.of.service');

// Google OAuth
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('google_login');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('google_callback');
Route::get('/auth/google/mock', [AuthController::class, 'showMockGoogleLogin'])->name('google_login.mock');
Route::post('/auth/google/mock', [AuthController::class, 'postMockGoogleLogin']);

// Authenticated Routes
Route::middleware(['auth'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('change_password');

    // Geofence manual check screen
    Route::get('/geofence/verify', [AuthController::class, 'showGeofenceVerify'])->name('geofence.verify');
    Route::post('/geofence/verify', [AuthController::class, 'postGeofenceVerify']);
    Route::post('/geofence/status', [AuthController::class, 'geofenceStatus'])->name('geofence.status');

    // Station verification for Google login users
    Route::get('/station/verify', [AuthController::class, 'showStationVerify'])->name('station.verify');
    Route::post('/station/verify', [AuthController::class, 'postStationVerify']);

    // Billing access (bypasses license suspension check in TenantScopeMiddleware)
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/pay', [BillingController::class, 'pay'])->name('billing.pay');

    // Bug reports submission (auth users)
    Route::get('/bugs', [BugReportController::class, 'index'])->name('bugs.index');
    Route::post('/bugs', [BugReportController::class, 'store'])->name('bugs.store');

    // Notifications (auth users)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read_all');

    // Business Control Center (Owner Only)
    Route::middleware(['role:OWNER'])->prefix('owner')->name('owner.')->group(function () {
        Route::get('/', [OwnerController::class, 'dashboard'])->name('dashboard');

        // Platform settings
        Route::get('/settings', [OwnerController::class, 'settings'])->name('settings');
        Route::post('/settings', [OwnerController::class, 'updateSettings'])->name('settings.update');
        Route::post('/settings/check-proxy', [OwnerController::class, 'checkProxy'])->name('settings.check_proxy');
        
        // Stations CRUD
        Route::get('/stations', [OwnerController::class, 'stations'])->name('stations');
        Route::post('/stations', [OwnerController::class, 'storeStation'])->name('stations.store');
        Route::put('/stations/{station}', [OwnerController::class, 'updateStation'])->name('stations.update');
        Route::post('/stations/{station}/toggle', [OwnerController::class, 'toggleStation'])->name('stations.toggle');
        Route::delete('/stations/{station}', [OwnerController::class, 'destroyStation'])->name('stations.destroy');
        Route::post('/stations/{station}/restore', [OwnerController::class, 'restoreStation'])->name('stations.restore')->withTrashed();
        
        // Users CRUD
        Route::get('/users', [OwnerController::class, 'users'])->name('users');
        Route::post('/users', [OwnerController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [OwnerController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [OwnerController::class, 'destroyUser'])->name('users.destroy');
        
        // Invoices
        Route::get('/invoices', [OwnerController::class, 'invoices'])->name('invoices');
        Route::post('/invoices/{invoice}/approve', [OwnerController::class, 'approveInvoice'])->name('invoices.approve');

        // Audit Logs
        Route::get('/audit-logs', [OwnerController::class, 'auditLogs'])->name('audit_logs');
        
        // Switch context to station
        Route::post('/select-station', [OwnerController::class, 'selectStation'])->name('select_station');

        // Manage bug report status
        Route::post('/bugs/{bugReport}/status', [BugReportController::class, 'updateStatus'])->name('bugs.status');
    });

    Route::get('/storage/{path}', function ($path) {
        $path = str_replace(['../', '..\\'], '', $path);
        $paths = [
            storage_path("app/public/{$path}"),
            public_path("storage/{$path}"),
            base_path("public/storage/{$path}"),
        ];

        foreach ($paths as $p) {
            if (file_exists($p) && is_file($p)) {
                return response()->file($p);
            }
        }

        abort(404);
    })->where('path', '.*');

    // Operation Center Routes (Requires Geofence validation)
    Route::middleware(['geofence'])->group(function () {
        
        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Announcer Configurations
        Route::get('/announcer', [AnnouncerController::class, 'index'])->name('announcer.index');
        
        // Modifying soundboard / playlists / settings requires roles: OWNER, ADMIN, USER
        Route::middleware(['role:OWNER,ADMIN,USER,GUEST_OFFICER'])->group(function () {
            Route::post('/announcer/upload', [AnnouncerController::class, 'upload'])->name('announcer.upload');
            Route::post('/announcer/{id}/restore', [AnnouncerController::class, 'restore'])->name('announcer.restore');
            Route::delete('/announcer/{id}', [AnnouncerController::class, 'destroy'])->name('announcer.destroy');
            Route::post('/settings/update', [SettingsController::class, 'update'])->name('settings.update');
            Route::post('/api/settings/safe-mode', [SettingsController::class, 'toggleSafeMode']);
            
            // Playlists modifying
            Route::post('/api/playlists', [PlaylistController::class, 'store']);
            Route::put('/api/playlists/{id}', [PlaylistController::class, 'update']);
            Route::delete('/api/playlists/{id}', [PlaylistController::class, 'destroy']);
            Route::post('/api/playlists/{id}/duplicate', [PlaylistController::class, 'duplicate']);
            Route::post('/api/playlists/{id}/songs', [PlaylistController::class, 'addSong']);
            Route::delete('/api/playlists/{id}/songs/{songId}', [PlaylistController::class, 'removeSong']);
            Route::post('/api/playlists/{id}/reorder', [PlaylistController::class, 'reorder']);
            Route::post('/api/playlists/{id}/randomize', [PlaylistController::class, 'randomize']);
            Route::post('/api/playlists/generate', [PlaylistController::class, 'generate']);
            
            // YouTube Playlist Sync
            Route::get('/api/youtube/playlists', [PlaylistController::class, 'fetchYouTubePlaylists']);
            Route::post('/api/youtube/playlists/sync', [PlaylistController::class, 'syncYouTubePlaylist']);

            // Soundboard modifying
            Route::post('/soundboard/upload', [SoundboardController::class, 'upload'])->name('soundboard.upload');
            Route::post('/api/soundboard/record', [SoundboardController::class, 'record']);
            Route::delete('/api/soundboard/{id}', [SoundboardController::class, 'destroy']);
        });

        // Any role (Owner, Admin, User, Guest Officer) can play or use the controls
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/api/announcer/play/{type}', [AnnouncerController::class, 'triggerPlay']);
        Route::post('/api/settings/emergency-stop', [SettingsController::class, 'emergencyStop']);
        Route::get('/history', [SettingsController::class, 'history'])->name('history.index');
        
        // Playlist retrieval
        Route::get('/playlists', [PlaylistController::class, 'index'])->name('playlists.index');
        Route::get('/api/playlists', [PlaylistController::class, 'apiIndex']);
        Route::get('/api/playlists/{id}', [PlaylistController::class, 'show']);

        // User Management (Admin Only)
        Route::middleware(['role:OWNER,ADMIN'])->group(function () {
            Route::get('/users', [SettingsController::class, 'users'])->name('users.index');
            Route::post('/api/users/{id}/role', [SettingsController::class, 'updateUserRole']);
        });

        // Queue Management (All operations roles can manage queues)
        Route::get('/api/queue', [QueueController::class, 'index']);
        Route::post('/api/queue', [QueueController::class, 'store']);
        Route::post('/api/queue/{id}/played', [QueueController::class, 'markAsPlayed']);
        Route::post('/api/queue/{id}/unplayed', [QueueController::class, 'markAsUnplayed']);
        Route::post('/api/queue/reorder', [QueueController::class, 'reorder']);
        Route::delete('/api/queue/{id}', [QueueController::class, 'destroy']);
        Route::delete('/api/queue', [QueueController::class, 'clear']);
        Route::post('/api/queue/recommendations', [QueueController::class, 'appendRecommendations']);

        // YTMusic Catalog Integrations
        Route::get('/api/ytmusic/search', [YTMusicController::class, 'search']);
        Route::get('/api/ytmusic/recommendations/{ytmusicId}', [YTMusicController::class, 'recommendations']);
        Route::post('/api/songs/{ytmusicId}/duration', [YTMusicController::class, 'updateDuration']);
        Route::post('/api/songs/{ytmusicId}/unavailable', [YTMusicController::class, 'markUnavailable']);

        // Soundboard Configurations view and play
        Route::get('/soundboard', [SoundboardController::class, 'index'])->name('soundboard.index');
        Route::get('/api/soundboard', [SoundboardController::class, 'listJson']);
        Route::post('/api/soundboard/{id}/play', [SoundboardController::class, 'triggerPlay']);
    });
});
