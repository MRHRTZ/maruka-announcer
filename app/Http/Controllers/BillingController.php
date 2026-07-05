<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Station;
use App\Services\InvoiceService;
use App\Services\AuditLogService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BillingController extends Controller
{
    protected InvoiceService $invoiceService;
    protected AuditLogService $auditLogService;
    protected SettingsService $settingsService;

    public function __construct(
        InvoiceService $invoiceService,
        AuditLogService $auditLogService,
        SettingsService $settingsService
    )
    {
        $this->invoiceService = $invoiceService;
        $this->auditLogService = $auditLogService;
        $this->settingsService = $settingsService;
    }

    /**
     * Display the billing & plans page.
     */
    public function index()
    {
        $user = Auth::user();
        $station = $user->station;

        if (!$station) {
            return redirect()->route('welcome')->with('error', 'Stasiun tidak ditemukan.');
        }

        $invoices = Invoice::where('station_id', $station->id)->latest()->get();
        $activeSubscription = $station->subscriptions()->where('status', 'ACTIVE')->first();

        return view('billing.index', array_merge(
            compact('station', 'invoices', 'activeSubscription'),
            $this->settingsService->getOwnerBillingSettings()
        ));
    }

    /**
     * Trigger invoice generation for manual billing.
     */
    public function pay(Request $request)
    {
        $request->validate([
            'plan' => 'required|in:MONTHLY,QUARTERLY,HALF_YEAR,YEARLY,PERMANENT',
        ]);

        $user = Auth::user();
        $station = $user->station;

        // Check if there is already a pending invoice for the same plan
        $existingInvoice = Invoice::where('station_id', $station->id)
            ->where('plan', $request->plan)
            ->where('status', 'PENDING')
            ->first();

        if ($existingInvoice) {
            return back()->with('info', "Permohonan lisensi " . strtoupper($request->plan) . " Anda sudah dikirim sebelumnya dan sedang menunggu verifikasi.");
        }

        try {
            $invoice = $this->invoiceService->createInvoiceForStation($station, $request->plan, $user);

            return back()->with('success', 'Permohonan lisensi ' . strtoupper($request->plan) . ' berhasil dikirim. Silakan hubungi Owner via WhatsApp untuk konfirmasi pembayaran manual.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

}
