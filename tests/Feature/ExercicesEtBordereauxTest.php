<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Models\Bordereau;
use App\Models\Exercice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class ExercicesEtBordereauxTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    public function test_the_exercises_page_counts_invoices_at_the_office_and_at_finance(): void
    {
        $this->facture();
        $this->facture([], StatutFacture::Rejetee);
        $this->facture([], StatutFacture::Transmise);
        $this->facture([], StatutFacture::Payee);

        $this->actingAs($this->utilisateur())->get(route('exercices.index'))->assertOk()
            ->assertInertia(fn ($page) => $page->component('Exercices/Index')
                ->where('exercices.0.factures_count', 4)->where('exercices.0.au_bureau_count', 2)
                ->where('exercices.0.chez_finances_count', 1)->where('exercices.0.mandatees_count', 1)
                ->where('suivante', now()->year + 1));
        $this->actingAs($this->utilisateur('Chef de bureau'))->get(route('exercices.index'))->assertForbidden();
    }

    public function test_closing_an_exercice_with_invoices_still_at_the_office_needs_a_confirmation(): void
    {
        $admin = $this->utilisateur();
        $this->facture([], StatutFacture::Transmise);

        // Les factures deja parties aux finances ne bloquent pas la cloture.
        $this->actingAs($admin)->patch(route('exercices.statut', $this->exercice))->assertSessionHas('success');
        $this->actingAs($admin)->patch(route('exercices.statut', $this->exercice));
        $this->assertSame('ouvert', $this->exercice->fresh()->statut);

        $this->facture();
        $this->actingAs($admin)->patch(route('exercices.statut', $this->exercice))->assertSessionHas('error');
        $this->assertSame('ouvert', $this->exercice->fresh()->statut);

        $this->actingAs($admin)->patch(route('exercices.statut', $this->exercice), ['forcer' => true]);
        $this->assertSame('clos', $this->exercice->fresh()->statut);

        $this->actingAs($admin)->post(route('exercices.store'), ['annee' => now()->year + 1])->assertSessionHasNoErrors();
        $this->assertTrue(Exercice::where('annee', now()->year + 1)->exists());
    }

    public function test_a_dispatch_slip_is_numbered_and_sends_verified_invoices_to_finance(): void
    {
        $premiere = $this->facture([], StatutFacture::Verifiee);
        $seconde = $this->facture([], StatutFacture::Verifiee);
        $nonVerifiee = $this->facture();
        $chef = $this->utilisateur('Chef de bureau');

        $this->actingAs($chef)->post(route('bordereaux.store'), ['date_envoi' => now()->toDateString(), 'destinataire' => Bordereau::DESTINATAIRE, 'factures' => [$premiere->id, $nonVerifiee->id]])
            ->assertSessionHasErrors('factures.1');

        $this->actingAs($chef)->post(route('bordereaux.store'), ['date_envoi' => now()->toDateString(), 'destinataire' => Bordereau::DESTINATAIRE, 'factures' => [$premiere->id, $seconde->id]])
            ->assertSessionHasNoErrors();

        $bordereau = Bordereau::firstOrFail();
        $this->assertSame(now()->year.'/001', $bordereau->numero);
        $this->assertSame(StatutFacture::Transmise, $premiere->fresh()->statut);
        $this->assertSame(StatutFacture::Transmise, $seconde->fresh()->statut);
        $this->assertSame(now()->year.'/002', Bordereau::prochainNumero($this->exercice));

        $this->actingAs($chef)->get(route('bordereaux.pdf', $bordereau))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_agents_cannot_create_dispatch_slips(): void
    {
        $this->actingAs($this->utilisateur('Agent de saisie'))->get(route('bordereaux.create'))->assertForbidden();
    }
}
