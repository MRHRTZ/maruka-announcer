<?php

namespace App\Http\Controllers;

use App\Models\Station;
use App\Models\User;
use App\Models\Role;
use App\Models\Invoice;
use App\Models\BugReport;
use App\Models\AuditLog;
use App\Services\StationService;
use App\Services\InvoiceService;
use App\Services\AuditLogService;
use App\Services\SettingsService;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OwnerController extends Controller
{
    protected StationService $stationService;
    protected InvoiceService $invoiceService;
    protected AuditLogService $auditLogService;
    protected SettingsService $settingsService;

    public function __construct(
        StationService $stationService,
        InvoiceService $invoiceService,
        AuditLogService $auditLogService,
        SettingsService $settingsService
    ) {
        $this->stationService = $stationService;
        $this->invoiceService = $invoiceService;
        $this->auditLogService = $auditLogService;
        $this->settingsService = $settingsService;
    }

    /**
     * BCC Dashboard view.
     */
    public function dashboard()
    {
        $totalStations = Station::count();
        $activeStations = Station::where('license_status', 'ACTIVE')->count();
        $expiredStations = Station::where('license_status', 'EXPIRED')->count();
        
        $totalRevenue = Invoice::where('status', 'PAID')->sum('amount');
        $pendingRevenue = Invoice::where('status', 'PENDING')->sum('amount');

        $openBugs = BugReport::where('status', 'OPEN')->count();
        $auditLogsCount = AuditLog::count();

        // Get all stations with coordinates for map markers
        $stationsForMap = Station::with('location')->get()->map(function ($station) {
            return [
                'name' => $station->name,
                'code' => $station->code,
                'latitude' => $station->location ? (float)$station->location->latitude : null,
                'longitude' => $station->location ? (float)$station->location->longitude : null,
                'radius' => $station->location ? (int)$station->location->radius_meter : 500,
                'status' => $station->license_status,
                'plan' => $station->subscription_plan,
            ];
        })->filter(fn($s) => $s['latitude'] !== null && $s['longitude'] !== null)->values();

        // Latest activity
        $recentLogs = AuditLog::with(['user', 'station'])->latest()->limit(10)->get();

        return view('owner.dashboard', compact(
            'totalStations', 'activeStations', 'expiredStations',
            'totalRevenue', 'pendingRevenue', 'openBugs', 'auditLogsCount',
            'stationsForMap', 'recentLogs'
        ));
    }

    /**
     * Show owner platform settings.
     */
    public function settings()
    {
        $billingSettings = $this->settingsService->getOwnerBillingSettings();

        return view('owner.settings', $billingSettings);
    }

    /**
     * Update owner platform settings.
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'subscription_price_monthly' => 'required|numeric|min:0',
            'subscription_price_quarterly' => 'required|numeric|min:0',
            'subscription_price_half_year' => 'required|numeric|min:0',
            'subscription_price_yearly' => 'required|numeric|min:0',
            'subscription_price_permanent' => 'required|numeric|min:0',
            'admin_whatsapp_number' => 'required|string|max:20',
            'owner_email' => 'required|email|max:255',
            'invoice_due_days' => 'required|integer|min:1|max:30',
            'payment_note' => 'nullable|string|max:1000',
            'bank_1_name' => 'nullable|string|max:255',
            'bank_1_type' => 'nullable|string|max:255',
            'bank_1_account_number' => 'nullable|string|max:255',
            'bank_1_account_holder' => 'nullable|string|max:255',
            'bank_2_name' => 'nullable|string|max:255',
            'bank_2_type' => 'nullable|string|max:255',
            'bank_2_account_number' => 'nullable|string|max:255',
            'bank_2_account_holder' => 'nullable|string|max:255',
            'google_auth_state' => 'required|string|in:development,production',
            'terms_of_service_en' => 'required|string',
            'terms_of_service_id' => 'required|string',
            'privacy_policy_en' => 'required|string',
            'privacy_policy_id' => 'required|string',
            'terms_last_updated' => 'required|date',
            'privacy_last_updated' => 'required|date',
            'ytmusic_proxy' => [
                'nullable', 'string', 'max:500',
                function ($attribute, $value, $fail) {
                    if (trim((string) $value) !== '' && RecommendationService::parseProxy($value) === null) {
                        $fail('Format proxy tidak valid. Gunakan host:port, user:pass@host:port atau http://user:pass@host:port (HTTP proxy).');
                    }
                },
            ],
        ]);

        $this->settingsService->setOwnerBillingSettings($validated);
        $this->auditLogService->log('Platform Settings Update', 'Memperbarui harga plan, rekening pembayaran, dan parameter billing owner.');

        return back()->with('success', 'Setting owner berhasil diperbarui.');
    }

    /**
     * Test YouTube Music connectivity (optionally through a proxy) and report latency.
     * Uses the submitted proxy, so it can be tested before saving. Empty = direct connection.
     */
    public function checkProxy(Request $request, RecommendationService $recommendationService)
    {
        $validated = $request->validate([
            'proxy' => 'nullable|string|max:500',
        ]);

        return response()->json($recommendationService->checkConnection($validated['proxy'] ?? null));
    }

    /**
     * List all stations.
     */
    public function stations(Request $request)
    {
        $query = Station::withTrashed()->with(['location', 'users', 'settings']);

        if ($request->filled('show') && $request->show === 'trashed') {
            $query->onlyTrashed();
        }

        $stations = $query->paginate(10)->withQueryString();
        return view('owner.stations', compact('stations'));
    }

    /**
     * Store new station.
     */
    public function storeStation(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:stations,code',
            'address' => 'nullable|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'radius_meter' => 'required|integer|min:50',
            'subscription_plan' => 'required|string',
            'license_status' => 'required|string|in:ACTIVE,EXPIRED,SUSPENDED,INACTIVE',
            'geofence_grace_minutes' => 'required|integer|min:1|max:1440',
        ]);

        $station = $this->stationService->createStation($request->all());
        $station->setSetting('geofence_grace_minutes', (string) $request->integer('geofence_grace_minutes'));
        $this->auditLogService->log('Station Create', "Membuat stasiun baru {$request->name}.");

        return redirect()->route('owner.stations')->with('success', 'Stasiun berhasil ditambahkan.');
    }

    /**
     * Update station.
     */
    public function updateStation(Request $request, Station $station)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:stations,code,' . $station->id,
            'address' => 'nullable|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'radius_meter' => 'required|integer|min:50',
            'subscription_plan' => 'required|string',
            'license_status' => 'required|string|in:ACTIVE,EXPIRED,SUSPENDED,INACTIVE',
            'geofence_grace_minutes' => 'required|integer|min:1|max:1440',
        ]);

        $this->stationService->updateStation($station, $request->all());
        $station->setSetting('geofence_grace_minutes', (string) $request->integer('geofence_grace_minutes'));
        $this->auditLogService->log('Station Update', "Memperbarui stasiun {$station->name}.", $station->id);

        return redirect()->route('owner.stations')->with('success', 'Stasiun berhasil diperbarui.');
    }

    /**
     * Toggle station license status manually.
     */
    public function toggleStation(Station $station)
    {
        $newStatus = $station->license_status === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE';
        $station->update(['license_status' => $newStatus]);
        $this->auditLogService->log('Station Toggle', "Mengubah status lisensi stasiun {$station->name} menjadi {$newStatus}.", $station->id);

        return back()->with('success', "Status stasiun {$station->name} diubah menjadi {$newStatus}.");
    }

    /**
     * Switch context to operate as a specific station (Owner bypass).
     */
    public function selectStation(Request $request)
    {
        $request->validate(['station_id' => 'nullable|exists:stations,id']);
        
        if ($request->station_id) {
            $station = Station::find($request->station_id);
            session(['selected_station_id' => $request->station_id]);
            return redirect()->route('dashboard')->with('success', "Berhasil beralih ke Operation Center: {$station->name}.");
        }

        session()->forget('selected_station_id');
        return redirect()->route('owner.dashboard');
    }

    /**
     * List all platform users.
     */
    public function users()
    {
        $users = User::with(['role', 'station'])->paginate(15);
        $roles = Role::all();
        $stations = Station::all();
        return view('owner.users', compact('users', 'roles', 'stations'));
    }

    /**
     * Store new user globally.
     */
    public function storeUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'role_id' => 'required|exists:roles,id',
            'station_id' => 'nullable|string',
            'password' => 'required|string|min:6',
        ]);

        $stationIdInput = $request->input('station_id');
        $stationId = null;
        $isVerified = true;

        if ($stationIdInput === 'unverified') {
            $stationId = null;
            $isVerified = false;
        } elseif ($stationIdInput) {
            $station = Station::findOrFail($stationIdInput);
            $stationId = $station->id;
            $isVerified = true;
        }

        User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'role_id' => $request->role_id,
            'station_id' => $stationId,
            'is_verified' => $isVerified,
            'password' => Hash::make($request->password),
        ]);

        $this->auditLogService->log('User Create', "Membuat pengguna baru {$request->username}.");

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Update user role / details.
     */
    public function updateUser(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'role_id' => 'required|exists:roles,id',
            'station_id' => 'nullable|string',
        ]);

        $stationIdInput = $request->input('station_id');
        $stationId = null;
        $isVerified = true;

        if ($stationIdInput === 'unverified') {
            $stationId = null;
            $isVerified = false;
        } elseif ($stationIdInput) {
            $station = Station::findOrFail($stationIdInput);
            $stationId = $station->id;
            $isVerified = true;
        }

        $user->update([
            'name' => $request->name,
            'role_id' => $request->role_id,
            'station_id' => $stationId,
            'is_verified' => $isVerified,
        ]);

        $this->auditLogService->log('User Update', "Memperbarui pengguna {$user->username}.");

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Delete user.
     */
    public function destroyUser(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->forceDelete();
        $this->auditLogService->log('User Delete', "Menghapus pengguna {$user->username}.");

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * List invoices.
     */
    public function invoices(Request $request)
    {
        $status = $request->input('status');
        $query = Invoice::with('station');

        if ($status) {
            $query->where('status', $status);
        }

        $invoices = $query->latest()->paginate(15);
        return view('owner.invoices', compact('invoices'));
    }

    /**
     * Approve invoice (manual payment confirmation).
     */
    public function approveInvoice(Invoice $invoice)
    {
        $this->invoiceService->markAsPaid($invoice, 'MANUAL_OWNER_CONFIRMATION');
        $this->auditLogService->log('Invoice Approve', "Mengkonfirmasi pembayaran invoice {$invoice->invoice_number} secara manual.", $invoice->station_id);

        return back()->with('success', "Invoice {$invoice->invoice_number} berhasil dikonfirmasi lunas.");
    }

    /**
     * Soft-delete a station and its associated users.
     */
    public function destroyStation(Station $station)
    {
        $stationName = $station->name;
        $this->stationService->deleteStation($station);
        $this->auditLogService->log('Station Archive', "Mengarsipkan stasiun {$stationName} (soft delete).");
        return redirect()->route('owner.stations')->with('success', "Stasiun {$stationName} berhasil diarsipkan. Data masih tersimpan dan bisa dipulihkan.");
    }

    /**
     * Restore a soft-deleted station.
     */
    public function restoreStation(Station $station)
    {
        $stationName = $station->name;
        $this->stationService->restoreStation($station);
        $this->auditLogService->log('Station Restore', "Memulihkan stasiun {$stationName} dari arsip.");
        return redirect()->route('owner.stations')->with('success', "Stasiun {$stationName} berhasil dipulihkan.");
    }

    /**
     * List and search audit logs across platforms.
     */
    public function auditLogs(Request $request)
    {
        $stations = Station::orderBy('name')->get();
        $query = AuditLog::with(['user', 'station']);

        // Check if there is an active tenant in the TenantManager context.
        if (!session('selected_station_id') && $request->filled('station_id')) {
            $query->where('station_id', $request->station_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $logs = $query->latest()->paginate(25)->withQueryString();

        return view('owner.audit_logs', compact('logs', 'stations'));
    }
}
