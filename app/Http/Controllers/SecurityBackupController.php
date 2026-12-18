<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SecurityBackupController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->filled('module'), fn ($q) => $q->where('module', $request->module))
            ->when($request->filled('search'), fn ($q) => $q->where('description', 'like', '%' . trim($request->search) . '%'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $backupDir = storage_path('app/backups');
        $backups = [];
        if (is_dir($backupDir)) {
            $files = glob($backupDir . DIRECTORY_SEPARATOR . 'backup-*.json') ?: [];
            rsort($files);
            foreach (array_slice($files, 0, 10) as $file) {
                $backups[] = (object) [
                    'name' => basename($file),
                    'size_kb' => round(filesize($file) / 1024, 1),
                    'modified' => date('d M Y, h:i A', filemtime($file)),
                ];
            }
        }

        return view('admin.security', compact('logs', 'backups'));
    }

    public function createBackup()
    {
        Artisan::call('db:backup');
        ActivityLog::record('backup', 'security', 'Manual database snapshot backup created.');

        return back()->with('success', 'Full database snapshot backup created in storage/app/backups!');
    }

    public function downloadBackup(string $filename)
    {
        $safe = basename($filename);
        $path = storage_path('app/backups/' . $safe);
        abort_unless(file_exists($path), 404);

        ActivityLog::record('download_backup', 'security', "Downloaded backup file: {$safe}");

        return response()->download($path);
    }
}
