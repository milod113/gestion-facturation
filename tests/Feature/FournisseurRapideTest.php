<?php

namespace Tests\Feature;

use App\Models\Fournisseur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class FournisseurRapideTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    public function test_la_creation_rapide_sans_code_attribue_le_code_suivant(): void
    {
        Fournisseur::create(['code' => 'F0041', 'raison_sociale' => 'EURL Bureau Plus']);
        Fournisseur::create(['code' => 'DIVERS', 'raison_sociale' => 'Divers']);
        $user = $this->utilisateur();

        $this->actingAs($user)->getJson(route('fournisseurs.prochain-code'))->assertOk()->assertJson(['code' => 'F0042']);

        $this->actingAs($user)->postJson(route('fournisseurs.quick'), ['code' => '', 'raison_sociale' => 'SARL Nouveau Labo'])
            ->assertCreated()->assertJson(['code' => 'F0042', 'raison_sociale' => 'SARL Nouveau Labo']);

        $this->actingAs($user)->postJson(route('fournisseurs.quick'), ['code' => 'F0042', 'raison_sociale' => 'Autre'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_la_recherche_vide_propose_les_fournisseurs_des_dernieres_factures(): void
    {
        $autre = Fournisseur::create(['code' => 'F0002', 'raison_sociale' => 'SPA Hygiene']);
        Fournisseur::create(['code' => 'F0003', 'raison_sociale' => 'Jamais facture']);
        $this->facture(['numero_facture' => 'A-1']);
        $this->facture(['numero_facture' => 'B-1', 'fournisseur_id' => $autre->id]);

        $this->actingAs($this->utilisateur())->getJson(route('fournisseurs.search'))
            ->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.code', 'F0002')
            ->assertJsonPath('1.code', 'F001');
    }

    public function test_le_prochain_code_demande_le_droit_de_creer(): void
    {
        $this->actingAs($this->utilisateur('Consultation'))->getJson(route('fournisseurs.prochain-code'))->assertForbidden();
    }
}
