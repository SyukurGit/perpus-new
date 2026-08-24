<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;
use Carbon\Carbon;

class LoanService
{
    /**
     * @var \Illuminate\Http\Client\PendingRequest
     */
    protected $httpClient;
    protected $token;
    protected $baseUrl; // Menambahkan property baseUrl agar bisa diakses di method lain
    protected LoanApiAuthService $authService;
    protected ?array $cachedLoans = null;
    protected array $borrowedLoansCache = [];
    protected bool $lastLoanFetchFailed = false;

    public function __construct(?LoanApiAuthService $authService = null)
    {
        // Diambil dari config/services.php
        $this->baseUrl = config('services.loan.base_url');
        $this->token   = config('services.loan.token');
        $this->authService = $authService ?? app(LoanApiAuthService::class);

        // Validasi bahwa url api pasti ada
        if (!$this->baseUrl) {
            throw new \Exception('Loan API base URL is not configured.');
        }

        // Mencegah aplikasi nge-hang kalau API lambat
        $this->httpClient = Http::baseUrl($this->baseUrl)
            ->timeout(15) // Timeout dalam 15 detik
            ->acceptJson();
    }

    /**
     * Test koneksi API Loan sebelum hit endpoint
     * Return: ['success' => true] atau ['success' => false, 'error' => 'pesan error']
     */
    public function testConnection()
    {
        try {
            Log::info("🔍 Testing Loan API Connection...");

            $response = $this->loanApiRequest('GET', '/opac/loan/overdue', [], 5);

            // Cek response
            if ($response->successful()) {
                Log::info("✅ Loan API Connection: SUCCESS");
                return ['success' => true];
            }

            // Error response
            $statusCode = $response->status();
            Log::error("❌ Loan API Connection Failed: HTTP {$statusCode}");
            Log::error("Response: " . $response->body());

            // Parse error
            if ($statusCode === 401 || $statusCode === 403) {
                return [
                    'success' => false,
                    'error' => "🔑 Error {$statusCode}: Token API Loan tidak valid atau tidak memiliki akses.",
                    'type' => 'auth'
                ];
            } elseif ($statusCode >= 500) {
                return [
                    'success' => false,
                    'error' => "⚠️ Error {$statusCode}: Server API Loan sedang bermasalah. Coba lagi nanti.",
                    'type' => 'server'
                ];
            } else {
                return [
                    'success' => false,
                    'error' => "❌ Error {$statusCode}: Gagal terhubung ke API Loan.",
                    'type' => 'api_error'
                ];
            }

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error("❌ Loan Connection Exception: " . $e->getMessage());
            return [
                'success' => false,
                'error' => '🌐 Tidak dapat terhubung ke server API Loan. Periksa koneksi internet atau jaringan Anda.',
                'type' => 'connection'
            ];
        } catch (\Exception $e) {
            Log::error("❌ Loan Test Connection Exception: " . $e->getMessage());
            return [
                'success' => false,
                'error' => '⚠️ Terjadi kesalahan: ' . $e->getMessage(),
                'type' => 'exception'
            ];
        }
    }

    /**
     * Mengambil semua data peminjaman (sekarang API return ALL loans, bukan cuma overdue).
     * Menghitung keterlambatan dan denda secara manual karena API baru tidak menyediakan field tersebut.
     *
     * @return array
     */
    public function getAllLoans(): array
    {
        if ($this->cachedLoans !== null) {
            return $this->cachedLoans;
        }

        try {
            $this->lastLoanFetchFailed = false;
            $loans = $this->fetchAllOverdueLoans();
            $tarifDenda = (int) (Setting::where('key', 'denda_per_hari')->value('value') ?? 1000);

            $processedLoans = [];
            foreach ($loans as $loan) {
                $normalized = $this->normalizeOverdueLoan($loan, $tarifDenda);

                if ($normalized) {
                    $processedLoans[] = $normalized;
                }
            }

            $this->cachedLoans = $processedLoans;

            return $this->cachedLoans;

        } catch (\Exception $e) {
            $this->lastLoanFetchFailed = true;
            Log::error('Exception when fetching loans', [
                'message' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Alias backward-compatible — panggil getAllLoans().
     * @deprecated
     */
    public function getOverdueLoans(): array
    {
        return $this->getAllLoans();
    }

    /**
     * Cek denda/pinjaman overdue member dari endpoint overdue utama.
     */
    public function getActiveLoansByMember($nim): array
    {
        return $this->getOverdueFinesByMember($nim);
    }

    /**
     * Rule 1 bebas pustaka: cek denda dari endpoint overdue utama.
     */
    public function getOverdueFinesByMember($nim): array
    {
        return array_values(array_filter($this->getAllLoans(), function ($loan) use ($nim) {
            return isset($loan['member_id']) && (string) $loan['member_id'] === (string) $nim;
        }));
    }

    /**
     * Rule 2 bebas pustaka: cek buku yang masih dipinjam dari endpoint member.
     */
    public function getBorrowedLoansByMember($nim): array
    {
        $nim = (string) $nim;

        if (array_key_exists($nim, $this->borrowedLoansCache)) {
            return $this->borrowedLoansCache[$nim];
        }

        $response = $this->loanApiRequest('GET', '/opac/overdue/member/' . rawurlencode($nim));

        if ($response->failed()) {
            Log::error('Failed to fetch borrowed member loans', [
                'nim' => $nim,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \RuntimeException('borrowed_loans_api_failed');
        }

        $payload = $response->json();
        $loans = $this->normalizeMemberLoanPayload($payload);
        $member = is_array($payload) ? ($payload['data']['member'] ?? []) : [];

        $borrowedLoans = [];
        foreach ($loans as $loan) {
            if ((int) ($loan['is_return'] ?? 1) !== 0) {
                continue;
            }

            $borrowedLoans[] = [
                'loan_id' => $loan['loan_id'] ?? $loan['id'] ?? null,
                'item_code' => $loan['item_code'] ?? '-',
                'member_id' => (string) ($member['member_id'] ?? $nim),
                'member_name' => $member['member_name'] ?? '-',
                'loan_date' => $loan['loan_date'] ?? null,
                'due_date' => $loan['due_date'] ?? null,
                'return_date' => $loan['return_date'] ?? null,
                'title' => $loan['title'] ?? 'Judul tidak tersedia',
                'is_return' => $loan['is_return'] ?? null,
                'keterlambatan' => 0,
                'denda' => 0,
            ];
        }

        $this->borrowedLoansCache[$nim] = $borrowedLoans;

        return $borrowedLoans;
    }

    public function checkLibraryClearance($nim): array
    {
        try {
            $fineLoans = $this->getOverdueFinesByMember($nim);

            if ($this->lastLoanFetchFailed) {
                return $this->libraryClearanceApiError();
            }

            if (!empty($fineLoans)) {
                return [
                    'is_free' => false,
                    'ok' => true,
                    'type' => 'has_fine',
                    'message' => 'Masih ada denda/pinjaman terlambat. Harap selesaikan pembayaran denda terlebih dahulu.',
                    'loans' => $fineLoans,
                    'total_denda' => array_sum(array_map(fn ($loan) => (int) ($loan['denda'] ?? 0), $fineLoans)),
                ];
            }

            $borrowedLoans = $this->getBorrowedLoansByMember($nim);

            if (!empty($borrowedLoans)) {
                return [
                    'is_free' => false,
                    'ok' => true,
                    'type' => 'borrowed',
                    'message' => 'Anda masih sedang meminjam buku perpustakaan. Kembalikan semua buku terlebih dahulu sebelum membuat Surat Bebas Pustaka.',
                    'loans' => $borrowedLoans,
                    'total_denda' => 0,
                ];
            }

            return [
                'is_free' => true,
                'ok' => true,
                'type' => 'clear',
                'message' => 'Aman dari denda perpustakaan. Surat bebas pustaka dapat diproses.',
                'loans' => [],
                'total_denda' => 0,
            ];
        } catch (\Throwable $e) {
            Log::error('Failed to check library clearance', [
                'nim' => $nim,
                'error' => $e->getMessage(),
            ]);

            return $this->libraryClearanceApiError();
        }
    }

    private function libraryClearanceApiError(): array
    {
        return [
            'is_free' => false,
            'ok' => false,
            'type' => 'api_error',
            'message' => 'Sistem sirkulasi sedang tidak dapat dihubungi atau bermasalah. Silakan coba beberapa saat lagi.',
            'loans' => [],
            'total_denda' => 0,
        ];
    }

    /**
     * Mencari satu data peminjaman berdasarkan loan_id dari koleksi data.
     *
     * @param string|int $id
     * @return array|null
     */
    public function getLoanById($id): ?array
    {
        try {
            $allLoans = $this->getAllLoans();

            foreach ($allLoans as $loan) {
                // Gunakan '==' karena tipe data bisa jadi berbeda (string vs int)
                if ($loan['loan_id'] == $id) {
                    return $loan; // Kembalikan data jika ditemukan
                }
            }

            return null; // Kembalikan null jika tidak ada yang cocok

        } catch (\Exception $e) {
            Log::error('Exception when getting loan by ID', [
                'loan_id' => $id,
                'message' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Update status denda/pinjaman di API OPAC menjadi selesai.
     * Endpoint: POST /opac/loan/{loan_id}/return
     */
    public function returnLoan($loanId, array $context = [])
    {
        $returnDate = $this->formatReturnDateForPayload($context['return_date'] ?? null);
        $payload = [
            'is_return' => 1,
            'return_date' => $returnDate,
        ];

        if (!$returnDate) {
            $errorMessage = 'Return date item denda tidak tersedia.';

            Log::error("Gagal update Loan ID {$loanId}: {$errorMessage}");
            $this->logReturnAttempt($loanId, $context, $payload, false, null, null, $errorMessage);

            return false;
        }

        try {
            $response = $this->loanApiRequest('POST', "/opac/loan/{$loanId}/return", $payload);

            $this->logReturnAttempt($loanId, $context, $payload, $response->successful(), $response->status(), $response->body(), null);

            if ($response->successful()) {
                Log::info("Berhasil update status is_return=1 untuk Loan ID: {$loanId}");
                return true;
            } else {
                Log::error("Gagal update Loan ID {$loanId}. Response: " . $response->body());
                return false;
            }

        } catch (\Exception $e) {
            Log::error("Error connection to Loan API: " . $e->getMessage());
            $this->logReturnAttempt($loanId, $context, $payload, false, null, null, $e->getMessage());
            return false;
        }
    }

    private function logReturnAttempt($loanId, array $context, array $payload, bool $success, ?int $httpStatus, ?string $responseBody, ?string $errorMessage): void
    {
        app(LoanReturnLogService::class)->record(array_merge($context, [
            'loan_id' => $loanId,
            'success' => $success,
            'http_status' => $httpStatus,
            'request_payload' => $payload,
            'response_body' => $responseBody,
            'error_message' => $errorMessage,
        ]));
    }

    private function loanApiRequest(string $method, string $path, array $data = [], int $timeout = 15)
    {
        $method = strtoupper($method);
        $token = $this->authService->issueToken($this->baseUrl);
        $response = $this->sendLoanRequest($method, $path, $data, $token, $timeout);

        if (in_array($response->status(), [401, 403], true)) {
            Log::warning('Loan API request unauthorized, refreshing token and retrying once', [
                'method' => $method,
                'path' => $path,
                'status' => $response->status(),
                'body' => $response->body(),
                'token_fingerprint' => substr(hash('sha256', $token), 0, 12),
            ]);

            $token = $this->authService->issueToken($this->baseUrl);
            $response = $this->sendLoanRequest($method, $path, $data, $token, $timeout);
        }

        return $response;
    }

    private function sendLoanRequest(string $method, string $path, array $data, string $token, int $timeout = 15)
    {
        $request = $this->loanRequest($timeout, $token);

        if ($method === 'GET') {
            return $request->get($path, $data);
        }

        return $request->send($method, $path, [
            'json' => $data,
        ]);
    }

    private function loanRequest(int $timeout = 15, ?string $token = null)
    {
        $token = $token ?: $this->authService->issueToken($this->baseUrl);

        return Http::baseUrl($this->baseUrl)
            ->timeout($timeout)
            ->acceptJson()
            ->asJson()
            ->withToken($token);
    }



    public function checkLoanStatus($nim)
    {
        return $this->checkLibraryClearance($nim);
    }

    private function normalizeOverdueLoan(array $loan, int $tarifDenda): ?array
    {
        try {
            $loanId = $loan['loan_id'] ?? $loan['id'] ?? null;

            if ($loanId === null || empty($loan['due_date'])) {
                return null;
            }

            $dueDate = $this->parseLoanDate($loan['due_date']);
            $endDate = !empty($loan['return_date'])
                ? $this->parseLoanDate($loan['return_date'])
                : now('Asia/Jakarta');

            $keterlambatan = $endDate->greaterThan($dueDate)
                ? (int) floor($dueDate->diffInDays($endDate))
                : 0;
            $denda = (int) (floor(($keterlambatan * $tarifDenda) / 1000) * 1000);

            return [
                'loan_id' => $loanId,
                'item_code' => $loan['item_code'] ?? '-',
                'member_id' => (string) ($loan['member_id'] ?? ''),
                'member_name' => $loan['member_name'] ?? '-',
                'loan_date' => $loan['loan_date'] ?? null,
                'loan_date_display' => !empty($loan['loan_date']) ? $this->formatLoanDateForDisplay($loan['loan_date']) : '-',
                'due_date' => $loan['due_date'],
                'due_date_display' => $this->formatLoanDateForDisplay($loan['due_date']),
                'return_date' => $loan['return_date'] ?? null,
                'return_date_display' => !empty($loan['return_date']) ? $this->formatLoanDateForDisplay($loan['return_date']) : '-',
                'title' => $loan['title'] ?? 'Judul tidak tersedia',
                'is_return' => $loan['is_return'] ?? null,
                'book_status_label' => isset($loan['is_return']) && (int) $loan['is_return'] === 1 ? 'Sudah dikembalikan' : 'Belum dikembalikan',
                'fine_status_label' => 'Belum lunas',
                'keterlambatan_basis' => !empty($loan['return_date']) ? 'return_date' : 'today',
                'keterlambatan_basis_label' => !empty($loan['return_date'])
                    ? 'Dihitung dari tanggal kembali ke tanggal jatuh tempo.'
                    : 'Dihitung sampai hari ini karena tanggal kembali belum tersedia.',
                'keterlambatan' => $keterlambatan,
                'denda' => $denda,
            ];
        } catch (\Throwable $e) {
            Log::warning('Skipping invalid overdue loan payload', [
                'loan_id' => $loan['loan_id'] ?? $loan['id'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function parseLoanDate(string $date): Carbon
    {
        $date = trim($date);

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) {
            return Carbon::createFromFormat('d-m-Y', $date, 'Asia/Jakarta')->startOfDay();
        }

        return Carbon::parse($date, 'Asia/Jakarta');
    }

    private function formatLoanDateForDisplay(string $date): string
    {
        return $this->parseLoanDate($date)
            ->locale('id_ID')
            ->isoFormat('dddd, D MMMM YYYY');
    }

    private function formatReturnDateForPayload($date): ?string
    {
        if ($date instanceof \DateTimeInterface) {
            return Carbon::instance($date)->timezone('Asia/Jakarta')->toDateString();
        }

        if (!$date) {
            return null;
        }

        return $this->parseLoanDate((string) $date)->toDateString();
    }

    private function fetchAllOverdueLoans(): array
    {
        $limit = 100;
        $offset = 0;
        $allLoans = [];
        $maxPages = 200;

        for ($page = 0; $page < $maxPages; $page++) {
            $response = $this->loanApiRequest('GET', '/opac/loan/overdue', [
                'limit' => $limit,
                'offset' => $offset,
            ]);

            if ($response->failed()) {
                $this->lastLoanFetchFailed = true;
                Log::error('Failed to fetch loans', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                    'offset' => $offset,
                    'limit' => $limit,
                ]);
                return [];
            }

            $payload = $response->json();
            $pageLoans = $this->normalizeLoanPayload($payload);
            $allLoans = array_merge($allLoans, $pageLoans);
            $uniqueLoans = $this->deduplicateLoansById($allLoans);

            $meta = is_array($payload) ? ($payload['meta'] ?? []) : [];
            $totalData = isset($meta['totalData']) ? (int) $meta['totalData'] : null;
            $responseLimit = isset($meta['limit']) ? (int) $meta['limit'] : $limit;
            $responseOffset = isset($meta['offset']) ? (int) $meta['offset'] : $offset;

            if ($totalData === null || count($uniqueLoans) >= $totalData || count($pageLoans) === 0) {
                break;
            }

            if ($responseLimit <= 0) {
                $responseLimit = count($pageLoans) ?: $limit;
            }

            $nextOffset = $responseOffset + $responseLimit;
            if ($nextOffset <= $offset) {
                Log::warning('Stopping Loan API pagination because offset did not advance', [
                    'current_offset' => $offset,
                    'next_offset' => $nextOffset,
                    'total_data' => $totalData,
                ]);
                break;
            }

            $offset = $nextOffset;
        }

        return $this->deduplicateLoansById($allLoans);
    }

    private function deduplicateLoansById(array $loans): array
    {
        $seen = [];
        $deduped = [];

        foreach ($loans as $loan) {
            if (!is_array($loan)) {
                continue;
            }

            $loanId = $loan['loan_id'] ?? $loan['id'] ?? null;
            if ($loanId !== null) {
                $key = (string) $loanId;
                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
            }

            $deduped[] = $loan;
        }

        return $deduped;
    }

    private function normalizeLoanPayload($payload): array
    {
        $data = $payload['data'] ?? $payload;

        if (isset($data['loans']) && is_array($data['loans'])) {
            $data = $data['loans'];
        }

        if (!is_array($data) || empty($data)) {
            return [];
        }

        if (!array_is_list($data)) {
            if (isset($data['loan_id']) || isset($data['member_id']) || isset($data['item_code'])) {
                return [$data];
            }

            return [];
        }

        return array_values(array_filter($data, 'is_array'));
    }

    private function normalizeMemberLoanPayload($payload): array
    {
        $data = is_array($payload) ? ($payload['data'] ?? $payload) : [];

        if (isset($data['loans']) && is_array($data['loans'])) {
            return array_values(array_filter($data['loans'], 'is_array'));
        }

        if (array_is_list($data)) {
            return array_values(array_filter($data, 'is_array'));
        }

        return [];
    }

    private function processLoanFines(array $loans): array
    {
        $tarifDenda = (int) (Setting::where('key', 'denda_per_hari')->value('value') ?? 1000);

        return array_map(function ($loan) use ($tarifDenda) {
            if (empty($loan['due_date'])) {
                $loan['keterlambatan'] = (int) ($loan['keterlambatan'] ?? 0);
                $loan['denda'] = (int) ($loan['denda'] ?? 0);
                return $loan;
            }

            $dueDate = $this->parseLoanDate($loan['due_date']);
            $endDate = !empty($loan['return_date']) ? $this->parseLoanDate($loan['return_date']) : now('Asia/Jakarta');
            $keterlambatan = $endDate->greaterThan($dueDate) ? $dueDate->diffInDays($endDate) : 0;
            $denda = floor(($keterlambatan * $tarifDenda) / 1000) * 1000;

            $loan['keterlambatan'] = $keterlambatan;
            $loan['denda'] = $denda;

            return $loan;
        }, $loans);
    }
}
