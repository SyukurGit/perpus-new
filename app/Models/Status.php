<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Status extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang harus digunakan oleh model ini.
     */
    protected $table = 'status'; // <-- Ini sudah BENAR

    /**
     * Atribut yang dapat diisi secara massal.
     */
    protected $fillable = [
        'laporan_pembayaran_id',
        'member_id',
        'member_name',
        'status',
        'id_periode',
        'total_denda',
    ];

    public function laporanPembayaran(): BelongsTo
    {
        return $this->belongsTo(LaporanPembayaran::class);
    }

    public function resolvePendingLaporanPembayaran(): ?LaporanPembayaran
    {
        if ($this->laporanPembayaran) {
            return $this->laporanPembayaran;
        }

        return LaporanPembayaran::where('member_id', $this->member_id)
            ->where('metode_pembayaran', 'online')
            ->where(function ($query) {
                $query->where('status_pembayaran', 'pending')
                    ->orWhereRaw('LOWER(status_pembayaran) = ?', ['pending'])
                    ->orWhere('status_pembayaran', 'loan_update_failed')
                    ->orWhereRaw('LOWER(status_pembayaran) = ?', ['loan_update_failed']);
            })
            ->where('total_denda_final', (int) $this->total_denda)
            ->latest()
            ->first();
    }
}
