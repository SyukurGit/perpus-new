<?php

namespace Tests\Feature;

use App\Models\AdminAccess;
use App\Models\AdminLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminProfileLookupTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.sevima', [
            'base_url' => 'https://sevima.test',
            'app_key' => 'test-app-key',
            'secret' => 'test-secret-key',
            'verify_ssl' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Profile Admin',
            'email' => 'profile-admin@example.test',
            'username' => '999071',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $this->admin->username,
            'role' => AdminAccess::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_profile_check_requires_admin_login(): void
    {
        $this->get('/admin/profile/cek')
            ->assertRedirect('/login');
    }

    public function test_profile_result_cannot_be_opened_directly_without_check_session(): void
    {
        Http::fake();

        $this->actingAs($this->admin)
            ->get('/admin/profile/220705058')
            ->assertRedirect(route('admin.profile.check'))
            ->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_check_redirects_to_nim_url_and_full_dynamic_response_is_displayed_without_audit_log(): void
    {
        $payload = [
            'type' => 'mahasiswa',
            'url' => 'https://sevima.test/siakadcloud/v1/mahasiswa/220705058',
            'id' => '220705058',
            'attributes' => [
                'nim' => '220705058',
                'nama' => 'MUHAMMAD SYUKUR',
                'program_studi' => 'Teknologi Informasi',
                'email' => 'student@example.test',
                'status_mahasiswa' => 'Aktif',
                'field_baru_dari_sevima' => true,
                'kontak' => [
                    'telepon' => '08123456789',
                    'alamat' => null,
                ],
                'relation' => [
                    'keluarga' => [[
                        'nama' => 'ORANG TUA MAHASISWA',
                        'status_keluarga' => 'Ayah',
                        'tanggal_lahir' => '1977-01-02',
                        'pekerjaan' => 'Wiraswasta',
                        'penghasilan' => '2.000.000 - 5.000.000',
                    ]],
                ],
            ],
            'relationships' => [
                ['invoice' => 'https://sevima.test/siakadcloud/v1/mahasiswa/220705058/invoice'],
            ],
        ];

        Http::fake([
            'https://sevima.test/siakadcloud/v1/mahasiswa/220705058' => Http::response($payload),
        ]);

        $auditCount = AdminLog::count();

        $lookup = $this->actingAs($this->admin)
            ->post(route('admin.profile.lookup'), ['nim' => '220705058']);

        $lookup->assertRedirect(route('admin.profile.show', ['nim' => '220705058']));

        $this->actingAs($this->admin)
            ->get(route('admin.profile.show', ['nim' => '220705058']))
            ->assertOk()
            ->assertSee('MUHAMMAD SYUKUR')
            ->assertSee('Informasi Akademik')
            ->assertSee('Data Keluarga')
            ->assertSee('ORANG TUA MAHASISWA')
            ->assertSee('Ayah')
            ->assertSee('Relasi Sevima')
            ->assertSee('Data Tambahan dari Sevima')
            ->assertSee('attributes.field_baru_dari_sevima')
            ->assertSee('attributes.kontak.telepon')
            ->assertSee('Data teknis lengkap')
            ->assertSee('Raw JSON response asli');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://sevima.test/siakadcloud/v1/mahasiswa/220705058'
                && $request->hasHeader('X-App-Key', 'test-app-key')
                && $request->hasHeader('X-Secret-Key', 'test-secret-key');
        });

        $this->assertSame($auditCount, AdminLog::count());
    }

    public function test_lookup_session_cannot_open_a_different_nim(): void
    {
        Http::fake();

        $this->actingAs($this->admin)
            ->post(route('admin.profile.lookup'), ['nim' => '220705058'])
            ->assertRedirect(route('admin.profile.show', ['nim' => '220705058']));

        $this->actingAs($this->admin)
            ->get('/admin/profile/220705059')
            ->assertRedirect(route('admin.profile.check'))
            ->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_empty_sevima_profile_response_shows_not_found_state(): void
    {
        Http::fake([
            'https://sevima.test/siakadcloud/v1/mahasiswa/220705058' => Http::response([
                'type' => 'mahasiswa',
                'attributes' => [],
            ]),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.profile.lookup'), ['nim' => '220705058']);

        $this->actingAs($this->admin)
            ->get(route('admin.profile.show', ['nim' => '220705058']))
            ->assertOk()
            ->assertSee('Data mahasiswa tidak ditemukan di Sevima.');
    }
}
