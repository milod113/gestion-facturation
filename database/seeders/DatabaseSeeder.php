<?php

namespace Database\Seeders;

use App\Models\Exercice;
use App\Models\Service;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Rôles, exercice de l'année en cours et services destinataires habituels. */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        Exercice::query()->firstOrCreate(['annee' => now()->year], ['statut' => 'ouvert']);

        foreach (['DIE' => 'Direction des infrastructures et équipements', 'DMM' => 'Direction des moyens matériels', 'PHARMACIE' => 'Pharmacie', 'ECONOMAT' => 'Économat'] as $code => $nom) {
            Service::query()->firstOrCreate(['code' => $code], ['nom' => $nom]);
        }
    }
}
