<?php

use App\Services\AlertesRetard;
use App\Services\DatabaseBackup;
use App\Support\AlertesSettings;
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

Artisan::command('factures:alertes-retard', function (AlertesRetard $alertes) {
    $resultat = $alertes->envoyer();
    if ($resultat['total'] === 0) {
        $this->info('Aucune facture en retard : pas d\'e-mail envoye.');
    } elseif ($resultat['envoyes'] === 0) {
        $this->warn($resultat['total'].' facture(s) en retard, mais aucun destinataire actif n\'est choisi.');
    } else {
        $this->info($resultat['total'].' facture(s) en retard : e-mail envoye a '.$resultat['envoyes'].' destinataire(s).');
    }
})->purpose('E-mail the list of invoices stuck too long at the same step');

// L heure et les jours sont dans Administration > Parametres > Alertes : verifies chaque minute.
Schedule::command('factures:alertes-retard')->everyMinute()->when(fn () => AlertesSettings::doitEnvoyerMaintenant())->withoutOverlapping();
