<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Http\Controllers\BudgetController;
use App\Models\Bordereau;
use App\Models\Exercice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class BudgetEtBordereauxTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    public function test_budget_situation_adds_up_engaged_and_mandated_amounts(): void
    {
        $this->credit(1000000);
        $this->facture(['montant_ttc' => 300000], StatutFacture::Engagee);
        $this->facture(['montant_ttc' => 200000], StatutFacture::Payee);
        $this->facture(['montant_ttc' => 50000]); // recue : pas encore engagee

        [$ligne] = BudgetController::situation($this->exercice);

        $this->assertEquals([1000000, 500000, 200000, 50000, 500000, 50.0], [$ligne['ouvert'], $ligne['engage'], $ligne['mandate'], $ligne['en_attente'], $ligne['disponible'], $ligne['taux']]);
    }

    public function test_credits_are_managed_by_budget_managers_and_cannot_drop_below_what_is_engaged(): void
    {
        $admin = $this->utilisateur();
        $this->actingAs($this->utilisateur('Comptable'))->post(route('budget.credits.store'), ['exercice_id' => $this->exercice->id, 'imputation_id' => $this->imputation->id, 'montant' => 5000])->assertForbidden();

        $this->actingAs($admin)->post(route('budget.credits.store'), ['exercice_id' => $this->exercice->id, 'imputation_id' => $this->imputation->id, 'montant' => 500000])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('budget.credits.store'), ['exercice_id' => $this->exercice->id, 'imputation_id' => $this->imputation->id, 'montant' => 1])->assertSessionHasErrors('imputation_id');

        $credit = $this->exercice->credits()->firstOrFail();
        $this->facture(['montant_ttc' => 300000], StatutFacture::Engagee);
        $this->actingAs($admin)->put(route('budget.credits.update', $credit), ['montant' => 100000])->assertSessionHasErrors('montant');
        $this->actingAs($admin)->delete(route('budget.credits.destroy', $credit))->assertSessionHas('error');
        $this->assertSame('500000.00', $credit->fresh()->montant);
    }

    public function test_closing_an_exercice_with_unpaid_invoices_needs_a_confirmation(): void
    {
        $admin = $this->utilisateur();
        $this->facture();

        $this->actingAs($admin)->patch(route('budget.exercices.statut', $this->exercice))->assertSessionHas('error');
        $this->assertSame('ouvert', $this->exercice->fresh()->statut);

        $this->actingAs($admin)->patch(route('budget.exercices.statut', $this->exercice), ['forcer' => true]);
        $this->assertSame('clos', $this->exercice->fresh()->statut);

        $this->actingAs($admin)->post(route('budget.exercices.store'), ['annee' => now()->year + 1])->assertSessionHasNoErrors();
        $this->assertTrue(Exercice::where('annee', now()->year + 1)->exists());
    }

    public function test_a_dispatch_slip_is_numbered_and_sends_its_invoices_to_the_cf(): void
    {
        $premiere = $this->facture([], StatutFacture::Engagee);
        $seconde = $this->facture([], StatutFacture::Engagee);
        $nonEngagee = $this->facture();
        $comptable = $this->utilisateur('Comptable');

        $this->actingAs($comptable)->post(route('bordereaux.store'), ['date_envoi' => now()->toDateString(), 'destinataire' => 'CF', 'factures' => [$premiere->id, $nonEngagee->id]])
            ->assertSessionHasErrors('factures.1');

        $this->actingAs($comptable)->post(route('bordereaux.store'), ['date_envoi' => now()->toDateString(), 'destinataire' => 'CF', 'factures' => [$premiere->id, $seconde->id]])
            ->assertSessionHasNoErrors();

        $bordereau = Bordereau::firstOrFail();
        $this->assertSame(now()->year.'/001', $bordereau->numero);
        $this->assertSame(StatutFacture::TransmiseCf, $premiere->fresh()->statut);
        $this->assertSame(StatutFacture::TransmiseCf, $seconde->fresh()->statut);
        $this->assertSame(now()->year.'/002', Bordereau::prochainNumero($this->exercice));

        $this->actingAs($comptable)->get(route('bordereaux.pdf', $bordereau))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_agents_cannot_create_dispatch_slips(): void
    {
        $this->actingAs($this->utilisateur('Agent de saisie'))->get(route('bordereaux.create'))->assertForbidden();
    }
}
