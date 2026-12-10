<?php

namespace App\Services;

use App\Enums\StatutFacture;
use App\Http\Controllers\BudgetController;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\Imputation;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Donnees des rapports officiels imprimes (situation des credits, etat des mandats, etat des dettes).
 * Les vues PDF ne recoivent que des tableaux simples, ce qui permet aussi l apercu avec des donnees d exemple.
 */
class RapportsOfficiels
{
    /** Tranches d anciennete des dettes, en jours depuis la reception. */
    public const TRANCHES = [[0, 30, '0 à 30 jours'], [31, 60, '31 à 60 jours'], [61, 90, '61 à 90 jours'], [91, null, 'Plus de 90 jours']];

    /** Situation des credits de l exercice, groupee par chapitre avec sous-totaux. */
    public static function credits(Exercice $exercice): array
    {
        $lignes = collect(BudgetController::situation($exercice));
        $chapitres = $lignes->groupBy(fn (array $ligne) => trim((string) $ligne['imputation']['chapitre']) ?: 'Sans chapitre')
            ->sortKeys()
            ->map(fn (Collection $groupe, string $chapitre) => ['libelle' => $chapitre, 'lignes' => $groupe->values()->all(), 'totaux' => self::totauxCredits($groupe)])
            ->values()->all();

        return [
            'titre' => 'Situation des crédits',
            'sousTitre' => "Exercice {$exercice->annee}".($exercice->estOuvert() ? '' : ' (clos)').' · situation au '.now()->format('d/m/Y'),
            'chapitres' => $chapitres,
            'totaux' => self::totauxCredits($lignes),
        ];
    }

    /**
     * Mandats emis, dans l ordre des dates et des numeros, avec un recapitulatif par imputation.
     *
     * @param  array{exercice_id?: int, du?: string, au?: string, imputation_id?: int, service_id?: int}  $filtres
     */
    public static function mandats(array $filtres): array
    {
        $factures = Facture::query()->whereNotNull('n_mandat')->whereIn('statut', [StatutFacture::Mandatee->value, StatutFacture::Payee->value])
            ->when($filtres['exercice_id'] ?? null, fn (Builder $query, $id) => $query->where('exercice_id', $id))
            ->when($filtres['du'] ?? null, fn (Builder $query, $date) => $query->whereDate('date_mandat', '>=', $date))
            ->when($filtres['au'] ?? null, fn (Builder $query, $date) => $query->whereDate('date_mandat', '<=', $date))
            ->when($filtres['imputation_id'] ?? null, fn (Builder $query, $id) => $query->where('imputation_id', $id))
            ->when($filtres['service_id'] ?? null, fn (Builder $query, $id) => $query->where('service_id', $id))
            ->with('fournisseur:id,code,raison_sociale', 'imputation:id,code,libelle')
            ->orderBy('date_mandat')->orderBy('n_mandat')->orderBy('id')->get();

        $lignes = $factures->map(fn (Facture $facture) => [
            'n_mandat' => $facture->n_mandat,
            'date_mandat' => $facture->date_mandat?->format('d/m/Y'),
            'fournisseur' => $facture->fournisseur?->raison_sociale,
            'fournisseur_code' => $facture->fournisseur?->code,
            'facture' => $facture->numero_facture,
            'date_facture' => $facture->date_facture?->format('d/m/Y'),
            'imputation' => $facture->imputation?->code,
            'montant' => (float) $facture->montant_ttc,
            'paye_le' => $facture->statut === StatutFacture::Payee ? ($facture->date_paiement?->format('d/m/Y') ?? 'oui') : null,
        ])->all();

        $recapitulatif = $factures->groupBy(fn (Facture $facture) => $facture->imputation_id ?? 0)
            ->map(fn (Collection $groupe) => [
                'code' => $groupe->first()->imputation?->code ?? '—',
                'libelle' => $groupe->first()->imputation?->libelle ?? 'Sans imputation',
                'nombre' => $groupe->count(),
                'montant' => $groupe->sum(fn (Facture $facture) => (float) $facture->montant_ttc),
                'paye' => $groupe->filter(fn (Facture $facture) => $facture->statut === StatutFacture::Payee)->sum(fn (Facture $facture) => (float) $facture->montant_ttc),
            ])->sortBy('code')->values()->all();

        $total = array_sum(array_column($lignes, 'montant'));

        return [
            'titre' => 'État des mandats émis',
            'sousTitre' => self::description($filtres, 'Mandats'),
            'lignes' => $lignes,
            'recapitulatif' => $recapitulatif,
            'total' => $total,
            'paye' => array_sum(array_column($recapitulatif, 'paye')),
        ];
    }

    /**
     * Factures recues et non payees a la date d arrete, groupees par fournisseur, avec leur anciennete.
     * Une facture payee apres la date d arrete compte encore comme une dette a cette date.
     *
     * @param  array{arrete_au?: string, exercice_id?: int, service_id?: int}  $filtres
     */
    public static function dettes(array $filtres): array
    {
        $arrete = CarbonImmutable::parse($filtres['arrete_au'] ?? now()->toDateString())->startOfDay();
        $jour = $arrete->toDateString();

        $factures = Facture::query()->whereDate('date_reception', '<=', $jour)
            ->where(fn (Builder $query) => $query->where('statut', '!=', StatutFacture::Payee->value)->orWhereDate('date_paiement', '>', $jour))
            ->when($filtres['exercice_id'] ?? null, fn (Builder $query, $id) => $query->where('exercice_id', $id))
            ->when($filtres['service_id'] ?? null, fn (Builder $query, $id) => $query->where('service_id', $id))
            ->with('fournisseur:id,code,raison_sociale', 'exercice:id,annee')
            ->with(['etapes' => fn ($query) => $query->select('id', 'facture_id', 'vers', 'created_at')->where('created_at', '<=', $arrete->endOfDay())->orderBy('created_at')->orderBy('id')])
            ->withCount('etapes')
            ->orderBy('date_reception')->orderBy('id')->get();

        $ligne = function (Facture $facture) use ($arrete, $jour) {
            $mandate = $facture->n_mandat && $facture->date_mandat && $facture->date_mandat->toDateString() <= $jour;

            return [
                'facture' => $facture->numero_facture,
                'date_facture' => $facture->date_facture?->format('d/m/Y'),
                'recue_le' => $facture->date_reception?->format('d/m/Y'),
                'exercice' => $facture->exercice?->annee,
                'jours' => (int) $facture->date_reception->startOfDay()->diffInDays($arrete),
                'etape' => $mandate ? StatutFacture::Mandatee->label() : self::etapeAu($facture)->label(),
                'mandat' => $mandate ? $facture->n_mandat : null,
                'montant' => (float) $facture->montant_ttc,
            ];
        };

        $fournisseurs = $factures->groupBy('fournisseur_id')->map(function (Collection $groupe) use ($ligne) {
            $lignes = $groupe->map($ligne)->values()->all();

            return [
                'libelle' => $groupe->first()->fournisseur?->raison_sociale,
                'code' => $groupe->first()->fournisseur?->code,
                'lignes' => $lignes,
                'total' => array_sum(array_column($lignes, 'montant')),
            ];
        })->sortByDesc('total')->values()->all();

        $toutes = collect($fournisseurs)->flatMap(fn (array $fournisseur) => $fournisseur['lignes']);

        return [
            'titre' => 'État des dettes fournisseurs',
            'sousTitre' => 'Arrêté au '.$arrete->format('d/m/Y').' · '.self::description($filtres, 'Factures reçues non payées', avecPeriode: false),
            'fournisseurs' => $fournisseurs,
            'anciennete' => self::anciennete($toutes),
            'total' => $toutes->sum('montant'),
            'mandate' => $toutes->whereNotNull('mandat')->sum('montant'),
            'nombre' => $toutes->count(),
        ];
    }

    /**
     * Etape d une facture non mandatee a la date d arrete, d apres l historique du circuit charge jusqu a cette date.
     * Un mandat ou un paiement posterieur ne compte pas : la facture etait alors au plus « visee ».
     */
    private static function etapeAu(Facture $facture): StatutFacture
    {
        $avantMandat = fn (StatutFacture $statut) => in_array($statut, [StatutFacture::Mandatee, StatutFacture::Payee], true) ? StatutFacture::Visee : $statut;
        $derniere = $facture->etapes->last();
        if ($derniere) {
            return $avantMandat(StatutFacture::tryFrom($derniere->vers) ?? StatutFacture::Recue);
        }

        // Sans historique (donnees reprises) : l etape actuelle, ramenee avant le mandat si besoin.
        return $facture->etapes_count > 0 ? StatutFacture::Recue : $avantMandat($facture->statut);
    }

    /** Repartition des dettes par tranche d anciennete. */
    public static function anciennete(Collection $lignes): array
    {
        return array_map(fn (array $tranche) => [
            'libelle' => $tranche[2],
            'nombre' => ($dans = $lignes->filter(fn (array $ligne) => $ligne['jours'] >= $tranche[0] && ($tranche[1] === null || $ligne['jours'] <= $tranche[1])))->count(),
            'montant' => $dans->sum('montant'),
        ], self::TRANCHES);
    }

    private static function totauxCredits(Collection $lignes): array
    {
        $totaux = [];
        foreach (['ouvert', 'engage', 'mandate', 'en_attente', 'disponible'] as $cle) {
            $totaux[$cle] = $lignes->sum($cle);
        }
        $totaux['taux'] = $totaux['ouvert'] > 0 ? round($totaux['engage'] / $totaux['ouvert'] * 100, 1) : null;

        return $totaux;
    }

    private static function description(array $filtres, string $objet, bool $avecPeriode = true): string
    {
        $parties = [
            ! empty($filtres['exercice_id']) ? 'Exercice '.Exercice::query()->whereKey($filtres['exercice_id'])->value('annee') : 'Tous exercices',
            $avecPeriode && (! empty($filtres['du']) || ! empty($filtres['au']))
                ? 'Période du '.(! empty($filtres['du']) ? CarbonImmutable::parse($filtres['du'])->format('d/m/Y') : '…').' au '.(! empty($filtres['au']) ? CarbonImmutable::parse($filtres['au'])->format('d/m/Y') : '…')
                : null,
            ! empty($filtres['imputation_id']) ? 'Imputation '.Imputation::query()->whereKey($filtres['imputation_id'])->value('code') : null,
            ! empty($filtres['service_id']) ? 'Service '.Service::query()->whereKey($filtres['service_id'])->value('code') : null,
        ];

        return $objet.' · '.implode(' · ', array_filter($parties));
    }
}
