<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class ServiceFaitTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    private function sansAttestation(array $attributs = [], StatutFacture $statut = StatutFacture::Recue)
    {
        return $this->facture(['service_fait_le' => null, 'service_fait_signataire' => null, ...$attributs], $statut);
    }

    public function test_an_invoice_cannot_be_verified_without_the_certificate(): void
    {
        $facture = $this->sansAttestation();

        $this->actingAs($this->utilisateur('Contrôleur'))
            ->post(route('factures.circuit', $facture), ['statut' => 'verifiee'])
            ->assertSessionHasErrors('circuit');

        $this->assertSame(StatutFacture::Recue, $facture->fresh()->statut);
    }

    public function test_recording_the_certificate_unlocks_verification(): void
    {
        $facture = $this->sansAttestation();
        $agent = $this->utilisateur('Agent de saisie');

        $this->actingAs($agent)->post(route('factures.service-fait.store', $facture), [
            'service_fait_le' => now()->subDay()->toDateString(),
            'service_fait_signataire' => 'M. Benali, chef de service',
            'service_fait_observation' => 'Deux cartons abîmés, remplacés.',
        ])->assertSessionHasNoErrors();

        $facture->refresh();
        $this->assertTrue($facture->serviceFait());
        $this->assertSame('M. Benali, chef de service', $facture->service_fait_signataire);
        $this->assertSame($agent->id, $facture->service_fait_par);
        $this->assertNotNull($facture->service_fait_at);

        $this->actingAs($this->utilisateur('Contrôleur'))
            ->post(route('factures.circuit', $facture), ['statut' => 'verifiee'])
            ->assertSessionHasNoErrors();
        $this->assertSame(StatutFacture::Verifiee, $facture->fresh()->statut);
    }

    public function test_the_certificate_requires_a_date_a_signatory_and_a_service(): void
    {
        $user = $this->utilisateur('Agent de saisie');

        $this->actingAs($user)->post(route('factures.service-fait.store', $this->sansAttestation()), [
            'service_fait_le' => now()->addDays(3)->toDateString(),
            'service_fait_signataire' => '',
        ])->assertSessionHasErrors(['service_fait_le', 'service_fait_signataire']);

        $this->actingAs($user)->post(route('factures.service-fait.store', $this->sansAttestation(['service_id' => null])), [
            'service_fait_le' => now()->toDateString(),
            'service_fait_signataire' => 'M. Benali',
        ])->assertSessionHasErrors('service_fait');
    }

    public function test_consultation_users_cannot_record_the_certificate(): void
    {
        $this->actingAs($this->utilisateur('Consultation'))->post(route('factures.service-fait.store', $this->sansAttestation()), [
            'service_fait_le' => now()->toDateString(),
            'service_fait_signataire' => 'M. Benali',
        ])->assertForbidden();
    }

    public function test_the_certificate_is_locked_once_the_invoice_has_moved_on(): void
    {
        $facture = $this->facture([], StatutFacture::Verifiee);
        $user = $this->utilisateur('Chef de bureau');

        $this->actingAs($user)->delete(route('factures.service-fait.destroy', $facture))->assertSessionHas('error');
        $this->actingAs($user)->post(route('factures.service-fait.store', $facture), [
            'service_fait_le' => now()->toDateString(),
            'service_fait_signataire' => 'Autre personne',
        ])->assertSessionHas('error');

        $this->assertSame('Chef du service Pharmacie', $facture->fresh()->service_fait_signataire);
    }

    public function test_the_certificate_can_be_cancelled_while_the_invoice_is_received(): void
    {
        $facture = $this->facture();

        $this->actingAs($this->utilisateur('Agent de saisie'))
            ->delete(route('factures.service-fait.destroy', $facture))
            ->assertSessionHas('success');

        $this->assertFalse($facture->fresh()->serviceFait());
    }

    public function test_the_certificate_pdf_prints_blank_or_filled(): void
    {
        $user = $this->utilisateur('Consultation');

        $this->actingAs($user)->get(route('factures.service-fait.pdf', $this->sansAttestation()))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($user)->get(route('factures.service-fait.pdf', $this->facture()))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_the_list_can_be_filtered_on_pending_certificates(): void
    {
        $this->sansAttestation(['numero_facture' => 'EN-ATTENTE']);
        $this->facture(['numero_facture' => 'ATTESTEE']);

        $this->actingAs($this->utilisateur())->get(route('factures.index', ['service_fait' => 'non']))
            ->assertInertia(fn ($page) => $page->where('factures.total', 1)->where('factures.data.0.numero_facture', 'EN-ATTENTE'));
        $this->actingAs($this->utilisateur())->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('indicateurs.service_fait_attente', 1));
    }

    public function test_the_pdf_settings_preview_includes_the_certificate(): void
    {
        $settings = \App\Support\PdfSettings::current();

        $this->actingAs($this->utilisateur())->post(route('admin.settings.pdf.preview'), [...$settings, 'document_type' => 'attestation'])
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
