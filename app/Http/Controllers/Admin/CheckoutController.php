<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LoanService;
use Illuminate\Http\Request; 
use App\Http\Requests\Admin\CheckoutRequest; 

// Import Actions
use App\Actions\Checkout\CreateLaporanAction;
use App\Actions\Checkout\ProcessOfflinePaymentAction;
use App\Actions\Checkout\ProcessOnlinePaymentAction;

class CheckoutController extends Controller
{
    protected $loanService;
    
    // Deklarasikan properti untuk Action
    protected $createLaporanAction;
    protected $processOfflineAction;
    protected $processOnlineAction;

    // INJECT SEMUA ACTION DAN SERVICE DI CONSTRUCTOR
    public function __construct(
        LoanService $loanService,
        CreateLaporanAction $createLaporanAction,
        ProcessOfflinePaymentAction $processOfflineAction,
        ProcessOnlinePaymentAction $processOnlineAction
    ) {
        $this->loanService = $loanService;
        $this->createLaporanAction = $createLaporanAction;
        $this->processOfflineAction = $processOfflineAction;
        $this->processOnlineAction = $processOnlineAction;
    }

    /**
     * LANGKAH 1: Menerima ID (Tidak Berubah)
     */
    public function selectForCheckout(Request $request)
    {
        $request->validate([
            'selected_loans'   => 'required|array|min:1',
            'selected_loans.*' => 'string',
        ], [
            'selected_loans.required' => 'Anda harus memilih setidaknya satu item untuk dibayar.'
        ]);

        session()->forget('final_checkout_data');
        session()->forget('checkout_full_data'); // Bersihkan session API
        session(['checkout_loan_ids' => $request->input('selected_loans')]);
        
        return redirect()->route('admin.checkout.detail');
    }

    /**
     * LANGKAH 2: Menampilkan halaman edit & Hitung Denda
     */
    public function showCheckout()
    {
        $checkoutItems = [];
        $totalDenda = 0;
        $peminjam = null;

        // SKENARIO A: Jika sudah ada data final (habis edit diskon/kembali dari review)
        if (session()->has('final_checkout_data')) {
            $finalData = session('final_checkout_data');
            $peminjam = [
                'member_name' => $finalData['peminjam_member_name'],
                'member_id' => $finalData['peminjam_member_id']
            ];
            foreach ($finalData['items'] as $loan_id => $finalItem) {
                $checkoutItems[] = [
                    'loan_id'       => $loan_id,
                    'title'         => $finalItem['judul'],
                    'item_code'     => $finalItem['item_code'],
                    'keterlambatan' => $finalItem['keterlambatan'],
                    'keterangan'    => $finalItem['keterangan'] ?? '',
                    'denda'         => $finalItem['denda_final'],
                ];
                $totalDenda += $finalItem['denda_final'];
            }
        } 
        // SKENARIO B: Baru masuk dari halaman daftar denda (Hitung Awal)
        else if (session()->has('checkout_loan_ids')) {
            // PRE-CHECK: Test koneksi API Loan
            \Log::info("🔍 Pre-checking Loan API connection for checkout");
            $connectionTest = $this->loanService->testConnection();
            
            if (!$connectionTest['success']) {
                \Log::error("❌ CHECKOUT ABORTED: API Connection Failed");
                \Log::error("Error Type: {$connectionTest['type']} | Error: {$connectionTest['error']}");
                
                // Clear sessions
                session()->forget('checkout_loan_ids');
                session()->forget('final_checkout_data');
                session()->forget('checkout_full_data');
                
                $errorType = $connectionTest['type'];
                
                if ($errorType === 'auth') {
                    return redirect()->route('admin.daftar_denda.index')
                        ->with('error', "❌ Checkout gagal! 🔑 " . $connectionTest['error'] . 
                            " Hubungi administrator untuk memeriksa konfigurasi API Token.");
                } elseif ($errorType === 'connection') {
                    return redirect()->route('admin.daftar_denda.index')
                        ->with('error', "❌ Checkout gagal! 🌐 " . $connectionTest['error'] . 
                            " Periksa koneksi internet atau jaringan Anda.");
                } elseif ($errorType === 'server') {
                    return redirect()->route('admin.daftar_denda.index')
                        ->with('error', "❌ Checkout gagal! ⚠️ " . $connectionTest['error'] . 
                            " Silakan coba beberapa saat lagi.");
                } else {
                    return redirect()->route('admin.daftar_denda.index')
                        ->with('error', "❌ Checkout gagal! " . $connectionTest['error']);
                }
            }
            
            \Log::info("✅ Loan API connection OK, proceeding with checkout");

            try {
                $selectedLoanIds = session('checkout_loan_ids');
                $fullDataFromApi = []; 

                foreach ($selectedLoanIds as $loan_id) {
                    try {
                        $item = $this->loanService->getLoanById($loan_id);
                        if ($item) {
                            $checkoutItems[] = $item;
                            $fullDataFromApi[] = $item;
                            $totalDenda += (int) ($item['denda'] ?? 0);
                        } else {
                            \Log::warning("Loan ID {$loan_id} not found, skipping");
                        }
                    } catch (\Exception $e) {
                        \Log::error("Error fetching loan_id {$loan_id}: " . $e->getMessage());
                        // Continue dengan item lain, jangan break entire checkout
                        continue;
                    }
                }
                
                if (empty($checkoutItems)) {
                    session()->forget('checkout_loan_ids');
                    session()->forget('final_checkout_data');
                    session()->forget('checkout_full_data');
                    
                    return redirect()->route('admin.daftar_denda.index')
                        ->with('error', '❌ Tidak ada item valid yang dapat diproses. Silakan pilih kembali.');
                }

                $memberIds = array_values(array_unique(array_map(
                    fn ($item) => (string) ($item['member_id'] ?? ''),
                    $checkoutItems
                )));

                if (count($memberIds) !== 1 || $memberIds[0] === '') {
                    session()->forget('checkout_loan_ids');
                    session()->forget('final_checkout_data');
                    session()->forget('checkout_full_data');

                    return redirect()->route('admin.daftar_denda.index')
                        ->with('error', '❌ Checkout hanya bisa memproses item dari satu NIM yang sama. Silakan pilih ulang.');
                }
                
                if (!empty($checkoutItems)) {
                    $peminjam = $checkoutItems[0];
                }
                session(['checkout_full_data' => $fullDataFromApi]);
                
            } catch (\Exception $e) {
                \Log::error("Error in showCheckout: " . $e->getMessage());
                \Log::error($e->getTraceAsString());
                
                session()->forget('checkout_loan_ids');
                session()->forget('final_checkout_data');
                session()->forget('checkout_full_data');
                
                return redirect()->route('admin.daftar_denda.index')
                    ->with('error', '❌ Terjadi kesalahan saat memuat checkout. Silakan coba lagi.');
            }
        } 
        else {
            return redirect()->route('admin.daftar_denda.index');
        }

        if (empty($checkoutItems)) {
            session()->forget('checkout_loan_ids');
            session()->forget('final_checkout_data');
            session()->forget('checkout_full_data');
            return redirect()->route('admin.daftar_denda.index')
                             ->with('error', 'Sesi checkout tidak valid.');
        }

        return view('admin.daftar_denda.payment', [
            'checkoutItems' => $checkoutItems,
            'totalDenda'    => $totalDenda,
            'peminjam'      => $peminjam
        ]);
    }


    /**
     * LANGKAH 3: Menerima data editan (Tidak Berubah)
     */
    public function reviewCheckout(CheckoutRequest $request)
    {
        $finalData = $request->validated();
        session(['final_checkout_data' => $finalData]);
        return redirect()->route('admin.checkout.confirm');
    }

    /**
     * LANGKAH 4: Menampilkan halaman struk final (Tidak Berubah)
     */
    public function showConfirmation()
    {
        $finalData = session('final_checkout_data');
        if (empty($finalData)) {
            return redirect()->route('admin.daftar_denda.index')
                             ->with('error', 'Sesi checkout tidak ditemukan. Silakan ulangi.');
        }
        $totalDendaFinal = 0;
        foreach ($finalData['items'] as $item) {
            $totalDendaFinal += $item['denda_final'];
        }
        return view('admin.daftar_denda.confirm', [
            'data'             => $finalData,
            'totalDendaFinal' => $totalDendaFinal
        ]);
    }

    /**
     * LANGKAH 5: Memproses pembayaran FINAL
     */
    public function processCheckout(Request $request)
    {
        $paymentMethod = $request->input('payment_method');
        
        $finalData   = session('final_checkout_data');
        $fullApiData = session('checkout_full_data');

        if (empty($finalData) || empty($fullApiData) || !$paymentMethod) {
            return redirect()->route('admin.daftar_denda.index')
                             ->with('error', 'Sesi pembayaran tidak lengkap atau metode tidak dipilih.');
        }

        try {
            // --- 1. BUAT LAPORAN (LOGIKA BERSAMA) ---
            // Panggil Action pertama - bisa throw exception jika duplicate
            $laporan = $this->createLaporanAction->handle($fullApiData, $finalData, $paymentMethod);
            
            // BERSIHKAN SEMUA SESSION CHECKOUT - setelah laporan berhasil dibuat
            session()->forget('final_checkout_data');
            session()->forget('checkout_full_data');
            session()->forget('checkout_loan_ids');

            // --- 2. PECAH ALUR (LOGIKA TERPISAH) ---
            if ($paymentMethod == 'offline') {
                
                // Panggil Action Offline
                $isCompleted = $this->processOfflineAction->handle($laporan);

                if (!$isCompleted) {
                    return redirect()->route('admin.daftar_denda.index')
                        ->with('error', 'Pembayaran dibatalkan karena update Loan API gagal. Data denda tetap tersedia untuk diproses ulang. Cek Riwayat Update Loan untuk detail.');
                }

               return redirect()->route('admin.checkout.success')
                                 ->with('laporan', $laporan);

            } 
            else if ($paymentMethod == 'online') {
                
                // Panggil Action Online
                $this->processOnlineAction->handle($laporan, $finalData);

                return redirect()->route('admin.checkout.processing')
                                 ->with('processing_data', $finalData);
            }

            return redirect()->route('admin.daftar_denda.index')
                             ->with('error', 'Metode pembayaran tidak dikenal.');
                             
        } catch (\Exception $e) {
            \Log::error("Error in processCheckout: " . $e->getMessage());
            \Log::error($e->getTraceAsString());
            
            // Jangan clear session agar user bisa kembali dan coba lagi
            return redirect()->route('admin.checkout.confirm')
                             ->with('error', $e->getMessage());
        }
    }
}
