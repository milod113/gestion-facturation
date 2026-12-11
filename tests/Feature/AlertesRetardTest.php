<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Models\Exercice;
use App\Notifications\AlertesRetardNotification;
use App\Support\AlertesSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class AlertesRetardTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    /** Facture arrivee a son etape il y a $jours jours. */
    private function factureDepuis(int $jours, StatutFacture $statut = StatutFacture::Recue, array $attributs = [])
    {
        $facture = $this->facture($attributs, $statut);
        $facture->forceFill(['statut_at' => now()->subDays($jours)])->save();

        return $facture;
    }

    public function test_each_step_has_its_own_threshold(): void
    {
        $recueEnRetard = $this->factureDepuis(8);                                 // seuil 7 j
        $this->factureDepuis(6);                                                  // pas encore
        $this->factureDepuis(20, StatutFacture::Mandatee);                        // seuil 30 j
        $mandateeEnRetard = $this->factureDepuis(31, StatutFacture::Mandatee);
        $this->factureDepuis(400, StatutFacture::Payee);                          // payee : jamais en retard

        $ids = AlertesSettings::requeteRetards()->pluck('id')->sort()->values()->all();

        $this->assertSame([$recueEnRetard->id, $mandateeEnRetard->id], $ids);
        $this->assertTrue(AlertesSettings::enRetard($recueEnRetard));
    }

    public function test_invoices_of_a_closed_exercice_are_not_late(): void
    {
        $ancien = Exercice::create(['annee' => now()->year - 1, 'statut' => 'clos']);
        $this->factureDepuis(200, StatutFacture::Engagee, ['exercice_id' => $ancien->id]);

        $this->assertSame(0, AlertesSettings::requeteRetards()->count());
    }

    public function test_thresholds_are_set_in_the_settings_page(): void
    {
        $facture = $this->factureDepuis(4);
        $admin = $this->utilisateur();
        $settings = AlertesSettings::defaults();
        $settings['seuils']['recue'] = 3;

        $this->actingAs($admin)->put(route('admin.settings.alertes.update'), $settings)->assertSessionHasNoErrors();

        $this->assertSame(3, AlertesSettings::current()['seuils']['recue']);
        $this->assertSame([$facture->id], AlertesSettings::requeteRetards()->pluck('id')->all());
    }

    public function test_the_email_needs_at_least_one_recipient(): void
    {
        $settings = AlertesSettings::defaults();
        $settings['email']['actif'] = true;

        $this->actingAs($this->utilisateur())->put(route('admin.settings.alertes.update'), $settings)
            ->assertSessionHasErrors('email.destinataires');
        $this->actingAs($this->utilisateur('Chef de bureau'))->get(route('admin.settings.alertes'))->assertForbidden();
    }

    public function test_the_late_invoices_page_lists_them_by_step(): void
    {
        $this->factureDepuis(10, attributs: ['numero_facture' => 'VIEILLE']);
        $this->factureDepuis(1);

        $this->actingAs($this->utilisateur('Consultation'))->get(route('retards.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Retards/Index')
                ->where('factures.total', 1)
                ->where('factures.data.0.numero_facture', 'VIEILLE')
                ->where('factures.data.0.seuil', 7)
                ->where('etapes.0.statut', 'recue')
                ->where('etapes.0.nombre', 1)
                ->where('factures_en_retard', 1));

        $this->actingAs($this->utilisateur())->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('nombreEnRetard', 1)->has('bloquees', 1));
    }

    public function test_the_command_emails_the_chosen_recipients(): void
    {
        Notification::fake();
        $destinataire = $this->utilisateur('Chef de bureau');
        $autre = $this->utilisateur('Chef de bureau');
        AlertesSettings::save(['email' => ['actif' => true, 'destinataires' => [$destinataire->id]]], null);
        $this->factureDepuis(12);

        $this->artisan('factures:alertes-retard')->assertSuccessful();

        Notification::assertSentTo($destinataire, AlertesRetardNotification::class, fn ($notification) => $notification->total === 1);
        Notification::assertNotSentTo($autre, AlertesRetardNotification::class);
    }

    public function test_nothing_is_sent_when_no_invoice_is_late(): void
    {
        Notification::fake();
        AlertesSettings::save(['email' => ['actif' => true, 'destinataires' => [$this->utilisateur()->id]]], null);
        $this->factureDepuis(1);

        $this->artisan('factures:alertes-retard')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_the_email_goes_out_at_the_chosen_time_on_working_days(): void
    {
        AlertesSettings::save(['email' => ['actif' => true, 'heure' => '08:30', 'jours_ouvres' => true, 'destinataires' => [1]]], null);
        $dimanche = Carbon::parse('2026-12-13 08:30', 'Africa/Algiers');

        $this->assertTrue(AlertesSettings::doitEnvoyerMaintenant($dimanche));
        $this->assertFalse(AlertesSettings::doitEnvoyerMaintenant($dimanche->copy()->setTime(8, 31)));
        $this->assertFalse(AlertesSettings::doitEnvoyerMaintenant(Carbon::parse('2026-12-11 08:30', 'Africa/Algiers'))); // vendredi

        AlertesSettings::save(['email' => ['actif' => false, 'heure' => '08:30', 'destinataires' => [1]]], null);
        $this->assertFalse(AlertesSettings::doitEnvoyerMaintenant($dimanche));
    }

    public function test_the_test_button_sends_the_email_to_the_admin_and_it_renders(): void
    {
        Notification::fake();
        $admin = $this->utilisateur();
        $this->factureDepuis(9);

        $this->actingAs($admin)->post(route('admin.settings.alertes.test'))->assertSessionHas('success');

        Notification::assertSentTo($admin, AlertesRetardNotification::class, function (AlertesRetardNotification $notification) use ($admin) {
            $html = (string) $notification->toMail($admin)->render();

            return str_contains($html, '1 facture est en retard') && str_contains($html, 'Reçue') && str_contains($html, 'Bureau de la facturation');
        });
    }
}
