<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\BackupService;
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

        $backups = BackupService::list();

        return view('admin.security', compact('logs', 'backups'));
    }

    public function createBackup()
    {
        Artisan::call('db:backup');
        ActivityLog::record('backup', 'security', 'Manual database snapshot backup created.');

        return back()->with('success', 'Backup created (newest 7 kept, password hashes excluded).');
    }

    public function downloadBackup(string $filename)
    {
        $safe = basename($filename);
        $path = BackupService::pathFor($safe);
        abort_unless($path, 404);

        ActivityLog::record('download_backup', 'security', "Downloaded backup file: {$safe}");

        return response()->download($path);
    }

    public function restoreBackup(Request $request, string $filename)
    {
        $request->validate([
            'confirm_restore' => 'accepted',
        ], [
            'confirm_restore.accepted' => 'Please tick the confirmation box to restore. Restore replaces all current data.',
        ]);

        try {
            $counts = BackupService::restore(basename($filename));
        } catch (\Throwable $e) {
            return back()->with('error', 'Restore failed: ' . $e->getMessage());
        }

        ActivityLog::record('restore', 'security', "Restored backup {$filename} (" . array_sum($counts) . ' rows).');

        return back()->with('success', "Backup {$filename} restored. Admin passwords now come from .env; other users must reset their password.");
    }

    /** Business-data export with zero credential material. */
    public function downloadSafeExport()
    {
        $export = BackupService::safeExport();
        ActivityLog::record('export', 'security', 'Safe business export downloaded.');

        return response()->streamDownload(function () use ($export) {
            echo json_encode($export, JSON_PRETTY_PRINT);
        }, 'safe-export-' . now()->format('Y-m-d_His') . '.json', ['Content-Type' => 'application/json']);
    }
}
