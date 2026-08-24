<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuratBebasPustaka extends Model
{
    use HasFactory;

    protected $table = 'surat_bebas_pustaka';

    protected $fillable = [
        'nomor_surat',
        'nomor_b',
        'nomor_surat_assigned_at',
        'nomor_surat_assigned_by',
        'urutan',
        'nim',
        'nama',
        'prodi',
        'no_anggota',
        'alamat',
        'admin_pencetak'
    ];

    protected $casts = [
        'nomor_surat_assigned_at' => 'datetime',
    ];

    public function verificationCode(): string
    {
        return substr(hash_hmac('sha256', $this->id . '|' . $this->nim, config('app.key')), 0, 12);
    }

    public function verificationUrl(): string
    {
        return route('public.surat.verify', [
            'id' => $this->id,
            'code' => $this->verificationCode(),
        ]);
    }
}
