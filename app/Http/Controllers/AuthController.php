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
        ]);

        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->with('error', 'Kredensial login tidak cocok.');
        }

        Auth::login($user, $request->filled('remember'));

        if ($user->isOwner()) {
            $this->auditLogService->log('Login', 'Owner login berhasil.');
            return redirect()->route('owner.dashboard');
        }

        $this->auditLogService->log('Login', 'User login berhasil.');

        if (isset($user->is_verified) && !$user->is_verified) {
            return redirect()->route('station.verify');
        }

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
            'license_status' => 'INACTIVE',
            'subscription_plan' => $request->subscription_plan,
            'license_expired_at' => null,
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

        // Generate the initial invoice for manual billing
        $invoiceService = app(\App\Services\InvoiceService::class);
        $invoiceService->createInvoiceForStation($station, $request->subscription_plan, $adminUser);

        // Log action
        $this->auditLogService->log('Station Registration', "Mendaftarkan stasiun {$station->name} dan admin {$adminUser->username}.", $station->id);

        // Send notification email to the owner
        try {
            $ownerEmail = \App\Models\Setting::getValue('owner_email', 'owner@maruka.test');
            \Illuminate\Support\Facades\Mail::to($ownerEmail)->queue(new \App\Mail\NewStationRegistrationMail($station, $adminUser));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to send new station registration email: ' . $e->getMessage());
        }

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
        $user = Auth::user();
        $station = $user?->station;

        if (!$station) {
            return redirect()->route('welcome')->with('error', 'Stasiun tidak ditemukan untuk akun Anda.');
        }

        // Set geofence verification to false when visiting the verify screen to prevent bypasses
        session(['geofence_verified' => false]);

        $graceMinutes = (int) $station->getSetting('geofence_grace_minutes', '60');
        $graceMinutes = max(1, min(1440, $graceMinutes));

        return view('auth.geofence_verify', compact('station', 'graceMinutes'));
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
            session([
                'geofence_verified' => true,
                'geofence_outside_since' => null,
            ]);
            $this->auditLogService->log('Geofence Verification', 'Verifikasi lokasi manual berhasil.');

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true]);
            }

            return redirect()->route('dashboard')->with('success', 'Verifikasi geofence berhasil.');
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Anda berada di luar radius stasiun.'], 403);
        }

        return redirect()->back()->with('error', 'Anda berada di luar radius stasiun. Silakan coba lagi dari area stasiun.');
    }

    /**
     * Check real-time geofence status with 1-hour grace period before forced logout.
     */
    public function geofenceStatus(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $user = Auth::user();
        if (!$user || !$user->isGuestOfficer()) {
            return response()->json([
                'inside' => true,
                'requires_logout' => false,
                'remaining_seconds' => 3600,
                'message' => 'User tidak terikat geofence.',
            ]);
        }

        if (!$user->station) {
            return response()->json([
                'inside' => false,
                'requires_logout' => true,
                'remaining_seconds' => 0,
                'message' => 'Stasiun tidak ditemukan. Sesi akan diakhiri.',
            ], 403);
        }

        $isInside = $this->geofenceService->verifyLocation(
            $user->station,
            (float)$request->latitude,
            (float)$request->longitude
        );

        $graceMinutes = (int) $user->station->getSetting('geofence_grace_minutes', '60');
        $graceMinutes = max(1, min(1440, $graceMinutes));
        $graceSeconds = $graceMinutes * 60;

        if ($isInside) {
            session([
                'geofence_verified' => true,
                'geofence_outside_since' => null,
            ]);

            return response()->json([
                'inside' => true,
                'requires_logout' => false,
                'remaining_seconds' => $graceSeconds,
                'message' => 'Anda berada dalam area stasiun.',
            ]);
        }

        $outsideSince = session('geofence_outside_since');
        $nowTs = now()->timestamp;

        if (!$outsideSince) {
            $outsideSince = $nowTs;
            session(['geofence_outside_since' => $outsideSince]);
        }

        $elapsed = max(0, $nowTs - (int)$outsideSince);
        $remaining = max(0, $graceSeconds - $elapsed);
        $requiresLogout = $remaining <= 0;

        if ($requiresLogout) {
            session([
                'geofence_verified' => false,
                'geofence_outside_since' => null,
            ]);
        }

        return response()->json([
            'inside' => false,
            'requires_logout' => $requiresLogout,
            'remaining_seconds' => $remaining,
            'message' => $requiresLogout
                ? "Waktu toleransi {$graceMinutes} menit di luar area stasiun telah habis. Sesi harus diakhiri."
                : 'Anda berada di luar area stasiun. Harap kembali sebelum batas waktu toleransi habis.',
        ], $requiresLogout ? 403 : 200);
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
        $authState = \App\Models\Setting::getValue('google_auth_state', 'development');

        if ($authState === 'development') {
            return redirect()->route('google_login.mock');
        }

        return Socialite::driver('google')
        ->scopes([
            'https://www.googleapis.com/auth/youtube.readonly' // Wajib untuk melihat/mengambil playlist YouTube
        ])
        ->with([
            'prompt' => 'consent select_account',
            'access_type' => 'offline',
        ])
        ->stateless()
        ->redirect();
    }

    /**
     * Obtain the user information from Google and log them in.
     */
    public function handleGoogleCallback()
    {
        try {
            /** @var \Laravel\Socialite\Two\User $googleUser */
            $googleUser = Socialite::driver('google')->stateless()->user();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Google OAuth callback failed', [
                'exception' => get_class($e),
                'message'   => $e->getMessage(),
            ]);
            $errorMessage = $e->getMessage() ?: 'Sesi OAuth kedaluwarsa atau tidak valid. Silakan coba lagi.';
            return redirect()->route('welcome')->with('error', 'Gagal masuk menggunakan Google: ' . $errorMessage);
        }

        // Verify if YouTube scope was approved
        if (!in_array('https://www.googleapis.com/auth/youtube.readonly', $googleUser->approvedScopes ?? [])) {
            return redirect()->route('welcome')->with('error', 'Akses YouTube wajib disetujui (dicentang) untuk menggunakan aplikasi ini. Silakan masuk kembali.');
        }

        return $this->processGoogleLogin(
            $googleUser->getId(),
            $googleUser->getEmail(),
            $googleUser->getName(),
            $googleUser->token,
            $googleUser->refreshToken ?? null,
            $googleUser->expiresIn ?? 3600,
            $googleUser->getAvatar()
        );
    }

    /**
     * Consolidate Google login/registration logic.
     */
    private function processGoogleLogin(string $googleId, string $email, string $name, string $token, ?string $refreshToken = null, ?int $expiresIn = 3600, ?string $avatarUrl = null)
    {
        // Check if Google account already registered/linked
        $googleAccount = \App\Models\GoogleAccount::where('google_id', $googleId)->first();

        if ($googleAccount && $googleAccount->user) {
            $user = $googleAccount->user;

            if ($avatarUrl && $user->avatar_url !== $avatarUrl) {
                $user->update(['avatar_url' => $avatarUrl]);
            }
            if (!$user->is_verified) {
                $user->update(['is_verified' => true]);
            }
            $googleAccount->update([
                'access_token'     => $token,
                // Hanya update jika Google mengirimkan refresh token baru, jika null pertahankan yang lama
                'refresh_token'    => $refreshToken ?? $googleAccount->refresh_token, 
                'token_expires_at' => now()->addSeconds($expiresIn ?? 3600),
            ]);

            Auth::login($user, true);
            $this->auditLogService->log('Login', 'User login berhasil via Google OAuth.', $user->station_id);

            if ($user->isOwner()) {
                return redirect()->route('owner.dashboard');
            }

            if (isset($user->is_verified) && !$user->is_verified) {
                return redirect()->route('station.verify');
            }

            return redirect()->route('dashboard');
        }

        // Check if there is an existing user with the same email
        $user = User::where('email', $email)->first();

        if ($user) {
            // Link Google account
            if ($avatarUrl && $user->avatar_url !== $avatarUrl) {
                $user->update(['avatar_url' => $avatarUrl]);
            }
            if (!$user->is_verified) {
                $user->update(['is_verified' => true]);
            }
            \App\Models\GoogleAccount::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'google_id' => $googleId,
                    'email' => $email,
                    'access_token' => $token,
                    'refresh_token' => $refreshToken,
                    'token_expires_at' => now()->addSeconds($expiresIn ?? 3600),
                ]
            );

            Auth::login($user, true);
            $this->auditLogService->log('Login', 'User login berhasil via Google OAuth (linked email).', $user->station_id);

            if ($user->isOwner()) {
                return redirect()->route('owner.dashboard');
            }

            if (isset($user->is_verified) && !$user->is_verified) {
                return redirect()->route('station.verify');
            }

            return redirect()->route('dashboard');
        }

        // Create new user for first-time Google login
        $userRole = Role::where('name', 'USER')->first();
        $user = User::create([
            'role_id' => $userRole->id,
            'station_id' => null,
            'name' => $name,
            'username' => 'google_' . strstr($email, '@', true) . '_' . rand(100, 999),
            'email' => $email,
            'password' => null,
            'is_verified' => false,
            'avatar_url' => $avatarUrl,
        ]);

        \App\Models\GoogleAccount::create([
            'user_id' => $user->id,
            'google_id' => $googleId,
            'email' => $email,
            'access_token' => $token,
            'refresh_token' => $refreshToken,
            'token_expires_at' => now()->addSeconds($expiresIn ?? 3600),
        ]);

        Auth::login($user, true);
        $this->auditLogService->log('Login', 'Registrasi pengguna baru via Google OAuth.', $user->station_id);

        if (isset($user->is_verified) && !$user->is_verified) {
            return redirect()->route('station.verify');
        }

        return redirect()->route('dashboard');
    }

    /**
     * Show mock Google Login page.
     */
    public function showMockGoogleLogin()
    {
        return view('auth.google_mock');
    }

    /**
     * Handle mock Google Login submission.
     */
    public function postMockGoogleLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
            'name' => 'required|string|max:255',
            'avatar_url' => 'nullable|url|max:500',
        ]);

        $googleId = 'mock_' . md5($request->email);

        return $this->processGoogleLogin(
            $googleId,
            $request->email,
            $request->name,
            'mock_access_token',
            null,
            3600,
            $request->avatar_url
        );
    }

    /**
     * Show station verification page.
     */
    public function showStationVerify()
    {
        $user = Auth::user();
        if ($user->is_verified) {
            return redirect()->route('dashboard');
        }

        return view('auth.station_verify');
    }

    /**
     * Handle station verification GPS submission.
     */
    public function postStationVerify(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $user = Auth::user();
        if (!$user) {
            return redirect()->route('welcome');
        }

        $station = $this->geofenceService->findStationByLocation(
            (float) $request->latitude,
            (float) $request->longitude
        );

        if ($station) {
            $user->update([
                'station_id' => $station->id,
                'is_verified' => true,
            ]);

            $this->auditLogService->log('Station Verification', "Menghubungkan akun ke stasiun {$station->name} via GPS.", $station->id);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Akun Anda berhasil diverifikasi ke stasiun {$station->name}.",
                    'redirect' => route('dashboard')
                ]);
            }

            return redirect()->route('dashboard')->with('success', "Akun Anda berhasil diverifikasi ke stasiun {$station->name}.");
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Koordinat Anda tidak cocok dengan radius stasiun mana pun.'
            ], 422);
        }

        return back()->with('error', 'Koordinat Anda tidak cocok dengan radius stasiun mana pun. Silakan dekati area stasiun atau hubungi Owner untuk verifikasi manual.');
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
