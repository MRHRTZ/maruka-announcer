<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GeofenceMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Only guest officers need to verify GPS
            if ($user->isGuestOfficer()) {
                // Check if geofence is verified in session
                if ($user->station_id && !session('geofence_verified')) {
                    // If it's an AJAX request, return unauthorized JSON
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['error' => 'Akses ditolak: Anda berada di luar radius stasiun atau izin lokasi dinonaktifkan.'], 403);
                    }

                    return redirect()->route('geofence.verify')->with('error', 'Silakan verifikasi lokasi Anda terlebih dahulu.');
                }
            }
        }

        return $next($request);
    }
}
