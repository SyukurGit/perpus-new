<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SevimaProfileService
{
    /**
     * Mengambil respons profil mahasiswa secara utuh dari Sevima.
     *
     * @return array{ok: bool, http_status: int|null, payload: array|null, message: string|null}
     */
    public function fetchByNim(string $nim): array
    {
        $config = config('services.sevima');
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $appKey = (string) ($config['app_key'] ?? '');
        $secretKey = (string) ($config['secret'] ?? '');

        if ($baseUrl === '' || $appKey === '' || $secretKey === '') {
            return $this->failure(null, 'Konfigurasi API Sevima belum lengkap.');
        }

        try {
            $response = Http::withOptions([
                'verify' => $this->verifySsl($config['verify_ssl'] ?? true),
                'force_ip_resolve' => 'v4',
                'connect_timeout' => 10,
                'timeout' => 30,
            ])
                ->acceptJson()
                ->withHeaders([
                    'X-App-Key' => $appKey,
                    'X-Secret-Key' => $secretKey,
                ])
                ->get("{$baseUrl}/siakadcloud/v1/mahasiswa/".rawurlencode($nim));

            if (! $response->successful()) {
                return $this->failure($response->status(), $this->httpErrorMessage($response->status()));
            }

            $payload = $response->json();

            if (! is_array($payload) || $payload === [] || empty($payload['attributes'])) {
                return $this->failure($response->status(), 'Data mahasiswa tidak ditemukan di Sevima.');
            }

            return [
                'ok' => true,
                'http_status' => $response->status(),
                'payload' => $payload,
                'message' => null,
            ];
        } catch (ConnectionException) {
            return $this->failure(null, 'Tidak dapat terhubung ke API Sevima. Silakan coba kembali.');
        } catch (\Throwable) {
            return $this->failure(null, 'Respons profil mahasiswa gagal diproses.');
        }
    }

    /**
     * @return array{ok: false, http_status: int|null, payload: null, message: string}
     */
    private function failure(?int $httpStatus, string $message): array
    {
        return [
            'ok' => false,
            'http_status' => $httpStatus,
            'payload' => null,
            'message' => $message,
        ];
    }

    private function httpErrorMessage(int $status): string
    {
        return match ($status) {
            401 => 'API key atau secret key Sevima tidak valid.',
            403 => 'Akses ditolak Sevima. Pastikan IP server sudah masuk whitelist.',
            404 => 'Data mahasiswa tidak ditemukan di Sevima.',
            422 => 'NIM ditolak oleh API Sevima.',
            default => $status >= 500
                ? 'Server Sevima sedang bermasalah. Silakan coba kembali.'
                : "API Sevima mengembalikan HTTP {$status}.",
        };
    }

    private function verifySsl(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
