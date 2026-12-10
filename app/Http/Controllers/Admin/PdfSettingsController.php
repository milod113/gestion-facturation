<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatutFacture;
use App\Http\Controllers\Controller;
use App\Models\Bordereau;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\FactureLigne;
use App\Models\Fournisseur;
use App\Models\Imputation;
use App\Models\Service;
use App\Models\Setting;
use App\Support\DocumentPdf;
use App\Support\PdfSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PdfSettingsController extends Controller
{
    public function edit(): Response
    {
        $saved = Setting::query()->with('updatedBy:id,name')->find(PdfSettings::KEY);

        return Inertia::render('Admin/Settings/Pdf', [
            'settings' => PdfSettings::current(),
            'defaults' => PdfSettings::defaults(),
            'options' => ['fonts' => PdfSettings::FONTS, 'documents' => PdfSettings::DOCUMENTS],
            'customLogo' => PdfSettings::hasCustomLogo(),
            'logo' => PdfSettings::logoDataUri(),
            'lastUpdate' => $saved ? ['at' => $saved->updated_at, 'by' => $saved->updatedBy?->name] : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        PdfSettings::save($request->validate(PdfSettings::rules()), $request->user()->id);

        return back()->with('success', 'Paramètres des documents PDF enregistrés.');
    }

    public function reset(Request $request): RedirectResponse
    {
        PdfSettings::save(PdfSettings::defaults(), $request->user()->id);

        return back()->with('success', 'Paramètres des documents PDF remis par défaut.');
    }

    /** Affiche un document avec les parametres non enregistres, sur des donnees d exemple. */
    public function preview(Request $request)
    {
        $settings = $request->validate([...PdfSettings::rules(), 'document_type' => ['required', Rule::in(array_keys(PdfSettings::DOCUMENTS))]]);
        $type = $settings['document_type'];
        unset($settings['document_type']);
        $factures = $this->exemples();

        $donnees = match ($type) {
            'attestation' => ['facture' => $factures->first()->forceFill(['service_fait_le' => now()->subDays(19)->toDateString(), 'service_fait_signataire' => 'M. Benali, chef du service Pharmacie'])],
            'engagement' => ['facture' => $factures->first(), 'budget' => ['ouvert' => 5000000, 'anterieur' => 1240500, 'disponible' => 5000000 - 1240500 - (float) $factures->first()->montant_ttc]],
            'credits', 'mandats', 'dettes' => self::exempleRapport($type),
            'bordereau' => ['bordereau' => new Bordereau(['numero' => now()->year.'/001', 'date_envoi' => now()->toDateString(), 'destinataire' => 'Monsieur le Contrôleur financier']), 'factures' => $factures],
            default => [
                'titre' => $type === 'releve' ? 'Relevé des factures — '.$factures->first()->fournisseur->raison_sociale : 'État récapitulatif des factures',
                'sousTitre' => 'Exercice '.now()->year,
                'groupes' => $factures->groupBy(fn ($facture) => $facture->fournisseur->raison_sociale)->map(fn (Collection $groupe, $nom) => [
                    'libelle' => $nom, 'factures' => $groupe, 'total' => $groupe->sum(fn ($facture) => (float) $facture->montant_ttc)])->values(),
                'nombre' => $factures->count(),
            ],
        };

        return DocumentPdf::make($type, $donnees, $settings, in_array($type, ['etat', 'releve', 'credits', 'mandats', 'dettes'], true) ? 'landscape' : 'portrait', apercu: true)->stream('apercu.pdf');
    }

    public function uploadLogo(Request $request): RedirectResponse
    {
        $request->validate(['logo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048']]);
        Storage::disk('local')->put(PdfSettings::LOGO_PATH, $request->file('logo')->get());

        return back()->with('success', 'Logo des documents remplacé.');
    }

    public function deleteLogo(): RedirectResponse
    {
        Storage::disk('local')->delete(PdfSettings::LOGO_PATH);

        return back()->with('success', 'Logo d\'origine du CHU rétabli.');
    }

    /** Donnees fictives des rapports officiels, dans le format produit par App\Services\RapportsOfficiels. */
    private static function exempleRapport(string $type): array
    {
        $annee = now()->year;
        if ($type === 'credits') {
            $ligne = fn (string $code, string $libelle, string $chapitre, float $ouvert, float $engage, float $mandate, float $attente) => [
                'imputation' => ['code' => $code, 'libelle' => $libelle, 'chapitre' => $chapitre],
                'ouvert' => $ouvert, 'engage' => $engage, 'mandate' => $mandate, 'en_attente' => $attente,
                'disponible' => $ouvert - $engage, 'taux' => round($engage / $ouvert * 100, 1)];
            $lignes = collect([
                $ligne('22-01', 'Produits pharmaceutiques', '22', 38810000, 31240500, 27410000, 1530000),
                $ligne('22-02', 'Consommables médicaux', '22', 12500000, 9120000, 8015000, 412500),
                $ligne('25-01', 'Entretien des bâtiments', '25', 6000000, 2150000, 1980000, 0),
            ]);
            $totaux = fn ($groupe) => [...collect(['ouvert', 'engage', 'mandate', 'en_attente', 'disponible'])->mapWithKeys(fn ($cle) => [$cle => $groupe->sum($cle)])->all(),
                'taux' => round($groupe->sum('engage') / $groupe->sum('ouvert') * 100, 1)];

            return ['titre' => 'Situation des crédits', 'sousTitre' => "Exercice {$annee} · situation au ".now()->format('d/m/Y'),
                'chapitres' => $lignes->groupBy(fn ($ligne) => $ligne['imputation']['chapitre'])->map(fn ($groupe, $chapitre) => ['libelle' => $chapitre, 'lignes' => $groupe->values()->all(), 'totaux' => $totaux($groupe)])->values()->all(),
                'totaux' => $totaux($lignes)];
        }
        if ($type === 'mandats') {
            $lignes = [
                ['n_mandat' => "{$annee}/0412", 'date_mandat' => now()->subDays(12)->format('d/m/Y'), 'fournisseur' => 'SARL Médi-Équipement', 'fournisseur_code' => 'F001', 'facture' => 'FA-2026-0142', 'date_facture' => now()->subDays(40)->format('d/m/Y'), 'imputation' => '22-01', 'montant' => 1820700.00, 'paye_le' => now()->subDays(3)->format('d/m/Y')],
                ['n_mandat' => "{$annee}/0413", 'date_mandat' => now()->subDays(12)->format('d/m/Y'), 'fournisseur' => 'EURL Bureau Plus', 'fournisseur_code' => 'F002', 'facture' => '2026/88', 'date_facture' => now()->subDays(35)->format('d/m/Y'), 'imputation' => '25-01', 'montant' => 102340.00, 'paye_le' => null],
            ];

            return ['titre' => 'État des mandats émis', 'sousTitre' => "Mandats · Exercice {$annee}", 'lignes' => $lignes, 'total' => 1923040.00, 'paye' => 1820700.00,
                'recapitulatif' => [['code' => '22-01', 'libelle' => 'Produits pharmaceutiques', 'nombre' => 1, 'montant' => 1820700.00, 'paye' => 1820700.00], ['code' => '25-01', 'libelle' => 'Entretien des bâtiments', 'nombre' => 1, 'montant' => 102340.00, 'paye' => 0]]];
        }
        $lignes = [
            ['facture' => 'FA-2026-0156', 'date_facture' => now()->subDays(130)->format('d/m/Y'), 'recue_le' => now()->subDays(126)->format('d/m/Y'), 'exercice' => $annee, 'jours' => 126, 'etape' => 'Mandatée', 'mandat' => "{$annee}/0398", 'montant' => 490875.00],
            ['facture' => 'FA-2026-0171', 'date_facture' => now()->subDays(22)->format('d/m/Y'), 'recue_le' => now()->subDays(20)->format('d/m/Y'), 'exercice' => $annee, 'jours' => 20, 'etape' => 'Engagée', 'mandat' => null, 'montant' => 1215000.00],
        ];

        return ['titre' => 'État des dettes fournisseurs', 'sousTitre' => 'Arrêté au '.now()->format('d/m/Y').' · Factures reçues non payées · Tous exercices',
            'fournisseurs' => [['libelle' => 'SARL Médi-Équipement', 'code' => 'F001', 'lignes' => $lignes, 'total' => 1705875.00]],
            'anciennete' => \App\Services\RapportsOfficiels::anciennete(collect($lignes)), 'total' => 1705875.00, 'mandate' => 490875.00, 'nombre' => 2];
    }

    /** Factures fictives (non enregistrees) pour l apercu, meme quand la base est vide. */
    private function exemples(): Collection
    {
        $exercice = new Exercice(['annee' => now()->year, 'statut' => 'ouvert']);
        $imputation = new Imputation(['code' => '22-01', 'libelle' => 'Produits pharmaceutiques']);
        $service = new Service(['code' => 'PHARMACIE', 'nom' => 'Pharmacie']);
        $fournisseurs = [
            new Fournisseur(['code' => 'F001', 'raison_sociale' => 'SARL Médi-Équipement', 'adresse' => 'Zone industrielle, Tlemcen', 'nif' => '000213012345678', 'rc' => '13/00-0123456 B 19', 'rib' => '00799999000123456789', 'banque' => 'BNA']),
            new Fournisseur(['code' => 'F002', 'raison_sociale' => 'EURL Bureau Plus', 'adresse' => 'Rue de la Paix, Oran']),
        ];

        return collect([[0, 'FA-2026-0142', 1530000.00, 290700.00], [0, 'FA-2026-0156', 412500.00, 78375.00], [1, '2026/88', 86000.00, 16340.00]])
            ->map(function (array $exemple, int $index) use ($exercice, $imputation, $service, $fournisseurs) {
                [$f, $numero, $ht, $tva] = $exemple;
                $facture = new Facture(['numero_facture' => $numero, 'date_facture' => now()->subDays(20 - $index * 4)->toDateString(), 'date_reception' => now()->subDays(18 - $index * 4)->toDateString(),
                    'montant_ht' => $ht, 'montant_tva' => $tva, 'montant_ttc' => $ht + $tva, 'n_bon' => 'BC-'.(310 + $index)]);
                $facture->statut = StatutFacture::Engagee;
                $facture->setRelation('fournisseur', $fournisseurs[$f])->setRelation('exercice', $exercice)->setRelation('imputation', $imputation)
                    ->setRelation('service', $service)->setRelation('marche', null)
                    ->setRelation('lignes', collect([new FactureLigne(['designation' => 'Fourniture conforme au bon de commande', 'quantite' => 1, 'prix_unitaire' => $ht, 'taux_tva' => 19])]));

                return $facture;
            });
    }
}
