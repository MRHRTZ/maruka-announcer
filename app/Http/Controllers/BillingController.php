<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Station;
use App\Services\InvoiceService;
use App\Services\AuditLogService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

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
     * Trigger invoice generation and Xendit payment URL.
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

    /**
     * Render mock payment portal for development sandbox.
     */
    public function mockPaymentForm(string $externalId)
    {
        $invoice = Invoice::where('invoice_number', $externalId)->firstOrFail();
        return view('billing.mock_payment', compact('invoice'));
    }

    /**
     * Submit mock payment completion.
     */
    public function mockPaymentSubmit(string $externalId)
    {
        $invoice = Invoice::where('invoice_number', $externalId)->firstOrFail();

        try {
            $this->invoiceService->markAsPaid($invoice, 'MOCK_SANDBOX_PAYMENT');
            $this->auditLogService->log('Billing Payment Mock', "Simulasi pembayaran lunas untuk invoice {$invoice->invoice_number}.", $invoice->station_id);

            return redirect()->route('billing.index')->with('success', 'Simulasi pembayaran berhasil! Lisensi stasiun Anda telah diaktifkan.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Xendit webhook callback endpoint.
     */
    public function webhook(Request $request)
    {
        // Get callback token to verify authenticity
        $callbackToken = $request->header('x-callback-token');
        $expectedToken = env('XENDIT_CALLBACK_TOKEN');

        if ($expectedToken && $callbackToken !== $expectedToken) {
            Log::warning('Unauthorized Xendit callback attempt.');
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->all();
        $externalId = $data['external_id'] ?? null;
        $status = $data['status'] ?? null;

        if ($externalId && $status === 'PAID') {
            $invoice = Invoice::where('invoice_number', $externalId)->first();
            if ($invoice) {
                $this->invoiceService->markAsPaid($invoice, 'XENDIT_CALLBACK', $data);
                Log::info("Invoice {$externalId} successfully paid via Xendit webhook.");
                return response()->json(['message' => 'Success']);
            }
        }

        return response()->json(['message' => 'Invoice not found or status not paid'], 400);
    }
}
