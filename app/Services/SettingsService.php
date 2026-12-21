<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\StationSetting;
use App\Tenancy\TenantManager;

class SettingsService
{
    protected TenantManager $tenantManager;

    public function __construct(TenantManager $tenantManager)
    {
        $this->tenantManager = $tenantManager;
    }

    public function isSafeModeEnabled(): bool
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return (bool) StationSetting::getValue($tenantId, 'safe_mode', '1');
        }
        return (bool) Setting::getValue('safe_mode', '1');
    }

    public function setSafeMode(bool $enabled): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'safe_mode', $enabled ? '1' : '0');
        } else {
            Setting::setValue('safe_mode', $enabled ? '1' : '0');
        }
    }

    public function getStationName(): string
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            $tenant = $this->tenantManager->getTenant();
            return $tenant ? $tenant->name : 'Maruka Station';
        }
        return Setting::getValue('station_name', 'Maruka Central Station');
    }

    public function setStationName(string $name): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            $tenant = $this->tenantManager->getTenant();
            if ($tenant) {
                $tenant->update(['name' => $name]);
            }
        } else {
            Setting::setValue('station_name', $name);
        }
    }

    public function getRecommendationsCount(): int
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return (int) StationSetting::getValue($tenantId, 'recommendations_count', '5');
        }
        return (int) Setting::getValue('recommendations_count', '5');
    }

    public function setRecommendationsCount(int $count): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'recommendations_count', (string) $count);
        } else {
            Setting::setValue('recommendations_count', (string) $count);
        }
    }

    public function getTheme(): string
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return StationSetting::getValue($tenantId, 'station_theme', 'emerald');
        }
        return 'emerald';
    }

    public function setTheme(string $theme): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'station_theme', $theme);
        }
    }

    public function getAnnouncerVoice(): string
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return StationSetting::getValue($tenantId, 'announcer_voice', 'female');
        }
        return 'female';
    }

    public function setAnnouncerVoice(string $voice): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'announcer_voice', $voice);
        }
    }

    /**
     * Get all owner/platform billing settings with defaults.
     */
    public function getOwnerBillingSettings(): array
    {
        return [
            'planPrices' => $this->getPlanPrices(),
            'adminWhatsappNumber' => $this->getAdminWhatsappNumber(),
            'invoiceDueDays' => $this->getInvoiceDueDays(),
            'paymentNote' => Setting::getValue(
                'payment_note',
                'Silakan transfer ke rekening yang tersedia dan konfirmasi pembayaran melalui WhatsApp admin.'
            ),
            'bankAccounts' => $this->getBankAccounts(),
            'ownerEmail' => Setting::getValue('owner_email', 'owner@maruka.test'),
            'googleAuthState' => Setting::getValue('google_auth_state', 'development'),
            'termsOfServiceEn' => Setting::getValue('terms_of_service_en', $this->getDefaultTermsOfServiceEn()),
            'termsOfServiceId' => Setting::getValue('terms_of_service_id', $this->getDefaultTermsOfServiceId()),
            'privacyPolicyEn' => Setting::getValue('privacy_policy_en', $this->getDefaultPrivacyPolicyEn()),
            'privacyPolicyId' => Setting::getValue('privacy_policy_id', $this->getDefaultPrivacyPolicyId()),
            'termsLastUpdated' => Setting::getValue('terms_last_updated', now()->format('Y-m-d')),
            'privacyLastUpdated' => Setting::getValue('privacy_last_updated', now()->format('Y-m-d')),
            'ytmusicProxy' => $this->getYtmusicProxy() ?? '',
        ];
    }

    /**
     * Optional HTTP proxy used for YouTube Music requests (stored encrypted: may hold credentials).
     */
    public function getYtmusicProxy(): ?string
    {
        $stored = Setting::getValue('ytmusic_proxy');
        if ($stored === null || $stored === '') {
            return null;
        }

        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($stored);
        } catch (\Throwable $e) {
            return null; // e.g. APP_KEY changed
        }
    }

    public function setYtmusicProxy(?string $proxy): void
    {
        $proxy = $proxy !== null ? trim($proxy) : null;
        Setting::setValue(
            'ytmusic_proxy',
            $proxy !== null && $proxy !== '' ? \Illuminate\Support\Facades\Crypt::encryptString($proxy) : null
        );
    }

    /**
     * Persist owner/platform billing settings.
     */
    public function setOwnerBillingSettings(array $settings): void
    {
        $fields = [
            'subscription_price_monthly',
            'subscription_price_quarterly',
            'subscription_price_half_year',
            'subscription_price_yearly',
            'subscription_price_permanent',
            'admin_whatsapp_number',
            'owner_email',
            'invoice_due_days',
            'payment_note',
            'bank_1_name',
            'bank_1_type',
            'bank_1_account_number',
            'bank_1_account_holder',
            'bank_2_name',
            'bank_2_type',
            'bank_2_account_number',
            'bank_2_account_holder',
            'google_auth_state',
            'terms_of_service_en',
            'terms_of_service_id',
            'privacy_policy_en',
            'privacy_policy_id',
            'terms_last_updated',
            'privacy_last_updated',
        ];

        foreach ($fields as $field) {
            $value = $settings[$field] ?? null;
            $value = $value !== null && $value !== '' ? (string) $value : null;

            Setting::setValue($field, $value);
        }

        // Only touch the proxy when the field was submitted.
        if (array_key_exists('ytmusic_proxy', $settings)) {
            $this->setYtmusicProxy($settings['ytmusic_proxy']);
        }
    }

    public function getDefaultTermsOfServiceEn(): string
    {
        return '<div>
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-user-gear text-emerald-400"></i> 1. Authorized Operational Use
    </h3>
    <p class="mb-1.5">You may use this platform only for lawful railway station announcer and background music operations, in compliance with all local laws and within your assigned operator permissions.</p>
    <p>You are solely responsible for all audio broadcasts, announcements, and commands sent under your operator account. Sharing account credentials outside of authorized personnel is strictly prohibited.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-brands fa-youtube text-red-500"></i> 2. YouTube API Services Compliance
    </h3>
    <p class="mb-1.5">By utilizing the YouTube Playlist Sync feature to import track listings, you explicitly agree to be bound by the <a href="https://www.youtube.com/t/terms" target="_blank" class="text-emerald-400 hover:underline">YouTube Terms of Service</a>.</p>
    <p>If you do not agree to the YouTube Terms of Service, you must immediately disconnect your Google Account and refrain from using the playlist sync features.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-ban text-emerald-400"></i> 3. Ban on Geolocation Spoofing
    </h3>
    <p class="mb-1.5">For roles requiring geofence validation (e.g., Guest Officers), coordinates must be retrieved directly from the operating device\'s GPS hardware.</p>
    <p>Any attempt to mock, spoof, alter, or block coordinates, or manipulate geofence request payloads to gain unauthorized remote control of station announcers is a material security breach and will result in immediate, permanent account suspension.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-file-invoice text-emerald-400"></i> 4. Licensing and Subscription Terminations
    </h3>
    <p>Owner and Administrator accounts are responsible for maintaining active station operational licenses. We reserve the right to suspend platform interfaces, block API access, or terminate station operations if subscription invoices remain unpaid or if security concerns arise.</p>
</div>';
    }

    public function getDefaultTermsOfServiceId(): string
    {
        return '<div>
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-user-gear text-cyan-400"></i> 1. Penggunaan Operasional yang Sah
    </h3>
    <p class="mb-1.5">Anda hanya dapat menggunakan platform ini untuk operasional pengumuman stasiun dan musik latar yang sah, sesuai dengan hukum setempat dan dalam lingkup izin operator yang diberikan.</p>
    <p>Anda bertanggung jawab penuh atas semua siaran audio, pengumuman, dan perintah yang dikirimkan di bawah akun operator Anda. Berbagi kredensial akun di luar personel yang berwenang sangat dilarang.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-brands fa-youtube text-red-500"></i> 2. Kepatuhan Layanan API YouTube
    </h3>
    <p class="mb-1.5">Dengan menggunakan fitur Sinkronisasi Daftar Putar (Playlist Sync) YouTube untuk mengimpor daftar lagu, Anda secara eksplisit setuju untuk terikat oleh <a href="https://www.youtube.com/t/terms" target="_blank" class="text-cyan-400 hover:underline">Ketentuan Layanan YouTube</a>.</p>
    <p>Jika Anda tidak menyetujui Ketentuan Layanan YouTube, Anda harus segera memutuskan hubungan Akun Google Anda dan tidak menggunakan fitur sinkronisasi daftar putar.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-ban text-cyan-400"></i> 3. Larangan Manipulasi Geolokasi (GPS Spoofing)
    </h3>
    <p class="mb-1.5">Untuk peran yang memerlukan validasi geofence (misalnya, Petugas Tamu), koordinat GPS stasiun harus diambil langsung dari perangkat keras GPS fisik.</p>
    <p>Setiap upaya untuk memalsukan, memanipulasi, mengubah, atau memblokir koordinat lokasi stasiun, atau memanipulasi payload permintaan geofence untuk mendapatkan kendali jarak jauh atas pengeras suara stasiun dianggap sebagai pelanggaran keamanan serius dan akan berakibat pada penangguhan akun secara permanen seketika.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-file-invoice text-cyan-400"></i> 4. Lisensi dan Penghentian Layanan
    </h3>
    <p>Akun Owner dan Administrator bertanggung jawab untuk menjaga lisensi operasional stasiun tetap aktif. Kami berhak menangguhkan antarmuka platform, memblokir akses API, atau menghentikan operasional stasiun jika tagihan lisensi tidak dibayar atau jika terjadi masalah keamanan.</p>
</div>';
    }

    public function getDefaultPrivacyPolicyEn(): string
    {
        return '<div>
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-user-shield text-blue-400"></i> 1. Google User Data & OAuth Scopes
    </h3>
    <p class="mb-1.5"><strong>Data Accessed:</strong> When you authorize via Google OAuth, we access your basic profile information: email address, full name, profile picture (avatar URL), and unique Google identifier.</p>
    <p class="mb-1.5"><strong>Usage Purpose:</strong> We use this profile data solely to create and verify your operator account, personalize your station profile, and establish secure sessions.</p>
    <p><strong>Storage & Deletion:</strong> Profile data is stored in our secure local database. You can request complete deletion of your Google profile data by contacting your station owner or system administrator. Once requested, your personal data will be completely purged from our database within 14 business days.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-brands fa-youtube text-red-500"></i> 2. YouTube API Services
    </h3>
    <p class="mb-1.5"><strong>YouTube Integration:</strong> Maruka Announcer uses YouTube API Services to enable playlist synchronization. By using this integration, you agree to be bound by the <a href="https://www.youtube.com/t/terms" target="_blank" class="text-blue-400 hover:underline">YouTube Terms of Service</a> and the <a href="http://www.google.com/policies/privacy" target="_blank" class="text-blue-400 hover:underline">Google Privacy Policy</a>.</p>
    <p class="mb-1.5"><strong>Data Access & Sync:</strong> We fetch playlist metadata (playlist titles, track titles, artist/creator names, track durations, and cover art/video thumbnails) from your selected YouTube playlists to import them as local station announcer playlists.</p>
    <p class="mb-1.5"><strong>Sharing & Disclosure:</strong> We do NOT share, transfer, or sell your YouTube playlist metadata or OAuth tokens to any third parties, advertisers, or external services. All synced data stays within your station\'s secure database scope.</p>
    <p><strong>Revocation:</strong> You can revoke Maruka Announcer\'s access to your Google and YouTube account data at any time via the <a href="https://myaccount.google.com/permissions" target="_blank" class="text-blue-400 hover:underline">Google Security Settings</a> page. Revoking access will prevent further synchronizations.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-location-crosshairs text-blue-400"></i> 3. Geolocation Data (GPS)
    </h3>
    <p class="mb-1.5"><strong>Station Access Geofencing:</strong> For "Guest Officer" accounts, the application uses your device\'s GPS coordinates to verify that you are physically present at the designated railway station before allowing announcer queue or playback controls.</p>
    <p><strong>Storage & Privacy:</strong> GPS coordinates are processed on your local device and transmitted over HTTPS to our server solely for real-time distance verification. We do NOT store, log, or track your physical coordinates persistently on our servers.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-cookie-bite text-blue-400"></i> 4. Cookies & Local Storage
    </h3>
    <p>We use temporary cookies and local storage tokens to preserve session states, local audio volume sliders, safe mode sequences, and geofence countdown tolerances. These are essential for core application operations.</p>
</div>';
    }

    public function getDefaultPrivacyPolicyId(): string
    {
        return '<div>
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-user-shield text-cyan-400"></i> 1. Data Pengguna Google & Cakupan OAuth
    </h3>
    <p class="mb-1.5"><strong>Data yang Diakses:</strong> Saat Anda memberikan otorisasi melalui Google OAuth, kami mengakses informasi profil dasar Anda: alamat email, nama lengkap, foto profil (URL avatar), dan pengenal Google unik Anda.</p>
    <p class="mb-1.5"><strong>Tujuan Penggunaan:</strong> Kami menggunakan data profil ini semata-mata untuk membuat dan memverifikasi akun operator Anda, mempersonalisasi profil stasiun Anda, dan membuat sesi masuk yang aman.</p>
    <p><strong>Penyimpanan & Penghapusan:</strong> Data profil disimpan dalam basis data lokal kami yang aman. Anda dapat meminta penghapusan lengkap data profil Google Anda dengan menghubungi pemilik stasiun (owner) atau administrator sistem. Setelah diminta, data pribadi Anda akan dihapus sepenuhnya dari basis data kami dalam waktu 14 hari kerja.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-brands fa-youtube text-red-500"></i> 2. Layanan API YouTube
    </h3>
    <p class="mb-1.5"><strong>Integrasi YouTube:</strong> Maruka Announcer menggunakan Layanan API YouTube untuk mengaktifkan sinkronisasi daftar putar. Dengan menggunakan integrasi ini, Anda setuju untuk terikat oleh <a href="https://www.youtube.com/t/terms" target="_blank" class="text-cyan-400 hover:underline">Ketentuan Layanan YouTube</a> dan <a href="http://www.google.com/policies/privacy" target="_blank" class="text-cyan-400 hover:underline">Kebijakan Privasi Google</a>.</p>
    <p class="mb-1.5"><strong>Akses & Sinkronisasi Data:</strong> Kami mengambil metadata daftar putar (judul daftar putar, judul lagu, nama artis/pembuat, durasi lagu, dan cover art/thumbnail video) dari daftar putar YouTube pilihan Anda untuk diimpor sebagai daftar putar penyiar stasiun lokal.</p>
    <p class="mb-1.5"><strong>Berbagi & Pengungkapan:</strong> Kami TIDAK membagikan, mentransfer, atau menjual metadata daftar putar YouTube atau token OAuth Anda kepada pihak ketiga, pengiklan, atau layanan eksternal mana pun. Semua data yang disinkronkan tetap berada di dalam lingkup basis data aman stasiun Anda.</p>
    <p><strong>Pencabutan Akses:</strong> Anda dapat mencabut akses Maruka Announcer ke data akun Google dan YouTube Anda kapan saja melalui halaman <a href="https://myaccount.google.com/permissions" target="_blank" class="text-cyan-400 hover:underline">Pengaturan Keamanan Google</a>. Pencabutan akses ini akan menghentikan proses sinkronisasi selanjutnya.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-location-crosshairs text-cyan-400"></i> 3. Data Geolokasi (GPS)
    </h3>
    <p class="mb-1.5"><strong>Geofence Akses Stasiun:</strong> Untuk akun "Guest Officer" (Petugas Tamu), aplikasi menggunakan koordinat GPS perangkat Anda untuk memverifikasi bahwa Anda hadir secara fisik di stasiun kereta api yang ditentukan sebelum mengizinkan antrean penyiar atau kontrol pemutaran.</p>
    <p><strong>Penyimpanan & Privasi:</strong> Koordinat GPS diproses di perangkat lokal Anda dan dikirimkan melalui HTTPS ke server kami semata-mata untuk verifikasi jarak waktu nyata. Kami TIDAK menyimpan, mencatat, atau melacak koordinat fisik Anda secara terus-menerus di server kami.</p>
</div>

<div class="border-t border-slate-900 pt-4">
    <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
        <i class="fa-solid fa-cookie-bite text-cyan-400"></i> 4. Cookie & Penyimpanan Lokal
    </h3>
    <p>Kami menggunakan cookie sementara dan token penyimpanan lokal untuk menjaga status sesi, slider volume audio lokal, urutan mode aman, dan toleransi hitung mundur geofence. Hal ini penting untuk operasi inti aplikasi.</p>
</div>';
    }

    /**
     * Get subscription plan prices from owner settings.
     */
    public function getPlanPrices(): array
    {
        return [
            'MONTHLY' => (float) Setting::getValue('subscription_price_monthly', '150000'),
            'QUARTERLY' => (float) Setting::getValue('subscription_price_quarterly', '400000'),
            'HALF_YEAR' => (float) Setting::getValue('subscription_price_half_year', '750000'),
            'YEARLY' => (float) Setting::getValue('subscription_price_yearly', '1400000'),
            'PERMANENT' => (float) Setting::getValue('subscription_price_permanent', '5000000'),
        ];
    }

    /**
     * Get configured bank accounts for manual payment.
     */
    public function getBankAccounts(): array
    {
        return array_values(array_filter([
            [
                'name' => Setting::getValue('bank_1_name', 'BCA'),
                'type' => Setting::getValue('bank_1_type', 'Bank'),
                'account_number' => Setting::getValue('bank_1_account_number', '8720-394-811'),
                'account_holder' => Setting::getValue('bank_1_account_holder', 'Maruka Announcer Owner'),
            ],
            [
                'name' => Setting::getValue('bank_2_name', 'Mandiri'),
                'type' => Setting::getValue('bank_2_type', 'Bank'),
                'account_number' => Setting::getValue('bank_2_account_number', '132-00-294811-0'),
                'account_holder' => Setting::getValue('bank_2_account_holder', 'Maruka Announcer Owner'),
            ],
        ], fn (array $bank) => collect($bank)->filter(fn ($value) => filled($value))->isNotEmpty()));
    }

    /**
     * Get the number of days before invoice becomes due.
     */
    public function getInvoiceDueDays(): int
    {
        return max(1, (int) Setting::getValue('invoice_due_days', '7'));
    }

    /**
     * Get owner/admin WhatsApp contact number.
     */
    public function getAdminWhatsappNumber(): string
    {
        return (string) Setting::getValue('admin_whatsapp_number', '6285559038021');
    }

    public function getAudioFadeInDuration(): float
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return (float) StationSetting::getValue($tenantId, 'audio_fade_in_duration', '2.0');
        }
        return (float) Setting::getValue('audio_fade_in_duration', '2.0');
    }

    public function setAudioFadeInDuration(float $duration): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'audio_fade_in_duration', (string) $duration);
        } else {
            Setting::setValue('audio_fade_in_duration', (string) $duration);
        }
    }

    public function getAudioFadeOutDuration(): float
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            return (float) StationSetting::getValue($tenantId, 'audio_fade_out_duration', '2.0');
        }
        return (float) Setting::getValue('audio_fade_out_duration', '2.0');
    }

    public function setAudioFadeOutDuration(float $duration): void
    {
        $tenantId = $this->tenantManager->getTenantId();
        if ($tenantId) {
            StationSetting::setValue($tenantId, 'audio_fade_out_duration', (string) $duration);
        } else {
            Setting::setValue('audio_fade_out_duration', (string) $duration);
        }
    }
}

