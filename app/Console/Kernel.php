<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Nightly hash-free backup (keeps newest 7).
        $schedule->command('db:backup')->dailyAt('02:00');

        // Daily subscription housekeeping: trial-ending / past-due /
        // suspended events into the activity log for master admin.
        $schedule->command('subscriptions:check')->dailyAt('08:00');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
