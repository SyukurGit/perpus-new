<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EdLinkService
{
    protected $config;

    public function __construct()
    {
        $this->config = config('services.sevima');
    }

    protected function invoiceAccountId(): string
    {
        return (string) $this->config['invoice_account_id'];
    }

    /**
     * Test koneksi API EdLink sebelum mulai sync massal
     * Return: ['success' => true] atau ['success' => false, 'error' => 'pesan error']
     */
    public function testConnection()
    {
        try {
            // Test dengan endpoint sederhana (coba ambil data mahasiswa dummy atau endpoint health check)
            // Kita pakai endpoint yang sama tapi dengan NIM dummy untuk test
            $url = "{$this->config['base_url']}/siakadcloud/v1/mahasiswa/000000000/invoice";

            Log::info("🔍 Testing EdLink API Connection...");

            $response = Http::withOptions([
                'verify' => $this->verifySsl(),
                'force_ip_resolve' => 'v4',
                'connect_timeout' => 5,
                'timeout' => 10,
            ])
            ->withHeaders([
                'X-App-Key'    => $this->config['app_key'],
                'X-Secret-Key' => $this->config['secret'],
            ])
            ->get($url, ['f-id_jenis_akun' => $this->invoiceAccountId()]);

            // Cek response
            if ($response->successful()) {
                // API berhasil dihubungi (meskipun data kosong karena NIM dummy)
                Log::info("✅ EdLink API Connection: SUCCESS");
                return ['success' => true];
            }

            // Cek error code spesifik
            $statusCode = $response->status();
            $body = $response->json();
            
            Log::error("❌ EdLink API Connection Test Failed: HTTP {$statusCode}");
            Log::error("Response: " . json_encode($body));

            // Parse error message
            if ($statusCode === 403) {
                $errorDetail = $body['errors']['detail'] ?? 'IP tidak terdaftar di whitelist';
                return [
                    'success' => false,
                    'error' => "🔒 Error 403: {$errorDetail}",
                    'type' => 'whitelist'
                ];
            } elseif ($statusCode === 401) {
                return [
                    'success' => false,
                    'error' => '🔑 Error 401: API Key atau Secret Key tidak valid.',
                    'type' => 'auth'
                ];
            } elseif ($statusCode >= 500) {
                return [
                    'success' => false,
                    'error' => "⚠️ Error {$statusCode}: Server EdLink sedang bermasalah. Coba lagi nanti.",
                    'type' => 'server'
                ];
            } else {
                $errorMsg = $body['errors']['detail'] ?? $body['message'] ?? 'Unknown error';
                return [
                    'success' => false,
                    'error' => "❌ Error {$statusCode}: {$errorMsg}",
                    'type' => 'unknown'
                ];
            }

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error("❌ EdLink Connection Exception: " . $e->getMessage());
            return [
                'success' => false,
                'error' => '🌐 Tidak dapat terhubung ke server EdLink. Periksa koneksi internet atau jaringan Anda.',
                'type' => 'connection'
            ];
        } catch (\Exception $e) {
            Log::error("❌ EdLink Test Connection Exception: " . $e->getMessage());
            return [
                'success' => false,
                'error' => '⚠️ Terjadi kesalahan: ' . $e->getMessage(),
                'type' => 'exception'
            ];
        }
    }

    /**
     * Cek status ke API Sevima (DISESUAIKAN DENGAN REAL JSON)
     * * @param string $nim NIM Mahasiswa (220705058)
     * @param string $localPeriode Kode Periode ikut kode saat di create (20251)
     * @param int $localAmount Nominal Denda (100000)
     */
    public function checkPaymentStatus($nim, $localPeriode, $localAmount)
    {
        return $this->checkPaymentStatusDetailed($nim, $localPeriode, $localAmount)['status'];
    }

    public function checkPaymentStatusDetailed($nim, $localPeriode, $localAmount): array
    {
        try {
            $url = "{$this->config['base_url']}/siakadcloud/v1/mahasiswa/{$nim}/invoice";

            // Log Parameter dari Lokal untuk dicek
            Log::info("DEBUG EDLINK - START CHECK: NIM: $nim | Local Periode: $localPeriode | Local Amount: $localAmount");

            $response = Http::withOptions([
                'verify' => $this->verifySsl(),
                'force_ip_resolve' => 'v4',
                'connect_timeout' => 10,
                'timeout' => 30,
            ])
            ->withHeaders([
                'X-App-Key'    => $this->config['app_key'],
                'X-Secret-Key' => $this->config['secret'],
            ])
            ->get($url, [
                'f-id_jenis_akun' => $this->invoiceAccountId()
            ]);

            if ($response->successful()) {
                $invoicesData = $response->json('data');
                
                // Log Apa yang dibalas Sevima
                Log::info("DEBUG EDLINK - RESPONSE RAW: " . json_encode($invoicesData));

                if (empty($invoicesData) || !is_array($invoicesData)) {
                    Log::warning("DEBUG EDLINK - Data Kosong dari API");
                    return [
                        'status' => 'not_found',
                        'type' => 'not_found',
                        'message' => 'Invoice belum ditemukan di Sevima untuk NIM, periode, nominal, dan jenis akun ini.',
                    ];
                }

                foreach ($invoicesData as $index => $item) {
                    if (!isset($item['attributes'])) continue;
                    
                    $attrs = $item['attributes'];
                    
                    // Ambil Data API
                    $apiPeriode = (string) $attrs['id_periode'];
                    $apiAmountString = $attrs['nominal_tagihan'];
                    $apiAmountInt = (int) floatval($apiAmountString);
                    $apiAkun = $attrs['id_jenis_akun'];

                    // Bandingkan
                    $matchPeriode = ($apiPeriode === (string) $localPeriode);
                    $matchAmount = ($apiAmountInt === (int) $localAmount);
                    $matchAkun = ($apiAkun === $this->invoiceAccountId());

                    // Log Detail Perbandingan
                    Log::info("DEBUG EDLINK - ITEM #$index Check:");
                    Log::info("--- Periode: API [$apiPeriode] vs Local [$localPeriode] -> " . ($matchPeriode ? 'MATCH' : 'FAIL'));
                    Log::info("--- Amount : API [$apiAmountInt] vs Local [$localAmount] -> " . ($matchAmount ? 'MATCH' : 'FAIL'));
                    Log::info("--- Akun   : API [$apiAkun] vs Local [{$this->invoiceAccountId()}] -> " . ($matchAkun ? 'MATCH' : 'FAIL'));

                    if ($matchPeriode && $matchAmount && $matchAkun) {
                        $isLunas = (string) $attrs['is_lunas'];
                        Log::info("DEBUG EDLINK - MATCH FOUND! Status Lunas: $isLunas");
                        
                        return [
                            'status' => ($isLunas === '1') ? 'paid' : 'unpaid',
                            'type' => ($isLunas === '1') ? 'paid' : 'unpaid',
                            'message' => ($isLunas === '1')
                                ? 'Pembayaran sudah lunas di Sevima.'
                                : 'Invoice ditemukan di Sevima, tetapi belum lunas.',
                            'invoice' => $attrs,
                        ];
                    }
                }

                Log::warning("DEBUG EDLINK - Selesai Loop, TIDAK ADA YANG COCOK.");
                return [
                    'status' => 'not_found',
                    'type' => 'not_found',
                    'message' => 'Invoice Sevima ada, tetapi tidak ada yang cocok dengan periode, nominal, dan jenis akun lokal.',
                ];
            }

            $statusCode = $response->status();
            Log::error("DEBUG EDLINK - API ERROR: " . $response->body());

            if ($statusCode === 403) {
                return [
                    'status' => 'error_api',
                    'type' => 'whitelist',
                    'message' => 'API Sevima menolak akses. Kemungkinan IP server belum masuk whitelist.',
                    'http_status' => $statusCode,
                ];
            }

            if ($statusCode === 401) {
                return [
                    'status' => 'error_api',
                    'type' => 'auth',
                    'message' => 'API key atau secret key Sevima tidak valid.',
                    'http_status' => $statusCode,
                ];
            }

            if ($statusCode >= 500) {
                return [
                    'status' => 'error_api',
                    'type' => 'server',
                    'message' => 'Server Sevima sedang bermasalah. Silakan coba beberapa saat lagi.',
                    'http_status' => $statusCode,
                ];
            }

            return [
                'status' => 'error_api',
                'type' => 'api_error',
                'message' => "API Sevima mengembalikan error HTTP {$statusCode}.",
                'http_status' => $statusCode,
            ];

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error("DEBUG EDLINK - CONNECTION EXCEPTION: " . $e->getMessage());
            return [
                'status' => 'error_connection',
                'type' => 'connection',
                'message' => 'Tidak dapat terhubung ke API Sevima. Periksa koneksi server atau whitelist jaringan.',
            ];
        } catch (\Exception $e) {
            Log::error("DEBUG EDLINK - EXCEPTION: " . $e->getMessage());
            return [
                'status' => 'error_connection',
                'type' => 'exception',
                'message' => 'Terjadi kesalahan saat mengecek pembayaran Sevima: ' . $e->getMessage(),
            ];
        }
    }




    /**
     * Ambil data Mahasiswa dari Sevima SiakadCloud untuk surat bebas pustaka
     */
    public function getMahasiswaByNim($nim)
    {
        try {
            $url = "{$this->config['base_url']}/siakadcloud/v1/mahasiswa/{$nim}";

            $response = Http::withOptions([
                'verify' => $this->verifySsl(),
                'force_ip_resolve' => 'v4',
                'connect_timeout' => 10,
                'timeout' => 30,
            ])
            ->withHeaders([
                'X-App-Key'    => $this->config['app_key'],
                'X-Secret-Key' => $this->config['secret'],
            ])
            ->get($url);

            if ($response->successful()) {
                $data = $response->json();
                
                // Pastikan struktur sesuai JSON kamu (attributes ada di root response kalau type=mahasiswa)
                // Berdasarkan JSON kamu: root -> attributes
                if (isset($data['attributes'])) {
                    return $data['attributes'];
                }
            }

            return null; // Tidak ditemukan / Error

        } catch (\Exception $e) {
            Log::error("Sevima Get Mahasiswa Error: " . $e->getMessage());
            return null;
        }
    }

    private function verifySsl(): bool
    {
        return filter_var($this->config['verify_ssl'] ?? true, FILTER_VALIDATE_BOOLEAN);
    }
}
