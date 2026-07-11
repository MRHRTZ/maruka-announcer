<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OwnerSettingsTest extends TestCase
{
    use DatabaseTransactions;

    protected Role $ownerRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ownerRole = Role::firstOrCreate(['name' => 'OWNER'], ['description' => 'Owner']);
    }

    /**
     * Test that Owner can view the settings page and see defaults.
     */
    public function test_owner_can_view_settings_page_with_defaults(): void
    {
        $owner = User::create([
            'name' => 'Platform Owner Test',
            'username' => 'owner_settings_test',
            'email' => 'owner_settings@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->ownerRole->id,
        ]);

        $response = $this->actingAs($owner)->get('/owner/settings');

        $response->assertStatus(200);
        $response->assertSee('terms_of_service_en');
        $response->assertSee('terms_of_service_id');
        $response->assertSee('privacy_policy_en');
        $response->assertSee('privacy_policy_id');
        $response->assertSee('terms_last_updated');
        $response->assertSee('privacy_last_updated');
    }

    /**
     * Test that Owner can update settings and they are correctly displayed on public pages.
     */
    public function test_owner_can_update_settings_successfully(): void
    {
        $owner = User::create([
            'name' => 'Platform Owner Test',
            'username' => 'owner_settings_test_2',
            'email' => 'owner_settings_2@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->ownerRole->id,
        ]);

        // Post data to updateSettings route
        // First get current billing settings to populate required fields
        $settingsService = app(\App\Services\SettingsService::class);
        $currentSettings = $settingsService->getOwnerBillingSettings();

        $postData = [
            'subscription_price_monthly' => $currentSettings['planPrices']['MONTHLY'] ?? 100000,
            'subscription_price_quarterly' => $currentSettings['planPrices']['QUARTERLY'] ?? 300000,
            'subscription_price_half_year' => $currentSettings['planPrices']['HALF_YEAR'] ?? 600000,
            'subscription_price_yearly' => $currentSettings['planPrices']['YEARLY'] ?? 1200000,
            'subscription_price_permanent' => $currentSettings['planPrices']['PERMANENT'] ?? 5000000,
            'admin_whatsapp_number' => $currentSettings['adminWhatsappNumber'] ?? '6281234567890',
            'owner_email' => $currentSettings['ownerEmail'] ?? 'owner@maruka.test',
            'invoice_due_days' => $currentSettings['invoiceDueDays'] ?? 7,
            'payment_note' => $currentSettings['paymentNote'] ?? 'Note',
            'bank_1_name' => $currentSettings['bankAccounts'][0]['bank_name'] ?? 'BCA',
            'bank_1_type' => $currentSettings['bankAccounts'][0]['bank_type'] ?? 'Transfer',
            'bank_1_account_number' => $currentSettings['bankAccounts'][0]['account_number'] ?? '123456789',
            'bank_1_account_holder' => $currentSettings['bankAccounts'][0]['account_holder'] ?? 'Owner 1',
            'google_auth_state' => $currentSettings['googleAuthState'] ?? 'development',
            
            // New settings fields
            'terms_of_service_en' => '<p>Custom English Terms Content</p>',
            'terms_of_service_id' => '<p>Custom Indonesian Terms Content</p>',
            'privacy_policy_en' => '<p>Custom English Privacy Content</p>',
            'privacy_policy_id' => '<p>Custom Indonesian Privacy Content</p>',
            'terms_last_updated' => '2026-08-15',
            'privacy_last_updated' => '2026-08-20',
        ];

        $response = $this->actingAs($owner)->post('/owner/settings', $postData);
        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();

        // Verify they are saved in the DB
        $this->assertEquals('<p>Custom English Terms Content</p>', Setting::getValue('terms_of_service_en'));
        $this->assertEquals('<p>Custom Indonesian Terms Content</p>', Setting::getValue('terms_of_service_id'));
        $this->assertEquals('<p>Custom English Privacy Content</p>', Setting::getValue('privacy_policy_en'));
        $this->assertEquals('<p>Custom Indonesian Privacy Content</p>', Setting::getValue('privacy_policy_id'));
        $this->assertEquals('2026-08-15', Setting::getValue('terms_last_updated'));
        $this->assertEquals('2026-08-20', Setting::getValue('privacy_last_updated'));

        // Visit Terms of Service page and verify content
        $termsResponse = $this->get('/terms-of-service');
        $termsResponse->assertStatus(200);
        $termsResponse->assertSee('Custom English Terms Content', false);
        $termsResponse->assertSee('Custom Indonesian Terms Content', false);
        $termsResponse->assertSee('15 Aug 2026');

        // Visit Privacy Policy page and verify content
        $privacyResponse = $this->get('/privacy-policy');
        $privacyResponse->assertStatus(200);
        $privacyResponse->assertSee('Custom English Privacy Content', false);
        $privacyResponse->assertSee('Custom Indonesian Privacy Content', false);
        $privacyResponse->assertSee('20 Aug 2026');
    }

    /**
     * Test that updating settings fails with invalid input.
     */
    public function test_updating_settings_fails_with_invalid_input(): void
    {
        $owner = User::create([
            'name' => 'Platform Owner Test',
            'username' => 'owner_settings_test_3',
            'email' => 'owner_settings_3@maruka.id',
            'password' => bcrypt('password123'),
            'role_id' => $this->ownerRole->id,
        ]);

        $postData = [
            // missing other fields to trigger validation errors
            'terms_last_updated' => 'invalid-date-format',
        ];

        $response = $this->actingAs($owner)->post('/owner/settings', $postData);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['terms_of_service_en', 'terms_last_updated']);
    }
}
