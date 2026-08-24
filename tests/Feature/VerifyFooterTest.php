<?php

namespace Tests\Feature;

use App\Models\SuratBebasPustaka;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VerifyFooterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_verification_footer_keeps_institution_and_uses_safe_developer_link(): void
    {
        $surat = SuratBebasPustaka::create([
            'nomor_surat' => 'B-0098/Un.08/Pust/01/2026',
            'nomor_b' => '0098',
            'urutan' => 98,
            'nim' => '220705098',
            'nama' => 'Mahasiswa Footer',
            'prodi' => 'Ilmu Perpustakaan',
            'no_anggota' => '220705098',
            'alamat' => 'Banda Aceh',
            'admin_pencetak' => 'Test',
        ]);

        $code = substr(hash_hmac('sha256', $surat->id.'|'.$surat->nim, config('app.key')), 0, 12);

        $this->get(route('public.surat.verify', ['id' => $surat->id, 'code' => $code]))
            ->assertOk()
            ->assertSee('UPT. Perpustakaan UIN Ar-Raniry')
            ->assertSee('Developed by')
            ->assertSee('href="https://syukur.dev"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('referrerpolicy="no-referrer"', false);
    }
}
