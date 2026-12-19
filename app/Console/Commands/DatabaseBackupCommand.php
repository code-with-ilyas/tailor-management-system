<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class DatabaseBackupCommand extends Command
{
    protected $signature = 'db:backup';
    protected $description = 'Create a JSON snapshot backup (no password hashes) in storage/app/backups; keeps newest 7';

    public function handle(): int
    {
        $filename = BackupService::create();
        $this->info('Backup saved: ' . $filename);

        return self::SUCCESS;
    }
}
