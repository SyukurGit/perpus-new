<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Status;
use App\Models\SuratBebasPustaka;
use App\Services\EdLinkService;
use App\Services\LoanService;
use App\Services\OnlinePaymentSyncService;
use App\Services\SuratBebasPustakaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QRGdImagePNG;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PublicLandingController extends Controller
{
    public function index()
    {
        $lastLookupNim = session('public_last_lookup_nim');
        $result = session('public_lookup_result')
            ?: ($lastLookupNim ? session('public_lookup:' . $lastLookupNim) : null);

        if (is_array($result) && isset($result['mahasiswa']['nim'])) {
            return $this->renderLookupResult(
                $result['mahasiswa'],
                $result['loanStatus'] ?? null,
                session('public_sync_message'),
                session('public_surat_message'),
                session('public_sync_level', 'info')
            );
        }

        return view('root');
    }

    public function search(Request $request, EdLinkService $edLinkService)
{
    $validated = $request->validate([
        'nim' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+$/'],
    ], [
        'nim.required' => 'NIM wajib diisi.',
        'nim.regex' => 'NIM hanya boleh berisi huruf dan angka.',
    ]);

    $nim = trim($validated['nim']);

    try {
        $mahasiswa = $this->getVerifiedMahasiswa($nim, $edLinkService);

        if (!$mahasiswa) {
            return back()
                ->withInput()
                ->with('public_error', 'Data mahasiswa tidak ditemukan. Masukkan NIM yang tepat tanpa spasi atau rekomendasi pencarian.');
        }

        return $this->renderLookupResult($mahasiswa);
    } catch (\Throwable $e) {
        Log::error('Public NIM search failed', [
            'nim' => $nim,
            'error' => $e->getMessage(),
        ]);

        return back()
            ->withInput()
            ->with('public_error', 'Pencarian sedang tidak dapat diproses. Silakan coba beberapa saat lagi.');
    }
}

    public function checkFine(Request $request, LoanService $loanService, EdLinkService $edLinkService)
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+$/'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'nim.regex' => 'NIM hanya boleh berisi huruf dan angka.',
        ]);

        $nim = trim($validated['nim']);
        $mahasiswa = $this->getVerifiedMahasiswa($nim, $edLinkService);

        if (!$mahasiswa) {
            return redirect()->route('home')
                ->with('public_error', 'Data mahasiswa tidak ditemukan. Silakan cari NIM ulang.');
        }

        try {
            $connectionTest = $loanService->testConnection();

            if (!$connectionTest['success']) {
                return $this->renderLookupResult($mahasiswa, [
                        'ok' => false,
                        'type' => 'api_error',
                        'message' => 'Sistem sirkulasi sedang tidak dapat dihubungi. Silakan coba beberapa saat lagi.',
                        'loans' => [],
                        'total_denda' => 0,
                    ]);
            }

            $surat = SuratBebasPustaka::where('nim', $nim)->whereNotNull('nomor_surat')->first();
            $clearMessage = $surat
                ? 'Surat Bebas Pustaka Anda sudah tersedia. Silakan download langsung.'
                : 'Aman dari denda perpustakaan. Silakan datang ke perpustakaan untuk proses surat bebas pustaka.';
            $loanStatus = $loanService->checkLibraryClearance($nim);

            if (($loanStatus['type'] ?? null) === 'clear') {
                $loanStatus['message'] = $clearMessage;
            }

            return $this->renderLookupResult($mahasiswa, $loanStatus);
        } catch (\Throwable $e) {
            Log::error('Public fine check failed', [
                'nim' => $nim,
                'error' => $e->getMessage(),
            ]);

            return $this->renderLookupResult($mahasiswa, [
                    'ok' => false,
                    'type' => 'api_error',
                    'message' => 'Pengecekan denda gagal diproses. Silakan coba beberapa saat lagi.',
                    'loans' => [],
                    'total_denda' => 0,
                ]);
        }
    }

    public function syncOnlinePayment(Request $request, OnlinePaymentSyncService $onlinePaymentSyncService, LoanService $loanService)
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+$/'],
        ]);

        $nim = trim($validated['nim']);
        $storedResult = session('public_lookup:' . $nim);

        if (!is_array($storedResult)) {
            return redirect()->route('home')
                ->with('public_error', 'Silakan cari NIM terlebih dahulu sebelum sinkron pembayaran.');
        }

        $cooldownKey = 'public-payment-sync:' . $nim;
        if (!Cache::add($cooldownKey, true, now()->addSeconds(30))) {
            return redirect()->route('home')
                ->with('public_lookup_result', $storedResult)
                ->with('public_sync_message', 'Pengecekan pembayaran baru saja dilakukan. Silakan tunggu sebentar sebelum mencoba lagi.')
                ->with('public_sync_level', 'info');
        }

        $pendingStatus = Status::where('member_id', $nim)
            ->whereIn('status', ['pending', 'loan_update_failed'])
            ->orderByRaw("CASE WHEN status = 'loan_update_failed' THEN 0 ELSE 1 END")
            ->orderBy('created_at')
            ->first();

        $message = 'Tidak ada pembayaran online yang menunggu sinkronisasi.';
        $level = 'info';

        if ($pendingStatus) {
            $result = $onlinePaymentSyncService->syncStatus($pendingStatus, 'public_direct_sync');
            $level = $result['level'] ?? 'info';
            $message = match ($result['state'] ?? null) {
                'paid_completed' => 'Pembayaran lunas di Sevima dan denda berhasil diselesaikan di sistem perpustakaan.',
                'loan_retry_completed' => 'Denda berhasil dihapus dari sistem perpustakaan. Silakan cek kembali status bebas pustaka Anda.',
                'already_completed' => 'Pembayaran ini sudah selesai diproses sebelumnya.',
                'loan_update_failed' => 'Pembayaran sudah lunas di Sevima, tetapi update data perpustakaan gagal. Silakan hubungi admin perpustakaan.',
                'unpaid' => 'Invoice ditemukan di Sevima, tetapi statusnya belum lunas. Silakan cek kembali setelah pembayaran berhasil.',
                'not_found' => 'Invoice pembayaran belum ditemukan di Sevima. Pastikan invoice sudah tersedia di EdLink/Sevima.',
                default => $result['message'] ?? 'Sinkronisasi pembayaran gagal diproses.',
            };

            if (in_array($result['state'] ?? null, ['paid_completed', 'loan_retry_completed'], true)) {
                try {
                    $storedResult['loanStatus'] = $loanService->checkLibraryClearance($nim);
                } catch (\Throwable $e) {
                    Log::warning('Public loan status refresh failed after payment sync', [
                        'nim' => $nim,
                        'status_id' => $pendingStatus->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return redirect()->route('home')
            ->with('public_lookup_result', $storedResult)
            ->with('public_sync_message', $message)
            ->with('public_sync_level', $level);
    }

    public function generateSurat(Request $request, LoanService $loanService, SuratBebasPustakaService $suratService, EdLinkService $edLinkService)
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+$/'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'nim.regex' => 'NIM hanya boleh berisi huruf dan angka.',
        ]);

        $nim = trim($validated['nim']);
        $mahasiswa = $this->getVerifiedMahasiswa($nim, $edLinkService);

        if (!$mahasiswa) {
            return redirect()->route('home')
                ->with('public_error', 'Data mahasiswa tidak ditemukan. Silakan cari NIM ulang.');
        }

        $existingSurat = SuratBebasPustaka::where('nim', $nim)->first();

        if ($existingSurat?->nomor_surat) {
            return $this->renderLookupResult($mahasiswa, $this->clearLoanStatus('Surat Bebas Pustaka Anda sudah tersedia. Silakan download langsung.'), null, 'Surat sudah tersedia dan dapat di-download.');
        }

        if ($existingSurat) {
            return $this->renderLookupResult($mahasiswa, $this->clearLoanStatus('Surat Anda sudah tercatat, tetapi masih menunggu nomor surat.'), null, 'Surat belum bisa di-download karena masih menunggu nomor. Silakan hubungi admin perpustakaan.');
        }

        $mode = Setting::where('key', 'surat_penomoran_mode')->value('value') ?? 'manual';
        if ($mode !== 'auto') {
            return $this->renderLookupResult($mahasiswa, $this->clearLoanStatus(), null, 'Surat belum bisa dibuat otomatis. Silakan hubungi admin perpustakaan.');
        }

        $connectionTest = $loanService->testConnection();
        if (!$connectionTest['success']) {
            return $this->renderLookupResult($mahasiswa, [
                'ok' => false,
                'type' => 'api_error',
                'message' => 'Sistem sirkulasi sedang tidak dapat dihubungi. Silakan coba beberapa saat lagi.',
                'loans' => [],
                'total_denda' => 0,
            ]);
        }

        $loanStatus = $loanService->checkLibraryClearance($nim);

        if (!($loanStatus['is_free'] ?? false)) {
            $suratMessage = ($loanStatus['type'] ?? null) === 'api_error'
                ? 'Surat belum dibuat karena status sirkulasi belum dapat dipastikan.'
                : 'Surat belum dibuat karena masih ada tanggungan perpustakaan.';

            return $this->renderLookupResult($mahasiswa, $loanStatus, null, $suratMessage);
        }

        try {
            $surat = $suratService->createForMahasiswa($mahasiswa, 'Self Service Publik', true, true);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === SuratBebasPustakaService::MANUAL_NUMBERING_REQUIRED) {
                return $this->renderLookupResult($mahasiswa, $this->clearLoanStatus(), null, 'Surat belum bisa dibuat otomatis. Silakan hubungi admin perpustakaan.');
            }

            throw $e;
        }

        return $this->renderLookupResult($mahasiswa, $this->clearLoanStatus('Surat Bebas Pustaka berhasil dibuat dan dapat di-download.'), null, "Surat berhasil dibuat dengan nomor {$surat->nomor_surat}.");
    }

    public function clearLookup(Request $request)
    {
        $lastLookupNim = session('public_last_lookup_nim');

        if ($lastLookupNim) {
            session()->forget('public_lookup:' . $lastLookupNim);
        }

        session()->forget([
            'public_last_lookup_nim',
            'public_lookup_result',
            'public_sync_message',
            'public_sync_level',
            'public_surat_message',
        ]);

        return redirect()->route('home');
    }

    private function getVerifiedMahasiswa(string $nim, EdLinkService $edLinkService): ?array
    {
        $mahasiswaRaw = $edLinkService->getMahasiswaByNim($nim);

        if (!$mahasiswaRaw) {
            return null;
        }

        $mahasiswa = collect($mahasiswaRaw)
            ->only(['nama', 'nim', 'program_studi', 'alamat'])
            ->all();

        if (empty($mahasiswa['nim']) || empty($mahasiswa['nama']) || empty($mahasiswa['program_studi'])) {
            return null;
        }

        $mahasiswa['nim'] = trim((string) $mahasiswa['nim']);
        $mahasiswa['nama'] = trim((string) $mahasiswa['nama']);
        $mahasiswa['program_studi'] = trim((string) $mahasiswa['program_studi']);
        $mahasiswa['alamat'] = isset($mahasiswa['alamat']) ? trim((string) $mahasiswa['alamat']) : null;

        return $mahasiswa;
    }

    private function renderLookupResult(array $mahasiswa, ?array $loanStatus = null, ?string $syncMessage = null, ?string $suratMessage = null, string $syncLevel = 'info')
    {
        $nim = (string) $mahasiswa['nim'];
        $suratRecord = SuratBebasPustaka::where('nim', $nim)->first();
        $surat = $suratRecord?->nomor_surat ? $suratRecord : null;
        $pendingOnlinePaymentCount = Status::where('member_id', $nim)
            ->whereIn('status', ['pending', 'loan_update_failed'])
            ->count();
        $loanUpdateFailedPaymentCount = Status::where('member_id', $nim)
            ->where('status', 'loan_update_failed')
            ->count();
        $suratNumberingMode = Setting::where('key', 'surat_penomoran_mode')->value('value') ?? 'manual';

        $result = [
            'mahasiswa' => $mahasiswa,
            'loanStatus' => $loanStatus,
        ];

        session([
            'public_lookup:' . $nim => $result,
            'public_last_lookup_nim' => $nim,
        ]);

        return view('root', [
            'mahasiswa' => $mahasiswa,
            'searchedNim' => $nim,
            'surat' => $surat,
            'suratRecord' => $suratRecord,
            'loanStatus' => $loanStatus,
            'pendingOnlinePaymentCount' => $pendingOnlinePaymentCount,
            'loanUpdateFailedPaymentCount' => $loanUpdateFailedPaymentCount,
            'suratNumberingMode' => $suratNumberingMode,
            'public_sync_message' => $syncMessage,
            'public_sync_level' => $syncLevel,
            'public_surat_message' => $suratMessage,
        ]);
    }

    private function clearLoanStatus(string $message = 'Aman dari denda perpustakaan. Surat bebas pustaka dapat diproses.'): array
    {
        return [
            'ok' => true,
            'type' => 'clear',
            'message' => $message,
            'loans' => [],
            'total_denda' => 0,
        ];
    }

    private function buildLoanStatus(array $fineLoans, array $activeLoans, string $clearMessage, int $totalDenda): array
    {
        if (!empty($fineLoans)) {
            return [
                'ok' => true,
                'type' => 'has_fine',
                'message' => 'Masih ada denda/pinjaman terlambat. Harap selesaikan pembayaran denda terlebih dahulu.',
                'loans' => $fineLoans,
                'total_denda' => $totalDenda,
            ];
        }

        if (!empty($activeLoans)) {
            return [
                'ok' => true,
                'type' => 'borrowed',
                'message' => 'Anda masih sedang meminjam buku perpustakaan. Kembalikan semua buku terlebih dahulu sebelum membuat Surat Bebas Pustaka.',
                'loans' => $activeLoans,
                'total_denda' => 0,
            ];
        }

        return $this->clearLoanStatus($clearMessage);
    }

    public function downloadSurat($id)
    {
        $surat = SuratBebasPustaka::findOrFail($id);

        if (!$surat->nomor_surat) {
            return redirect()->route('home')
                ->with('public_error', 'Surat bebas pustaka belum memiliki nomor surat.');
        }

        $kepalaNama = Setting::where('key', 'kepala_perpustakaan_nama')->value('value');
        $kepalaNip  = Setting::where('key', 'kepala_perpustakaan_nip')->value('value');
        $ttdSetting = Setting::where('key', 'kepala_perpustakaan_ttd')->first();
        $ttdDataUri = ($ttdSetting?->file_data && $ttdSetting?->file_mime)
            ? $ttdSetting->file_mime . ';base64,' . $ttdSetting->file_data
            : null;

        $verifyUrl = $this->verificationUrl($surat);
        $qrDataUri = $this->generateQrDataUri($verifyUrl);

        $pdf = Pdf::loadView('admin.surat.print', compact('surat', 'kepalaNama', 'kepalaNip', 'ttdDataUri', 'qrDataUri', 'verifyUrl'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('Surat_Bebas_Pustaka_' . $surat->nim . '.pdf');
    }

    public function verifySurat($id, string $code)
    {
        $surat = SuratBebasPustaka::find($id);

        $valid = $surat
            && $surat->nomor_surat
            && hash_equals($this->verificationCode($surat), $code);

        return view('verify', compact('surat', 'valid'));
    }

    private function verificationUrl(SuratBebasPustaka $surat): string
    {
        return route('public.surat.verify', [
            'id' => $surat->id,
            'code' => $this->verificationCode($surat),
        ]);
    }

    private function verificationCode(SuratBebasPustaka $surat): string
    {
        return substr(hash_hmac('sha256', $surat->id . '|' . $surat->nim, config('app.key')), 0, 12);
    }

    private function generateQrDataUri(string $data): string
    {
        $options = new QROptions([
            'outputInterface'  => QRGdImagePNG::class,
            'scale'            => 6,
            'imageTransparent' => false,
            'outputBase64'     => true,
        ]);

        $qrcode = new QRCode($options);

        return $qrcode->render($data);
    }
}
