<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SevimaProfileService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const LOOKUP_SESSION_KEY = 'admin_profile_lookup';

    private const LOOKUP_TTL_MINUTES = 10;

    public function check(Request $request): View
    {
        $request->session()->forget(self::LOOKUP_SESSION_KEY);

        return view('admin.profile.check');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+$/'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'nim.regex' => 'NIM hanya boleh berisi huruf dan angka.',
        ]);

        $nim = trim($validated['nim']);

        $request->session()->put(self::LOOKUP_SESSION_KEY, [
            'nim' => $nim,
            'user_id' => (string) $request->user()->getAuthIdentifier(),
            'expires_at' => now()->addMinutes(self::LOOKUP_TTL_MINUTES)->timestamp,
        ]);

        return redirect()->route('admin.profile.show', ['nim' => $nim]);
    }

    public function show(Request $request, string $nim, SevimaProfileService $profileService): View|RedirectResponse
    {
        if (! $this->hasLookupAccess($request, $nim)) {
            return redirect()
                ->route('admin.profile.check')
                ->with('error', 'Pencarian harus dimulai dari halaman cek profil mahasiswa.');
        }

        $result = $profileService->fetchByNim($nim);
        $payload = $result['payload'];
        $presentation = is_array($payload) ? $this->buildPresentation($payload, $nim) : null;

        return view('admin.profile.show', [
            'nim' => $nim,
            'result' => $result,
            'payload' => $payload,
            'presentation' => $presentation,
            'fields' => is_array($payload) ? $this->flattenPayload($payload) : [],
            'rawJson' => is_array($payload)
                ? json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                : null,
        ]);
    }

    private function hasLookupAccess(Request $request, string $nim): bool
    {
        $lookup = $request->session()->get(self::LOOKUP_SESSION_KEY);

        if (! is_array($lookup)) {
            return false;
        }

        $storedNim = (string) ($lookup['nim'] ?? '');
        $storedUserId = (string) ($lookup['user_id'] ?? '');
        $expiresAt = (int) ($lookup['expires_at'] ?? 0);
        $currentUserId = (string) $request->user()->getAuthIdentifier();

        return $storedNim !== ''
            && hash_equals($storedNim, $nim)
            && $storedUserId !== ''
            && hash_equals($storedUserId, $currentUserId)
            && $expiresAt >= now()->timestamp;
    }

    private function buildPresentation(array $payload, string $fallbackNim): array
    {
        $attributes = is_array($payload['attributes'] ?? null) ? $payload['attributes'] : [];

        $sectionDefinitions = [
            [
                'title' => 'Data Pribadi',
                'description' => 'Identitas dasar dan informasi personal mahasiswa.',
                'fields' => [
                    'nisn' => 'NISN',
                    'nik' => 'NIK',
                    'nomor_kk' => 'Nomor KK',
                    'nupn' => 'NUPN',
                    'npsn' => 'NPSN',
                    'nirm' => 'NIRM',
                    'nirl' => 'NIRL',
                    'jenis_kelamin' => 'Jenis Kelamin',
                    'tempat_lahir' => 'Tempat Lahir',
                    'tanggal_lahir' => 'Tanggal Lahir',
                    'agama' => 'Agama',
                    'id_agama' => 'ID Agama',
                    'status_nikah' => 'Status Pernikahan',
                    'pekerjaan' => 'Pekerjaan',
                    'nama_negara' => 'Negara',
                    'id_negara' => 'ID Negara',
                    'is_disabilitas' => 'Penyandang Disabilitas',
                ],
            ],
            [
                'title' => 'Informasi Akademik',
                'description' => 'Program studi, periode, dan status perkuliahan.',
                'fields' => [
                    'program_studi' => 'Program Studi',
                    'id_program_studi' => 'ID Program Studi',
                    'id_satuan_kerja' => 'ID Satuan Kerja',
                    'id_jenjang' => 'Jenjang',
                    'status_mahasiswa' => 'Status Mahasiswa',
                    'id_status_mahasiswa' => 'Kode Status',
                    'id_periode' => 'Periode Masuk',
                    'id_periode_terakhir' => 'Periode Terakhir',
                    'sistem_kuliah' => 'Sistem Kuliah',
                    'id_sistem_kuliah' => 'ID Sistem Kuliah',
                    'id_kurikulum' => 'Kurikulum',
                    'id_kurikulum_asal' => 'Kurikulum Asal',
                    'jalur_pendaftaran' => 'Jalur Pendaftaran',
                    'id_jalur_pendaftaran' => 'ID Jalur Pendaftaran',
                    'gelombang' => 'Gelombang',
                    'id_gelombang' => 'ID Gelombang',
                    'tanggal_daftar' => 'Tanggal Daftar',
                    'kategori_ukt' => 'Kategori UKT',
                    'id_kategori_ukt' => 'ID Kategori UKT',
                ],
            ],
            [
                'title' => 'Kontak',
                'description' => 'Nomor telepon dan alamat surel yang tersimpan.',
                'fields' => [
                    'hp' => 'Nomor HP',
                    'telepon' => 'Telepon',
                    'email' => 'Email',
                    'email_kampus' => 'Email Kampus',
                ],
            ],
            [
                'title' => 'Alamat Identitas',
                'description' => 'Alamat utama mahasiswa yang tercatat di Sevima.',
                'fields' => [
                    'alamat' => 'Alamat',
                    'rt' => 'RT',
                    'rw' => 'RW',
                    'dusun' => 'Dusun',
                    'desa' => 'Desa/Kelurahan',
                    'kode_pos' => 'Kode Pos',
                    'kecamatan' => 'Kecamatan',
                    'id_kecamatan' => 'ID Kecamatan',
                    'kota' => 'Kabupaten/Kota',
                    'id_kota' => 'ID Kabupaten/Kota',
                    'provinsi' => 'Provinsi',
                    'id_provinsi' => 'ID Provinsi',
                ],
            ],
            [
                'title' => 'Alamat Domisili',
                'description' => 'Alamat tempat tinggal mahasiswa saat ini.',
                'fields' => [
                    'alamat_domisili' => 'Alamat Domisili',
                    'rt_domisili' => 'RT Domisili',
                    'rw_domisili' => 'RW Domisili',
                    'dusun_domisili' => 'Dusun Domisili',
                    'desa_domisili' => 'Desa/Kelurahan Domisili',
                    'kode_pos_domisili' => 'Kode Pos Domisili',
                    'kecamatan_domisili' => 'Kecamatan Domisili',
                    'id_kecamatan_domisili' => 'ID Kecamatan Domisili',
                    'kota_domisili' => 'Kabupaten/Kota Domisili',
                    'id_kota_domisili' => 'ID Kabupaten/Kota Domisili',
                    'provinsi_domisili' => 'Provinsi Domisili',
                    'id_provinsi_domisili' => 'ID Provinsi Domisili',
                ],
            ],
            [
                'title' => 'Asal & Perpindahan',
                'description' => 'Sekolah asal dan riwayat transfer mahasiswa.',
                'fields' => [
                    'nama_sekolah' => 'Sekolah Asal',
                    'no_ijazah_sma' => 'Nomor Ijazah SMA',
                    'is_transfer' => 'Mahasiswa Transfer',
                    'nim_lama' => 'NIM Lama',
                    'universitas_asal' => 'Universitas Asal',
                    'id_universitas_asal' => 'ID Universitas Asal',
                    'program_studi_asal' => 'Program Studi Asal',
                    'id_program_studi_asal' => 'ID Program Studi Asal',
                    'ipk_asal' => 'IPK Asal',
                    'sks_asal' => 'SKS Asal',
                    'id_periode_transfer' => 'Periode Transfer',
                    'tanggal_transfer' => 'Tanggal Transfer',
                    'nomor_kps' => 'Nomor KPS',
                ],
            ],
            [
                'title' => 'Status Keluar & Sistem',
                'description' => 'Status keluar serta metadata pencatatan data.',
                'fields' => [
                    'tanggal_sk_keluar' => 'Tanggal SK Keluar',
                    'no_sk_keluar' => 'Nomor SK Keluar',
                    'alasan_keluar' => 'Alasan Keluar',
                    'is_deleted' => 'Data Dihapus',
                    'created_at' => 'Dibuat di Sevima',
                    'updated_at' => 'Terakhir Diperbarui',
                ],
            ],
        ];

        $sections = [];
        $knownKeys = ['nama', 'nim', 'gelar_depan', 'gelar_belakang', 'relation'];

        foreach ($sectionDefinitions as $definition) {
            $knownKeys = array_merge($knownKeys, array_keys($definition['fields']));
            $items = $this->buildItems($attributes, $definition['fields']);

            if ($items !== []) {
                $sections[] = [
                    'title' => $definition['title'],
                    'description' => $definition['description'],
                    'items' => $items,
                ];
            }
        }

        $remainingAttributes = Arr::except($attributes, array_unique($knownKeys));
        $relations = is_array($attributes['relation'] ?? null) ? $attributes['relation'] : [];
        $otherRelations = Arr::except($relations, ['keluarga']);

        $name = trim(implode(' ', array_filter([
            $attributes['gelar_depan'] ?? null,
            $attributes['nama'] ?? null,
            $attributes['gelar_belakang'] ?? null,
        ], fn ($value) => $this->hasValue($value))));

        return [
            'name' => $name !== '' ? $name : 'Nama tidak tersedia',
            'nim' => (string) ($attributes['nim'] ?? $fallbackNim),
            'program' => $attributes['program_studi'] ?? null,
            'level' => $attributes['id_jenjang'] ?? null,
            'status' => $attributes['status_mahasiswa'] ?? null,
            'location' => $attributes['kota'] ?? $attributes['provinsi'] ?? null,
            'initials' => $this->initials($attributes['nama'] ?? $fallbackNim),
            'quick_facts' => $this->buildItems($attributes, [
                'status_mahasiswa' => 'Status',
                'id_jenjang' => 'Jenjang',
                'sistem_kuliah' => 'Sistem Kuliah',
                'id_periode_terakhir' => 'Periode Terakhir',
            ]),
            'sections' => $sections,
            'families' => $this->buildFamilies($relations['keluarga'] ?? []),
            'relationships' => $this->buildRelationshipLinks($payload['relationships'] ?? []),
            'additional_fields' => $this->flattenReadable($remainingAttributes, 'attributes'),
            'additional_relations' => $this->flattenReadable($otherRelations, 'attributes.relation'),
        ];
    }

    /**
     * @param  array<string, string>  $definitions
     * @return array<int, array{key: string, label: string, value: string}>
     */
    private function buildItems(array $source, array $definitions): array
    {
        $items = [];

        foreach ($definitions as $key => $label) {
            $value = $source[$key] ?? null;

            if (! $this->hasValue($value)) {
                continue;
            }

            $items[] = [
                'key' => $key,
                'label' => $label,
                'value' => $this->formatProfileValue($key, $value),
            ];
        }

        return $items;
    }

    /**
     * @return array<int, array{name: string, role: string, items: array}>
     */
    private function buildFamilies(mixed $families): array
    {
        if (! is_array($families)) {
            return [];
        }

        $definitions = [
            'nik' => 'NIK',
            'tanggal_lahir' => 'Tanggal Lahir',
            'status_hidup' => 'Status Hidup',
            'status_kekerabatan' => 'Kekerabatan',
            'jenjang_pendidikan_terakhir' => 'Pendidikan Terakhir',
            'pekerjaan' => 'Pekerjaan',
            'penghasilan' => 'Penghasilan',
            'nomor_telepon' => 'Nomor Telepon',
            'email' => 'Email',
            'alamat' => 'Alamat',
        ];
        $result = [];

        foreach ($families as $family) {
            if (! is_array($family)) {
                continue;
            }

            $result[] = [
                'name' => $this->hasValue($family['nama'] ?? null) ? (string) $family['nama'] : 'Nama tidak tersedia',
                'role' => $this->hasValue($family['status_keluarga'] ?? null) ? (string) $family['status_keluarga'] : 'Keluarga',
                'items' => $this->buildItems($family, $definitions),
            ];
        }

        return $result;
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    private function buildRelationshipLinks(mixed $relationships): array
    {
        if (! is_array($relationships)) {
            return [];
        }

        $links = [];

        foreach ($relationships as $relationship) {
            if (! is_array($relationship)) {
                continue;
            }

            foreach ($relationship as $label => $url) {
                if (! is_scalar($url) || ! $this->hasValue($url)) {
                    continue;
                }

                $links[] = [
                    'label' => Str::headline((string) $label),
                    'url' => (string) $url,
                ];
            }
        }

        return $links;
    }

    /**
     * @return array<int, array{path: string, label: string, value: string}>
     */
    private function flattenReadable(array $payload, string $prefix = ''): array
    {
        $fields = [];

        foreach ($payload as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value) && $value !== []) {
                $fields = array_merge($fields, $this->flattenReadable($value, $path));

                continue;
            }

            if (! $this->hasValue($value)) {
                continue;
            }

            $fields[] = [
                'path' => $path,
                'label' => Str::headline((string) $key),
                'value' => $this->formatProfileValue((string) $key, $value),
            ];
        }

        return $fields;
    }

    private function formatProfileValue(string $key, mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (Str::startsWith($key, 'is_') && in_array((string) $value, ['0', '1'], true)) {
            return (string) $value === '1' ? 'Ya' : 'Tidak';
        }

        if ($key === 'jenis_kelamin') {
            return match (strtoupper((string) $value)) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => (string) $value,
            };
        }

        if (in_array($key, ['tanggal_lahir', 'tanggal_daftar', 'tanggal_transfer', 'tanggal_sk_keluar', 'created_at', 'updated_at'], true)) {
            try {
                $date = Carbon::parse((string) $value)->locale('id');

                return in_array($key, ['created_at', 'updated_at'], true)
                    ? $date->translatedFormat('d F Y, H:i')
                    : $date->translatedFormat('d F Y');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        return (string) $value;
    }

    private function hasValue(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }

        if (is_string($value)) {
            return trim($value) !== '';
        }

        if (is_array($value)) {
            return $value !== [];
        }

        return true;
    }

    private function initials(mixed $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $initials = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'M';
    }

    /**
     * @return array<int, array{path: string, type: string, value: string}>
     */
    private function flattenPayload(array $payload, string $prefix = ''): array
    {
        $fields = [];

        foreach ($payload as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value) && $value !== []) {
                $fields = array_merge($fields, $this->flattenPayload($value, $path));

                continue;
            }

            $fields[] = [
                'path' => $path,
                'type' => $this->valueType($value),
                'value' => $this->displayValue($value),
            ];
        }

        return $fields;
    }

    private function valueType(mixed $value): string
    {
        return match (true) {
            is_null($value) => 'null',
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_float($value) => 'float',
            is_array($value) => 'array',
            default => 'string',
        };
    }

    private function displayValue(mixed $value): string
    {
        return match (true) {
            is_null($value) => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) => '[]',
            default => (string) $value,
        };
    }
}
