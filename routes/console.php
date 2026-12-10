<?php

use App\Services\DatabaseBackup;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('database:backup', function () {
    try {
        $file = DatabaseBackup::fromConfig()->run();
    } catch (RuntimeException $e) {
        $this->error('La sauvegarde a echoue : '.$e->getMessage());

        return 1;
    }

    $this->info('Sauvegarde creee : '.$file.' ('.round(filesize($file) / 1024 / 1024, 1).' Mo)');
    foreach (DatabaseBackup::fromConfig()->status()['last_run']['warnings'] ?? [] as $warning) {
        $this->warn($warning);
    }
})->purpose('Back up the MySQL database (compressed, checked, rotated and copied to the second folder)');

// Requires the Windows scheduled task that runs "php artisan schedule:run" every minute (see scripts/scheduler.bat).
Schedule::command('database:backup')->dailyAt(config('backup.time'))->timezone(config('backup.timezone'))->withoutOverlapping();
