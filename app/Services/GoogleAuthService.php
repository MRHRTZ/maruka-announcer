<?php

namespace App\Services;

use App\Models\GoogleAccount;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleAuthService
{
    /**
     * Store or update Google Account tokens.
     */
    public function connectAccount(User $user, $googleUser): GoogleAccount
    {
        return GoogleAccount::updateOrCreate(
            ['user_id' => $user->id, 'google_id' => $googleUser->getId()],
            [
                'email' => $googleUser->getEmail(),
                'access_token' => $googleUser->token,
                'refresh_token' => $googleUser->refreshToken ?? null,
                'token_expires_at' => now()->addSeconds($googleUser->expiresIn ?? 3600),
            ]
        );
    }

    /**
     * Ensure the access token is valid, refreshing it if necessary.
     */
    public function getValidToken(GoogleAccount $account): string
    {
        if (str_starts_with($account->access_token, 'mock_')) {
            return $account->access_token;
        }

        if ($account->token_expires_at && $account->token_expires_at->isFuture()) {
            return $account->access_token;
        }

        if (empty($account->refresh_token)) {
            throw new \Exception('Koneksi Google kedaluwarsa dan tidak memiliki refresh token. Silakan sambungkan kembali akun Anda.');
        }

        return $this->refreshToken($account);
    }

    /**
     * Refresh the Google Access Token.
     */
    private function refreshToken(GoogleAccount $account): string
    {
        $clientId = config('services.google.client_id') ?? env('GOOGLE_CLIENT_ID');
        $clientSecret = config('services.google.client_secret') ?? env('GOOGLE_CLIENT_SECRET');

        $response = Http::post('https://oauth2.googleapis.com/token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $account->refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if ($response->successful()) {
            $data = $response->json();
            $account->update([
                'access_token' => $data['access_token'],
                'token_expires_at' => now()->addSeconds($data['expires_in'] ?? 3600),
            ]);

            return $data['access_token'];
        }

        Log::error('Gagal melakukan refresh token Google', ['body' => $response->body()]);
        throw new \Exception('Gagal menyinkronkan token Google. Silakan sambungkan kembali akun Anda.');
    }
}
