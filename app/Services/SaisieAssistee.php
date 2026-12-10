<?php

namespace App\Services;

use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\Imputation;
use App\Models\Marche;
use App\Models\Service;

/**
 * Valeurs proposees pour une nouvelle facture d un fournisseur, d apres son marche ou bon de commande en cours
 * et sa derniere facture : marche, service, imputation, n° de bon, taux de TVA habituel et lignes.
 */
class SaisieAssistee
{
    public const TAUX = [19, 9, 0];

    public const MAX_LIGNES = 30;

    public function pour(Fournisseur $fournisseur, ?int $ignorer = null): array
    {
        $derniere = $fournisseur->factures()->with('lignes')
            ->when($ignorer, fn ($query) => $query->whereKeyNot($ignorer))
            ->latest('date_reception')->latest('id')->first();
        $marche = $this->marche($fournisseur, $derniere);

        $serviceId = $this->actif(Service::class, $marche?->service_id) ?? $this->actif(Service::class, $derniere?->service_id);
        $imputationId = $this->actif(Imputation::class, $marche?->imputation_id) ?? $this->actif(Imputation::class, $derniere?->imputation_id);

        return [
            'marche' => $marche ? [
                'id' => $marche->id,
                'numero' => $marche->numero,
                'type' => Marche::TYPES[$marche->type] ?? $marche->type,
                'objet' => $marche->objet,
                'montant' => (float) $marche->montant,
                'reste' => (float) $marche->montant - $marche->facture($ignorer),
            ] : null,
            'derniere' => $derniere ? [
                'id' => $derniere->id,
                'numero_facture' => $derniere->numero_facture,
                'date_reception' => $derniere->date_reception?->toDateString(),
                'montant_ttc' => (float) $derniere->montant_ttc,
            ] : null,
            'valeurs' => [
                'marche_id' => $marche?->id,
                'service_id' => $serviceId,
                'imputation_id' => $imputationId,
                'n_bon' => $marche?->type === 'bon_commande' ? $marche->numero : null,
            ],
            'taux_tva' => $derniere ? $this->tauxHabituel($derniere) : null,
            'lignes' => $derniere ? $derniere->lignes->take(self::MAX_LIGNES)->map(fn ($ligne) => [
                'designation' => $ligne->designation,
                'quantite' => (float) $ligne->quantite,
                'prix_unitaire' => (float) $ligne->prix_unitaire,
                'taux_tva' => (float) $ligne->taux_tva,
            ])->values()->all() : [],
        ];
    }

    /**
     * Marche en cours a proposer : celui de la derniere facture s il reste a facturer dessus,
     * sinon le plus recent du fournisseur qui n est pas entierement consomme.
     */
    private function marche(Fournisseur $fournisseur, ?Facture $derniere): ?Marche
    {
        $enCours = $fournisseur->marches()->where('statut', 'en_cours')->latest('date_signature')->latest('id')->get();
        $disponible = fn (Marche $marche) => (float) $marche->montant - $marche->facture() > 0;

        $precedent = $derniere?->marche_id ? $enCours->firstWhere('id', $derniere->marche_id) : null;
        if ($precedent && $disponible($precedent)) {
            return $precedent;
        }

        return $enCours->first($disponible);
    }

    /** @param class-string<Service|Imputation> $modele */
    private function actif(string $modele, ?int $id): ?int
    {
        return $id && $modele::query()->whereKey($id)->where('actif', true)->exists() ? $id : null;
    }

    /** Taux de TVA de la derniere facture (le plus frequent de ses lignes), s il fait partie des taux courants. */
    private function tauxHabituel(Facture $facture): ?int
    {
        if ($facture->lignes->isNotEmpty()) {
            $taux = (float) $facture->lignes->countBy(fn ($ligne) => (string) (float) $ligne->taux_tva)->sortDesc()->keys()->first();
        } elseif ((float) $facture->montant_ht > 0) {
            $taux = (float) $facture->montant_tva / (float) $facture->montant_ht * 100;
        } else {
            return null;
        }

        foreach (self::TAUX as $courant) {
            if (abs($taux - $courant) < 0.5) {
                return $courant;
            }
        }

        return null;
    }
}
