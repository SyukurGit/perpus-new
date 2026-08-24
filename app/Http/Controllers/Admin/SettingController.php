<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SuratBebasPustaka;
use App\Services\LoanApiAuthService;
use App\Services\SuratBebasPustakaService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        // Ambil semua setting
        $settings = Setting::pluck('value', 'key')->toArray();
        $ttdSetting = Setting::where('key', 'kepala_perpustakaan_ttd')->first();
        $ttdDataUri = ($ttdSetting?->file_data && $ttdSetting?->file_mime)
            ? $ttdSetting->file_mime . ';base64,' . $ttdSetting->file_data
            : null;
        $loanAuthService = app(LoanApiAuthService::class);
        $loanApiPassword = $loanAuthService->decryptSettingValue($settings[LoanApiAuthService::PASSWORD_KEY] ?? null);
        $loanApiToken = $loanAuthService->decryptSettingValue($settings[LoanApiAuthService::TOKEN_KEY] ?? null);
        $loanApiTokenUpdatedAt = $settings[LoanApiAuthService::TOKEN_UPDATED_AT_KEY] ?? null;
        $nextNomorSuratPreview = null;
        $nomorMulai = (string) ($settings['surat_nomor_mulai'] ?? '0001');
        $nomorPadding = max(1, strlen($nomorMulai));
        $suratNomorTerakhirRaw = $settings['surat_nomor_terakhir'] ?? null;
        $suratNomorTerakhirCounter = $suratNomorTerakhirRaw !== null && $suratNomorTerakhirRaw !== ''
            ? (int) $suratNomorTerakhirRaw
            : null;
        $suratNomorTerbesarCounter = (int) (SuratBebasPustaka::max('urutan') ?? 0);
        $suratNomorTerakhirDipakai = $suratNomorTerbesarCounter > 0
            ? str_pad((string) $suratNomorTerbesarCounter, $nomorPadding, '0', STR_PAD_LEFT)
            : null;
        $suratNomorTerakhirFormatted = $suratNomorTerakhirCounter !== null
            ? str_pad((string) $suratNomorTerakhirCounter, $nomorPadding, '0', STR_PAD_LEFT)
            : null;
        $suratCounterMismatch = $suratNomorTerakhirCounter !== null
            && $suratNomorTerbesarCounter > 0
            && $suratNomorTerakhirCounter !== $suratNomorTerbesarCounter;

        if (($settings['surat_penomoran_mode'] ?? 'manual') === 'auto') {
            [$nextNomorSuratPreview] = app(SuratBebasPustakaService::class)->previewNextNomorSurat();
        }

        return view('admin.settings.index', compact(
            'settings',
            'ttdDataUri',
            'nextNomorSuratPreview',
            'loanApiPassword',
            'loanApiToken',
            'loanApiTokenUpdatedAt',
            'nomorPadding',
            'suratNomorTerakhirDipakai',
            'suratNomorTerakhirFormatted',
            'suratCounterMismatch'
        ));
    }
public function update(Request $request)
    {
        $request->validate([
            'kepala_perpustakaan_ttd' => 'nullable|file|mimes:png|max:1024',
            'surat_tahun' => 'nullable|digits:4|integer|min:2000|max:2100',
            'loan_api_auth_username' => 'nullable|string|max:255',
            'loan_api_auth_password' => 'nullable|string|max:255',
        ], [
            'kepala_perpustakaan_ttd.mimes' => 'Tanda tangan harus berupa file PNG.',
            'kepala_perpustakaan_ttd.max' => 'Ukuran tanda tangan maksimal 1 MB.',
            'surat_tahun.digits' => 'Tahun surat harus 4 digit.',
            'surat_tahun.integer' => 'Tahun surat harus berupa angka.',
            'surat_tahun.min' => 'Tahun surat minimal 2000.',
            'surat_tahun.max' => 'Tahun surat maksimal 2100.',
        ]);

        // 1. Definisikan semua KEY yang boleh disimpan ke database
        $allowedSettings = [
            'denda_per_hari',       // Settingan lama
            'site_name',            // Settingan lama
            'kode_periode',
            'loan_api_auth_username',

            // --- Settingan Baru (Surat Bebas Pustaka) ---
            'surat_kode_satker',
            'surat_kode_unit',
            'surat_tahun',
            'kepala_perpustakaan_nama',
            'kepala_perpustakaan_nip',
            'surat_penomoran_mode',
            'surat_nomor_mulai',
        ];

        $updatedKeys = []; // Array untuk menampung key apa saja yang diubah

        // 2. Loop dan simpan/update data
        foreach ($allowedSettings as $key) {
            // Cek apakah ada input dari form? 
            if ($request->has($key)) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $request->input($key)]
                );
                
                // Masukkan ke daftar yang diupdate untuk keperluan log
                $updatedKeys[] = $key;
            }
        }

        if ($request->has('loan_api_auth_password')) {
            $password = (string) $request->input('loan_api_auth_password', '');

            Setting::updateOrCreate(
                ['key' => LoanApiAuthService::PASSWORD_KEY],
                ['value' => $password === '' ? '' : app(LoanApiAuthService::class)->encryptSettingValue($password)]
            );

            $updatedKeys[] = LoanApiAuthService::PASSWORD_KEY;
        }

        if ($request->hasFile('kepala_perpustakaan_ttd')) {
            $file = $request->file('kepala_perpustakaan_ttd');
            $fileData = $this->trimTransparentPng($file->getRealPath());

            Setting::updateOrCreate(
                ['key' => 'kepala_perpustakaan_ttd'],
                [
                    'value' => $file->getClientOriginalName(),
                    'file_data' => base64_encode($fileData),
                    'file_mime' => 'data:' . $file->getMimeType(),
                ]
            );

            $updatedKeys[] = 'kepala_perpustakaan_ttd';
        }

        // --- 3. TAMBAHAN: CATAT LOG AKTIVITAS (UPDATE SETTING) ---
        if (!empty($updatedKeys)) {
            // Gabungkan array menjadi string koma (contoh: "site_name, denda_per_hari")
            $keysString = implode(', ', $updatedKeys);

            \App\Services\LogActivity::record(
                'SETTING',
                'UPDATE',
                "Memperbarui konfigurasi sistem: {$keysString}",
                null,
                ['changed_keys' => $updatedKeys] // Simpan detail di kolom data (JSON)
            );
        }

        return redirect()->back()->with('success', 'Pengaturan berhasil diperbarui.');
    }

    private function trimTransparentPng(string $path): string
    {
        $original = file_get_contents($path);

        if (!extension_loaded('gd')) {
            return $original;
        }

        $image = @imagecreatefrompng($path);

        if (!$image) {
            return $original;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $minX = $width;
        $minY = $height;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = imagecolorat($image, $x, $y);
                $alpha = ($rgba & 0x7F000000) >> 24;

                if ($alpha < 120) {
                    $minX = min($minX, $x);
                    $minY = min($minY, $y);
                    $maxX = max($maxX, $x);
                    $maxY = max($maxY, $y);
                }
            }
        }

        if ($maxX < 0 || $maxY < 0) {
            imagedestroy($image);
            return $original;
        }

        $padding = 8;
        $minX = max(0, $minX - $padding);
        $minY = max(0, $minY - $padding);
        $maxX = min($width - 1, $maxX + $padding);
        $maxY = min($height - 1, $maxY + $padding);
        $cropWidth = $maxX - $minX + 1;
        $cropHeight = $maxY - $minY + 1;

        $cropped = imagecreatetruecolor($cropWidth, $cropHeight);
        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);
        $transparent = imagecolorallocatealpha($cropped, 0, 0, 0, 127);
        imagefill($cropped, 0, 0, $transparent);
        imagecopy($cropped, $image, 0, 0, $minX, $minY, $cropWidth, $cropHeight);

        ob_start();
        imagepng($cropped);
        $trimmed = ob_get_clean();

        imagedestroy($cropped);
        imagedestroy($image);

        return $trimmed ?: $original;
    }
}
