<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\KeycloakController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DaftarPinjamController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\LoanReturnLogController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\StatusController;
use App\Http\Controllers\Admin\CheckoutController; 
use App\Http\Controllers\Admin\PanduanController;
use App\Http\Controllers\Admin\SettingController; 
use App\Http\Controllers\PublicLandingController;

/*
|--------------------------------------------------------------------------
|                               Web Routes
|--------------------------------------------------------------------------
*/




// Halaman utama
Route::get('/', [PublicLandingController::class, 'index'])->name('home');
Route::get('/cek-nim', fn () => redirect()->route('home'));
Route::post('/cek-nim', [PublicLandingController::class, 'search'])->middleware('throttle:20,1')->name('public.search');
Route::get('/cek-denda', fn () => redirect()->route('home'));
Route::post('/cek-denda', [PublicLandingController::class, 'checkFine'])->middleware('throttle:10,1')->name('public.fine.check');
Route::post('/sinkron-pembayaran-online', [PublicLandingController::class, 'syncOnlinePayment'])->middleware('throttle:6,1')->name('public.payment.sync');
Route::post('/reset-pencarian', [PublicLandingController::class, 'clearLookup'])->middleware('throttle:10,1')->name('public.lookup.clear');
Route::get('/surat/{id}/download', [PublicLandingController::class, 'downloadSurat'])->middleware(['signed', 'throttle:20,1'])->name('public.surat.download');
Route::post('/surat/generate', [PublicLandingController::class, 'generateSurat'])->middleware('throttle:5,1')->name('public.surat.generate');
Route::get('/v/{id}/{code}', [PublicLandingController::class, 'verifySurat'])->middleware('throttle:30,1')->name('public.surat.verify');

Route::get('/login', function () {
    if (auth()->check()) {
        return redirect()->route('admin.dashboard.index');
    }

    return view('home');
})->name('login');

// Rute untuk otentikasi Keycloak
Route::get('/auth/redirect', [KeycloakController::class, 'redirect'])->name('auth.redirect');
Route::get('/auth/callback', [KeycloakController::class, 'callback']);
Route::get('/logout', [KeycloakController::class, 'logout'])->name('logout');




// Grup rute untuk Admin panel
// Semua rute di dalam grup ini akan memiliki prefix /admin dan memerlukan autentikasi
Route::middleware(['auth', 'admin.role:superadmin,admin'])->prefix('admin')->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard.index');

    // Profil mahasiswa Sevima (akses langsung, tanpa menu sidebar).
    Route::get('/profile/cek', [App\Http\Controllers\Admin\ProfileController::class, 'check'])->name('admin.profile.check');
    Route::post('/profile/cek', [App\Http\Controllers\Admin\ProfileController::class, 'lookup'])->name('admin.profile.lookup');
    Route::get('/profile/{nim}', [App\Http\Controllers\Admin\ProfileController::class, 'show'])
        ->where('nim', '[A-Za-z0-9]+')
        ->name('admin.profile.show');

    // Daftar Pinjam / Denda 
    Route::get('/daftar-denda', [DaftarPinjamController::class, 'index'])->name('admin.daftar_denda.index');
    Route::get('/daftar-denda-detail/{loan_id}', [DaftarPinjamController::class, 'show'])->name('admin.daftar_denda.detail');
    
    // Laporan
    Route::get('/laporan', [LaporanController::class, 'index'])->name('admin.laporan.index');
    Route::get('/laporan/detail/{id}', [LaporanController::class, 'show'])->name('admin.laporan.show');
    Route::get('/laporan-pendapatan', [LaporanController::class, 'showRevenueReport'])
         ->name('admin.laporan.pendapatan');
    Route::get('/laporan-pendapatan/export', [LaporanController::class, 'exportMonthlyRevenue'])
         ->name('admin.laporan.pendapatan.export');
          Route::get('/laporan/detail/{id}/export', [LaporanController::class, 'exportExcel'])
           ->name('admin.laporan.export');

    Route::get('/riwayat-update-loan', [LoanReturnLogController::class, 'index'])
        ->name('admin.loan-return-logs.index');

    // Daftar Admin dan Settings hanya untuk superadmin.
    Route::middleware('admin.role:superadmin')->group(function () {
        Route::get('/daftar-admin', [PenggunaController::class, 'index'])->name('admin.pengguna.index');
        Route::post('/daftar-admin', [PenggunaController::class, 'store'])->name('admin.pengguna.store');
        Route::patch('/daftar-admin/{adminAccess}', [PenggunaController::class, 'update'])->name('admin.pengguna.update');
        Route::patch('/daftar-admin/{adminAccess}/toggle', [PenggunaController::class, 'toggle'])->name('admin.pengguna.toggle');
        Route::delete('/daftar-admin/{adminAccess}', [PenggunaController::class, 'destroy'])->name('admin.pengguna.destroy');
        Route::get('/daftar-admin/{user}/log', [PenggunaController::class, 'showLog'])->name('admin.pengguna.log');

        Route::get('/settings', [SettingController::class, 'index'])->name('admin.settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('admin.settings.update');
    });

     //status 
    Route::get('/status', action: [StatusController::class, 'index'])->name('admin.status.index');
    Route::post('/status/{id}/sync', [StatusController::class, 'sync'])->name('admin.status.sync');
    Route::post('/status/sync-all', [StatusController::class, 'syncAll'])->name('admin.status.sync-all');
    Route::post('/status/bulk-export', [StatusController::class, 'bulkExportZip'])->name('admin.status.bulk-export');
   

     Route::get('/status/export/{status}', [StatusController::class, 'downloadInvoice'])
     ->name('admin.status.export');


    // --- Panduan & Utilitas ---
    Route::get('/panduan', [PanduanController::class, 'index'])
         ->name('admin.panduan.index');
    
    Route::post('/panduan/backup', [PanduanController::class, 'backupDatabase'])
         ->name('admin.panduan.backup');

//surat


         


    
    // --- RUTE CHECKOUT ---
        
    // Langkah 1: Menerima ID dari halaman index
    Route::post('/checkout/select', [CheckoutController::class, 'selectForCheckout'])
         ->name('admin.checkout.select');

    // Langkah 2: Menampilkan halaman edit/diskon (payment.blade.php)
    Route::get('/checkout/detail', [CheckoutController::class, 'showCheckout'])
         ->name('admin.checkout.detail');

    // Langkah 3: Menerima data yg sudah diedit, simpan ke session, lalu redirect ke confirm halaman
    Route::post('/checkout/review', [CheckoutController::class, 'reviewCheckout'])
         ->name('admin.checkout.review');

    // Langkah 4: Menampilkan halaman final (confirm.blade.php)
    Route::get('/checkout/confirm', [CheckoutController::class, 'showConfirmation'])
         ->name('admin.checkout.confirm');

    // Langkah 5: Memproses pembayaran FINAL dari halaman struk
    Route::post('/checkout/process', [CheckoutController::class, 'processCheckout'])
         ->name('admin.checkout.process');



         // Halaman struk sukses (untuk pembayaran OFFLINE)
   // BARU:
    Route::get('/checkout/success', function () {
        // Ambil objek Laporan dari session
        $laporan = session('laporan'); 
        
        // Jika session tidak ada (misal di-refresh), redirect ke daftar laporan
        if (!$laporan) {
            return redirect()->route('admin.laporan.index');
        }

        return view('admin.daftar_denda.success', [
            'laporan' => $laporan
        ]);
    })->name('admin.checkout.success');



    // Halaman struk "processing" (untuk pembayaran ONLINE, redirect ke status)
    Route::get('/checkout/processing', function () {
        
        // 1. Ambil data dari session
        $data = session('processing_data'); 

        // 2. Jika tidak ada data (misal admin refresh halaman), 
        //    langsung redirect ke status
        if (!$data) {
            return redirect()->route('admin.status.index');
        }
        
        // 3. Hitung total final untuk ditampilkan
        $totalDendaFinal = 0;
        if (isset($data['items'])) {
            foreach ($data['items'] as $item) {
                $totalDendaFinal += $item['denda_final'];
            }
        }

        // 4. Kirim data ke view
        return view('admin.daftar_denda.processing', [
            'data' => $data,
            'totalDendaFinal' => $totalDendaFinal
        ]);
        
    })->name('admin.checkout.processing');



    // Modul Cetak Surat
Route::prefix('/surat')->name('admin.surat.')->group(function () {
    Route::get('/', [App\Http\Controllers\Admin\SuratBebasPustakaController::class, 'index'])->name('index'); // Daftar Surat
    Route::get('/create', [App\Http\Controllers\Admin\SuratBebasPustakaController::class, 'create'])->name('create'); // Form Cari
    Route::post('/search', [App\Http\Controllers\Admin\SuratBebasPustakaController::class, 'search'])->name('search'); // Hit Sevima
    Route::post('/check', [App\Http\Controllers\Admin\SuratBebasPustakaController::class, 'checkStatus'])->name('check'); // Hit Loan
    Route::post('/store', [App\Http\Controllers\Admin\SuratBebasPustakaController::class, 'store'])->name('store'); // Simpan DB
    Route::patch('/{id}/nomor', [App\Http\Controllers\Admin\SuratBebasPustakaController::class, 'updateNomor'])->name('nomor.update');
    Route::get('/{id}/download', [App\Http\Controllers\Admin\SuratBebasPustakaController::class, 'download'])->name('download');
    Route::delete('/{surat}', [App\Http\Controllers\Admin\SuratBebasPustakaController::class, 'destroy'])->name('destroy');
});

});
