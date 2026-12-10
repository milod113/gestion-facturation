<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Facture;
use App\Models\Fournisseur;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Anomalies a corriger dans les factures et les fournisseurs. */
class QualiteController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $controles = $this->controles();
        $comptes = collect($controles)->map(fn (array $controle) => $controle['query']()->count());
        $choisi = $request->string('controle')->value();
        if (! isset($controles[$choisi])) {
            $choisi = $comptes->filter()->keys()->first() ?? array_key_first($controles);
        }
        $controle = $controles[$choisi];

        $lignes = $controle['entite'] === 'facture'
            ? $controle['query']()->with('fournisseur:id,code,raison_sociale', 'imputation:id,code', 'service:id,code')->latest('date_reception')->paginate(25)->withQueryString()
                ->through(fn (Facture $facture) => [...$facture->only('id', 'numero_facture', 'date_facture', 'montant_ttc'), 'statut' => $facture->statut->value,
                    'jours' => $facture->joursALEtape(), 'fournisseur' => $facture->fournisseur?->raison_sociale, 'imputation' => $facture->imputation?->code, 'service' => $facture->service?->code])
            : $controle['query']()->orderBy('raison_sociale')->paginate(25)->withQueryString()
                ->through(fn (Fournisseur $fournisseur) => [...$fournisseur->only('id', 'code', 'raison_sociale', 'nif', 'rc', 'rib'), 'manquants' => $fournisseur->champsManquants()]);

        return Inertia::render('Qualite/Index', [
            'controles' => collect($controles)->map(fn (array $controle, string $cle) => [
                'cle' => $cle, 'label' => $controle['label'], 'description' => $controle['description'], 'gravite' => $controle['gravite'], 'entite' => $controle['entite'], 'nombre' => $comptes[$cle],
            ])->values(),
            'choisi' => $choisi,
            'lignes' => $lignes,
            'statuts' => StatutFacture::options(),
        ]);
    }

    private function controles(): array
    {
        $nonPayees = fn () => Facture::query()->where('statut', '!=', StatutFacture::Payee->value);

        return [
            'sans_imputation' => ['label' => 'Factures sans imputation', 'description' => 'Elles ne pourront pas être engagées.', 'gravite' => 'erreur', 'entite' => 'facture',
                'query' => fn () => $nonPayees()->whereNull('imputation_id')],
            'montant_nul' => ['label' => 'Factures à montant nul', 'description' => 'Montant TTC égal à zéro.', 'gravite' => 'erreur', 'entite' => 'facture',
                'query' => fn () => Facture::query()->where('montant_ttc', '<=', 0)],
            'rejetees' => ['label' => 'Rejetées par le CF', 'description' => 'À corriger puis à réengager.', 'gravite' => 'attention', 'entite' => 'facture',
                'query' => fn () => Facture::query()->where('statut', StatutFacture::Rejetee->value)],
            'bloquees' => ['label' => 'Bloquées depuis plus de '.DashboardController::JOURS_BLOCAGE.' jours', 'description' => 'Aucun changement d\'étape depuis longtemps.', 'gravite' => 'attention', 'entite' => 'facture',
                'query' => fn () => $nonPayees()->where('statut_at', '<', now()->subDays(DashboardController::JOURS_BLOCAGE))],
            'doublons' => ['label' => 'Doublons possibles', 'description' => 'Même fournisseur, même montant et même date que une autre facture.', 'gravite' => 'attention', 'entite' => 'facture',
                'query' => fn () => Facture::query()->whereExists(fn ($query) => $query->selectRaw(1)->from('factures as autre')
                    ->whereColumn('autre.fournisseur_id', 'factures.fournisseur_id')->whereColumn('autre.montant_ttc', 'factures.montant_ttc')
                    ->whereColumn('autre.date_facture', 'factures.date_facture')->whereColumn('autre.id', '!=', 'factures.id'))],
            'sans_service' => ['label' => 'Factures sans service', 'description' => 'Service destinataire non renseigné.', 'gravite' => 'info', 'entite' => 'facture',
                'query' => fn () => Facture::query()->whereNull('service_id')],
            'fournisseurs_incomplets' => ['label' => 'Fournisseurs incomplets', 'description' => 'NIF, RC ou RIB manquant (nécessaires au mandatement).', 'gravite' => 'info', 'entite' => 'fournisseur',
                'query' => fn () => Fournisseur::query()->where('actif', true)->where(fn (Builder $query) => $query
                    ->whereNull('nif')->orWhere('nif', '')->orWhereNull('rc')->orWhere('rc', '')->orWhereNull('rib')->orWhere('rib', ''))],
        ];
    }
}
