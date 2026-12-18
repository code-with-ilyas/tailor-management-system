<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseBackupCommand extends Command
{
    protected $signature = 'db:backup';
    protected $description = 'Create a JSON snapshot backup of all Tailor Management System tables in storage/app/backups';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $tables = [
            'tenants', 'branches', 'site_settings', 'shop_settings',
            'users', 'customers', 'designs', 'measurements',
            'orders', 'order_items', 'order_status_logs', 'payments',
            'staff_attendances', 'staff_payouts', 'suppliers',
            'inventory_items', 'stock_transactions', 'expenses',
            'cash_closings', 'online_bookings', 'notification_logs',
        ];

        $snapshot = [
            'created_at' => now()->toIso8601String(),
            'tables' => [],
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $snapshot['tables'][$table] = DB::table($table)->get()->toArray();
            }
        }

        $filename = $dir . DIRECTORY_SEPARATOR . 'backup-' . now()->format('Y-m-d_His') . '.json';
        file_put_contents($filename, json_encode($snapshot, JSON_PRETTY_PRINT));

        $this->info('Backup saved: ' . $filename);

        return self::SUCCESS;
    }
}
