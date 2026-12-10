<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Exports\FacturesSpreadsheet;
use App\Models\Credit;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\Imputation;
use App\Models\Service;
use App\Support\DocumentPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Documents produits a partir des factures : fiche d engagement, etat recapitulatif, releve fournisseur, export Excel. */
class FactureDocumentController extends Controller
{
    public function ficheEngagement(Facture $facture)
    {
        $facture->load('fournisseur', 'service', 'imputation', 'exercice', 'marche', 'lignes');

        return DocumentPdf::make('engagement', ['facture' => $facture, 'budget' => self::budgetEngagement($facture)])
            ->stream('fiche-engagement-'.str($facture->numero_facture)->slug().'.pdf');
    }

    /** Credit ouvert, engagements anterieurs (hors cette facture) et disponible apres cet engagement. */
    public static function budgetEngagement(Facture $facture): ?array
    {
        $credit = $facture->imputation_id
            ? Credit::query()->where('exercice_id', $facture->exercice_id)->where('imputation_id', $facture->imputation_id)->first()
            : null;
        if (! $credit) {
            return null;
        }
        $anterieur = $credit->engage($facture->id);

        return ['ouvert' => (float) $credit->montant, 'anterieur' => $anterieur, 'disponible' => (float) $credit->montant - $anterieur - (float) $facture->montant_ttc];
    }

    /** Etat recapitulatif des factures de la liste (memes filtres), groupe par fournisseur. */
    public function etat(Request $request)
    {
        $filtres = FactureController::filtresDepuis($request);
        $factures = Facture::query()->filtrer($filtres)->with('fournisseur:id,code,raison_sociale', 'service:id,code', 'imputation:id,code')
            ->orderBy('date_facture')->orderBy('id')->get();

        $groupes = $factures->groupBy('fournisseur_id')->map(fn (Collection $groupe) => [
            'libelle' => $groupe->first()->fournisseur?->raison_sociale.' ('.$groupe->first()->fournisseur?->code.')',
            'factures' => $groupe,
            'total' => $groupe->sum(fn (Facture $facture) => (float) $facture->montant_ttc),
        ])->sortBy('libelle')->values();

        return DocumentPdf::make('etat', [
            'titre' => 'État récapitulatif des factures',
            'sousTitre' => $this->descriptionFiltres($filtres),
            'groupes' => $groupes,
            'nombre' => $factures->count(),
        ], orientation: 'landscape')->stream('etat-factures.pdf');
    }

    /** Releve des factures d un fournisseur, groupe par exercice. */
    public function releve(Request $request, Fournisseur $fournisseur)
    {
        $exercice = $request->filled('exercice_id') ? Exercice::query()->find($request->integer('exercice_id')) : null;
        $factures = $fournisseur->factures()->with('service:id,code', 'imputation:id,code', 'exercice:id,annee')
            ->when($exercice, fn ($query) => $query->where('exercice_id', $exercice->id))
            ->orderBy('date_facture')->get();

        $groupes = $factures->groupBy(fn (Facture $facture) => $facture->exercice?->annee)->sortKeysDesc()->map(fn (Collection $groupe, $annee) => [
            'libelle' => "Exercice {$annee}",
            'factures' => $groupe,
            'total' => $groupe->sum(fn (Facture $facture) => (float) $facture->montant_ttc),
        ])->values();

        return DocumentPdf::make('releve', [
            'titre' => 'Relevé des factures — '.$fournisseur->raison_sociale,
            'sousTitre' => trim("Code {$fournisseur->code}".($fournisseur->nif ? " · NIF {$fournisseur->nif}" : '').($exercice ? " · exercice {$exercice->annee}" : ' · tous exercices')),
            'groupes' => $groupes,
            'nombre' => $factures->count(),
        ], orientation: 'landscape')->stream('releve-'.str($fournisseur->code)->slug().'.pdf');
    }

    public function export(Request $request): StreamedResponse
    {
        $filtres = FactureController::filtresDepuis($request);

        return FacturesSpreadsheet::download(Facture::query()->filtrer($filtres), $this->descriptionFiltres($filtres));
    }

    private function descriptionFiltres(array $filtres): string
    {
        $parties = [
            isset($filtres['exercice_id']) ? 'Exercice '.Exercice::query()->whereKey($filtres['exercice_id'])->value('annee') : 'Tous exercices',
            isset($filtres['statut']) ? 'Étape : '.StatutFacture::from($filtres['statut'])->label() : null,
            isset($filtres['service_fait']) ? ($filtres['service_fait'] === 'oui' ? 'Avec attestation de service fait' : 'Sans attestation de service fait') : null,
            isset($filtres['fournisseur_id']) ? 'Fournisseur : '.Fournisseur::query()->whereKey($filtres['fournisseur_id'])->value('raison_sociale') : null,
            isset($filtres['service_id']) ? 'Service : '.Service::query()->whereKey($filtres['service_id'])->value('code') : null,
            isset($filtres['imputation_id']) ? 'Imputation : '.Imputation::query()->whereKey($filtres['imputation_id'])->value('code') : null,
            isset($filtres['du']) || isset($filtres['au']) ? 'Période : '.($filtres['du'] ?? '…').' au '.($filtres['au'] ?? '…') : null,
            isset($filtres['recherche']) ? 'Recherche : '.$filtres['recherche'] : null,
        ];

        return implode(' · ', array_filter($parties));
    }
}
