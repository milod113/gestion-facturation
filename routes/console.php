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

// Retire exactement les donnees creees par Database\Seeders\DemoSeeder (a faire avant l import des vraies factures).
Artisan::command('demo:remplir {--grand : 5 exercices, environ 10 000 factures et 400 fournisseurs}', function () {
    \Database\Seeders\DemoSeeder::$taille = $this->option('grand') ? 'grand' : 'normal';
    ini_set('memory_limit', '1G'); // la version grande prepare environ 10 000 factures et 60 000 etapes en memoire
    $debut = microtime(true);
    $this->call('db:seed', ['--class' => \Database\Seeders\DemoSeeder::class, '--force' => true]);
    $this->line(sprintf('Mémoire maximale : %d Mo.', memory_get_peak_usage(true) / 1048576));
    $this->info(sprintf('Données de démonstration (%s) créées en %.0f s.', \Database\Seeders\DemoSeeder::$taille, microtime(true) - $debut));
})->purpose('Remplit la base avec des données de démonstration réalistes');

Artisan::command('demo:supprimer {--force : ne pas demander de confirmation}', function () {
    $crees = \App\Models\Setting::read(\Database\Seeders\DemoSeeder::SETTING);
    if ($crees === []) {
        $this->info('Aucune donnée de démonstration à supprimer.');

        return 0;
    }
    $resume = collect($crees)->map(fn ($ids, $table) => count($ids).' '.$table)->implode(', ');
    if (! $this->option('force') && ! $this->confirm("Supprimer les données de démonstration ({$resume}) ?")) {
        return 1;
    }

    \Illuminate\Support\Facades\DB::transaction(function () use ($crees) {
        $db = fn (string $table) => \Illuminate\Support\Facades\DB::table($table);
        foreach (['Facture' => 'factures', 'Fournisseur' => 'fournisseurs', 'Marche' => 'marches', 'Bordereau' => 'bordereaux', 'Credit' => 'credits'] as $sujet => $table) {
            foreach (array_chunk($crees[$table] ?? [], 1000) as $ids) {
                $db('activity_logs')->where('subject_type', $sujet)->whereIn('subject_id', $ids)->delete();
            }
        }
        // Ordre : d abord ce qui reference les autres tables (lignes, etapes et pieces suivent les factures).
        foreach (['rappels', 'bordereaux', 'factures', 'credits', 'marches', 'fournisseurs', 'imputations', 'services', 'exercices'] as $table) {
            foreach (array_chunk($crees[$table] ?? [], 1000) as $ids) {
                $db($table)->whereIn('id', $ids)->delete();
            }
        }
        \App\Models\Setting::query()->whereKey(\Database\Seeders\DemoSeeder::SETTING)->delete();
    });

    $this->info('Données de démonstration supprimées.');
})->purpose('Delete the demo data created by DemoSeeder');
