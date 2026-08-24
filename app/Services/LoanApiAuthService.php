<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class LoanApiAuthService
{
    public const USERNAME_KEY = 'loan_api_auth_username';
    public const PASSWORD_KEY = 'loan_api_auth_password';
    public const TOKEN_KEY = 'loan_api_last_token';
    public const TOKEN_UPDATED_AT_KEY = 'loan_api_last_token_updated_at';

    public function issueToken(string $baseUrl): string
    {
        $username = trim((string) Setting::where('key', self::USERNAME_KEY)->value('value'));
        $password = $this->decryptSettingValue(Setting::where('key', self::PASSWORD_KEY)->value('value'));

        if ($username === '' || $password === '') {
            throw new RuntimeException('Username/password auth Loan API belum dikonfigurasi.');
        }

        $url = rtrim($baseUrl, '/') . '/opac/auth';
        $response = Http::timeout(15)
            ->acceptJson()
            ->asJson()
            ->post($url, [
                'username' => $username,
                'password' => $password,
            ]);

        if ($response->failed()) {
            Log::error('Loan API auth failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Gagal mengambil token auth Loan API.');
        }

        $token = trim((string) ($response->json('token') ?? ''));
        if ($token === '') {
            Log::error('Loan API auth response missing token', [
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Response auth Loan API tidak berisi token.');
        }

        Setting::updateOrCreate(
            ['key' => self::TOKEN_KEY],
            ['value' => Crypt::encryptString($token)]
        );

        Setting::updateOrCreate(
            ['key' => self::TOKEN_UPDATED_AT_KEY],
            ['value' => now()->toDateTimeString()]
        );

        Log::info('Loan API auth token issued', [
            'token_fingerprint' => substr(hash('sha256', $token), 0, 12),
        ]);

        return $token;
    }

    public function decryptSettingValue(?string $value): string
    {
        if (!$value) {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable $e) {
            return $value;
        }
    }

    public function encryptSettingValue(string $value): string
    {
        return Crypt::encryptString($value);
    }
}
