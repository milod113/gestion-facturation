<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Models\Facture;
use App\Models\Marche;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class FactureTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    private function donnees(array $extra = []): array
    {
        return [
            'numero_facture' => 'FA-2026-0142', 'fournisseur_id' => $this->fournisseur->id, 'exercice_id' => $this->exercice->id,
            'service_id' => $this->service->id, 'imputation_id' => $this->imputation->id, 'marche_id' => null,
            'date_facture' => now()->subDays(4)->toDateString(), 'date_reception' => now()->toDateString(),
            'montant_ht' => 1000, 'montant_tva' => 190, 'lignes' => [], ...$extra,
        ];
    }

    public function test_an_invoice_with_a_global_amount_is_created_at_the_received_step(): void
    {
        $this->actingAs($this->utilisateur('Agent de saisie'))->post(route('factures.store'), $this->donnees())->assertSessionHasNoErrors();

        $facture = Facture::firstOrFail();
        $this->assertSame(StatutFacture::Recue, $facture->statut);
        $this->assertSame('1190.00', $facture->montant_ttc);
        $this->assertSame(['recue'], $facture->etapes->pluck('vers')->all());
    }

    public function test_totals_are_computed_from_the_lines(): void
    {
        $this->actingAs($this->utilisateur())->post(route('factures.store'), $this->donnees(['montant_ht' => null, 'lignes' => [
            ['designation' => 'Gants', 'quantite' => 10, 'prix_unitaire' => 150.50, 'taux_tva' => 19],
            ['designation' => 'Livre', 'quantite' => 2, 'prix_unitaire' => 1000, 'taux_tva' => 9],
        ]]))->assertSessionHasNoErrors();

        $facture = Facture::firstOrFail();
        $this->assertSame('3505.00', $facture->montant_ht);    // 1505 + 2000
        $this->assertSame('465.95', $facture->montant_tva);    // 285.95 + 180
        $this->assertSame('3970.95', $facture->montant_ttc);
        $this->assertCount(2, $facture->lignes);
    }

    public function test_the_same_supplier_cannot_send_the_same_number_twice(): void
    {
        $admin = $this->utilisateur();
        $this->actingAs($admin)->post(route('factures.store'), $this->donnees());
        $this->actingAs($admin)->post(route('factures.store'), $this->donnees())->assertSessionHasErrors('numero_facture');

        $this->assertSame(1, Facture::count());
    }

    public function test_reception_cannot_precede_the_invoice_date_and_a_contract_must_belong_to_the_supplier(): void
    {
        $autre = \App\Models\Fournisseur::create(['code' => 'F002', 'raison_sociale' => 'Autre']);
        $marche = Marche::create(['type' => 'bon_commande', 'numero' => 'BC-1', 'objet' => 'Fournitures', 'fournisseur_id' => $autre->id, 'exercice_id' => $this->exercice->id, 'date_signature' => now()->toDateString(), 'montant' => 5000, 'statut' => 'en_cours']);

        $this->actingAs($this->utilisateur())->post(route('factures.store'), $this->donnees(['date_reception' => now()->subDays(10)->toDateString()]))->assertSessionHasErrors('date_reception');
        $this->actingAs($this->utilisateur())->post(route('factures.store'), $this->donnees(['marche_id' => $marche->id]))->assertSessionHasErrors('marche_id');
    }

    public function test_an_engaged_invoice_can_no_longer_be_edited_or_deleted(): void
    {
        $facture = $this->facture([], StatutFacture::Transmise);
        $admin = $this->utilisateur();

        $this->actingAs($admin)->get(route('factures.edit', $facture))->assertRedirect(route('factures.show', $facture));
        $this->actingAs($admin)->put(route('factures.update', $facture), $this->donnees(['montant_ht' => 1]))->assertRedirect();
        $this->actingAs($admin)->delete(route('factures.destroy', $facture))->assertSessionHas('error');

        $this->assertSame('100000.00', $facture->fresh()->montant_ht);
    }

    public function test_a_rejected_invoice_can_be_corrected(): void
    {
        $facture = $this->facture([], StatutFacture::Rejetee);

        $this->actingAs($this->utilisateur())->put(route('factures.update', $facture), $this->donnees(['numero_facture' => $facture->numero_facture, 'montant_ht' => 500, 'montant_tva' => 0]))->assertSessionHasNoErrors();

        $this->assertSame('500.00', $facture->fresh()->montant_ttc);
    }

    public function test_list_filters_by_step_and_counts_each_step(): void
    {
        $this->facture();
        $this->facture([], StatutFacture::Payee);
        $this->facture([], StatutFacture::Payee);

        $this->actingAs($this->utilisateur('Consultation'))->get(route('factures.index', ['statut' => 'payee']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Factures/Index')->has('factures.data', 2)
                ->where('compteurs.recue', 1)->where('compteurs.payee', 2));
    }

    public function test_scans_can_be_attached_and_opened(): void
    {
        Storage::fake('local');
        $facture = $this->facture();
        $admin = $this->utilisateur();

        $this->actingAs($admin)->post(route('factures.pieces.store', $facture), ['fichiers' => [UploadedFile::fake()->create('scan.pdf', 200, 'application/pdf')]])->assertSessionHasNoErrors();
        $piece = $facture->piecesJointes()->firstOrFail();
        Storage::disk('local')->assertExists($piece->chemin);
        $this->actingAs($admin)->get(route('pieces.show', $piece))->assertOk();

        $this->actingAs($admin)->post(route('factures.pieces.store', $facture), ['fichiers' => [UploadedFile::fake()->create('virus.exe', 10)]])->assertSessionHasErrors('fichiers.0');

        $this->actingAs($admin)->delete(route('pieces.destroy', $piece));
        Storage::disk('local')->assertMissing($piece->chemin);
    }

    public function test_read_only_users_cannot_create_invoices(): void
    {
        $this->actingAs($this->utilisateur('Consultation'))->post(route('factures.store'), $this->donnees())->assertForbidden();
    }
}
