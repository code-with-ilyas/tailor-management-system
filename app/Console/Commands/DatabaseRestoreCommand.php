<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class DatabaseRestoreCommand extends Command
{
    protected $signature = 'backup:restore {filename : Backup filename in storage/app/backups} {--force : Skip the confirmation prompt}';
    protected $description = 'Restore a JSON snapshot backup (DESTRUCTIVE: replaces current data)';

    public function handle(): int
    {
        $filename = basename($this->argument('filename'));

        if (!BackupService::pathFor($filename)) {
            $this->error("Backup file not found: {$filename}");
            $this->line('Available backups:');
            foreach (BackupService::list() as $backup) {
                $this->line('  - ' . $backup->name);
            }

            return self::FAILURE;
        }

        if (!$this->option('force')) {
            $this->warn('This will REPLACE all current data with the backup contents.');
            $this->warn('Passwords are not stored in backups: admin passwords come from .env (ADMIN_PASSWORD / MASTER_ADMIN_PASSWORD), other users must reset their password.');
            if (!$this->confirm("Restore {$filename} now?")) {
                $this->info('Restore cancelled.');

                return self::SUCCESS;
            }
        }

        try {
            $counts = BackupService::restore($filename);
        } catch (\Throwable $e) {
            $this->error('Restore failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info("Restored {$filename}:");
        foreach ($counts as $table => $count) {
            $this->line("  {$table}: {$count} rows");
        }

        return self::SUCCESS;
    }
}
