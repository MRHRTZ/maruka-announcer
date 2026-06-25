<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AnnouncerController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\SoundboardController;
use App\Http\Controllers\YTMusicController;
use App\Http\Controllers\SettingsController;

// Operator Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Announcer Configurations
Route::get('/announcer', [AnnouncerController::class, 'index'])->name('announcer.index');
Route::post('/announcer/upload', [AnnouncerController::class, 'upload'])->name('announcer.upload');
Route::post('/announcer/{id}/restore', [AnnouncerController::class, 'restore'])->name('announcer.restore');
Route::post('/api/announcer/play/{type}', [AnnouncerController::class, 'triggerPlay']);

// Settings & Log History
Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
Route::post('/settings/update', [SettingsController::class, 'update'])->name('settings.update');
Route::post('/api/settings/safe-mode', [SettingsController::class, 'toggleSafeMode']);
Route::post('/api/settings/emergency-stop', [SettingsController::class, 'emergencyStop']);
Route::get('/history', [SettingsController::class, 'history'])->name('history.index');

// User Management (Admin Only)
Route::get('/users', [SettingsController::class, 'users'])->name('users.index');
Route::post('/api/users/{id}/role', [SettingsController::class, 'updateUserRole']);

// Playlist Management
Route::get('/playlists', [PlaylistController::class, 'index'])->name('playlists.index');
Route::get('/api/playlists/{id}', [PlaylistController::class, 'show']);
Route::post('/api/playlists', [PlaylistController::class, 'store']);
Route::put('/api/playlists/{id}', [PlaylistController::class, 'update']);
Route::delete('/api/playlists/{id}', [PlaylistController::class, 'destroy']);
Route::post('/api/playlists/{id}/duplicate', [PlaylistController::class, 'duplicate']);
Route::post('/api/playlists/{id}/songs', [PlaylistController::class, 'addSong']);
Route::delete('/api/playlists/{id}/songs/{songId}', [PlaylistController::class, 'removeSong']);
Route::post('/api/playlists/{id}/reorder', [PlaylistController::class, 'reorder']);
Route::post('/api/playlists/{id}/randomize', [PlaylistController::class, 'randomize']);
Route::post('/api/playlists/generate', [PlaylistController::class, 'generate']);
Route::post('/api/playlists/generate/start', [PlaylistController::class, 'generateStart']);
Route::post('/api/playlists/generate/step', [PlaylistController::class, 'generateStep']);

// Queue Management
Route::get('/api/queue', [QueueController::class, 'index']);
Route::post('/api/queue', [QueueController::class, 'store']);
Route::post('/api/queue/{id}/played', [QueueController::class, 'markAsPlayed']);
Route::post('/api/queue/{id}/unplayed', [QueueController::class, 'markAsUnplayed']);
Route::post('/api/queue/reorder', [QueueController::class, 'reorder']);
Route::delete('/api/queue/{id}', [QueueController::class, 'destroy']);
Route::delete('/api/queue', [QueueController::class, 'clear']);

// YTMusic Catalog Integrations
Route::get('/api/ytmusic/search', [YTMusicController::class, 'search']);
Route::get('/api/ytmusic/recommendations/{ytmusicId}', [YTMusicController::class, 'recommendations']);
Route::post('/api/songs/{ytmusicId}/duration', [YTMusicController::class, 'updateDuration']);

// Soundboard Configurations
Route::get('/soundboard', [SoundboardController::class, 'index'])->name('soundboard.index');
Route::get('/api/soundboard', [SoundboardController::class, 'listJson']);
Route::post('/soundboard/upload', [SoundboardController::class, 'upload'])->name('soundboard.upload');
Route::post('/api/soundboard/record', [SoundboardController::class, 'record']);
Route::post('/api/soundboard/{id}/play', [SoundboardController::class, 'triggerPlay']);
Route::delete('/api/soundboard/{id}', [SoundboardController::class, 'destroy']);
