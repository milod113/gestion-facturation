<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Models\Bordereau;
use App\Models\Relance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class SuiviFinancesTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    private function depuis(int $jours, StatutFacture $statut, array $attributs = [])
    {
        $facture = $this->facture($attributs, $statut);
        $facture->forceFill(['statut_at' => now()->subDays($jours), ...$attributs])->save();

        return $facture;
    }

    public function test_it_lists_invoices_at_finance_without_news_for_x_days(): void
    {
        $ancienne = $this->depuis(40, StatutFacture::Transmise);
        $engagee = $this->depuis(20, StatutFacture::Engagee);
        $this->depuis(5, StatutFacture::Transmise);
        $this->depuis(60, StatutFacture::Mandatee);
        $this->depuis(60, StatutFacture::Verifiee);
        $retournee = $this->depuis(3, StatutFacture::Rejetee, ['motif_rejet' => 'RIB absent']);

        $this->actingAs($this->utilisateur('Consultation'))->get(route('suivi-finances.index', ['jours' => 15]))->assertOk()
            ->assertInertia(fn ($page) => $page->component('SuiviFinances/Index')
                ->where('sansRetour.total', 2)
                ->where('sansRetour.factures.0.id', $ancienne->id)->where('sansRetour.factures.1.id', $engagee->id)
                ->where('retournees.total', 1)->where('retournees.factures.0.id', $retournee->id)
                ->where('retournees.factures.0.motif_rejet', 'RIB absent'));

        $this->actingAs($this->utilisateur())->get(route('suivi-finances.index', ['jours' => 30]))
            ->assertInertia(fn ($page) => $page->where('sansRetour.total', 1));
    }

    public function test_a_reminder_letter_is_numbered_keeps_its_invoices_and_prints(): void
    {
        $premiere = $this->depuis(40, StatutFacture::Transmise);
        $seconde = $this->depuis(25, StatutFacture::Visee);
        $bordereau = Bordereau::create(['numero' => now()->year.'/001', 'exercice_id' => $this->exercice->id, 'date_envoi' => now()->subDays(41)->toDateString(), 'destinataire' => Bordereau::DESTINATAIRE]);
        $bordereau->factures()->attach([$premiere->id, $seconde->id]);
        $chef = $this->utilisateur('Chef de bureau');

        $this->actingAs($chef)->post(route('relances.store'), ['date_relance' => now()->toDateString(), 'destinataire' => Bordereau::DESTINATAIRE, 'factures' => [$premiere->id, $seconde->id]])
            ->assertSessionHasNoErrors()->assertSessionHas('relance_id');

        $relance = Relance::firstOrFail();
        $this->assertSame(now()->year.'/R001', $relance->numero);
        $this->assertSame(now()->year.'/R002', Relance::prochainNumero(now()->year));
        $this->assertEquals([40, 25], $relance->factures()->orderBy('factures.id')->pluck('facture_relance.jours')->all());
        $this->assertSame('visee', $relance->factures()->whereKey($seconde->id)->first()->pivot->etape);
        $this->assertSame(1, $premiere->relances()->count());

        $response = $this->actingAs($chef)->get(route('relances.pdf', $relance));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $this->actingAs($chef)->get(route('suivi-finances.index'))
            ->assertInertia(fn ($page) => $page->where('sansRetour.factures.0.relances', 1)->where('relances.0.factures_count', 2));
    }

    public function test_only_invoices_still_at_finance_can_be_reminded(): void
    {
        $mandatee = $this->depuis(40, StatutFacture::Mandatee);
        $verifiee = $this->depuis(40, StatutFacture::Verifiee);
        $chef = $this->utilisateur('Chef de bureau');

        $this->actingAs($chef)->post(route('relances.store'), ['date_relance' => now()->toDateString(), 'destinataire' => 'Finances', 'factures' => [$mandatee->id, $verifiee->id]])
            ->assertSessionHasErrors(['factures.0', 'factures.1']);
        $this->actingAs($chef)->post(route('relances.store'), ['date_relance' => now()->addDay()->toDateString(), 'destinataire' => 'Finances', 'factures' => []])
            ->assertSessionHasErrors(['date_relance', 'factures']);
        $this->assertSame(0, Relance::count());
    }

    public function test_only_roles_that_record_finance_returns_can_send_reminders(): void
    {
        $facture = $this->depuis(40, StatutFacture::Transmise);

        foreach (['Contrôleur', 'Consultation'] as $role) {
            $this->actingAs($this->utilisateur($role))->post(route('relances.store'), ['date_relance' => now()->toDateString(), 'destinataire' => 'Finances', 'factures' => [$facture->id]])
                ->assertForbidden();
        }
        $this->actingAs($this->utilisateur('Agent de saisie'))->post(route('relances.store'), ['date_relance' => now()->toDateString(), 'destinataire' => 'Finances', 'factures' => [$facture->id]])
            ->assertSessionHasNoErrors();
    }
}
