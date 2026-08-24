<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 1. TAMBAHKAN IMPORT UNTUK 'HasOne'
use Illuminate\Database\Eloquent\Relations\HasOne;

class LaporanPembayaran extends Model
{
    use HasFactory;
    
    /**
     * Nama tabel (sudah benar).
     */
    protected $table = 'laporan_pembayaran'; 

    /**
     * Atribut yang dapat diisi.
     */
    protected $fillable = [
        'member_id',
        'member_name',
        'metode_pembayaran',
        'status_pembayaran',
        'invoice_id',
        'total_denda_asli',
        'total_diskon',
        'total_denda_final',
    ];

    /**
     * Relasi "Induk ke Anak" (Items).
     * (Kode ini sudah benar)
     */
    public function items(): HasMany
    {
        return $this->hasMany(LaporanItem::class);
    }

   
    public function adminLog(): HasOne
    {
        return $this->hasOne(AdminLog::class, 'target_id');
    }

    public function status(): HasOne
    {
        return $this->hasOne(Status::class);
    }
}
