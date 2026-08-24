<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\EdLinkService;
use App\Services\LoanService;
use App\Models\SuratBebasPustaka;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\Setting;
use App\Services\SuratBebasPustakaService;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QRGdImagePNG;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SuratBebasPustakaController extends Controller
{
    protected $edLinkService;
    protected $loanService;
    protected $suratService;

    public function __construct(EdLinkService $edLinkService, LoanService $loanService, SuratBebasPustakaService $suratService)
    {
        $this->edLinkService = $edLinkService;
        $this->loanService = $loanService;
        $this->suratService = $suratService;
    }

    // 1. Halaman Index
    public function index(Request $request)
    {
        $search = $request->input('search');
        $requestedSort = $request->input('sort', 'created_at');
        $legacyDirection = in_array($requestedSort, ['asc', 'desc'], true) ? $requestedSort : null;
        $currentSort = in_array($requestedSort, ['urutan', 'nim', 'created_at'], true) ? $requestedSort : 'created_at';
        $currentDirection = $request->input('direction', $legacyDirection ?? 'desc');
        $currentDirection = $currentDirection === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->input('per_page', 15); // Default 15
        $suratKodeSatker = Setting::where('key', 'surat_kode_satker')->value('value') ?? 'Un.08';
        $suratKodeUnit = Setting::where('key', 'surat_kode_unit')->value('value') ?? 'Pust';
        $suratTahun = Setting::where('key', 'surat_tahun')->value('value');
        $isSuperAdmin = $request->user()?->isSuperAdmin() ?? false;

        $query = SuratBebasPustaka::query();

        if ($search) {
            $query->where('nim', 'like', "%{$search}%");
        }

        if ($currentSort === 'urutan') {
            $query->orderByRaw('urutan is null asc')
                ->orderBy('urutan', $currentDirection)
                ->orderBy('created_at', 'desc');
        } else {
            $query->orderBy($currentSort, $currentDirection)
                ->orderBy('id', 'desc');
        }

        $surat = $query->paginate($perPage)->withQueryString();
        $sort = $currentDirection;

        return view('admin.surat.index', compact('surat', 'search', 'sort', 'currentSort', 'currentDirection', 'perPage', 'suratKodeSatker', 'suratKodeUnit', 'suratTahun', 'isSuperAdmin'));
    }

    // 2. Halaman Cari
    public function create()
    {
        return view('admin.surat.search');
    }

    // 3. Proses Cari NIM
    public function search(Request $request)
    {
        $request->validate(['nim' => 'required|string']);
        $nim = $request->nim;

        // Cek apakah surat sudah ada?
        $existing = SuratBebasPustaka::where('nim', $nim)->first();
        if ($existing) {
            $existingNomor = $existing->nomor_surat ?: 'menunggu nomor surat';

            return redirect()->route('admin.surat.index')
                ->with('warning', '⚠️ Mahasiswa dengan NIM ' . $nim . ' sudah memiliki surat bebas pustaka (Status: ' . $existingNomor . ').');
        }

        // PRE-CHECK: Test koneksi API EdLink
        \Log::info("🔍 Pre-checking EdLink API connection for surat search (NIM: {$nim})");
        $connectionTest = $this->edLinkService->testConnection();
        
        if (!$connectionTest['success']) {
            \Log::error("❌ SURAT SEARCH ABORTED: API Connection Failed");
            \Log::error("Error Type: {$connectionTest['type']} | Error: {$connectionTest['error']}");
            
            // Return error yang spesifik
            $errorType = $connectionTest['type'];
            
            if ($errorType === 'whitelist') {
                return back()->with('error', 
                    "❌ Pencarian gagal! 🔒 " . $connectionTest['error'] . 
                    " Hubungi administrator untuk menambahkan IP Anda ke whitelist."
                )->withInput();
            } elseif ($errorType === 'auth') {
                return back()->with('error', 
                    "❌ Pencarian gagal! 🔑 " . $connectionTest['error'] . 
                    " Periksa konfigurasi API Key di sistem."
                )->withInput();
            } elseif ($errorType === 'connection') {
                return back()->with('error', 
                    "❌ Pencarian gagal! 🌐 " . $connectionTest['error'] . 
                    " Periksa koneksi internet atau jaringan Anda."
                )->withInput();
            } elseif ($errorType === 'server') {
                return back()->with('error', 
                    "❌ Pencarian gagal! ⚠️ " . $connectionTest['error'] . 
                    " Silakan coba beberapa saat lagi."
                )->withInput();
            } else {
                return back()->with('error', 
                    "❌ Pencarian gagal! " . $connectionTest['error']
                )->withInput();
            }
        }
        
        \Log::info("✅ EdLink API connection OK, searching mahasiswa data for NIM: {$nim}");

        try {
            $mahasiswa = $this->edLinkService->getMahasiswaByNim($nim);

            if (!$mahasiswa) {
                \Log::warning("Mahasiswa NIM {$nim} not found in EdLink API");
                return back()->with('error', '🔍 Data Mahasiswa dengan NIM ' . $nim . ' tidak ditemukan di sistem Sevima SiakadCloud.')->withInput();
            }

            return view('admin.surat.result', compact('mahasiswa'));
            
        } catch (\Exception $e) {
            \Log::error("Error searching mahasiswa NIM {$nim}: " . $e->getMessage());
            \Log::error($e->getTraceAsString());
            
            return back()->with('error', 
                '❌ Terjadi kesalahan saat mencari data mahasiswa. Silakan coba lagi atau hubungi administrator.'
            )->withInput();
        }
    }

    // 4. Cek Status Loan
    public function checkStatus(Request $request)
    {
        $mahasiswa = json_decode($request->mahasiswa_json, true);
        $nim = $mahasiswa['nim'];

        // CEK DUPLIKAT: Apakah NIM sudah pernah cetak surat?
        $existing = SuratBebasPustaka::where('nim', $nim)->first();
        if ($existing) {
            $existingNomor = $existing->nomor_surat ?: 'menunggu nomor surat';

            return redirect()->route('admin.surat.index')
                ->with('error', '⚠️ Surat sudah pernah dibuat untuk NIM ' . $nim . ' (Status: ' . $existingNomor . ')');
        }

        // PRE-CHECK: Test koneksi API Loan
        \Log::info("🔍 Pre-checking Loan API connection for NIM: {$nim}");
        $connectionTest = $this->loanService->testConnection();
        
        if (!$connectionTest['success']) {
            \Log::error("❌ LOAN CHECK ABORTED: API Connection Failed");
            \Log::error("Error Type: {$connectionTest['type']} | Error: {$connectionTest['error']}");
            
            // Return error yang spesifik
            $errorType = $connectionTest['type'];
            
            $errorMessage = '';
            if ($errorType === 'auth') {
                $errorMessage = "❌ Gagal cek status! 🔑 " . $connectionTest['error'] . 
                    " Hubungi administrator untuk memeriksa konfigurasi API Token.";
            } elseif ($errorType === 'connection') {
                $errorMessage = "❌ Gagal cek status! 🌐 " . $connectionTest['error'] . 
                    " Periksa koneksi internet atau jaringan Anda.";
            } elseif ($errorType === 'server') {
                $errorMessage = "❌ Gagal cek status! ⚠️ " . $connectionTest['error'] . 
                    " Silakan coba beberapa saat lagi.";
            } else {
                $errorMessage = "❌ Gagal cek status! " . $connectionTest['error'];
            }
            
            // Return ke view dengan error message
            return view('admin.surat.result', [
                'mahasiswa' => $mahasiswa,
                'loan_status' => [
                    'is_free' => false,
                    'message' => $errorMessage,
                    'api_error' => true // Flag untuk tampilan berbeda di view
                ]
            ]);
        }
        
        \Log::info("✅ Loan API connection OK, checking loan status for NIM: {$nim}");

        try {
            $loanStatus = $this->loanService->checkLoanStatus($nim);

            return view('admin.surat.result', [
                'mahasiswa' => $mahasiswa,
                'loan_status' => $loanStatus
            ]);
            
        } catch (\Exception $e) {
            \Log::error("Error checking loan status for NIM {$nim}: " . $e->getMessage());
            \Log::error($e->getTraceAsString());
            
            return view('admin.surat.result', [
                'mahasiswa' => $mahasiswa,
                'loan_status' => [
                    'is_free' => false,
                    'message' => '❌ Terjadi kesalahan saat mengecek status peminjaman. Silakan coba lagi.',
                    'api_error' => true
                ]
            ]);
        }
    }

    public function store(Request $request)
    {
        $data = json_decode($request->mahasiswa_json, true);
        $nim = $data['nim'];

        try {
            $mode = Setting::where('key', 'surat_penomoran_mode')->value('value') ?? 'manual';
            $surat = $this->suratService->createForMahasiswa($data, Auth::user()?->name ?? 'System');

            \App\Services\LogActivity::record(
                'SURAT',
                'CREATE',
                $mode === 'auto'
                    ? "Membuat Surat Bebas Pustaka (No: {$surat->nomor_surat}) untuk NIM: {$data['nim']} - {$data['nama']}"
                    : "Membuat draft Surat Bebas Pustaka untuk NIM: {$data['nim']} - {$data['nama']}",
                $surat->id,
                [
                    'nim' => $data['nim'],
                    'status' => $mode === 'auto' ? 'auto_assigned' : 'menunggu_nomor_surat',
                    'nomor_surat' => $surat->nomor_surat,
                ]
            );

            $message = $mode === 'auto'
                ? "Surat berhasil dibuat dengan nomor {$surat->nomor_surat}."
                : 'Draft surat berhasil dibuat. Isi nomor B- terlebih dahulu sebelum download.';

            return redirect()->route('admin.surat.index')->with('success', $message);
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === SuratBebasPustakaService::DUPLICATE_SURAT) {
                return redirect()->route('admin.surat.index')
                    ->with('error', "GAGAL! Surat untuk NIM {$nim} sudah terdaftar sebelumnya.");
            }

            throw $e;
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect()->route('admin.surat.index')
                    ->with('error', "GAGAL! Surat untuk NIM {$nim} sudah ada di database.");
            }
            throw $e;
        }
    }

    public function download($id)
    {
        $surat = SuratBebasPustaka::findOrFail($id);

        if (!$surat->nomor_surat) {
            return redirect()->route('admin.surat.index')
                ->with('error', 'Isi nomor B- terlebih dahulu sebelum download surat.');
        }
        
        $kepalaNama = Setting::where('key', 'kepala_perpustakaan_nama')->value('value');
        $kepalaNip  = Setting::where('key', 'kepala_perpustakaan_nip')->value('value');
        $ttdSetting = Setting::where('key', 'kepala_perpustakaan_ttd')->first();
        $ttdDataUri = ($ttdSetting?->file_data && $ttdSetting?->file_mime)
            ? $ttdSetting->file_mime . ';base64,' . $ttdSetting->file_data
            : null;

        \App\Services\LogActivity::record(
            'SURAT',
            'PRINT',
            "Mencetak/Download Surat Bebas Pustaka milik NIM: {$surat->nim}",
            $surat->id
        );

        $verifyUrl = $surat->verificationUrl();
        $qrDataUri = $this->generateQrDataUri($verifyUrl);

        $pdf = Pdf::loadView('admin.surat.print', compact('surat', 'kepalaNama', 'kepalaNip', 'ttdDataUri', 'qrDataUri', 'verifyUrl'))
                  ->setPaper('a4', 'portrait');

        return $pdf->stream('Surat_Bebas_Pustaka_' . $surat->nim . '.pdf');
    }

    public function updateNomor(Request $request, $id)
    {
        $normalizedNomorB = preg_replace('/^B-\s*/i', '', trim((string) $request->input('nomor_b', '')));
        $request->merge(['nomor_b' => $normalizedNomorB]);

        $request->validate([
            'nomor_b' => ['required', 'regex:/^\d{1,10}$/'],
        ], [
            'nomor_b.required' => 'Nomor B- wajib diisi.',
            'nomor_b.regex' => 'Nomor B- hanya boleh berisi angka, contoh 0135.',
        ]);

        $surat = SuratBebasPustaka::findOrFail($id);

        try {
            $surat = $this->suratService->assignManualNomor(
                $surat,
                $normalizedNomorB,
                Auth::user()?->name ?? 'System'
            );
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === SuratBebasPustakaService::DUPLICATE_NOMOR) {
                return redirect()->route('admin.surat.index')
                    ->with('error', 'Nomor B- sudah dipakai atau surat sudah punya nomor.');
            }

            throw $e;
        }

        \App\Services\LogActivity::record(
            'SURAT',
            'UPDATE_NOMOR',
            "Mengisi nomor Surat Bebas Pustaka {$surat->nomor_surat} untuk NIM: {$surat->nim}",
            $surat->id,
            [
                'nim' => $surat->nim,
                'nomor_surat' => $surat->nomor_surat,
                'nomor_b' => $surat->nomor_b,
            ]
        );

        return redirect()->route('admin.surat.index')
            ->with('success', "Nomor surat berhasil disimpan: {$surat->nomor_surat}.");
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

    public function destroy(Request $request, SuratBebasPustaka $surat)
    {
        if (!($request->user()?->isSuperAdmin() ?? false)) {
            return redirect()->route('admin.surat.index')
                ->with('error', 'Hanya superadmin yang dapat menghapus surat bebas pustaka.');
        }

        $data = $surat->only(['id', 'nomor_surat', 'nim', 'nama']);

        \App\Services\LogActivity::record(
            'SURAT',
            'DELETE',
            "Menghapus Surat Bebas Pustaka NIM: {$surat->nim} - {$surat->nama}",
            $surat->id,
            $data
        );

        $surat->delete();

        return redirect()->route('admin.surat.index')
            ->with('success', 'Surat bebas pustaka berhasil dihapus.');
    }
}
