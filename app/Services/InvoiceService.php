<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Station;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    protected NotificationService $notificationService;
    protected SettingsService $settingsService;

    public function __construct(NotificationService $notificationService, SettingsService $settingsService)
    {
        $this->notificationService = $notificationService;
        $this->settingsService = $settingsService;
    }

    /**
     * Get plan prices.
     */
    public function getPlanPrice(string $plan): float
    {
        $prices = $this->settingsService->getPlanPrices();

        return (float) ($prices[strtoupper($plan)] ?? 0.00);
    }

    /**
     * Get plan duration description.
     */
    public function getPlanDurationDays(string $plan): int
    {
        return match (strtoupper($plan)) {
            'MONTHLY' => 30,
            'QUARTERLY' => 90,
            'HALF_YEAR' => 180,
            'YEARLY' => 365,
            'PERMANENT' => 99999, // infinite / manual
            default => 0,
        };
    }

    /**
     * Create an invoice for a station.
     */
    public function createInvoiceForStation(Station $station, string $plan, User $user): Invoice
    {
        return DB::transaction(function () use ($station, $plan, $user) {
            $price = $this->getPlanPrice($plan);
            $invoiceNumber = 'INV-' . strtoupper($plan) . '-' . strtoupper($station->code) . '-' . time();

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'station_id' => $station->id,
                'plan' => strtoupper($plan),
                'amount' => $price,
                'status' => 'PENDING',
                'due_date' => now()->addDays($this->settingsService->getInvoiceDueDays()),
                'xendit_invoice_id' => null,
                'payment_url' => null,
            ]);

            // Set station inactive by default
            $station->update([
                'license_status' => 'INACTIVE',
                'subscription_plan' => strtoupper($plan),
            ]);

            // Notify Owner
            $owner = User::whereHas('role', function($q) { $q->where('name', 'OWNER'); })->first();
            if ($owner) {
                $this->notificationService->sendNotification(
                    $owner,
                    'System',
                    'Permintaan Lisensi Baru',
                    "Stasiun {$station->name} ({$station->code}) mengajukan permohonan lisensi " . strtoupper($plan) . ". Silakan lakukan verifikasi pembayaran manual."
                );
            }

            // Notify Station Admins
            $this->notificationService->sendNotification(
                $user,
                'Invoice',
                'Invoice Pembayaran Dibuat',
                "Invoice {$invoiceNumber} untuk plan " . strtoupper($plan) . " telah dibuat dan siap untuk pembayaran manual."
            );

            return $invoice;
        });
    }

    /**
     * Mark invoice as paid (from callback or manual Owner approval).
     */
    public function markAsPaid(Invoice $invoice, string $paymentMethod = 'XENDIT', ?array $rawResponse = null): void
    {
        if ($invoice->status === 'PAID') {
            return;
        }

        DB::transaction(function () use ($invoice, $paymentMethod, $rawResponse) {
            $invoice->update(['status' => 'PAID']);
            
            $invoice->payments()->create([
                'payment_method' => $paymentMethod,
                'paid_at' => now(),
                'raw_xendit_response' => $rawResponse ? json_encode($rawResponse) : null,
            ]);

            // Update Station subscription status
            $station = $invoice->station;
            $days = $this->getPlanDurationDays($invoice->plan);

            $expiryDate = now()->addDays($days);
            if ($invoice->plan === 'PERMANENT') {
                $expiryDate = null; // No expiry
            }

            $station->update([
                'license_status' => 'ACTIVE',
                'subscription_plan' => $invoice->plan,
                'license_expired_at' => $expiryDate,
            ]);

            $station->subscriptions()->create([
                'plan' => $invoice->plan,
                'start_date' => now(),
                'end_date' => $expiryDate,
                'price_paid' => $invoice->amount,
                'status' => 'ACTIVE',
            ]);

            // Notify Station Admins
            $admins = User::where('station_id', $station->id)
                ->whereHas('role', function($q) { $q->where('name', 'ADMIN'); })
                ->get();

            foreach ($admins as $admin) {
                $this->notificationService->sendNotification(
                    $admin,
                    'License',
                    'Lisensi Diaktifkan',
                    "Pembayaran invoice {$invoice->invoice_number} berhasil. Lisensi stasiun {$station->name} kini AKTIF hingga " . ($expiryDate ? $expiryDate->format('d-m-Y H:i') : 'Seterusnya (Permanen)') . "."
                );
            }
        });
    }
}
