<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * JSON snapshot backups with restore.
 *
 * Security: snapshots NEVER contain password hashes or remember tokens —
 * credential columns are blanked on export. After a restore, admin
 * accounts get their password from the ADMIN_PASSWORD /
 * MASTER_ADMIN_PASSWORD env values when present, otherwise a random
 * unusable password (reset via seeder / forgot-password). Backups live in
 * storage/app/backups (outside the public web root) and only the newest
 * 7 are kept.
 */
class BackupService
{
    public const RETENTION = 7;

    /** Tables in FK-safe insert order (parents first). */
    public static function tables(): array
    {
        return [
            'plans', 'tenants', 'branches', 'site_settings', 'shop_settings',
            'users', 'customers', 'suppliers', 'designs', 'measurements',
            'inventory_items', 'orders', 'order_items', 'order_status_logs',
            'payments', 'stock_transactions', 'staff_attendances',
            'staff_payouts', 'expenses', 'cash_closings', 'online_bookings',
            'notification_logs', 'activity_logs',
        ];
    }

    public static function directory(): string
    {
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /** Create a snapshot; returns the filename. */
    public static function create(): string
    {
        $snapshot = [
            'created_at' => now()->toIso8601String(),
            'app' => 'tailor-management-system',
            'credentials_excluded' => true,
            'tables' => [],
        ];

        foreach (self::tables() as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            $rows = DB::table($table)->get()->map(function ($row) use ($table) {
                $row = (array) $row;
                if ($table === 'users') {
                    // Never export credential material.
                    $row['password'] = null;
                    $row['remember_token'] = null;
                }

                return $row;
            })->all();
            $snapshot['tables'][$table] = $rows;
        }

        $filename = 'backup-' . now()->format('Y-m-d_His') . '.json';
        file_put_contents(self::directory() . DIRECTORY_SEPARATOR . $filename, json_encode($snapshot, JSON_PRETTY_PRINT));

        self::prune();

        return $filename;
    }

    /** Keep only the newest RETENTION backups. */
    public static function prune(): void
    {
        $files = glob(self::directory() . DIRECTORY_SEPARATOR . 'backup-*.json') ?: [];
        rsort($files);
        foreach (array_slice($files, self::RETENTION) as $old) {
            @unlink($old);
        }
    }

    /** @return array<int, object{name:string,size_kb:float,modified:string,path:string}> */
    public static function list(): array
    {
        $files = glob(self::directory() . DIRECTORY_SEPARATOR . 'backup-*.json') ?: [];
        rsort($files);

        return array_map(fn ($file) => (object) [
            'name' => basename($file),
            'size_kb' => round(filesize($file) / 1024, 1),
            'modified' => date('d M Y, h:i A', filemtime($file)),
            'path' => $file,
        ], $files);
    }

    public static function pathFor(string $filename): ?string
    {
        $path = self::directory() . DIRECTORY_SEPARATOR . basename($filename);

        return file_exists($path) ? $path : null;
    }

    /**
     * Restore a snapshot. Destructive: replaces current table contents.
     * Returns per-table row counts.
     */
    public static function restore(string $filename): array
    {
        $path = self::pathFor($filename);
        if (!$path) {
            throw new \RuntimeException("Backup file not found: {$filename}");
        }

        $snapshot = json_decode(file_get_contents($path), true);
        if (!is_array($snapshot) || empty($snapshot['tables']) || !is_array($snapshot['tables'])) {
            throw new \RuntimeException('Invalid backup file format.');
        }

        $counts = [];
        $driver = DB::getDriverName();

        DB::transaction(function () use ($snapshot, $driver, &$counts) {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
            } elseif ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys=OFF');
            }

            try {
                // Delete children first, insert parents first.
                foreach (array_reverse(self::tables()) as $table) {
                    if (Schema::hasTable($table) && array_key_exists($table, $snapshot['tables'])) {
                        DB::table($table)->delete();
                    }
                }

                foreach (self::tables() as $table) {
                    if (!Schema::hasTable($table) || !isset($snapshot['tables'][$table])) {
                        continue;
                    }
                    $columns = Schema::getColumnListing($table);
                    $rows = [];
                    foreach ($snapshot['tables'][$table] as $row) {
                        $row = array_intersect_key((array) $row, array_flip($columns));
                        if ($table === 'users') {
                            $row['password'] = self::restoredPassword($row);
                            $row['remember_token'] = null;
                        }
                        $rows[] = $row;
                    }
                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                    $counts[$table] = count($rows);
                }
            } finally {
                if ($driver === 'mysql') {
                    DB::statement('SET FOREIGN_KEY_CHECKS=1');
                } elseif ($driver === 'sqlite') {
                    DB::statement('PRAGMA foreign_keys=ON');
                }
            }
        });

        return $counts;
    }

    /** Admin passwords come back from env; everyone else gets a random one. */
    protected static function restoredPassword(array $userRow): string
    {
        $role = $userRow['role'] ?? null;
        if ($role === 'master_admin' && env('MASTER_ADMIN_PASSWORD')) {
            return Hash::make(env('MASTER_ADMIN_PASSWORD'));
        }
        if ($role === 'admin' && env('ADMIN_PASSWORD')) {
            return Hash::make(env('ADMIN_PASSWORD'));
        }

        return Hash::make(Str::random(40));
    }

    /**
     * Business-data export without any credentials (safe to share with an
     * accountant): users are reduced to name/role, no passwords/tokens.
     */
    public static function safeExport(): array
    {
        $export = [
            'exported_at' => now()->toIso8601String(),
            'note' => 'Safe business export — contains no passwords or tokens.',
            'tables' => [],
        ];

        foreach (self::tables() as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            if ($table === 'users') {
                $export['tables']['users'] = DB::table('users')
                    ->select(['id', 'tenant_id', 'branch_id', 'name', 'email', 'phone', 'role', 'is_active'])
                    ->get()->map(fn ($r) => (array) $r)->all();
                continue;
            }
            $export['tables'][$table] = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
        }

        return $export;
    }
}
