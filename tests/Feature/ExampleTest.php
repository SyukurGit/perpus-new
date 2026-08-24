<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\SuratBebasPustaka;
use App\Models\AdminAccess;
use App\Models\LaporanItem;
use App\Models\LaporanPembayaran;
use App\Models\Setting;
use App\Models\Status;
use App\Models\User;
use App\Actions\Checkout\CreateLaporanAction;
use App\Actions\Checkout\Exports\EdLinkInvoiceExport;
use App\Actions\Checkout\ProcessOfflinePaymentAction;
use App\Services\EdLinkService;
use App\Services\LoanService;
use App\Services\OnlinePaymentSyncService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel as ExcelFacade;
use Mockery;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::updateOrCreate(['key' => 'loan_api_auth_username'], ['value' => 'admin-opac']);
        Setting::updateOrCreate(['key' => 'loan_api_auth_password'], ['value' => Crypt::encryptString('adminOPAC2026xYz')]);
    }

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_authenticated_user_can_open_root_landing_page(): void
    {
        $user = new User([
            'name' => 'Test Admin',
            'email' => 'admin@example.test',
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
    }

    public function test_authenticated_user_is_redirected_from_login_to_dashboard(): void
    {
        $user = new User([
            'name' => 'Test Admin',
            'email' => 'admin@example.test',
        ]);

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect(route('admin.dashboard.index'));
    }

    public function test_surat_store_rejects_duplicate_nim(): void
    {
        $user = User::create([
            'name' => 'Test Admin',
            'email' => 'surat-admin@example.test',
            'username' => '999001',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $user->username,
            'role' => AdminAccess::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $nim = 'TEST-DUP-001';

        SuratBebasPustaka::create([
            'nomor_surat' => null,
            'nomor_b' => null,
            'urutan' => null,
            'nim' => $nim,
            'nama' => 'Mahasiswa Test',
            'prodi' => 'Program Studi Test',
            'no_anggota' => $nim,
            'alamat' => 'Alamat Test',
            'admin_pencetak' => 'Test Admin',
        ]);

        $response = $this->actingAs($user)->post(route('admin.surat.store'), [
            'mahasiswa_json' => json_encode([
                'nim' => $nim,
                'nama' => 'Mahasiswa Test Baru',
                'program_studi' => 'Program Studi Test',
                'alamat' => 'Alamat Test Baru',
            ]),
        ]);

        $response->assertRedirect(route('admin.surat.index'));
        $response->assertSessionHas('error');

        $this->assertSame(1, DB::table('surat_bebas_pustaka')->where('nim', $nim)->count());
    }

    public function test_admin_surat_index_supports_sorting_and_verify_action(): void
    {
        $user = User::create([
            'name' => 'Surat Sort Admin',
            'email' => 'surat-sort-admin@example.test',
            'username' => '999030',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $user->username,
            'role' => AdminAccess::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $suratA = SuratBebasPustaka::create([
            'nomor_surat' => 'B-0002/Un.08/Pust/01/2026',
            'nomor_b' => '0002',
            'urutan' => 2,
            'nim' => 'SORT-SURAT-002',
            'nama' => 'Sort Surat Dua',
            'prodi' => 'Ilmu Perpustakaan',
            'no_anggota' => 'SORT-SURAT-002',
            'alamat' => 'Banda Aceh',
            'admin_pencetak' => 'Test',
            'created_at' => '2026-01-02 00:00:00',
        ]);

        $suratB = SuratBebasPustaka::create([
            'nomor_surat' => 'B-0001/Un.08/Pust/01/2026',
            'nomor_b' => '0001',
            'urutan' => 1,
            'nim' => 'SORT-SURAT-001',
            'nama' => 'Sort Surat Satu',
            'prodi' => 'Ilmu Perpustakaan',
            'no_anggota' => 'SORT-SURAT-001',
            'alamat' => 'Banda Aceh',
            'admin_pencetak' => 'Test',
            'created_at' => '2026-01-01 00:00:00',
        ]);

        $this->actingAs($user)
            ->get(route('admin.surat.index', ['sort' => 'urutan', 'direction' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Sort Surat Satu', 'Sort Surat Dua'])
            ->assertSee($suratA->verificationUrl(), false)
            ->assertDontSee('Ubah nomor surat')
            ->assertDontSee('Hapus surat');

        $this->actingAs($user)
            ->get(route('admin.surat.index', ['sort' => 'nim', 'direction' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['SORT-SURAT-002', 'SORT-SURAT-001']);

        $this->actingAs($user)
            ->get(route('admin.surat.index', ['sort' => 'created_at', 'direction' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder([$suratB->nim, $suratA->nim]);
    }

    public function test_only_superadmin_can_delete_surat(): void
    {
        $admin = User::create([
            'name' => 'Regular Surat Admin',
            'email' => 'regular-surat-admin@example.test',
            'username' => '999031',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $admin->username,
            'role' => AdminAccess::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $superAdmin = User::create([
            'name' => 'Super Surat Admin',
            'email' => 'super-surat-admin@example.test',
            'username' => '999032',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $superAdmin->username,
            'role' => AdminAccess::ROLE_SUPERADMIN,
            'is_active' => true,
        ]);

        $surat = SuratBebasPustaka::create([
            'nomor_surat' => 'B-0099/Un.08/Pust/01/2026',
            'nomor_b' => '0099',
            'urutan' => 99,
            'nim' => 'DELETE-SURAT-001',
            'nama' => 'Delete Surat Test',
            'prodi' => 'Ilmu Perpustakaan',
            'no_anggota' => 'DELETE-SURAT-001',
            'alamat' => 'Banda Aceh',
            'admin_pencetak' => 'Test',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.surat.destroy', $surat))
            ->assertRedirect(route('admin.surat.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('surat_bebas_pustaka', ['id' => $surat->id]);

        $this->actingAs($superAdmin)
            ->get(route('admin.surat.index', ['search' => 'DELETE-SURAT-001']))
            ->assertOk()
            ->assertDontSee('Ubah nomor surat')
            ->assertSee('Hapus surat')
            ->assertSee('Peringatan terakhir');

        $this->actingAs($superAdmin)
            ->delete(route('admin.surat.destroy', $surat))
            ->assertRedirect(route('admin.surat.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('surat_bebas_pustaka', ['id' => $surat->id]);
    }

    public function test_edlink_invoice_export_uses_new_input_format_and_discount_notes(): void
    {
        config(['services.sevima.invoice_account_id' => '099']);

        $laporan = LaporanPembayaran::create([
            'member_id' => '220705001',
            'member_name' => 'Mahasiswa Invoice',
            'metode_pembayaran' => 'online',
            'status_pembayaran' => 'pending',
            'invoice_id' => null,
            'total_denda_asli' => 10000,
            'total_diskon' => 0,
            'total_denda_final' => 10000,
        ]);

        LaporanItem::create([
            'laporan_pembayaran_id' => $laporan->id,
            'loan_id' => 'LN-INV-1',
            'item_code' => 'BK-INV-1',
            'title' => 'Buku Invoice 1',
            'loan_date' => '2026-07-01 00:00:00',
            'due_date' => '2026-07-05 00:00:00',
            'return_date' => '2026-07-10 00:00:00',
            'keterlambatan' => 5,
            'denda_asli' => 15000,
            'denda_final' => 10000,
            'diskon_per_item' => 5000,
            'keterangan' => 'Diskon karena buku sudah dikembalikan.',
        ]);

        LaporanItem::create([
            'laporan_pembayaran_id' => $laporan->id,
            'loan_id' => 'LN-INV-2',
            'item_code' => 'BK-INV-2',
            'title' => 'Buku Invoice 2',
            'loan_date' => '2026-07-01 00:00:00',
            'due_date' => '2026-07-05 00:00:00',
            'return_date' => '2026-07-10 00:00:00',
            'keterlambatan' => 5,
            'denda_asli' => 5000,
            'denda_final' => 0,
            'diskon_per_item' => 5000,
            'keterangan' => 'Dispensasi admin.',
        ]);

        $status = Status::create([
            'laporan_pembayaran_id' => $laporan->id,
            'member_id' => $laporan->member_id,
            'member_name' => $laporan->member_name,
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 10000,
        ]);

        $export = new EdLinkInvoiceExport($status);
        $row = $export->map($laporan);

        $this->assertSame('Format Inputan', $export->title());
        $this->assertSame([
            'Penerima (M atau P)',
            'NIM / Kode Pendaftar',
            'Tgl Tagihan (YYYY-MM-DD)',
            'Kode Periode (Isi Dari Daftar Periode)',
            'Bulan (1-12)',
            'Tahun',
            'Kode Jenis Tagihan (Isi Dari Daftar Jenis Akun)',
            'Cicilan Ke-',
            'Tgl Terbit Tagihan (YYYY-MM-DD)',
            'Tgl Jatuh Tempo (YYYY-MM-DD)',
            'Nominal',
            'Denda',
            'Potongan Langsung',
            'Tgl Akhir Dispensasi (YYYY-MM-DD)',
            'Keterangan',
        ], $export->headings());
        $this->assertCount(15, $row);
        $this->assertSame('220705001', $row[1]);
        $this->assertSame('20251', $row[3]);
        $this->assertSame('099', $row[6]);
        $this->assertSame('1', $row[7]);
        $this->assertSame('', $row[8]);
        $this->assertSame('', $row[9]);
        $this->assertSame('10000', $row[10]);
        $this->assertSame('Diskon karena buku sudah dikembalikan.; Dispensasi admin.', $row[14]);

        $tempFile = tempnam(sys_get_temp_dir(), 'invoice-export-');

        try {
            file_put_contents($tempFile, ExcelFacade::raw($export, ExcelWriter::XLSX));

            $sheet = IOFactory::load($tempFile)->getActiveSheet();

            $this->assertSame('Format Inputan', $sheet->getTitle());
            $this->assertSame('O', $sheet->getHighestColumn());
            $this->assertSame(2000, $sheet->getHighestRow());
            $this->assertSame('Tgl Terbit Tagihan (YYYY-MM-DD)', $sheet->getCell('I1')->getValue());
            $this->assertSame('Nominal', $sheet->getCell('K1')->getValue());
            $this->assertSame('Keterangan', $sheet->getCell('O1')->getValue());
            $this->assertSame('FFF79646', $sheet->getStyle('A1')->getFill()->getStartColor()->getARGB());
            $this->assertSame(NumberFormat::FORMAT_TEXT, $sheet->getStyle('A1')->getNumberFormat()->getFormatCode());
            $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A1')->getBorders()->getTop()->getBorderStyle());
            $this->assertSame(Border::BORDER_NONE, $sheet->getStyle('A2')->getBorders()->getTop()->getBorderStyle());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
            $this->assertSame('220705001', $sheet->getCell('B2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('K2')->getDataType());
            $this->assertSame('10000', $sheet->getCell('K2')->getValue());
            $this->assertSame('Diskon karena buku sudah dikembalikan.; Dispensasi admin.', $sheet->getCell('O2')->getValue());
        } finally {
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    public function test_settings_shows_next_letter_number_only_in_auto_mode(): void
    {
        SuratBebasPustaka::query()->delete();

        $user = User::create([
            'name' => 'Super Admin Settings',
            'email' => 'settings-superadmin@example.test',
            'username' => '999010',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $user->username,
            'role' => AdminAccess::ROLE_SUPERADMIN,
            'is_active' => true,
        ]);

        Setting::updateOrCreate(['key' => 'surat_penomoran_mode'], ['value' => 'auto']);
        Setting::updateOrCreate(['key' => 'surat_nomor_mulai'], ['value' => '0007']);
        Setting::updateOrCreate(['key' => 'surat_nomor_terakhir'], ['value' => '7']);
        Setting::updateOrCreate(['key' => 'surat_kode_satker'], ['value' => 'Un.08']);
        Setting::updateOrCreate(['key' => 'surat_kode_unit'], ['value' => 'Pust']);
        Setting::updateOrCreate(['key' => 'surat_tahun'], ['value' => '2026']);

        $this->actingAs($user)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Nomor Selanjutnya')
            ->assertSee('B-0008/Un.08/Pust/' . now()->format('m') . '/2026');

        Setting::updateOrCreate(['key' => 'surat_penomoran_mode'], ['value' => 'manual']);

        $this->actingAs($user)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('Nomor Selanjutnya');
    }

    public function test_surat_numbering_default_migration_sets_auto_mode(): void
    {
        Setting::updateOrCreate(['key' => 'surat_penomoran_mode'], ['value' => 'manual']);

        $migration = require database_path('migrations/2026_07_16_000001_set_surat_penomoran_mode_auto.php');
        $migration->up();

        $this->assertSame('auto', Setting::where('key', 'surat_penomoran_mode')->value('value'));
    }

    public function test_loan_service_uses_new_overdue_endpoint_and_normalizes_fields(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);
        Setting::updateOrCreate(['key' => 'denda_per_hari'], ['value' => '1000']);

        $dueDate = now('Asia/Jakarta')->subDays(10)->startOfDay();

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response([
                'status' => 'success',
                'count' => 1,
                'data' => [
                    [
                        'loan_id' => 282999,
                        'item_code' => '0039150TXT03',
                        'member_id' => '210501029',
                        'member_name' => 'ABDUL HALIM',
                        'loan_date' => now('Asia/Jakarta')->subDays(17)->startOfDay()->toIso8601String(),
                        'due_date' => $dueDate->toIso8601String(),
                        'biblio_id' => 19700,
                        'title' => 'KHAZAIZ AT-TA`BIR AL-QUR`AN JIL 1',
                    ],
                ],
            ], 200),
        ]);

        $loans = app(LoanService::class)->getAllLoans();

        $this->assertCount(1, $loans);
        $this->assertSame(282999, $loans[0]['loan_id']);
        $this->assertSame('210501029', $loans[0]['member_id']);
        $this->assertSame('KHAZAIZ AT-TA`BIR AL-QUR`AN JIL 1', $loans[0]['title']);
        $this->assertSame(10, $loans[0]['keterlambatan']);
        $this->assertSame(10000, $loans[0]['denda']);

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://loan.test/opac/loan/overdue'));
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://loan.test/opac/loan/overdue')
            && $request->hasHeader('Authorization', 'Bearer loan-token'));
    }

    public function test_loan_service_fetches_all_paginated_overdue_loans(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);
        Setting::updateOrCreate(['key' => 'denda_per_hari'], ['value' => '1000']);

        $dueDate = now('Asia/Jakarta')->subDays(3)->startOfDay()->toIso8601String();
        $requests = [];

        Http::fake(function ($request) use ($dueDate, &$requests) {
            if ($request->url() === 'https://loan.test/opac/auth') {
                return Http::response(['token' => 'loan-token'], 200);
            }

            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);
            $offset = (int) ($query['offset'] ?? 0);
            $requests[] = $offset;

            $pages = [
                0 => [
                    ['loan_id' => 1, 'item_code' => 'BK-001', 'member_id' => 'NIM001', 'member_name' => 'Satu', 'loan_date' => $dueDate, 'due_date' => $dueDate, 'title' => 'Buku 1'],
                    ['loan_id' => 2, 'item_code' => 'BK-002', 'member_id' => 'NIM002', 'member_name' => 'Dua', 'loan_date' => $dueDate, 'due_date' => $dueDate, 'title' => 'Buku 2'],
                ],
                2 => [
                    ['loan_id' => 2, 'item_code' => 'BK-002', 'member_id' => 'NIM002', 'member_name' => 'Dua', 'loan_date' => $dueDate, 'due_date' => $dueDate, 'title' => 'Buku 2 Duplikat'],
                    ['loan_id' => 3, 'item_code' => 'BK-003', 'member_id' => 'NIM003', 'member_name' => 'Tiga', 'loan_date' => $dueDate, 'due_date' => $dueDate, 'title' => 'Buku 3'],
                ],
            ];

            return Http::response([
                'meta' => [
                    'limit' => 2,
                    'offset' => $offset,
                    'totalData' => 3,
                ],
                'data' => $pages[$offset] ?? [],
            ], 200);
        });

        $loans = app(LoanService::class)->getAllLoans();

        $this->assertSame([0, 2], $requests);
        $this->assertCount(3, $loans);
        $this->assertSame([1, 2, 3], array_column($loans, 'loan_id'));
    }

    public function test_loan_service_uses_return_date_from_new_date_format_for_fine_days(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);
        Setting::updateOrCreate(['key' => 'denda_per_hari'], ['value' => '1000']);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response([
                'meta' => ['limit' => 25, 'offset' => 0, 'totalData' => 1],
                'data' => [[
                    'loan_id' => 282998,
                    'item_code' => '0005973TXT07',
                    'member_id' => '210501029',
                    'member_name' => 'ABDUL HALIM',
                    'loan_date' => '19-05-2026',
                    'due_date' => '26-05-2026',
                    'is_lent' => 1,
                    'is_return' => 1,
                    'return_date' => '25-06-2026',
                    'diff' => 30,
                    'biblio_id' => 5973,
                    'title' => 'Perjalanan Partai Politik Di Indonesia',
                ]],
            ], 200),
        ]);

        $loans = app(LoanService::class)->getAllLoans();

        $this->assertCount(1, $loans);
        $this->assertSame(282998, $loans[0]['loan_id']);
        $this->assertSame('25-06-2026', $loans[0]['return_date']);
        $this->assertSame(30, $loans[0]['keterlambatan']);
        $this->assertSame(30000, $loans[0]['denda']);
    }

    public function test_admin_fine_detail_shows_new_loan_fields_even_when_book_is_returned(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);
        Setting::updateOrCreate(['key' => 'denda_per_hari'], ['value' => '1000']);

        $user = User::create([
            'name' => 'Denda Admin',
            'email' => 'denda-admin@example.test',
            'username' => '999020',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $user->username,
            'role' => AdminAccess::ROLE_ADMIN,
            'is_active' => true,
        ]);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response([
                'meta' => ['limit' => 25, 'offset' => 0, 'totalData' => 1],
                'data' => [[
                    'loan_id' => 282998,
                    'item_code' => '0005973TXT07',
                    'member_id' => '210501029',
                    'member_name' => 'ABDUL HALIM',
                    'loan_date' => '19-05-2026',
                    'due_date' => '26-05-2026',
                    'is_lent' => 1,
                    'is_return' => 1,
                    'return_date' => '25-06-2026',
                    'diff' => 30,
                    'biblio_id' => 5973,
                    'title' => 'Perjalanan Partai Politik Di Indonesia',
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($user)
            ->get(route('admin.daftar_denda.detail', ['loan_id' => 282998]));

        $response->assertOk();
        $response->assertSee('ABDUL HALIM');
        $response->assertSee('Denda belum lunas dari Loan API');
        $response->assertSee('Sudah dikembalikan');
        $response->assertSee('Belum lunas');
        $response->assertSee('30 Hari');
        $response->assertSee('Rp. 30.000');
        $response->assertSee('25-06-2026');
    }

    public function test_admin_fine_list_sorts_by_default_name_and_requested_denda(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);
        Setting::updateOrCreate(['key' => 'denda_per_hari'], ['value' => '1000']);

        $user = User::create([
            'name' => 'Sort Admin',
            'email' => 'sort-admin@example.test',
            'username' => '999021',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $user->username,
            'role' => AdminAccess::ROLE_ADMIN,
            'is_active' => true,
        ]);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response([
                'meta' => ['limit' => 25, 'offset' => 0, 'totalData' => 3],
                'data' => [
                    ['loan_id' => 1, 'item_code' => 'BK-003', 'member_id' => '300', 'member_name' => 'CHARLIE', 'loan_date' => '01-01-2026', 'due_date' => '01-01-2026', 'return_date' => '04-01-2026', 'title' => 'Buku Charlie'],
                    ['loan_id' => 2, 'item_code' => 'BK-001', 'member_id' => '100', 'member_name' => 'ALFA', 'loan_date' => '01-01-2026', 'due_date' => '01-01-2026', 'return_date' => '02-01-2026', 'title' => 'Buku Alfa'],
                    ['loan_id' => 3, 'item_code' => 'BK-002', 'member_id' => '200', 'member_name' => 'BRAVO', 'loan_date' => '01-01-2026', 'due_date' => '01-01-2026', 'return_date' => '06-01-2026', 'title' => 'Buku Bravo'],
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get(route('admin.daftar_denda.index'))
            ->assertOk()
            ->assertSeeInOrder(['ALFA', 'BRAVO', 'CHARLIE']);

        $this->actingAs($user)
            ->get(route('admin.daftar_denda.index', ['sort' => 'denda', 'direction' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['BRAVO', 'CHARLIE', 'ALFA']);
    }

    public function test_admin_fine_list_hides_pending_and_failed_loan_update_nims(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);
        Setting::updateOrCreate(['key' => 'denda_per_hari'], ['value' => '1000']);

        $user = User::create([
            'name' => 'Filter Admin',
            'email' => 'filter-admin@example.test',
            'username' => '999022',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $user->username,
            'role' => AdminAccess::ROLE_ADMIN,
            'is_active' => true,
        ]);

        Status::create([
            'member_id' => 'PENDING-NIM',
            'member_name' => 'Pending NIM',
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 10000,
        ]);

        Status::create([
            'member_id' => 'FAILED-NIM',
            'member_name' => 'Failed Loan NIM',
            'status' => 'loan_update_failed',
            'id_periode' => '20251',
            'total_denda' => 10000,
        ]);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response([
                'meta' => ['limit' => 25, 'offset' => 0, 'totalData' => 3],
                'data' => [
                    ['loan_id' => 1, 'item_code' => 'BK-PENDING', 'member_id' => 'PENDING-NIM', 'member_name' => 'PENDING STUDENT', 'loan_date' => '01-01-2026', 'due_date' => '01-01-2026', 'return_date' => '02-01-2026', 'title' => 'Buku Pending'],
                    ['loan_id' => 2, 'item_code' => 'BK-FAILED', 'member_id' => 'FAILED-NIM', 'member_name' => 'FAILED STUDENT', 'loan_date' => '01-01-2026', 'due_date' => '01-01-2026', 'return_date' => '02-01-2026', 'title' => 'Buku Failed'],
                    ['loan_id' => 3, 'item_code' => 'BK-ACTIVE', 'member_id' => 'ACTIVE-NIM', 'member_name' => 'ACTIVE STUDENT', 'loan_date' => '01-01-2026', 'due_date' => '01-01-2026', 'return_date' => '02-01-2026', 'title' => 'Buku Active'],
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get(route('admin.daftar_denda.index'))
            ->assertOk()
            ->assertSee('ACTIVE STUDENT')
            ->assertDontSee('PENDING STUDENT')
            ->assertDontSee('FAILED STUDENT');
    }

    public function test_dashboard_live_fines_excludes_pending_and_failed_loan_update_nims(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);
        Setting::updateOrCreate(['key' => 'denda_per_hari'], ['value' => '1000']);

        $user = User::create([
            'name' => 'Dashboard Admin',
            'email' => 'dashboard-admin@example.test',
            'username' => '999023',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $user->username,
            'role' => AdminAccess::ROLE_ADMIN,
            'is_active' => true,
        ]);

        Status::create([
            'member_id' => 'DASH-PENDING',
            'member_name' => 'Dashboard Pending',
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 10000,
        ]);

        Status::create([
            'member_id' => 'DASH-FAILED',
            'member_name' => 'Dashboard Failed',
            'status' => 'loan_update_failed',
            'id_periode' => '20251',
            'total_denda' => 10000,
        ]);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response([
                'meta' => ['limit' => 25, 'offset' => 0, 'totalData' => 3],
                'data' => [
                    ['loan_id' => 1, 'item_code' => 'BK-PENDING', 'member_id' => 'DASH-PENDING', 'member_name' => 'DASHBOARD PENDING', 'loan_date' => '01-01-2026', 'due_date' => '01-01-2026', 'return_date' => '02-01-2026', 'title' => 'Buku Pending'],
                    ['loan_id' => 2, 'item_code' => 'BK-FAILED', 'member_id' => 'DASH-FAILED', 'member_name' => 'DASHBOARD FAILED', 'loan_date' => '01-01-2026', 'due_date' => '01-01-2026', 'return_date' => '02-01-2026', 'title' => 'Buku Failed'],
                    ['loan_id' => 3, 'item_code' => 'BK-ACTIVE', 'member_id' => 'DASH-ACTIVE', 'member_name' => 'DASHBOARD ACTIVE', 'loan_date' => '01-01-2026', 'due_date' => '01-01-2026', 'return_date' => '02-01-2026', 'title' => 'Buku Active'],
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get(route('admin.dashboard.index'))
            ->assertOk()
            ->assertSee('Denda Aktif (Siap Proses)')
            ->assertSee('1');
    }

    public function test_checkout_report_creation_handles_new_loan_dates_and_null_return_date(): void
    {
        $laporan = app(CreateLaporanAction::class)->handle([
            [
                'loan_id' => 'LN-DATE-1',
                'member_id' => '220705050',
                'member_name' => 'Mahasiswa Tanggal',
                'item_code' => 'BK-DATE',
                'title' => 'Buku Tanggal Baru',
                'loan_date' => '19-05-2026',
                'due_date' => '26-05-2026',
                'return_date' => null,
                'keterlambatan' => 30,
                'denda' => 30000,
            ],
        ], [
            'peminjam_member_id' => '220705050',
            'peminjam_member_name' => 'Mahasiswa Tanggal',
            'items' => [
                'LN-DATE-1' => [
                    'denda_final' => 25000,
                    'judul' => 'Buku Tanggal Baru',
                    'item_code' => 'BK-DATE',
                    'keterlambatan' => 30,
                    'keterangan' => 'Diskon test',
                ],
            ],
        ], 'offline');

        $item = $laporan->items()->first();

        $this->assertSame('pending', $laporan->status_pembayaran);
        $this->assertSame('2026-05-19 00:00:00', $item->loan_date);
        $this->assertSame('2026-05-26 00:00:00', $item->due_date);
        $this->assertNull($item->return_date);
        $this->assertSame(30000, $laporan->total_denda_asli);
        $this->assertSame(25000, $laporan->total_denda_final);
    }

    public function test_checkout_report_creation_rejects_mixed_member_items(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Semua item checkout harus berasal dari NIM yang sama.');

        app(CreateLaporanAction::class)->handle([
            ['loan_id' => 'LN-1', 'member_id' => 'NIM-1', 'item_code' => 'BK-1', 'title' => 'Buku 1', 'loan_date' => '01-01-2026', 'due_date' => '02-01-2026', 'return_date' => '03-01-2026', 'denda' => 1000],
            ['loan_id' => 'LN-2', 'member_id' => 'NIM-2', 'item_code' => 'BK-2', 'title' => 'Buku 2', 'loan_date' => '01-01-2026', 'due_date' => '02-01-2026', 'return_date' => '03-01-2026', 'denda' => 1000],
        ], [
            'peminjam_member_id' => 'NIM-1',
            'peminjam_member_name' => 'Mahasiswa Satu',
            'items' => [
                'LN-1' => ['denda_final' => 1000, 'judul' => 'Buku 1', 'item_code' => 'BK-1', 'keterlambatan' => 1],
                'LN-2' => ['denda_final' => 1000, 'judul' => 'Buku 2', 'item_code' => 'BK-2', 'keterlambatan' => 1],
            ],
        ], 'offline');
    }

    public function test_offline_payment_posts_to_loan_api_and_writes_return_log(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        $user = User::create([
            'name' => 'Offline Operator',
            'email' => 'offline-operator@example.test',
            'username' => '999022',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $user->username,
            'role' => AdminAccess::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $laporan = LaporanPembayaran::create([
            'member_id' => '220705060',
            'member_name' => 'Mahasiswa Offline',
            'metode_pembayaran' => 'offline',
            'status_pembayaran' => 'pending',
            'invoice_id' => null,
            'total_denda_asli' => 30000,
            'total_diskon' => 0,
            'total_denda_final' => 30000,
        ]);

        $item = LaporanItem::create([
            'laporan_pembayaran_id' => $laporan->id,
            'loan_id' => 'LN-OFF-1',
            'item_code' => 'BK-OFF',
            'title' => 'Buku Offline',
            'loan_date' => now()->subDays(10),
            'due_date' => now()->subDays(3),
            'return_date' => '2026-06-25 00:00:00',
            'keterlambatan' => 3,
            'denda_asli' => 30000,
            'denda_final' => 30000,
            'diskon_per_item' => 0,
        ]);

        $itemTwo = LaporanItem::create([
            'laporan_pembayaran_id' => $laporan->id,
            'loan_id' => 'LN-OFF-2',
            'item_code' => 'BK-OFF-2',
            'title' => 'Buku Offline Dua',
            'loan_date' => now()->subDays(12),
            'due_date' => now()->subDays(5),
            'return_date' => '2026-06-27 00:00:00',
            'keterlambatan' => 5,
            'denda_asli' => 50000,
            'denda_final' => 50000,
            'diskon_per_item' => 0,
        ]);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/LN-OFF-1/return' => Http::response([
                'message' => 'Buku berhasil dikembalikan',
                'data' => ['loan_id' => 'LN-OFF-1'],
            ], 200),
            'https://loan.test/opac/loan/LN-OFF-2/return' => Http::response([
                'message' => 'Buku berhasil dikembalikan',
                'data' => ['loan_id' => 'LN-OFF-2'],
            ], 200),
        ]);

        $this->actingAs($user);
        app(ProcessOfflinePaymentAction::class)->handle($laporan);

        $this->assertSame('completed', $laporan->fresh()->status_pembayaran);

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://loan.test/opac/loan/LN-OFF-1/return'
                && $request->hasHeader('Authorization', 'Bearer loan-token')
                && $request['is_return'] === 1
                && $request['return_date'] === '2026-06-25';
        });

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://loan.test/opac/loan/LN-OFF-2/return'
                && $request->hasHeader('Authorization', 'Bearer loan-token')
                && $request['is_return'] === 1
                && $request['return_date'] === '2026-06-27';
        });

        $log = DB::table('loan_return_logs')->where('loan_id', 'LN-OFF-1')->first();

        $this->assertNotNull($log);
        $this->assertSame($laporan->id, (int) $log->laporan_pembayaran_id);
        $this->assertSame($item->id, (int) $log->laporan_item_id);
        $this->assertSame('offline', $log->payment_method);
        $this->assertSame('offline_payment', $log->source);
        $this->assertSame('Offline Operator', $log->attempted_by);
        $this->assertStringContainsString('Buku berhasil dikembalikan', $log->response_body);

        $logTwo = DB::table('loan_return_logs')->where('loan_id', 'LN-OFF-2')->first();

        $this->assertNotNull($logTwo);
        $this->assertSame($itemTwo->id, (int) $logTwo->laporan_item_id);
    }

    public function test_offline_payment_is_not_completed_when_loan_update_fails(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        $laporan = LaporanPembayaran::create([
            'member_id' => '220705062',
            'member_name' => 'Mahasiswa Offline Gagal',
            'metode_pembayaran' => 'offline',
            'status_pembayaran' => 'pending',
            'invoice_id' => null,
            'total_denda_asli' => 30000,
            'total_diskon' => 0,
            'total_denda_final' => 30000,
        ]);

        LaporanItem::create([
            'laporan_pembayaran_id' => $laporan->id,
            'loan_id' => 'LN-OFF-FAIL',
            'item_code' => 'BK-OFF-FAIL',
            'title' => 'Buku Offline Gagal',
            'loan_date' => now()->subDays(10),
            'due_date' => now()->subDays(3),
            'return_date' => '2026-06-25 00:00:00',
            'keterlambatan' => 3,
            'denda_asli' => 30000,
            'denda_final' => 30000,
            'diskon_per_item' => 0,
        ]);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/LN-OFF-FAIL/return' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        $result = app(ProcessOfflinePaymentAction::class)->handle($laporan);

        $this->assertFalse($result);
        $this->assertDatabaseMissing('laporan_pembayaran', ['id' => $laporan->id]);

        $log = DB::table('loan_return_logs')->where('loan_id', 'LN-OFF-FAIL')->first();

        $this->assertNotNull($log);
        $this->assertSame(0, (int) $log->success);
        $this->assertSame(401, (int) $log->http_status);
    }

    public function test_loan_return_is_not_posted_when_item_return_date_is_missing(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        Http::fake([
            'https://loan.test/*' => Http::response(['ok' => true], 200),
        ]);

        $result = app(LoanService::class)->returnLoan('LN-NO-DATE', [
            'member_id' => '220705061',
            'member_name' => 'Mahasiswa Tanpa Return Date',
            'item_code' => 'BK-NO-DATE',
            'title' => 'Buku Tanpa Return Date',
            'payment_method' => 'offline',
            'source' => 'offline_payment',
            'return_date' => null,
        ]);

        $this->assertFalse($result);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/opac/loan/LN-NO-DATE/return'));

        $log = DB::table('loan_return_logs')->where('loan_id', 'LN-NO-DATE')->first();

        $this->assertNotNull($log);
        $this->assertSame(0, (int) $log->success);
        $this->assertSame('Return date item denda tidak tersedia.', $log->error_message);
    }

    public function test_loan_return_retries_with_fresh_token_when_unauthorized(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        $authCount = 0;
        $returnCount = 0;

        Http::fake(function ($request) use (&$authCount, &$returnCount) {
            if ($request->url() === 'https://loan.test/opac/auth') {
                $authCount++;

                return Http::response([
                    'token' => $authCount === 1 ? 'old-token' : 'fresh-token',
                ], 200);
            }

            if ($request->url() === 'https://loan.test/opac/loan/LN-RETRY/return') {
                $returnCount++;

                if ($returnCount === 1) {
                    return Http::response(['message' => 'Unauthorized'], 401);
                }

                return Http::response(['message' => 'Buku berhasil dikembalikan'], 200);
            }

            return Http::response(['message' => 'Unexpected request'], 500);
        });

        $result = app(LoanService::class)->returnLoan('LN-RETRY', [
            'member_id' => '220705099',
            'member_name' => 'Mahasiswa Retry',
            'item_code' => 'BK-RETRY',
            'title' => 'Buku Retry',
            'payment_method' => 'offline',
            'source' => 'offline_payment',
            'return_date' => '2026-07-15',
        ]);

        $this->assertTrue($result);
        $this->assertSame(2, $authCount);
        $this->assertSame(2, $returnCount);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://loan.test/opac/loan/LN-RETRY/return'
                && $request->hasHeader('Authorization', 'Bearer old-token');
        });

        Http::assertSent(function ($request) {
            return $request->url() === 'https://loan.test/opac/loan/LN-RETRY/return'
                && $request->hasHeader('Authorization', 'Bearer fresh-token')
                && $request->hasHeader('Content-Type', 'application/json')
                && $request['is_return'] === 1
                && $request['return_date'] === '2026-07-15';
        });
    }

    public function test_library_clearance_fails_when_member_has_fines(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);
        Setting::updateOrCreate(['key' => 'denda_per_hari'], ['value' => '1000']);

        $nim = '220705058';
        $dueDate = now('Asia/Jakarta')->subDays(4)->startOfDay()->toIso8601String();

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response([
                'meta' => ['limit' => 25, 'offset' => 0, 'totalData' => 1],
                'data' => [[
                    'loan_id' => 272494,
                    'item_code' => 'BK-DENDA',
                    'member_id' => $nim,
                    'member_name' => 'Mahasiswa Denda',
                    'loan_date' => $dueDate,
                    'due_date' => $dueDate,
                    'title' => 'Buku Denda',
                ]],
            ], 200),
            'https://loan.test/opac/overdue/member/*' => Http::response([], 200),
        ]);

        $status = app(LoanService::class)->checkLibraryClearance($nim);

        $this->assertFalse($status['is_free']);
        $this->assertSame('has_fine', $status['type']);
        $this->assertSame(4000, $status['total_denda']);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/opac/overdue/member/'));
    }

    public function test_library_clearance_fails_when_member_has_active_borrowed_book(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        $nim = '220705058';

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response([
                'meta' => ['limit' => 25, 'offset' => 0, 'totalData' => 0],
                'data' => [],
            ], 200),
            'https://loan.test/opac/overdue/member/' . $nim => Http::response([
                'data' => [
                    'member' => [
                        'member_id' => $nim,
                        'member_name' => 'MUHAMMAD SYUKUR',
                    ],
                    'loans' => [
                        ['loan_id' => 272495, 'item_code' => 'BK-OLD', 'due_date' => '2024-12-23T00:00:00.000Z', 'is_return' => 1, 'title' => 'Buku Sudah Kembali'],
                        ['loan_id' => 272496, 'item_code' => 'BK-AKTIF', 'due_date' => '2024-12-23T00:00:00.000Z', 'is_return' => 0, 'title' => 'Buku Masih Dipinjam'],
                    ],
                ],
            ], 200),
        ]);

        $status = app(LoanService::class)->checkLibraryClearance($nim);

        $this->assertFalse($status['is_free']);
        $this->assertSame('borrowed', $status['type']);
        $this->assertCount(1, $status['loans']);
        $this->assertSame(272496, $status['loans'][0]['loan_id']);
        $this->assertSame('Buku Masih Dipinjam', $status['loans'][0]['title']);
    }

    public function test_library_clearance_passes_when_no_fines_and_no_active_borrowed_books(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        $nim = '220705058';

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response([
                'meta' => ['limit' => 25, 'offset' => 0, 'totalData' => 0],
                'data' => [],
            ], 200),
            'https://loan.test/opac/overdue/member/' . $nim => Http::response([
                'data' => [
                    'member' => ['member_id' => $nim, 'member_name' => 'MUHAMMAD SYUKUR'],
                    'loans' => [
                        ['loan_id' => 272494, 'item_code' => 'BK-001', 'is_return' => 1, 'title' => 'Buku Clear'],
                    ],
                ],
            ], 200),
        ]);

        $status = app(LoanService::class)->checkLibraryClearance($nim);

        $this->assertTrue($status['is_free']);
        $this->assertSame('clear', $status['type']);
        $this->assertSame([], $status['loans']);
    }

    public function test_library_clearance_fails_closed_when_member_loan_api_errors(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        $nim = '220705058';

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response([
                'meta' => ['limit' => 25, 'offset' => 0, 'totalData' => 0],
                'data' => [],
            ], 200),
            'https://loan.test/opac/overdue/member/' . $nim => Http::response(['message' => 'Server error'], 500),
        ]);

        $status = app(LoanService::class)->checkLibraryClearance($nim);

        $this->assertFalse($status['is_free']);
        $this->assertFalse($status['ok']);
        $this->assertSame('api_error', $status['type']);
    }

    public function test_library_clearance_fails_closed_when_fine_api_errors(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/overdue*' => Http::response(['message' => 'Server error'], 500),
            'https://loan.test/opac/overdue/member/*' => Http::response(['data' => ['loans' => []]], 200),
        ]);

        $status = app(LoanService::class)->checkLibraryClearance('220705058');

        $this->assertFalse($status['is_free']);
        $this->assertFalse($status['ok']);
        $this->assertSame('api_error', $status['type']);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/opac/overdue/member/'));
    }

    public function test_public_search_only_shows_student_data_before_fine_check_when_online_payment_is_pending(): void
    {
        $nim = '220705002';

        Status::create([
            'member_id' => $nim,
            'member_name' => 'Mahasiswa Pending',
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 15000,
        ]);

        $this->mock(EdLinkService::class, function ($mock) use ($nim) {
            $mock->shouldReceive('getMahasiswaByNim')
                ->once()
                ->with($nim)
                ->andReturn([
                    'nim' => $nim,
                    'nama' => 'Mahasiswa Pending',
                    'program_studi' => 'Ilmu Perpustakaan',
                    'alamat' => 'Banda Aceh',
                ]);
        });

        $response = $this->post(route('public.search'), ['nim' => $nim]);

        $response->assertOk();
        $response->assertSee('Mahasiswa Pending');
        $response->assertSee('Cek Status Denda', false);
        $response->assertDontSee('Pembayaran EdLink');
        $response->assertDontSee('Sinkron Status Pembayaran EdLink');
    }

    public function test_public_payment_sync_directly_processes_one_pending_status_for_requested_nim(): void
    {
        $nim = '220705003';

        $pending = Status::create([
            'member_id' => $nim,
            'member_name' => 'Mahasiswa Sync',
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 20000,
        ]);

        Status::create([
            'member_id' => $nim,
            'member_name' => 'Mahasiswa Sync',
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 25000,
        ]);

        Status::create([
            'member_id' => $nim,
            'member_name' => 'Mahasiswa Sync',
            'status' => 'completed',
            'id_periode' => '20251',
            'total_denda' => 20000,
        ]);

        Status::create([
            'member_id' => '999999999',
            'member_name' => 'Mahasiswa Lain',
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 20000,
        ]);

        $this->mock(OnlinePaymentSyncService::class, function ($mock) use ($pending) {
            $mock->shouldReceive('syncStatus')
                ->once()
                ->with(Mockery::on(fn ($status) => $status instanceof Status && $status->id === $pending->id), 'public_direct_sync')
                ->andReturn([
                    'ok' => false,
                    'state' => 'unpaid',
                    'level' => 'warning',
                    'message' => 'Invoice ditemukan di Sevima, tetapi belum lunas.',
                    'status_id' => $pending->id,
                    'current_status' => 'pending',
                ]);
        });

        $response = $this->withSession([
            'public_lookup:' . $nim => [
                'mahasiswa' => [
                    'nim' => $nim,
                    'nama' => 'Mahasiswa Sync',
                    'program_studi' => 'Ilmu Perpustakaan',
                    'alamat' => 'Banda Aceh',
                ],
                'loanStatus' => [
                    'ok' => true,
                    'type' => 'has_fine',
                    'message' => 'Masih ada denda.',
                    'loans' => [],
                    'total_denda' => 20000,
                ],
            ],
        ])->post(route('public.payment.sync'), ['nim' => $nim]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('public_sync_level', 'warning');
        $response->assertSessionHas('public_sync_message', 'Invoice ditemukan di Sevima, tetapi statusnya belum lunas. Silakan cek kembali setelah pembayaran berhasil.');
    }

    public function test_public_payment_sync_prioritizes_failed_loan_update_retry(): void
    {
        $nim = '220705008';

        Status::create([
            'member_id' => $nim,
            'member_name' => 'Mahasiswa Retry Public',
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 25000,
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        $failed = Status::create([
            'member_id' => $nim,
            'member_name' => 'Mahasiswa Retry Public',
            'status' => 'loan_update_failed',
            'id_periode' => '20251',
            'total_denda' => 20000,
        ]);

        $this->mock(OnlinePaymentSyncService::class, function ($mock) use ($failed) {
            $mock->shouldReceive('syncStatus')
                ->once()
                ->with(Mockery::on(fn ($status) => $status instanceof Status && $status->id === $failed->id), 'public_direct_sync')
                ->andReturn([
                    'ok' => true,
                    'state' => 'loan_retry_completed',
                    'level' => 'success',
                    'message' => 'Denda berhasil dihapus.',
                    'status_id' => $failed->id,
                    'current_status' => 'completed',
                ]);
        });

        $this->mock(LoanService::class, function ($mock) use ($nim) {
            $mock->shouldReceive('checkLibraryClearance')
                ->once()
                ->with($nim)
                ->andReturn([
                    'ok' => true,
                    'type' => 'clear',
                    'message' => 'Aman dari denda perpustakaan.',
                    'loans' => [],
                    'total_denda' => 0,
                ]);
        });

        $response = $this->withSession([
            'public_lookup:' . $nim => [
                'mahasiswa' => [
                    'nim' => $nim,
                    'nama' => 'Mahasiswa Retry Public',
                    'program_studi' => 'Ilmu Perpustakaan',
                    'alamat' => 'Banda Aceh',
                ],
            ],
        ])->post(route('public.payment.sync'), ['nim' => $nim]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('public_sync_level', 'success');
        $response->assertSessionHas('public_sync_message', 'Denda berhasil dihapus dari sistem perpustakaan. Silakan cek kembali status bebas pustaka Anda.');
    }

    public function test_online_payment_sync_finalizes_paid_status_and_returns_loan(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        $laporan = LaporanPembayaran::create([
            'member_id' => '220705004',
            'member_name' => 'Mahasiswa Paid',
            'metode_pembayaran' => 'online',
            'status_pembayaran' => 'pending',
            'invoice_id' => null,
            'total_denda_asli' => 30000,
            'total_diskon' => 0,
            'total_denda_final' => 30000,
        ]);

        LaporanItem::create([
            'laporan_pembayaran_id' => $laporan->id,
            'loan_id' => 'LN-001',
            'item_code' => 'BK-001',
            'title' => 'Buku Test',
            'loan_date' => now()->subDays(10),
            'due_date' => now()->subDays(3),
            'return_date' => '2026-06-26 00:00:00',
            'keterlambatan' => 3,
            'denda_asli' => 30000,
            'denda_final' => 30000,
            'diskon_per_item' => 0,
        ]);

        $status = Status::create([
            'laporan_pembayaran_id' => $laporan->id,
            'member_id' => $laporan->member_id,
            'member_name' => $laporan->member_name,
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 30000,
        ]);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/LN-001/return' => Http::response(['ok' => true], 200),
        ]);

        $edLinkService = Mockery::mock(EdLinkService::class);
        $edLinkService->shouldReceive('checkPaymentStatusDetailed')
            ->once()
            ->with($status->member_id, $status->id_periode, $status->total_denda)
            ->andReturn(['status' => 'paid']);

        $result = (new OnlinePaymentSyncService($edLinkService, app(PaymentService::class)))
            ->syncStatus($status, 'test_direct_sync');

        $this->assertTrue($result['ok']);
        $this->assertSame('paid_completed', $result['state']);
        $this->assertSame('completed', $status->fresh()->status);
        $this->assertSame('completed', $laporan->fresh()->status_pembayaran);

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://loan.test/opac/loan/LN-001/return'
                && $request['is_return'] === 1
                && $request['return_date'] === '2026-06-26';
        });
    }

    public function test_online_payment_sync_keeps_payment_uncompleted_when_paid_but_loan_update_fails(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        $laporan = LaporanPembayaran::create([
            'member_id' => '220705005',
            'member_name' => 'Mahasiswa Paid Loan Failed',
            'metode_pembayaran' => 'online',
            'status_pembayaran' => 'pending',
            'invoice_id' => null,
            'total_denda_asli' => 30000,
            'total_diskon' => 0,
            'total_denda_final' => 30000,
        ]);

        LaporanItem::create([
            'laporan_pembayaran_id' => $laporan->id,
            'loan_id' => 'LN-ONLINE-FAIL',
            'item_code' => 'BK-ONLINE-FAIL',
            'title' => 'Buku Online Gagal',
            'loan_date' => now()->subDays(10),
            'due_date' => now()->subDays(3),
            'return_date' => '2026-06-26 00:00:00',
            'keterlambatan' => 3,
            'denda_asli' => 30000,
            'denda_final' => 30000,
            'diskon_per_item' => 0,
        ]);

        $status = Status::create([
            'laporan_pembayaran_id' => $laporan->id,
            'member_id' => $laporan->member_id,
            'member_name' => $laporan->member_name,
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 30000,
        ]);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/LN-ONLINE-FAIL/return' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        $edLinkService = Mockery::mock(EdLinkService::class);
        $edLinkService->shouldReceive('checkPaymentStatusDetailed')
            ->once()
            ->with($status->member_id, $status->id_periode, $status->total_denda)
            ->andReturn(['status' => 'paid']);

        $result = (new OnlinePaymentSyncService($edLinkService, app(PaymentService::class)))
            ->syncStatus($status, 'test_direct_sync');

        $this->assertFalse($result['ok']);
        $this->assertSame('loan_update_failed', $result['state']);
        $this->assertSame('loan_update_failed', $status->fresh()->status);
        $this->assertSame('loan_update_failed', $laporan->fresh()->status_pembayaran);

        $log = DB::table('loan_return_logs')->where('loan_id', 'LN-ONLINE-FAIL')->first();

        $this->assertNotNull($log);
        $this->assertSame(0, (int) $log->success);
        $this->assertSame(401, (int) $log->http_status);
    }

    public function test_loan_update_failed_retry_posts_only_failed_items_without_checking_sevima(): void
    {
        config(['services.loan.base_url' => 'https://loan.test']);

        $laporan = LaporanPembayaran::create([
            'member_id' => '220705006',
            'member_name' => 'Mahasiswa Retry Loan Only',
            'metode_pembayaran' => 'online',
            'status_pembayaran' => 'loan_update_failed',
            'invoice_id' => null,
            'total_denda_asli' => 50000,
            'total_diskon' => 0,
            'total_denda_final' => 50000,
        ]);

        $doneItem = LaporanItem::create([
            'laporan_pembayaran_id' => $laporan->id,
            'loan_id' => 'LN-DONE',
            'item_code' => 'BK-DONE',
            'title' => 'Buku Sudah Sukses',
            'loan_date' => now()->subDays(10),
            'due_date' => now()->subDays(4),
            'return_date' => '2026-06-26 00:00:00',
            'keterlambatan' => 4,
            'denda_asli' => 20000,
            'denda_final' => 20000,
            'diskon_per_item' => 0,
        ]);

        LaporanItem::create([
            'laporan_pembayaran_id' => $laporan->id,
            'loan_id' => 'LN-RETRY-ONLY',
            'item_code' => 'BK-RETRY-ONLY',
            'title' => 'Buku Retry Only',
            'loan_date' => now()->subDays(10),
            'due_date' => now()->subDays(4),
            'return_date' => '2026-06-26 00:00:00',
            'keterlambatan' => 4,
            'denda_asli' => 30000,
            'denda_final' => 30000,
            'diskon_per_item' => 0,
        ]);

        $status = Status::create([
            'laporan_pembayaran_id' => $laporan->id,
            'member_id' => $laporan->member_id,
            'member_name' => $laporan->member_name,
            'status' => 'loan_update_failed',
            'id_periode' => '20251',
            'total_denda' => 50000,
        ]);

        DB::table('loan_return_logs')->insert([
            'laporan_pembayaran_id' => $laporan->id,
            'laporan_item_id' => $doneItem->id,
            'loan_id' => 'LN-DONE',
            'member_id' => $laporan->member_id,
            'member_name' => $laporan->member_name,
            'item_code' => 'BK-DONE',
            'title' => 'Buku Sudah Sukses',
            'payment_method' => 'online',
            'source' => 'test_previous_success',
            'success' => true,
            'http_status' => 200,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Http::fake([
            'https://loan.test/opac/auth' => Http::response(['token' => 'loan-token'], 200),
            'https://loan.test/opac/loan/LN-RETRY-ONLY/return' => Http::response(['ok' => true], 200),
            'https://loan.test/opac/loan/LN-DONE/return' => Http::response(['message' => 'Should not be called'], 500),
        ]);

        $edLinkService = Mockery::mock(EdLinkService::class);
        $edLinkService->shouldNotReceive('checkPaymentStatusDetailed');

        $result = (new OnlinePaymentSyncService($edLinkService, app(PaymentService::class)))
            ->syncStatus($status, 'test_retry_loan_only');

        $this->assertTrue($result['ok']);
        $this->assertSame('loan_retry_completed', $result['state']);
        $this->assertSame('completed', $status->fresh()->status);
        $this->assertSame('completed', $laporan->fresh()->status_pembayaran);

        Http::assertSent(fn ($request) => $request->url() === 'https://loan.test/opac/loan/LN-RETRY-ONLY/return');
        Http::assertNotSent(fn ($request) => $request->url() === 'https://loan.test/opac/loan/LN-DONE/return');
    }

    public function test_public_search_shows_retry_delete_fine_button_for_failed_loan_update(): void
    {
        $nim = '220705007';

        Status::create([
            'member_id' => $nim,
            'member_name' => 'Mahasiswa Loan Failed',
            'status' => 'loan_update_failed',
            'id_periode' => '20251',
            'total_denda' => 20000,
        ]);

        $this->mock(EdLinkService::class, function ($mock) use ($nim) {
            $mock->shouldReceive('getMahasiswaByNim')
                ->once()
                ->with($nim)
                ->andReturn([
                    'nim' => $nim,
                    'nama' => 'Mahasiswa Loan Failed',
                    'program_studi' => 'Ilmu Perpustakaan',
                    'alamat' => 'Banda Aceh',
                ]);
        });

        $response = $this->post(route('public.search'), ['nim' => $nim]);

        $response->assertOk();
        $response->assertSee('Pembayaran Sudah Lunas');
        $response->assertSee('Sinkron Hapus Denda');
        $response->assertDontSee('Sinkron Status Pembayaran EdLink');
    }

    public function test_public_surat_generate_is_blocked_when_numbering_is_manual(): void
    {
        Setting::updateOrCreate(['key' => 'surat_penomoran_mode'], ['value' => 'manual']);

        $this->mock(EdLinkService::class, function ($mock) {
            $mock->shouldReceive('getMahasiswaByNim')
                ->once()
                ->with('220705010')
                ->andReturn([
                    'nim' => '220705010',
                    'nama' => 'Mahasiswa Manual',
                    'program_studi' => 'Ilmu Perpustakaan',
                    'alamat' => 'Banda Aceh',
                ]);
        });

        $response = $this->post(route('public.surat.generate'), [
            'nim' => '220705010',
        ]);

        $response->assertOk();
        $response->assertSee('Surat belum bisa dibuat otomatis');
        $response->assertDontSee('Buat Surat Bebas Pustaka');
        $this->assertDatabaseMissing('surat_bebas_pustaka', ['nim' => '220705010']);
    }

    public function test_public_surat_generate_creates_auto_numbered_letter_when_library_is_clear(): void
    {
        SuratBebasPustaka::query()->delete();

        Setting::updateOrCreate(['key' => 'surat_penomoran_mode'], ['value' => 'auto']);
        Setting::updateOrCreate(['key' => 'surat_nomor_mulai'], ['value' => '0007']);
        Setting::updateOrCreate(['key' => 'surat_kode_satker'], ['value' => 'Un.08']);
        Setting::updateOrCreate(['key' => 'surat_kode_unit'], ['value' => 'Pust']);
        Setting::updateOrCreate(['key' => 'surat_tahun'], ['value' => '2026']);
        Setting::where('key', 'surat_nomor_terakhir')->delete();

        $this->mock(EdLinkService::class, function ($mock) {
            $mock->shouldReceive('getMahasiswaByNim')
                ->once()
                ->with('220705011')
                ->andReturn([
                    'nim' => '220705011',
                    'nama' => 'Mahasiswa Auto',
                    'program_studi' => 'Ilmu Perpustakaan',
                    'alamat' => 'Banda Aceh',
                ]);
        });

        $this->mock(LoanService::class, function ($mock) {
            $mock->shouldReceive('testConnection')->once()->andReturn(['success' => true]);
            $mock->shouldReceive('checkLibraryClearance')->once()->with('220705011')->andReturn([
                'is_free' => true,
                'ok' => true,
                'type' => 'clear',
                'message' => 'Aman dari denda perpustakaan. Surat bebas pustaka dapat diproses.',
                'loans' => [],
                'total_denda' => 0,
            ]);
        });

        $response = $this->post(route('public.surat.generate'), [
            'nim' => '220705011',
            'nama' => 'Nama Palsu',
        ]);

        $response->assertOk();
        $response->assertSee('Surat berhasil dibuat');
        $response->assertSee('Cetak Surat');

        $this->assertDatabaseHas('surat_bebas_pustaka', [
            'nim' => '220705011',
            'nama' => 'Mahasiswa Auto',
            'nomor_b' => '0007',
            'nomor_surat' => 'B-0007/Un.08/Pust/' . now()->format('m') . '/2026',
            'admin_pencetak' => 'Self Service Publik',
        ]);
    }

    public function test_public_fine_check_shows_edlink_process_message_when_fine_has_pending_online_status(): void
    {
        $nim = '220705012';

        Status::create([
            'member_id' => $nim,
            'member_name' => 'Mahasiswa Denda',
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 25000,
        ]);

        $this->mock(EdLinkService::class, function ($mock) use ($nim) {
            $mock->shouldReceive('getMahasiswaByNim')
                ->once()
                ->with($nim)
                ->andReturn([
                    'nim' => $nim,
                    'nama' => 'Mahasiswa Denda',
                    'program_studi' => 'Ilmu Perpustakaan',
                    'alamat' => 'Banda Aceh',
                ]);
        });

        $this->mock(LoanService::class, function ($mock) use ($nim) {
            $mock->shouldReceive('testConnection')->once()->andReturn(['success' => true]);
            $mock->shouldReceive('checkLibraryClearance')->once()->with($nim)->andReturn([
                'is_free' => false,
                'ok' => true,
                'type' => 'has_fine',
                'message' => 'Masih ada denda/pinjaman terlambat. Harap selesaikan pembayaran denda terlebih dahulu.',
                'loans' => [[
                    'loan_id' => 'LN-012',
                    'member_id' => $nim,
                    'member_name' => 'Mahasiswa Denda',
                    'title' => 'Buku Denda',
                    'item_code' => 'BK-012',
                    'due_date' => '2026-01-01',
                    'is_return' => 0,
                    'keterlambatan' => 5,
                    'denda' => 25000,
                ]],
                'total_denda' => 25000,
            ]);
        });

        $response = $this->post(route('public.fine.check'), [
            'nim' => $nim,
        ]);

        $response->assertOk();
        $response->assertSee('Buku Denda');
        $response->assertSee('Pembayaran EdLink sedang diproses');
        $response->assertSee('Sinkron Status Pembayaran EdLink');
    }

    public function test_public_fine_check_rejects_active_borrowing_even_without_fine(): void
    {
        $nim = '220705013';

        $this->mock(EdLinkService::class, function ($mock) use ($nim) {
            $mock->shouldReceive('getMahasiswaByNim')
                ->once()
                ->with($nim)
                ->andReturn([
                    'nim' => $nim,
                    'nama' => 'Mahasiswa Pinjam',
                    'program_studi' => 'Ilmu Perpustakaan',
                    'alamat' => 'Banda Aceh',
                ]);
        });

        $this->mock(LoanService::class, function ($mock) use ($nim) {
            $mock->shouldReceive('testConnection')->once()->andReturn(['success' => true]);
            $mock->shouldReceive('checkLibraryClearance')->once()->with($nim)->andReturn([
                'is_free' => false,
                'ok' => true,
                'type' => 'borrowed',
                'message' => 'Anda masih sedang meminjam buku perpustakaan. Kembalikan semua buku terlebih dahulu sebelum membuat Surat Bebas Pustaka.',
                'loans' => [[
                    'loan_id' => 'LN-013',
                    'member_id' => $nim,
                    'member_name' => 'Mahasiswa Pinjam',
                    'title' => 'Buku Belum Telat',
                    'item_code' => 'BK-013',
                    'due_date' => now()->addDays(7)->toDateString(),
                    'is_return' => 0,
                    'keterlambatan' => 0,
                    'denda' => 0,
                ]],
                'total_denda' => 0,
            ]);
        });

        $response = $this->post(route('public.fine.check'), [
            'nim' => $nim,
        ]);

        $response->assertOk();
        $response->assertSee('Sedang Meminjam');
        $response->assertSee('Buku Belum Telat');
        $response->assertSee('Anda masih sedang meminjam buku perpustakaan');
        $response->assertDontSee('Buat Surat Bebas Pustaka');
    }

    public function test_public_fine_check_clear_status_shows_letter_confirmation_modal(): void
    {
        $nim = '220705014';
        Setting::updateOrCreate(['key' => 'surat_penomoran_mode'], ['value' => 'auto']);

        $this->mock(EdLinkService::class, function ($mock) use ($nim) {
            $mock->shouldReceive('getMahasiswaByNim')
                ->once()
                ->with($nim)
                ->andReturn([
                    'nim' => $nim,
                    'nama' => 'Mahasiswa Aman',
                    'program_studi' => 'Ilmu Perpustakaan',
                    'alamat' => 'Banda Aceh',
                ]);
        });

        $this->mock(LoanService::class, function ($mock) use ($nim) {
            $mock->shouldReceive('testConnection')->once()->andReturn(['success' => true]);
            $mock->shouldReceive('checkLibraryClearance')->once()->with($nim)->andReturn([
                'is_free' => true,
                'ok' => true,
                'type' => 'clear',
                'message' => 'Aman dari denda perpustakaan. Surat bebas pustaka dapat diproses.',
                'loans' => [],
                'total_denda' => 0,
            ]);
        });

        $response = $this->post(route('public.fine.check'), ['nim' => $nim]);

        $response->assertOk();
        $response->assertSee('Cetak Surat Bebas Pustaka');
        $response->assertSee('Konfirmasi Pembuatan Surat');
        $response->assertSee('Saya menyatakan data saya benar');
        $response->assertSee('Ya, Buat Surat');
    }

    public function test_public_payment_sync_requires_lookup_session(): void
    {
        Status::create([
            'member_id' => '220705099',
            'member_name' => 'Mahasiswa Tanpa Sesi',
            'status' => 'pending',
            'id_periode' => '20251',
            'total_denda' => 20000,
        ]);

        $response = $this->post(route('public.payment.sync'), ['nim' => '220705099']);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('public_error');
    }

    public function test_public_surat_download_requires_signed_url(): void
    {
        $surat = SuratBebasPustaka::create([
            'nomor_surat' => 'B-0001/Un.08/Pust/01/2026',
            'nomor_b' => '0001',
            'urutan' => 1,
            'nim' => '220705088',
            'nama' => 'Mahasiswa Signed',
            'prodi' => 'Ilmu Perpustakaan',
            'no_anggota' => '220705088',
            'alamat' => 'Banda Aceh',
            'admin_pencetak' => 'Test',
        ]);

        $this->get(route('public.surat.download', $surat->id))->assertForbidden();
    }

    public function test_public_surat_verify_uses_short_code(): void
    {
        $surat = SuratBebasPustaka::create([
            'nomor_surat' => 'B-0002/Un.08/Pust/01/2026',
            'nomor_b' => '0002',
            'urutan' => 2,
            'nim' => '220705089',
            'nama' => 'Mahasiswa Verify',
            'prodi' => 'Ilmu Perpustakaan',
            'no_anggota' => '220705089',
            'alamat' => 'Banda Aceh',
            'admin_pencetak' => 'Test',
        ]);

        $code = substr(hash_hmac('sha256', $surat->id . '|' . $surat->nim, config('app.key')), 0, 12);

        $this->get(route('public.surat.verify', ['id' => $surat->id, 'code' => $code]))
            ->assertOk()
            ->assertSee('Dokumen Asli');

        $this->get(route('public.surat.verify', ['id' => $surat->id, 'code' => 'kode-salah']))
            ->assertOk()
            ->assertSee('Dokumen Tidak Valid');
    }

    public function test_admin_can_open_loan_return_log_page(): void
    {
        $user = User::create([
            'name' => 'Log Admin',
            'email' => 'loan-log-admin@example.test',
            'username' => '999002',
            'password' => 'password',
        ]);

        AdminAccess::create([
            'username' => $user->username,
            'role' => AdminAccess::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('admin.loan-return-logs.index'));

        $response->assertOk();
        $response->assertSee('Riwayat Update Loan');
    }
}
