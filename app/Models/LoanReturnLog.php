<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanReturnLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'laporan_pembayaran_id',
        'laporan_item_id',
        'loan_id',
        'member_id',
        'member_name',
        'item_code',
        'title',
        'payment_method',
        'source',
        'success',
        'http_status',
        'request_payload',
        'response_body',
        'error_message',
        'attempted_by',
    ];

    protected $casts = [
        'success' => 'boolean',
        'request_payload' => 'array',
    ];

    public function laporanPembayaran(): BelongsTo
    {
        return $this->belongsTo(LaporanPembayaran::class);
    }

    public function laporanItem(): BelongsTo
    {
        return $this->belongsTo(LaporanItem::class);
    }
}
