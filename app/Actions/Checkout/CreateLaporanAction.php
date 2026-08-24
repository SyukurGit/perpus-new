<?php

namespace App\Actions\Checkout;

use App\Models\LaporanPembayaran;
use App\Models\LaporanItem;
use Illuminate\Support\Carbon;

class CreateLaporanAction
{
    /**
     * Menggabungkan data asli & final, lalu membuat laporan di database.
     *
     * @param array $fullApiData Data lengkap dari API (session 'checkout_full_data')
     * @param array $finalData Data editan dari admin (session 'final_checkout_data')
     * @param string $paymentMethod 'offline' atau 'online'
     * @return LaporanPembayaran Model laporan yang baru dibuat
     */
    public function handle(array $fullApiData, array $finalData, string $paymentMethod): LaporanPembayaran
    {
        $totalDendaAsli = 0;
        $totalDendaFinal = 0;
        $expectedMemberId = (string) ($finalData['peminjam_member_id'] ?? '');
        
        // --- Hitung total dulu ---
        foreach ($fullApiData as $originalItem) {
            $loan_id = $originalItem['loan_id'];
            if (isset($finalData['items'][$loan_id])) {
                if ((string) ($originalItem['member_id'] ?? '') !== $expectedMemberId) {
                    throw new \InvalidArgumentException('Semua item checkout harus berasal dari NIM yang sama.');
                }

                $finalItem = $finalData['items'][$loan_id];
                
                $dendaAsli = (int) $originalItem['denda'];
                $dendaFinal = (int) $finalItem['denda_final'];

                $totalDendaAsli += $dendaAsli;
                $totalDendaFinal += $dendaFinal;
            }
        }

        // --- BUAT LAPORAN "INDUK" (TANPA JSON) ---
        $laporan = LaporanPembayaran::create([
            'member_id'   => $finalData['peminjam_member_id'],
            'member_name' => $finalData['peminjam_member_name'],
            'metode_pembayaran' => $paymentMethod,
            'status_pembayaran' => 'pending',
            'invoice_id'        => null,
            'total_denda_asli'  => $totalDendaAsli,
            'total_diskon'      => $totalDendaAsli - $totalDendaFinal,
            'total_denda_final' => $totalDendaFinal,
        ]);


        // --- BUAT LAPORAN "ANAK" (DETAIL ITEM) ---
        foreach ($fullApiData as $originalItem) {
            $loan_id = $originalItem['loan_id'];

            if (isset($finalData['items'][$loan_id])) {
                $finalItem = $finalData['items'][$loan_id];
                $dendaAsli = (int) $originalItem['denda'];
                $dendaFinal = (int) $finalItem['denda_final'];

                // Buat satu baris baru di tabel 'laporan_items'
                LaporanItem::create([
                    'laporan_pembayaran_id' => $laporan->id, 
                    'loan_id' => $loan_id,
                    'item_code' => $originalItem['item_code'],
                    'title' => $originalItem['title'],
                    
                   
                    'loan_date' => $this->parseLoanDate($originalItem['loan_date'] ?? null),
                    'due_date' => $this->parseLoanDate($originalItem['due_date'] ?? null),
                    'return_date' => $this->parseLoanDate($originalItem['return_date'] ?? null),
                    
                    'keterlambatan' => (int) $finalItem['keterlambatan'],
                    'denda_asli' => $dendaAsli,
                    'denda_final' => $dendaFinal,
                    'diskon_per_item' => $dendaAsli - $dendaFinal,
                    'keterangan' => $finalItem['keterangan'] ?? ''
                ]);
            }
        }

        return $laporan;
    }

    private function parseLoanDate(?string $date): ?string
    {
        if (!$date) {
            return null;
        }

        $date = trim($date);

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) {
            return Carbon::createFromFormat('d-m-Y', $date, 'Asia/Jakarta')
                ->startOfDay()
                ->toDateTimeString();
        }

        return Carbon::parse($date, 'Asia/Jakarta')->toDateTimeString();
    }
}
