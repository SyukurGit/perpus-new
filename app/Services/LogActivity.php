<?php

namespace App\Services;

use App\Models\AdminLog;
use Illuminate\Support\Facades\Auth;

class LogActivity
{
    /**
     * Catat aktivitas admin ke database.
     *
     * @param string $module      Nama Modul (PAYMENT, SURAT, SETTING)
     * @param string $action      Jenis Aksi (CREATE, UPDATE, PRINT, DELETE)
     * @param string $description Deskripsi yang mudah dibaca manusia
     * @param int|null $targetId  (Opsional) ID dari objek yang diproses
     * @param array|null $data    (Opsional) Data detail/tambahan
     */
    public static function record($module, $action, $description, $targetId = null, $data = [])
    {
        // Pastikan ada user yang login (Admin)
        if (!Auth::check()) {
            return;
        }

        AdminLog::create([
            'admin_id'    => Auth::id(),
            'module'      => strtoupper($module),
            'action'      => strtoupper($action),
            'description' => $description,
            'target_id'   => $targetId,
            'data'        => $data,
        ]);
    }
}