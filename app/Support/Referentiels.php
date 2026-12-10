<?php

namespace App\Support;

use App\Enums\StatutFacture;
use App\Models\Exercice;
use App\Models\Imputation;
use App\Models\Marche;
use App\Models\Service;

/** Listes de reference envoyees aux formulaires et aux filtres. */
class Referentiels
{
    public static function pourFiltres(): array
    {
        return [
            'services' => Service::query()->orderBy('code')->get(['id', 'code', 'nom']),
            'imputations' => Imputation::query()->orderBy('code')->get(['id', 'code', 'libelle']),
            'exercices' => Exercice::query()->orderByDesc('annee')->get(['id', 'annee', 'statut']),
            'statuts' => StatutFacture::options(),
        ];
    }

    public static function pourFormulaire(): array
    {
        return [
            'services' => Service::query()->where('actif', true)->orderBy('code')->get(['id', 'code', 'nom']),
            'imputations' => Imputation::query()->where('actif', true)->orderBy('code')->get(['id', 'code', 'libelle']),
            'exercices' => Exercice::query()->ouverts()->orderByDesc('annee')->get(['id', 'annee']),
            'marches' => Marche::query()->where('statut', 'en_cours')->orderByDesc('date_signature')
                ->get(['id', 'type', 'numero', 'objet', 'fournisseur_id', 'imputation_id', 'service_id', 'montant'])
                ->map(fn (Marche $marche) => [...$marche->only('id', 'numero', 'objet', 'fournisseur_id', 'imputation_id', 'service_id', 'montant'), 'type' => Marche::TYPES[$marche->type] ?? $marche->type]),
        ];
    }
}
