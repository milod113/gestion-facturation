<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\Service;
use App\Models\User;
use App\Services\DetecteurDoublons;
use App\Support\AlertesSettings;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_data_is_realistic_and_can_be_removed_exactly(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create()->assignRole('Administrateur');
        $courant = Exercice::create(['annee' => now()->year, 'statut' => 'ouvert']);
        $vraiService = Service::create(['code' => 'PHARMACIE', 'nom' => 'Pharmacie']);
        $vraiFournisseur = Fournisseur::create(['code' => 'F001', 'raison_sociale' => 'Vrai fournisseur']);

        $this->seed(DemoSeeder::class);

        $this->assertGreaterThan(2500, Facture::count());
        $this->assertSame(150, Fournisseur::count() - 1);
        $this->assertSame(2, Exercice::query()->where('statut', 'clos')->count());
        $statuts = Facture::query()->where('exercice_id', $courant->id)->distinct()->pluck('statut')->map->value->all();
        foreach (StatutFacture::cases() as $statut) {
            $this->assertContains($statut->value, $statuts, "Aucune facture « {$statut->value} » sur l'exercice en cours.");
        }
        // Coherence : chaque facture au-dela de « reçue » a son attestation ; les mandatees ont un numero de mandat.
        $this->assertSame(0, Facture::query()->where('statut', '!=', 'recue')->whereNull('service_fait_le')->count());
        $this->assertSame(0, Facture::query()->whereIn('statut', ['mandatee', 'payee'])->whereNull('n_mandat')->count());
        $this->assertSame(0, Facture::query()->where('statut', 'payee')->whereNull('date_paiement')->count());
        $this->assertSame(Facture::count(), (int) DB::table('facture_etapes')->where('vers', 'recue')->count());
        $this->assertGreaterThan(0, DB::table('bordereaux')->count());
        $this->assertGreaterThan(0, AlertesSettings::requeteRetards()->count());
        $this->assertGreaterThan(0, DetecteurDoublons::requeteQualite()->count());

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('factures.index'))->assertOk();
        $this->actingAs($admin)->get(route('retards.index'))->assertOk();
        $this->actingAs($admin)->get(route('exercices.index'))->assertOk();
        $this->actingAs($admin)->get(route('bordereaux.index'))->assertOk();

        $this->artisan('demo:supprimer', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, Facture::count());
        $this->assertSame(0, DB::table('bordereaux')->count());
        $this->assertSame([$vraiFournisseur->id], Fournisseur::query()->pluck('id')->all());
        $this->assertTrue(Service::query()->whereKey($vraiService->id)->exists());
        $this->assertSame([$courant->id], Exercice::query()->pluck('id')->all());
        $this->assertNull(DB::table('settings')->where('key', DemoSeeder::SETTING)->first());
    }
}
