<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminLog extends Model
{
    use HasFactory;

    protected $table = 'admin_logs';

    // Tambahkan field baru ke fillable
    protected $fillable = [
        'admin_id',
        'module',       // 'PAYMENT', 'SURAT', 'SETTING'
        'action',       // 'CREATE', 'UPDATE', 'PRINT'
        'description',  // Teks deskripsi
        'target_id',    // ID objek terkait
        'data',         // JSON data tambahan
        // Field legacy (opsional, jika ingin tetap support data lama)
        'laporan_pembayaran_id', 
        'action_type',
    ];

    protected $casts = [
        'data' => 'array', // Otomatis convert JSON ke Array
    ];

    // Relasi ke Admin
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}