<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Services\DetecteurDoublons;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class DoublonsTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    private function saisie(array $extra = []): array
    {
        return [
            'numero_facture' => 'FA-2026-0200', 'fournisseur_id' => $this->fournisseur->id, 'exercice_id' => $this->exercice->id,
            'service_id' => $this->service->id, 'imputation_id' => $this->imputation->id, 'marche_id' => null,
            'date_facture' => now()->subDays(4)->toDateString(), 'date_reception' => now()->toDateString(),
            'montant_ht' => 100000, 'montant_tva' => 19000, 'lignes' => [], ...$extra,
        ];
    }

    public function test_invoice_numbers_are_compared_without_punctuation_case_or_leading_zeros(): void
    {
        $this->assertSame(DetecteurDoublons::normaliser('FA-0012 / 2026'), DetecteurDoublons::normaliser('fa 12/2026'));
        $this->assertSame(DetecteurDoublons::normaliser('Facture N°0042'), DetecteurDoublons::normaliser('facture n 42'));
        $this->assertNotSame(DetecteurDoublons::normaliser('FA-12'), DetecteurDoublons::normaliser('FA-13'));
    }

    public function test_the_same_number_written_differently_is_blocked_until_confirmed(): void
    {
        $this->facture(['numero_facture' => 'FA-0012/2026', 'montant_ttc' => 5000]);
        $admin = $this->utilisateur();

        $this->actingAs($admin)->post(route('factures.store'), $this->saisie(['numero_facture' => 'fa 12-2026']))
            ->assertSessionHasErrors('doublons');
        $this->assertSame(1, Facture::count());

        $this->actingAs($admin)->post(route('factures.store'), $this->saisie(['numero_facture' => 'fa 12-2026', 'confirmer_doublon' => true]))
            ->assertSessionHasNoErrors();
        $nouvelle = Facture::query()->where('numero_facture', 'fa 12-2026')->firstOrFail();
        $this->assertTrue(ActivityLog::query()->where('event', 'doublon')->where('subject_id', $nouvelle->id)->exists());
    }

    public function test_same_amount_from_the_same_supplier_a_few_days_apart_is_flagged(): void
    {
        $existante = $this->facture(['numero_facture' => 'AUTRE-1', 'date_facture' => now()->subDays(20)->toDateString(), 'montant_ttc' => 119000]);
        $this->facture(['numero_facture' => 'TROP-VIEILLE', 'date_facture' => now()->subDays(80)->toDateString(), 'montant_ttc' => 119000]);

        $doublons = app(DetecteurDoublons::class)->chercher($this->saisie(['montant_ttc' => 119000]));

        $this->assertSame([$existante->id], $doublons->pluck('id')->all());
        $this->assertStringContainsString('16 jours d\'écart', $doublons[0]['raisons'][0]);
    }

    public function test_same_number_and_amount_at_another_supplier_suggests_a_supplier_entered_twice(): void
    {
        $bis = Fournisseur::create(['code' => 'F099', 'raison_sociale' => 'SARL Medi Equipement (bis)']);
        $chezLAutre = $this->facture(['numero_facture' => 'FA-2026-0200', 'fournisseur_id' => $bis->id, 'montant_ttc' => 119000]);

        $doublons = app(DetecteurDoublons::class)->chercher($this->saisie(['montant_ttc' => 119000]));

        $this->assertSame([$chezLAutre->id], $doublons->pluck('id')->all());
        $this->assertStringContainsString('autre fournisseur', $doublons[0]['raisons'][0]);
    }

    public function test_the_amount_is_computed_from_the_lines_before_checking(): void
    {
        $this->facture(['numero_facture' => 'X-1', 'montant_ttc' => 1190]);

        $this->actingAs($this->utilisateur())->post(route('factures.store'), $this->saisie(['montant_ht' => null, 'lignes' => [
            ['designation' => 'Gants', 'quantite' => 10, 'prix_unitaire' => 100, 'taux_tva' => 19],
        ]]))->assertSessionHasErrors('doublons');
    }

    public function test_editing_without_changing_the_references_does_not_ask_again(): void
    {
        $this->facture(['numero_facture' => 'A-1', 'montant_ttc' => 119000]);
        $seconde = $this->facture(['numero_facture' => 'A-2', 'montant_ttc' => 119000]);
        $admin = $this->utilisateur();
        $donnees = $this->saisie(['numero_facture' => 'A-2', 'date_facture' => $seconde->date_facture->toDateString(), 'observation' => 'Note ajoutée']);

        $this->actingAs($admin)->put(route('factures.update', $seconde), $donnees)->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('factures.update', $seconde), [...$donnees, 'numero_facture' => 'a 1'])->assertSessionHasErrors('doublons');
    }

    public function test_the_live_check_endpoint_returns_similar_invoices(): void
    {
        $existante = $this->facture(['numero_facture' => 'FA-77']);

        $this->actingAs($this->utilisateur('Consultation'))
            ->getJson(route('factures.doublons', ['fournisseur_id' => $this->fournisseur->id, 'numero_facture' => 'fa077']))
            ->assertOk()->assertJsonPath('doublons.0.id', $existante->id)->assertJsonPath('doublons.0.statut', 'recue');

        $this->actingAs($this->utilisateur())
            ->getJson(route('factures.doublons', ['fournisseur_id' => $this->fournisseur->id, 'numero_facture' => 'FA-77', 'ignorer' => $existante->id]))
            ->assertJsonCount(0, 'doublons');
    }

    public function test_the_quality_page_lists_same_amount_invoices_within_thirty_days(): void
    {
        $this->facture(['numero_facture' => 'Q-1', 'date_facture' => now()->subDays(10)->toDateString(), 'montant_ttc' => 5000]);
        $this->facture(['numero_facture' => 'Q-2', 'date_facture' => now()->subDays(2)->toDateString(), 'montant_ttc' => 5000]);
        $this->facture(['numero_facture' => 'Q-3', 'date_facture' => now()->subDays(90)->toDateString(), 'montant_ttc' => 5000]);

        $this->assertEqualsCanonicalizing(['Q-1', 'Q-2'], DetecteurDoublons::requeteQualite()->pluck('numero_facture')->all());
    }
}
