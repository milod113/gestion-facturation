<?php

namespace Tests\Concerns;

use App\Enums\StatutFacture;
use App\Models\Credit;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\Imputation;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

/** Jeu de donnees minimal pour les tests : roles, exercice ouvert, fournisseur, imputation et credit. */
trait DonneesFacturation
{
    protected Exercice $exercice;

    protected Fournisseur $fournisseur;

    protected Imputation $imputation;

    protected Service $service;

    protected function preparerDonnees(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->exercice = Exercice::create(['annee' => now()->year, 'statut' => 'ouvert']);
        $this->fournisseur = Fournisseur::create(['code' => 'F001', 'raison_sociale' => 'SARL Medi-Equipement', 'nif' => '000213012345678', 'rc' => '13/00-01', 'rib' => '00799999000123456789']);
        $this->imputation = Imputation::create(['code' => '22-01', 'libelle' => 'Produits pharmaceutiques']);
        $this->service = Service::create(['code' => 'PHARMACIE', 'nom' => 'Pharmacie']);
    }

    protected function utilisateur(string $role = 'Administrateur'): User
    {
        return User::factory()->create()->assignRole($role);
    }

    protected function credit(float $montant): Credit
    {
        return Credit::create(['exercice_id' => $this->exercice->id, 'imputation_id' => $this->imputation->id, 'montant' => $montant]);
    }

    protected function facture(array $attributs = [], StatutFacture $statut = StatutFacture::Recue): Facture
    {
        $facture = Facture::create([
            'numero_facture' => 'FA-'.fake()->unique()->numberBetween(1000, 99999),
            'fournisseur_id' => $this->fournisseur->id,
            'exercice_id' => $this->exercice->id,
            'imputation_id' => $this->imputation->id,
            'service_id' => $this->service->id,
            'date_facture' => now()->subDays(5)->toDateString(),
            'date_reception' => now()->subDays(3)->toDateString(),
            'montant_ht' => 100000,
            'montant_tva' => 19000,
            'montant_ttc' => 119000,
            // Service fait deja atteste par defaut : les tests du circuit n ont pas a s en soucier.
            'service_fait_le' => now()->subDays(2)->toDateString(),
            'service_fait_signataire' => 'Chef du service Pharmacie',
            ...$attributs,
        ]);
        if ($statut !== StatutFacture::Recue) {
            $facture->forceFill(['statut' => $statut, 'statut_at' => now()])->save();
        }

        return $facture->fresh();
    }
}
