<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Models\Marche;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class CircuitFactureTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    private function avancer($facture, string $vers, array $donnees = [], ?string $role = 'Chef de bureau')
    {
        return $this->actingAs($this->utilisateur($role))->post(route('factures.circuit', $facture), ['statut' => $vers, ...$donnees]);
    }

    public function test_an_invoice_goes_through_the_whole_circuit(): void
    {
        $facture = $this->facture();

        $this->avancer($facture, 'verifiee', role: 'Contrôleur')->assertSessionHasNoErrors();
        $this->avancer($facture, 'transmise')->assertSessionHasNoErrors();
        $this->avancer($facture, 'engagee')->assertSessionHasNoErrors();
        $this->avancer($facture, 'visee')->assertSessionHasNoErrors();
        $this->avancer($facture, 'mandatee', ['n_mandat' => 'M-42', 'date_mandat' => now()->toDateString()])->assertSessionHasNoErrors();
        $this->avancer($facture, 'payee', ['date_paiement' => now()->toDateString()])->assertSessionHasNoErrors();

        $facture->refresh();
        $this->assertSame(StatutFacture::Payee, $facture->statut);
        $this->assertSame('M-42', $facture->n_mandat);
        $this->assertSame(['verifiee', 'transmise', 'engagee', 'visee', 'mandatee', 'payee'], $facture->etapes->pluck('vers')->slice(-6)->values()->all());
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $facture = $this->facture();

        $this->avancer($facture, 'mandatee', ['n_mandat' => 'M-1', 'date_mandat' => now()->toDateString()], 'Administrateur')->assertSessionHasErrors('circuit');
        $this->avancer($facture, 'transmise', role: 'Administrateur')->assertSessionHasErrors('circuit');

        $this->assertSame(StatutFacture::Recue, $facture->fresh()->statut);
    }

    public function test_the_office_can_note_a_mandate_without_the_intermediate_finance_steps(): void
    {
        $facture = $this->facture([], StatutFacture::Transmise);

        $this->avancer($facture, 'mandatee', ['n_mandat' => 'M-7', 'date_mandat' => now()->toDateString()], 'Agent de saisie')->assertSessionHasNoErrors();

        $this->assertSame(StatutFacture::Mandatee, $facture->fresh()->statut);
    }

    public function test_each_role_only_moves_its_own_steps(): void
    {
        $facture = $this->facture();

        $this->avancer($facture, 'verifiee', role: 'Agent de saisie')->assertSessionHasErrors('circuit');
        $this->avancer($facture, 'verifiee', role: 'Consultation')->assertSessionHasErrors('circuit');
        $this->avancer($facture, 'verifiee', role: 'Contrôleur')->assertSessionHasNoErrors();

        $transmise = $this->facture([], StatutFacture::Transmise);
        $this->avancer($transmise, 'engagee', role: 'Contrôleur')->assertSessionHasErrors('circuit');
        $this->avancer($transmise, 'engagee', role: 'Consultation')->assertSessionHasErrors('circuit');
    }

    public function test_verification_checks_the_attestation_the_amount_and_the_contract(): void
    {
        $sansAttestation = $this->facture(['service_fait_le' => null, 'service_fait_signataire' => null]);
        $this->avancer($sansAttestation, 'verifiee')->assertSessionHasErrors('circuit');

        $nulle = $this->facture(['montant_ht' => 0, 'montant_tva' => 0, 'montant_ttc' => 0]);
        $this->avancer($nulle, 'verifiee')->assertSessionHasErrors('circuit');

        $marche = Marche::create(['type' => 'bon_commande', 'numero' => 'BC-7', 'objet' => 'Gants', 'fournisseur_id' => $this->fournisseur->id, 'exercice_id' => $this->exercice->id, 'date_signature' => now()->toDateString(), 'montant' => 100000, 'statut' => 'en_cours']);
        $depasse = $this->facture(['marche_id' => $marche->id, 'montant_ttc' => 119000]);
        $this->avancer($depasse, 'verifiee')->assertSessionHasErrors('circuit');
        $this->assertSame(StatutFacture::Recue, $depasse->fresh()->statut);
    }

    public function test_no_budget_check_is_made_by_the_office(): void
    {
        // Aucun credit n existe : le controle budgetaire releve des finances, pas du bureau.
        $facture = $this->facture(['imputation_id' => null], StatutFacture::Transmise);

        $this->avancer($facture, 'engagee')->assertSessionHasNoErrors();
    }

    public function test_a_return_needs_a_reason_and_the_invoice_is_verified_again_before_a_new_slip(): void
    {
        $facture = $this->facture([], StatutFacture::Transmise);

        $this->avancer($facture, 'rejetee')->assertSessionHasErrors('motif_rejet');
        $this->avancer($facture, 'rejetee', ['motif_rejet' => 'Pièces justificatives manquantes'])->assertSessionHasNoErrors();
        $this->assertSame('Pièces justificatives manquantes', $facture->fresh()->motif_rejet);
        $this->assertTrue($facture->fresh()->estModifiable());

        $this->avancer($facture, 'verifiee', role: 'Contrôleur')->assertSessionHasNoErrors();
        $this->assertSame(StatutFacture::Verifiee, $facture->fresh()->statut);
    }

    public function test_mandate_and_payment_require_their_references(): void
    {
        $facture = $this->facture([], StatutFacture::Visee);

        $this->avancer($facture, 'mandatee')->assertSessionHasErrors(['n_mandat']);
        $this->avancer($facture, 'mandatee', ['n_mandat' => 'M-9', 'date_mandat' => now()->toDateString()])->assertSessionHasNoErrors();
        $this->avancer($facture, 'payee')->assertSessionHasErrors('date_paiement');
    }

    public function test_a_closed_exercice_freezes_the_office_steps_but_still_accepts_finance_returns(): void
    {
        $verifiee = $this->facture([], StatutFacture::Recue);
        $transmise = $this->facture([], StatutFacture::Transmise);
        $this->exercice->update(['statut' => 'clos']);

        $this->avancer($verifiee, 'verifiee')->assertSessionHasErrors('circuit');
        $this->actingAs($this->utilisateur())->get(route('factures.edit', $verifiee))->assertRedirect(route('factures.show', $verifiee));

        $this->avancer($transmise, 'mandatee', ['n_mandat' => 'M-12', 'date_mandat' => now()->toDateString()])->assertSessionHasNoErrors();
    }

    public function test_each_move_is_logged_in_the_journal(): void
    {
        $facture = $this->facture();
        $this->avancer($facture, 'verifiee', ['commentaire' => 'Conforme au bon'], 'Contrôleur');

        $this->assertDatabaseHas('activity_logs', ['event' => 'circuit', 'subject_type' => 'Facture', 'subject_id' => $facture->id, 'motif' => 'Conforme au bon']);
        $this->assertSame('Conforme au bon', $facture->etapes()->latest('id')->value('commentaire'));
    }
}
