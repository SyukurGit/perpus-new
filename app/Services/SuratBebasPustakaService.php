<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\SuratBebasPustaka;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SuratBebasPustakaService
{
    public const MANUAL_NUMBERING_REQUIRED = 'manual_numbering_required';
    public const DUPLICATE_SURAT = 'duplicate_surat';
    public const DUPLICATE_NOMOR = 'duplicate_nomor';

    public function createForMahasiswa(
        array $mahasiswa,
        string $creatorLabel,
        bool $requireAutoNumber = false,
        bool $returnExisting = false
    ): SuratBebasPustaka {
        return DB::transaction(function () use ($mahasiswa, $creatorLabel, $requireAutoNumber, $returnExisting) {
            $nim = (string) $mahasiswa['nim'];

            $existing = SuratBebasPustaka::lockForUpdate()->where('nim', $nim)->first();
            if ($existing) {
                if ($returnExisting) {
                    return $existing;
                }

                throw new RuntimeException(self::DUPLICATE_SURAT);
            }

            $modeSetting = Setting::where('key', 'surat_penomoran_mode')->lockForUpdate()->first();
            $mode = $modeSetting?->value ?? 'manual';

            if ($requireAutoNumber && $mode !== 'auto') {
                throw new RuntimeException(self::MANUAL_NUMBERING_REQUIRED);
            }

            $nomorSurat = null;
            $nomorB = null;
            $urutan = null;

            if ($mode === 'auto') {
                [$nomorSurat, $nomorB, $urutan] = $this->nextNomorSurat();
            }

            $surat = SuratBebasPustaka::create([
                'nomor_surat' => $nomorSurat,
                'nomor_b' => $nomorB,
                'urutan' => $urutan,
                'nim' => $nim,
                'nama' => $mahasiswa['nama'],
                'prodi' => $mahasiswa['program_studi'],
                'no_anggota' => $nim,
                'alamat' => $mahasiswa['alamat'] ?? null,
                'admin_pencetak' => $creatorLabel,
            ]);

            if ($nomorSurat) {
                $surat->update([
                    'nomor_surat_assigned_at' => now(),
                    'nomor_surat_assigned_by' => $creatorLabel,
                ]);
            }

            return $surat;
        });
    }

    public function previewNextNomorSurat(): array
    {
        [$nomorB, $counter] = $this->nextNomorComponents();

        return [$this->buildNomorSurat($nomorB), $nomorB, $counter];
    }

    public function assignManualNomor(SuratBebasPustaka $surat, string $nomorB, string $assignedBy): SuratBebasPustaka
    {
        return DB::transaction(function () use ($surat, $nomorB, $assignedBy) {
            $surat = SuratBebasPustaka::lockForUpdate()->findOrFail($surat->id);

            if ($surat->nomor_surat) {
                throw new RuntimeException(self::DUPLICATE_NOMOR);
            }

            $nomorMulai = Setting::where('key', 'surat_nomor_mulai')
                ->lockForUpdate()
                ->value('value') ?? '0001';
            $counter = (int) $nomorB;
            $padding = max(strlen((string) $nomorMulai), strlen($nomorB));
            $normalizedNomorB = str_pad((string) $counter, $padding, '0', STR_PAD_LEFT);
            $nomorSurat = $this->buildNomorSurat($normalizedNomorB);

            $duplicateExists = SuratBebasPustaka::where('id', '!=', $surat->id)
                ->where(function ($query) use ($normalizedNomorB, $counter, $nomorSurat) {
                    $query->where('nomor_b', $normalizedNomorB)
                        ->orWhere('urutan', $counter)
                        ->orWhere('nomor_surat', $nomorSurat);
                })
                ->exists();

            if ($duplicateExists) {
                throw new RuntimeException(self::DUPLICATE_NOMOR);
            }

            $surat->update([
                'nomor_surat' => $nomorSurat,
                'nomor_b' => $normalizedNomorB,
                'urutan' => $counter,
                'nomor_surat_assigned_at' => now(),
                'nomor_surat_assigned_by' => $assignedBy,
            ]);

            return $surat;
        });
    }

    private function nextNomorSurat(): array
    {
        [$nomorB, $counter] = $this->nextNomorComponents(true);

        return [$this->buildNomorSurat($nomorB), $nomorB, $counter];
    }

    private function nextNomorComponents(bool $lock = false): array
    {
        $nomorMulai = Setting::where('key', 'surat_nomor_mulai')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->value('value') ?? '0001';

        $padding = strlen((string) $nomorMulai);
        $lastSetting = Setting::where('key', 'surat_nomor_terakhir')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
        $lastCounter = $lastSetting ? (int) $lastSetting->value : null;
        $maxUrutan = (int) (SuratBebasPustaka::max('urutan') ?? 0);
        $counter = max(
            (int) $nomorMulai,
            $lastCounter !== null ? $lastCounter + 1 : 0,
            $maxUrutan > 0 ? $maxUrutan + 1 : 0
        );

        if ($counter < (int) $nomorMulai) {
            $counter = (int) $nomorMulai;
        }

        $nomorB = str_pad((string) $counter, $padding, '0', STR_PAD_LEFT);

        if ($lock) {
            if ($lastSetting) {
                $lastSetting->update(['value' => (string) $counter]);
            } else {
                Setting::create([
                    'key' => 'surat_nomor_terakhir',
                    'value' => (string) $counter,
                ]);
            }
        }

        return [$nomorB, $counter];
    }

    private function buildNomorSurat(string $nomorB): string
    {
        $tanggalSurat = now();
        $bulan = $tanggalSurat->format('m');
        $tahun = Setting::where('key', 'surat_tahun')->value('value') ?: $tanggalSurat->format('Y');
        $satker = Setting::where('key', 'surat_kode_satker')->value('value') ?? 'Un.08';
        $unit = Setting::where('key', 'surat_kode_unit')->value('value') ?? 'Pust';

        return "B-{$nomorB}/{$satker}/{$unit}/{$bulan}/{$tahun}";
    }
}
