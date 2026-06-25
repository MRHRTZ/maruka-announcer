<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Station;
use App\Models\Role;
use App\Services\GeofenceService;
use App\Services\StationService;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    protected GeofenceService $geofenceService;
    protected StationService $stationService;
    protected AuditLogService $auditLogService;

    public function __construct(
        GeofenceService $geofenceService,
        StationService $stationService,
        AuditLogService $auditLogService
    ) {
        $this->geofenceService = $geofenceService;
        $this->stationService = $stationService;
        $this->auditLogService = $auditLogService;
    }

    /**
     * Show the Welcome Dialog / Login / Register Page.
     */
    public function index()
    {
        if (Auth::check()) {
            return Auth::user()->isOwner() 
                ? redirect()->route('owner.dashboard') 
                : redirect()->route('dashboard');
        }

        $stations = Station::with('location')->get();
        return view('welcome', compact('stations'));
    }

    /**
     * Handle user login with geofence validation.
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->with('error', 'Kredensial login tidak cocok.');
        }

        // Owners are global and do not require geofence validation
        if ($user->isOwner()) {
            Auth::login($user, $request->filled('remember'));
            $this->auditLogService->log('Login', 'Owner login berhasil.');
            return redirect()->route('owner.dashboard');
        }

        // Standard user geofence check
        if ($user->station_id) {
            $station = Station::find($user->station_id);
            if ($station) {
                // Perform geofence check if latitude and longitude are supplied
                if ($request->latitude && $request->longitude) {
                    $isInside = $this->geofenceService->verifyLocation(
                        $station,
                        (float)$request->latitude,
                        (float)$request->longitude
                    );

                    if (!$isInside) {
                        return back()->with('error', "Anda berada di luar area {$station->name}. Login diblokir oleh Geofence.");
                    }
                    session(['geofence_verified' => true]);
                } else {
                    // Coordinates not provided: block access
                    return back()->with('error', 'Lokasi GPS Anda diperlukan untuk verifikasi wilayah stasiun.');
                }
            }
        }

        Auth::login($user, $request->filled('remember'));
        $this->auditLogService->log('Login', 'User login berhasil via Geofence.');

        return redirect()->route('dashboard');
    }

    /**
     * Handle Guest Officer login bypass with geofence validation.
     */
    public function guestLogin(Request $request)
    {
        $request->validate([
            'station_id' => 'required|exists:stations,id',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $station = Station::findOrFail($request->station_id);

        // Perform geofence validation
        if ($request->latitude && $request->longitude) {
            $isInside = $this->geofenceService->verifyLocation(
                $station,
                (float)$request->latitude,
                (float)$request->longitude
            );

            if (!$isInside) {
                return back()->with('error', "Akses Guest ditolak: Anda berada di luar area {$station->name}.");
            }
            session(['geofence_verified' => true]);
        } else {
            return back()->with('error', 'Lokasi GPS Anda diperlukan untuk verifikasi wilayah stasiun.');
        }

        // Find guest officer user for this station
        $guestUser = User::where('station_id', $station->id)
            ->whereHas('role', function ($q) {
                $q->where('name', 'GUEST_OFFICER');
            })->first();

        if (!$guestUser) {
            // Create guest user if it doesn't exist
            $guestRole = Role::where('name', 'GUEST_OFFICER')->first();
            $guestUser = User::create([
                'role_id' => $guestRole->id,
                'station_id' => $station->id,
                'name' => 'Petugas Tamu ' . $station->name,
                'username' => 'guest_' . strtolower($station->code),
                'email' => 'guest_' . strtolower($station->code) . '@maruka.local',
                'password' => null, // Guest has no password
            ]);
        }

        Auth::login($guestUser, true);
        $this->auditLogService->log('Login', 'Akses Guest berhasil diaktifkan.');

        return redirect()->route('dashboard');
    }

    /**
     * Handle Station & Admin User registration.
     */
    public function register(Request $request)
    {
        $request->validate([
            'station_name' => 'required|string|max:255',
            'station_code' => 'required|string|max:10|unique:stations,code',
            'address' => 'nullable|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'radius_meter' => 'required|integer|min:50',
            'subscription_plan' => 'required|string|in:MONTHLY,QUARTERLY,HALF_YEAR,YEARLY,PERMANENT',
            'admin_name' => 'required|string|max:255',
            'admin_username' => 'required|string|max:255|unique:users,username',
            'admin_email' => 'required|email|max:255|unique:users,email',
            'admin_password' => 'required|string|min:6|confirmed',
        ]);

        // Create Station and initialize location
        $stationData = [
            'name' => $request->station_name,
            'code' => $request->station_code,
            'license_status' => $request->subscription_plan === 'PERMANENT' ? 'INACTIVE' : 'ACTIVE', // Active for online payment, inactive for permanent approval
            'subscription_plan' => $request->subscription_plan,
            'license_expired_at' => $request->subscription_plan === 'PERMANENT' ? null : now()->addDays(7), // 7-day trial before payment is captured
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'radius_meter' => $request->radius_meter,
        ];

        $station = $this->stationService->createStation($stationData);

        // Assign ADMIN role
        $adminRole = Role::where('name', 'ADMIN')->first();
        $adminUser = User::create([
            'role_id' => $adminRole->id,
            'station_id' => $station->id,
            'name' => $request->admin_name,
            'username' => $request->admin_username,
            'email' => $request->admin_email,
            'password' => Hash::make($request->admin_password),
        ]);

        // Log action
        $this->auditLogService->log('Station Registration', "Mendaftarkan stasiun {$station->name} dan admin {$adminUser->username}.", $station->id);

        // Auto login
        Auth::login($adminUser);
        session(['geofence_verified' => true]);

        return redirect()->route('dashboard')->with('success', 'Pendaftaran stasiun berhasil. Selamat datang!');
    }

    /**
     * Geofence manual verification route.
     */
    public function showGeofenceVerify()
    {
        return view('auth.geofence_verify');
    }

    /**
     * Handle Geofence verification API/post request.
     */
    public function postGeofenceVerify(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $user = Auth::user();
        if (!$user || !$user->station) {
            return redirect()->route('welcome');
        }

        $isInside = $this->geofenceService->verifyLocation(
            $user->station,
            (float)$request->latitude,
            (float)$request->longitude
        );

        if ($isInside) {
            session(['geofence_verified' => true]);
            $this->auditLogService->log('Geofence Verification', 'Verifikasi lokasi manual berhasil.');
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'Anda berada di luar radius stasiun.'], 403);
    }

    /**
     * Log out of the application.
     */
    public function logout(Request $request)
    {
        $this->auditLogService->log('Logout', 'User logout.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome');
    }

    /**
     * Redirect the user to the Google authentication page.
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Obtain the user information from Google and log them in.
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('welcome')->with('error', 'Gagal masuk menggunakan Google: ' . $e->getMessage());
        }

        // Check if Google account already registered/linked
        $googleAccount = \App\Models\GoogleAccount::where('google_id', $googleUser->getId())->first();

        if ($googleAccount && $googleAccount->user) {
            $user = $googleAccount->user;
            Auth::login($user, true);
            session(['geofence_verified' => true]); // Google auth bypasses initial geofence checking or sets it
            $this->auditLogService->log('Login', 'User login berhasil via Google OAuth.', $user->station_id);
            
            return $user->isOwner() 
                ? redirect()->route('owner.dashboard') 
                : redirect()->route('dashboard');
        }

        // Check if there is an existing user with the same email
        $user = User::where('email', $googleUser->getEmail())->first();

        if ($user) {
            // Link Google account
            \App\Models\GoogleAccount::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'google_id' => $googleUser->getId(),
                    'email' => $googleUser->getEmail(),
                    'access_token' => $googleUser->token,
                    'refresh_token' => $googleUser->refreshToken ?? null,
                    'token_expires_at' => now()->addSeconds($googleUser->expiresIn ?? 3600),
                ]
            );

            Auth::login($user, true);
            session(['geofence_verified' => true]);
            $this->auditLogService->log('Login', 'User login berhasil via Google OAuth (linked email).', $user->station_id);

            return $user->isOwner() 
                ? redirect()->route('owner.dashboard') 
                : redirect()->route('dashboard');
        }

        return redirect()->route('welcome')->with('error', 'Email Google Anda (' . $googleUser->getEmail() . ') tidak terdaftar di stasiun mana pun.');
    }

    /**
     * Change the logged-in user's password.
     */
    public function changePassword(Request $request)
    {
        $user = Auth::user();
        if ($user->isGuestOfficer()) {
            return redirect()->back()->with('error', 'Petugas tamu tidak memiliki kata sandi untuk diubah.');
        }

        $request->validate([
            'current_password' => $user->password ? 'required|string' : 'nullable|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        if ($user->password && !Hash::check($request->current_password, $user->password)) {
            return redirect()->back()->with('error', 'Kata sandi saat ini tidak cocok.');
        }

        $user->update([
            'password' => Hash::make($request->new_password)
        ]);

        $this->auditLogService->log('Change Password', 'User mengubah kata sandi.', $user->station_id);

        return redirect()->back()->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }
}
