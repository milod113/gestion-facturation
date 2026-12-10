<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Models\Marche;
use App\Support\ExcelSettings;
use App\Support\MontantEnLettres;
use App\Support\PdfSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Concerns\DonneesFacturation;
use Tests\TestCase;

class DocumentsEtPagesTest extends TestCase
{
    use DonneesFacturation, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDonnees();
    }

    public function test_every_page_opens_for_an_administrator(): void
    {
        $this->credit(1000000);
        $facture = $this->facture([], StatutFacture::Engagee);
        $marche = Marche::create(['type' => 'convention', 'numero' => 'C-1', 'objet' => 'Maintenance', 'fournisseur_id' => $this->fournisseur->id, 'exercice_id' => $this->exercice->id, 'date_signature' => now()->toDateString(), 'montant' => 900000, 'statut' => 'en_cours']);
        $admin = $this->utilisateur();

        $pages = [
            route('dashboard'), route('factures.index'), route('factures.create'), route('factures.show', $facture),
            route('fournisseurs.index'), route('fournisseurs.create'), route('fournisseurs.show', $this->fournisseur), route('fournisseurs.edit', $this->fournisseur),
            route('marches.index'), route('marches.create'), route('marches.show', $marche), route('marches.edit', $marche),
            route('bordereaux.index'), route('bordereaux.create'), route('budget.index'), route('referentiels.index'), route('qualite.index'), route('rapports.index'),
            route('rappels.index'), route('help'), route('admin.users.index'), route('admin.journal.index'),
            route('admin.settings.pdf'), route('admin.settings.excel'), route('admin.settings.backup'), route('profile.edit'),
        ];
        foreach ($pages as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get(route('search', ['q' => 'FA-']))->assertOk()->assertJsonStructure(['factures']);
    }

    public function test_documents_are_generated(): void
    {
        $this->credit(1000000);
        $facture = $this->facture([], StatutFacture::Engagee);
        $admin = $this->utilisateur();

        foreach ([route('factures.fiche-engagement', $facture), route('factures.etat'), route('fournisseurs.releve', $this->fournisseur)] as $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }

    public function test_excel_export_follows_the_list_filters_and_totals(): void
    {
        $this->facture(['montant_ht' => 1000, 'montant_tva' => 190, 'montant_ttc' => 1190]);
        $this->facture(['montant_ht' => 2000, 'montant_tva' => 380, 'montant_ttc' => 2380], StatutFacture::Payee);

        $rows = $this->rows($this->actingAs($this->utilisateur('Consultation'))->get(route('factures.export')));

        $this->assertSame(collect(ExcelSettings::defaults()['columns'])->where('enabled', true)->pluck('label')->all(), $rows[0]);
        $this->assertCount(4, $rows); // en-tete, 2 factures, total
        $this->assertSame('Total', $rows[3][0]);
        $this->assertEquals(3570, end($rows[3]) ?: $rows[3][array_search('Montant TTC', $rows[0])]);

        $payees = $this->rows($this->actingAs($this->utilisateur('Consultation'))->get(route('factures.export', ['statut' => 'payee'])));
        $this->assertCount(3, $payees);
    }

    public function test_settings_previews_work_on_an_empty_database(): void
    {
        $admin = $this->utilisateur();
        foreach (array_keys(PdfSettings::DOCUMENTS) as $type) {
            $this->actingAs($admin)->post(route('admin.settings.pdf.preview'), [...PdfSettings::defaults(), 'document_type' => $type])->assertOk()->assertHeader('content-type', 'application/pdf');
        }
        $this->actingAs($admin)->post(route('admin.settings.excel.preview'), ExcelSettings::defaults())->assertOk()->assertJsonPath('total', 0);
    }

    public function test_amounts_are_written_in_french_words(): void
    {
        $this->assertSame('Mille deux cent quatre-vingts dinars algériens et cinquante centimes', MontantEnLettres::dinars(1280.50));
        $this->assertSame('Soixante et onze dinars algériens', MontantEnLettres::dinars(71));
        $this->assertSame('Deux cents dinars algériens', MontantEnLettres::dinars(200));
        $this->assertSame('Deux cent mille dinars algériens', MontantEnLettres::dinars(200000));
        $this->assertSame('Un million de dinars algériens', MontantEnLettres::dinars(1000000));
        $this->assertSame('Un million deux cent trente-quatre mille cinq cent soixante-sept dinars algériens et quatre-vingt-neuf centimes', MontantEnLettres::dinars(1234567.89));
    }

    public function test_quality_checks_find_invoices_without_budget_line(): void
    {
        $this->facture(['imputation_id' => null]);
        $this->actingAs($this->utilisateur())->get(route('qualite.index', ['controle' => 'sans_imputation']))
            ->assertInertia(fn ($page) => $page->component('Qualite/Index')->has('lignes.data', 1));
    }

    private function rows(TestResponse $response): array
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $response->streamedContent());
        $reader = new Reader();
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();
        unlink($path);

        return $rows;
    }
}
