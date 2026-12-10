<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Models\Fournisseur;
use App\Models\Marche;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class SaisieAssisteeTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    private function marche(array $attributs = []): Marche
    {
        return Marche::create([
            'type' => 'bon_commande', 'numero' => 'BC-'.fake()->unique()->numberBetween(100, 999), 'objet' => 'Fournitures',
            'fournisseur_id' => $this->fournisseur->id, 'exercice_id' => $this->exercice->id, 'imputation_id' => $this->imputation->id,
            'service_id' => $this->service->id, 'date_signature' => now()->subMonth()->toDateString(), 'montant' => 500000, 'statut' => 'en_cours',
            ...$attributs,
        ]);
    }

    private function proposition(?int $fournisseurId = null, ?int $ignorer = null): array
    {
        return $this->actingAs($this->utilisateur('Agent de saisie'))
            ->getJson(route('factures.saisie-assistee', ['fournisseur_id' => $fournisseurId ?? $this->fournisseur->id, 'ignorer' => $ignorer]))
            ->assertOk()->json();
    }

    public function test_it_proposes_the_running_purchase_order_and_its_references(): void
    {
        $marche = $this->marche();

        $proposition = $this->proposition();

        $this->assertSame($marche->id, $proposition['valeurs']['marche_id']);
        $this->assertSame($this->service->id, $proposition['valeurs']['service_id']);
        $this->assertSame($this->imputation->id, $proposition['valeurs']['imputation_id']);
        $this->assertSame($marche->numero, $proposition['valeurs']['n_bon']);
        $this->assertEqualsWithDelta(500000, $proposition['marche']['reste'], 0.01);
        $this->assertNull($proposition['derniere']);
    }

    public function test_it_keeps_the_order_of_the_last_invoice_while_something_remains_to_invoice(): void
    {
        $ancien = $this->marche(['type' => 'convention', 'date_signature' => now()->subMonths(6)->toDateString()]);
        $this->marche(['date_signature' => now()->subWeek()->toDateString()]);
        $this->facture(['marche_id' => $ancien->id], StatutFacture::Engagee);

        $proposition = $this->proposition();
        $this->assertSame($ancien->id, $proposition['valeurs']['marche_id']);
        $this->assertNull($proposition['valeurs']['n_bon'], 'Une convention ne donne pas de n° de bon.');
        $this->assertEqualsWithDelta(500000 - 119000, $proposition['marche']['reste'], 0.01);

        // Une fois le marche entierement facture, on passe au plus recent qui a encore du disponible.
        $ancien->update(['montant' => 119000]);
        $this->assertNotSame($ancien->id, $this->proposition()['valeurs']['marche_id']);
    }

    public function test_without_order_it_falls_back_on_the_last_invoice_and_its_vat_rate_and_lines(): void
    {
        $autreService = Service::create(['code' => 'LABO', 'nom' => 'Laboratoire']);
        $this->facture(['date_reception' => now()->subMonths(2)->toDateString(), 'montant_tva' => 9000]);
        $derniere = $this->facture(['service_id' => $autreService->id, 'date_reception' => now()->subDays(2)->toDateString()]);
        $derniere->lignes()->createMany([
            ['designation' => 'Gants nitrile', 'quantite' => 100, 'prix_unitaire' => 1000, 'taux_tva' => 9],
            ['designation' => 'Masques', 'quantite' => 50, 'prix_unitaire' => 500, 'taux_tva' => 9],
            ['designation' => 'Livraison', 'quantite' => 1, 'prix_unitaire' => 2000, 'taux_tva' => 19],
        ]);

        $proposition = $this->proposition();

        $this->assertNull($proposition['marche']);
        $this->assertSame($derniere->numero_facture, $proposition['derniere']['numero_facture']);
        $this->assertSame($autreService->id, $proposition['valeurs']['service_id']);
        $this->assertSame(9, $proposition['taux_tva']);
        $this->assertSame(['Gants nitrile', 'Masques', 'Livraison'], array_column($proposition['lignes'], 'designation'));

        // En modification, la facture elle-meme n est pas sa propre « derniere facture ».
        $this->assertNotSame($derniere->numero_facture, $this->proposition(ignorer: $derniere->id)['derniere']['numero_facture']);
    }

    public function test_inactive_references_and_closed_orders_are_not_proposed(): void
    {
        $this->marche(['statut' => 'solde']);
        $this->imputation->update(['actif' => false]);
        $this->facture();

        $proposition = $this->proposition();
        $this->assertNull($proposition['valeurs']['marche_id']);
        $this->assertNull($proposition['valeurs']['imputation_id']);
        $this->assertSame($this->service->id, $proposition['valeurs']['service_id']);
        $this->assertSame(19, $proposition['taux_tva']);

        $nouveau = Fournisseur::create(['code' => 'F999', 'raison_sociale' => 'Nouveau fournisseur']);
        $vide = $this->proposition($nouveau->id);
        $this->assertNull($vide['marche']);
        $this->assertNull($vide['derniere']);
        $this->assertSame([], $vide['lignes']);
    }
}
