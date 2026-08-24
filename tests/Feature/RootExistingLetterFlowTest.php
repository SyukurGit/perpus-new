<?php

namespace Tests\Feature;

use App\Models\SuratBebasPustaka;
use App\Services\EdLinkService;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RootExistingLetterFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_existing_letter_is_downloadable_only_after_library_status_check(): void
    {
        $nim = '220705097';
        $student = [
            'nim' => $nim,
            'nama' => 'Mahasiswa Surat Lama',
            'program_studi' => 'Ilmu Perpustakaan',
            'alamat' => 'Banda Aceh',
        ];

        $surat = SuratBebasPustaka::create([
            'nomor_surat' => 'B-0097/Un.08/Pust/01/2026',
            'nomor_b' => '0097',
            'urutan' => 97,
            'nim' => $nim,
            'nama' => $student['nama'],
            'prodi' => $student['program_studi'],
            'no_anggota' => $nim,
            'alamat' => $student['alamat'],
            'admin_pencetak' => 'Test',
        ]);

        $this->mock(EdLinkService::class, function ($mock) use ($nim, $student) {
            $mock->shouldReceive('getMahasiswaByNim')
                ->twice()
                ->with($nim)
                ->andReturn($student);
        });

        $this->mock(LoanService::class, function ($mock) use ($nim) {
            $mock->shouldReceive('testConnection')
                ->once()
                ->andReturn(['success' => true]);
            $mock->shouldReceive('checkLibraryClearance')
                ->once()
                ->with($nim)
                ->andReturn([
                    'is_free' => true,
                    'ok' => true,
                    'type' => 'clear',
                    'message' => 'Aman dari denda perpustakaan.',
                    'loans' => [],
                    'total_denda' => 0,
                ]);
        });

        $this->post(route('public.search'), ['nim' => $nim])
            ->assertOk()
            ->assertSee('Cek Status Denda & Cetak Surat', false)
            ->assertDontSee('Surat Tersedia')
            ->assertDontSee('Cetak Surat (PDF)');

        $this->post(route('public.fine.check'), ['nim' => $nim])
            ->assertOk()
            ->assertSee('Surat Bebas Pustaka sudah diterbitkan')
            ->assertSee('Cetak Surat (PDF)')
            ->assertSee("/surat/{$surat->id}/download?", false);
    }
}
