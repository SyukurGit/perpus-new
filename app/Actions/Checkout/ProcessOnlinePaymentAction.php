<?php

namespace App\Actions\Checkout;

use App\Models\LaporanPembayaran;
use App\Models\Status;
use App\Models\AdminLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProcessOnlinePaymentAction
{
    public function handle(LaporanPembayaran $laporan)
    {
        DB::transaction(function () use ($laporan) {
            // 1. Ambil Kode Periode dari tabel settings (Key: kode_periode)
            $kodePeriode = Setting::where('key', 'kode_periode')->value('value');

            // 2. Buat status PENDING BARU di tabel statuses (Tidak menimpa yang lama)
            Status::create([
                'laporan_pembayaran_id' => $laporan->id,
                'member_id'   => $laporan->member_id,
                'member_name' => $laporan->member_name,
                'status'      => 'pending',
                'id_periode'  => $kodePeriode, // Menyimpan 20251
                'total_denda' => $laporan->total_denda_final,
            ]);

            // C. --- UPDATE: GANTI LOG LAMA DENGAN LOG BARU ---
            \App\Services\LogActivity::record(
                'PAYMENT',
                'ONLINE', // Action type spesifik
                "Membuat pembayaran Online Rp " . number_format($laporan->total_denda_final) . " dari NIM: {$laporan->member_id}",
                $laporan->id,
                [
                    'total' => $laporan->total_denda_final,
                    'metode' => 'online'
                ]
            );
        });
    }
}
