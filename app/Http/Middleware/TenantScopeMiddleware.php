<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use App\Tenancy\TenantManager;
use App\Models\Station;

class TenantScopeMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();
            $tenantManager = App::make(TenantManager::class);

            if ($user->isOwner()) {
                // For Owner, resolve tenant from session (if they are viewing/operating a specific station)
                $selectedStationId = session('selected_station_id');
                if ($selectedStationId) {
                    $station = Station::find($selectedStationId);
                    if ($station) {
                        $tenantManager->setTenant($station);
                    }
                }
            } else {
                // For other users, resolve tenant from user's station_id
                if ($user->station_id) {
                    $station = Station::find($user->station_id);
                    if ($station) {
                        // Check if station license is expired or suspended
                        // Allow accessing billing-related routes or settings to pay, but block operations
                        $tenantManager->setTenant($station);

                        $isBillingOrAuthRoute = $request->is('billing*') || $request->is('logout') || $request->is('welcome*') || $request->is('change-station*');

                        if (!$isBillingOrAuthRoute) {
                            if (strtolower($station->license_status) !== 'active') {
                                return redirect()->route('billing.index')
                                    ->with('license_redirect_required', true)
                                    ->with('license_redirect_message', 'Lisensi stasiun Anda nonaktif atau kedaluwarsa. Anda diarahkan ke halaman Billing untuk melanjutkan operasional.')
                                    ->with('error', 'Lisensi stasiun Anda nonaktif atau kedaluwarsa. Silakan lakukan pembayaran atau hubungi CS.');
                            }
                        }
                    }
                }
            }
        }

        return $next($request);
    }
}
