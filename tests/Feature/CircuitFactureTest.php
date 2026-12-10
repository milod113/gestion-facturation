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

    private function avancer($facture, string $vers, array $donnees = [], ?string $role = 'Comptable')
    {
        return $this->actingAs($this->utilisateur($role))->post(route('factures.circuit', $facture), ['statut' => $vers, ...$donnees]);
    }

    public function test_an_invoice_goes_through_the_whole_circuit(): void
    {
        $this->credit(500000);
        $facture = $this->facture();

        $this->avancer($facture, 'verifiee', role: 'Contrôleur')->assertSessionHasNoErrors();
        $this->avancer($facture, 'engagee')->assertSessionHasNoErrors();
        $this->avancer($facture, 'transmise_cf')->assertSessionHasNoErrors();
        $this->avancer($facture, 'visee')->assertSessionHasNoErrors();
        $this->avancer($facture, 'mandatee', ['n_mandat' => 'M-42', 'date_mandat' => now()->toDateString()])->assertSessionHasNoErrors();
        $this->avancer($facture, 'payee', ['date_paiement' => now()->toDateString()])->assertSessionHasNoErrors();

        $facture->refresh();
        $this->assertSame(StatutFacture::Payee, $facture->statut);
        $this->assertSame('M-42', $facture->n_mandat);
        $this->assertSame(['visee', 'mandatee', 'payee'], $facture->etapes->pluck('vers')->slice(-3)->values()->all());
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $facture = $this->facture();

        $this->avancer($facture, 'mandatee', ['n_mandat' => 'M-1', 'date_mandat' => now()->toDateString()], 'Administrateur')->assertSessionHasErrors('circuit');

        $this->assertSame(StatutFacture::Recue, $facture->fresh()->statut);
    }

    public function test_each_role_only_moves_its_own_steps(): void
    {
        $facture = $this->facture();

        $this->avancer($facture, 'verifiee', role: 'Agent de saisie')->assertSessionHasErrors('circuit');
        $this->avancer($facture, 'verifiee', role: 'Consultation')->assertSessionHasErrors('circuit');
        $this->avancer($facture, 'verifiee', role: 'Contrôleur')->assertSessionHasNoErrors();
        $this->avancer($facture, 'engagee', role: 'Contrôleur')->assertSessionHasErrors('circuit');
    }

    public function test_engagement_needs_an_imputation_and_an_open_credit(): void
    {
        $sansImputation = $this->facture(['imputation_id' => null], StatutFacture::Verifiee);
        $this->avancer($sansImputation, 'engagee')->assertSessionHasErrors('circuit');

        $sansCredit = $this->facture([], StatutFacture::Verifiee);
        $this->avancer($sansCredit, 'engagee')->assertSessionHasErrors('circuit');
        $this->assertSame(StatutFacture::Verifiee, $sansCredit->fresh()->statut);
    }

    public function test_engagement_is_refused_beyond_the_available_credit(): void
    {
        $this->credit(200000);
        $premiere = $this->facture(['montant_ttc' => 150000], StatutFacture::Verifiee);
        $seconde = $this->facture(['montant_ttc' => 60000], StatutFacture::Verifiee);

        $this->avancer($premiere, 'engagee')->assertSessionHasNoErrors();
        $this->avancer($seconde, 'engagee')->assertSessionHasErrors('circuit');

        $this->assertSame(StatutFacture::Verifiee, $seconde->fresh()->statut);
    }

    public function test_engagement_is_refused_beyond_what_remains_on_the_contract(): void
    {
        $this->credit(1000000);
        $marche = Marche::create(['type' => 'bon_commande', 'numero' => 'BC-7', 'objet' => 'Gants', 'fournisseur_id' => $this->fournisseur->id, 'exercice_id' => $this->exercice->id, 'date_signature' => now()->toDateString(), 'montant' => 100000, 'statut' => 'en_cours']);
        $facture = $this->facture(['marche_id' => $marche->id, 'montant_ttc' => 119000], StatutFacture::Verifiee);

        $this->avancer($facture, 'engagee')->assertSessionHasErrors('circuit');
    }

    public function test_a_rejection_needs_a_reason_and_the_invoice_can_be_engaged_again(): void
    {
        $this->credit(500000);
        $facture = $this->facture([], StatutFacture::TransmiseCf);

        $this->avancer($facture, 'rejetee')->assertSessionHasErrors('motif_rejet');
        $this->avancer($facture, 'rejetee', ['motif_rejet' => 'Pièces justificatives manquantes'])->assertSessionHasNoErrors();
        $this->assertSame('Pièces justificatives manquantes', $facture->fresh()->motif_rejet);

        $this->avancer($facture, 'engagee')->assertSessionHasNoErrors();
        $this->assertSame(StatutFacture::Engagee, $facture->fresh()->statut);
    }

    public function test_mandate_and_payment_require_their_references(): void
    {
        $facture = $this->facture([], StatutFacture::Visee);

        $this->avancer($facture, 'mandatee')->assertSessionHasErrors(['n_mandat']);
        $this->avancer($facture, 'mandatee', ['n_mandat' => 'M-9', 'date_mandat' => now()->toDateString()])->assertSessionHasNoErrors();
        $this->avancer($facture, 'payee')->assertSessionHasErrors('date_paiement');
    }

    public function test_a_closed_exercice_freezes_its_invoices(): void
    {
        $this->credit(500000);
        $facture = $this->facture([], StatutFacture::Verifiee);
        $this->exercice->update(['statut' => 'clos']);

        $this->avancer($facture, 'engagee')->assertSessionHasErrors('circuit');
        $this->actingAs($this->utilisateur())->get(route('factures.edit', $facture))->assertRedirect(route('factures.show', $facture));
    }

    public function test_each_move_is_logged_in_the_journal(): void
    {
        $facture = $this->facture();
        $this->avancer($facture, 'verifiee', ['commentaire' => 'Conforme au bon'], 'Contrôleur');

        $this->assertDatabaseHas('activity_logs', ['event' => 'circuit', 'subject_type' => 'Facture', 'subject_id' => $facture->id, 'motif' => 'Conforme au bon']);
        $this->assertSame('Conforme au bon', $facture->etapes()->latest('id')->value('commentaire'));
    }
}
