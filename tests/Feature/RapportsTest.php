<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Services\RapportsOfficiels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class RapportsTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    public function test_the_reports_page_and_both_pdfs_open(): void
    {
        $this->facture(['n_mandat' => 'M-1', 'date_mandat' => now()->subDay()->toDateString()], StatutFacture::Mandatee);
        $admin = $this->utilisateur();

        $this->actingAs($admin)->get(route('rapports.index'))->assertOk()
            ->assertInertia(fn ($page) => $page->component('Rapports/Index')->where('apercu.mandats.nombre', 1)->where('apercu.dettes.nombre', 1));

        foreach ([route('rapports.mandats'), route('rapports.dettes')] as $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }

    public function test_mandate_statement_filters_by_period_and_summarises_by_imputation(): void
    {
        $this->facture(['n_mandat' => 'M-2', 'date_mandat' => now()->subDays(2)->toDateString()], StatutFacture::Mandatee);
        $this->facture(['n_mandat' => 'M-1', 'date_mandat' => now()->subDays(5)->toDateString(), 'date_paiement' => now()->toDateString()], StatutFacture::Payee);
        $this->facture(['n_mandat' => 'M-0', 'date_mandat' => now()->subDays(40)->toDateString()], StatutFacture::Mandatee);
        $this->facture([], StatutFacture::Visee);

        $etat = RapportsOfficiels::mandats(['du' => now()->subDays(10)->toDateString()]);

        $this->assertSame(['M-1', 'M-2'], array_column($etat['lignes'], 'n_mandat'));
        $this->assertEqualsWithDelta(238000, $etat['total'], 0.01);
        $this->assertEqualsWithDelta(119000, $etat['paye'], 0.01);
        $this->assertCount(1, $etat['recapitulatif']);
    }

    public function test_debt_statement_rebuilds_the_situation_at_a_past_date(): void
    {
        // Payee hier : plus une dette aujourd hui, mais encore une dette il y a 3 jours.
        $this->facture(['date_reception' => now()->subDays(100)->toDateString(), 'n_mandat' => 'M-1', 'date_mandat' => now()->subDays(10)->toDateString(), 'date_paiement' => now()->subDay()->toDateString()], StatutFacture::Payee);
        $transmise = $this->facture(['date_reception' => now()->subDays(20)->toDateString()], StatutFacture::Transmise);
        $transmise->etapes()->create(['de' => 'recue', 'vers' => 'verifiee'])->forceFill(['created_at' => now()->subDays(15)])->save();
        $transmise->etapes()->create(['de' => 'verifiee', 'vers' => 'transmise'])->forceFill(['created_at' => now()->subDay()])->save();
        // Recue apres la date d arrete passee : ignoree a cette date.
        $this->facture(['date_reception' => now()->toDateString()]);

        $aujourdhui = RapportsOfficiels::dettes([]);
        $this->assertSame(2, $aujourdhui['nombre']);
        $this->assertEqualsWithDelta(0, $aujourdhui['mandate'], 0.01);

        $passe = RapportsOfficiels::dettes(['arrete_au' => now()->subDays(3)->toDateString()]);
        $this->assertSame(2, $passe['nombre']);
        $this->assertEqualsWithDelta(119000, $passe['mandate'], 0.01);
        $this->assertSame([1, 0, 0, 1], array_column($passe['anciennete'], 'nombre'));
        // A cette date, la premiere etait deja mandatee mais pas payee, la seconde seulement verifiee.
        $etapes = collect($passe['fournisseurs'][0]['lignes'])->pluck('etape', 'jours');
        $this->assertSame('Mandatée', $etapes[97]);
        $this->assertSame('Vérifiée', $etapes[17]);
        $this->assertSame('Transmise aux finances', collect($aujourdhui['fournisseurs'][0]['lignes'])->firstWhere('jours', 20)['etape']);
    }

    public function test_future_debt_date_is_rejected(): void
    {
        $this->actingAs($this->utilisateur())->get(route('rapports.dettes', ['arrete_au' => now()->addDay()->toDateString()]))->assertSessionHasErrors('arrete_au');
    }
}
