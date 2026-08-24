<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanItem extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang digunakan.
     * (Laravel otomatis menganggap 'laporan_items')
     */
    protected $table = 'laporan_items';

    /**
     * Atribut yang dapat diisi.
     */
    protected $fillable = [
        'laporan_pembayaran_id',
        'loan_id',
        'item_code',
        'title',
        'loan_date',
        'due_date',
        'return_date',
        'keterlambatan',
        'denda_asli',
        'denda_final',
        'diskon_per_item',
        'keterangan',
    ];

    /**
     * Mendefinisikan relasi "Anak ke Induk".
     * Setiap item Laporan DIMILIKI OLEH satu LaporanPembayaran.
     */
    public function laporanPembayaran(): BelongsTo
    {
        return $this->belongsTo(LaporanPembayaran::class);
    }
}