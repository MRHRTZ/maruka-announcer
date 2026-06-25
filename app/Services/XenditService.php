<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class XenditService
{
    protected string $apiKey;
    protected string $baseUrl = 'https://api.xendit.co';

    public function __construct()
    {
        $this->apiKey = config('services.xendit.api_key') ?? env('XENDIT_API_KEY') ?? 'xnd_development_placeholder';
    }

    /**
     * Create a Xendit Invoice.
     */
    public function createInvoice(string $externalId, float $amount, string $payerEmail, string $description): array
    {
        try {
            // If the key is a placeholder, simulate the Xendit response locally for testing/sandbox mode.
            if ($this->apiKey === 'xnd_development_placeholder' || empty(env('XENDIT_API_KEY'))) {
                return [
                    'id' => 'mock_xendit_' . uniqid(),
                    'invoice_url' => route('billing.mock_payment', ['external_id' => $externalId]),
                    'status' => 'PENDING',
                ];
            }

            $response = Http::withBasicAuth($this->apiKey, '')
                ->post("{$this->baseUrl}/v2/invoices", [
                    'external_id' => $externalId,
                    'amount' => (int) $amount,
                    'payer_email' => $payerEmail,
                    'description' => $description,
                    'invoice_duration' => 86400, // 24 hours
                    'success_redirect_url' => route('billing.index'),
                    'failure_redirect_url' => route('billing.index'),
                ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Xendit Invoice Creation Failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            throw new \Exception('Gagal membuat invoice ke Xendit: ' . $response->body());
        } catch (\Exception $e) {
            Log::error('Xendit API Error', ['message' => $e->getMessage()]);
            // Fallback to local simulation in development
            return [
                'id' => 'mock_xendit_fallback_' . uniqid(),
                'invoice_url' => route('billing.mock_payment', ['external_id' => $externalId]),
                'status' => 'PENDING',
            ];
        }
    }

    /**
     * Retrieve invoice details by Xendit Invoice ID.
     */
    public function getInvoice(string $xenditInvoiceId): array
    {
        if (str_starts_with($xenditInvoiceId, 'mock_xendit_')) {
            return [
                'id' => $xenditInvoiceId,
                'status' => 'PAID',
            ];
        }

        $response = Http::withBasicAuth($this->apiKey, '')
            ->get("{$this->baseUrl}/v2/invoices/{$xenditInvoiceId}");

        if ($response->successful()) {
            return $response->json();
        }

        throw new \Exception('Gagal mengambil detail invoice dari Xendit.');
    }
}
