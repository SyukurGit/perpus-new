<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SuratBebasPustaka;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class PanduanController extends Controller
{
    public function index()
    {
        $systemInfo = [
            'laravel_version' => app()->version(),
            'php_version'     => phpversion(),
            'db_size'         => $this->getDatabaseSize(),
            'server_time'     => now()->format('d M Y H:i'),
            'current_user'    => Auth::user()->name ?? 'Admin',
            'total_surat'     => SuratBebasPustaka::count(),
            'total_settings'  => Setting::count(),
        ];

        return view('admin.panduan.index', compact('systemInfo'));
    }

    /**
     * Proses Backup Database (Penting!)
     */
    public function backupDatabase()
    {
        $filename = "backup-opac-" . date('Y-m-d_H-i-s') . ".sql";
        $filepath = storage_path("app/{$filename}");

        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');
        $database = config('database.connections.mysql.database');
        $host     = config('database.connections.mysql.host');

        $configContent = "[client]\nuser={$username}\npassword={$password}\nhost={$host}\n";
        $configPath = storage_path('app/mysql_backup.cnf');

        try {
            file_put_contents($configPath, $configContent, LOCK_EX);
            chmod($configPath, 0600);

            $command = "mysqldump --defaults-extra-file={$configPath} {$database} > {$filepath}";

            $process = \Symfony\Component\Process\Process::fromShellCommandline($command);
            $process->setTimeout(120);
            $process->run();

            @unlink($configPath);

            if (!$process->isSuccessful()) {
                throw new \Exception($process->getErrorOutput());
            }

            \App\Services\LogActivity::record(
                'SYSTEM',
                'BACKUP',
                "Melakukan backup database manual.",
                null
            );

            return response()->download($filepath)->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            @unlink($configPath);
            @unlink($filepath);

            Log::error("Backup Error: " . $e->getMessage());
            return back()->with('error', 'Gagal backup. Pastikan `mysqldump` terinstall di server.');
        }
    }

    /**
     * Helper: Hitung Ukuran Database
     */
    private function getDatabaseSize()
    {
        try {
            $dbName = config('database.connections.mysql.database');
            $size = DB::select("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.TABLES WHERE table_schema = ?", [$dbName]);
            return ($size[0]->size_mb ?? 0) . ' MB';
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }
}