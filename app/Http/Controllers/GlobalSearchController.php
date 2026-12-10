<?php

namespace App\Http\Controllers;

use App\Models\Bordereau;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\Marche;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recherche globale de la palette de commandes (Ctrl+K) : factures, fournisseurs, marches et bordereaux,
 * limitee a ce que l utilisateur a le droit de consulter.
 */
class GlobalSearchController extends Controller
{
    private const LIMIT = 6;

    public function __invoke(Request $request): JsonResponse
    {
        $term = $request->string('q')->trim()->value();
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $user = $request->user();
        $sections = [];

        if ($user->can('factures.view')) {
            $sections['factures'] = $this->ranked(Facture::query()->with('fournisseur:id,raison_sociale'), $term, ['numero_facture', 'n_bon', 'n_mandat'], [])
                ->get(['id', 'numero_facture', 'fournisseur_id', 'date_facture', 'montant_ttc', 'statut'])
                ->map(fn (Facture $facture) => [
                    'id' => $facture->id,
                    'title' => 'Facture '.$facture->numero_facture,
                    'subtitle' => $this->join([$facture->fournisseur?->raison_sociale, number_format((float) $facture->montant_ttc, 2, ',', ' ').' DA', $facture->date_facture?->format('d/m/Y'), $facture->statut->label()]),
                    'url' => route('factures.show', $facture),
                ]);
        }

        if ($user->can('fournisseurs.view')) {
            $sections['fournisseurs'] = $this->ranked(Fournisseur::query(), $term, ['code', 'nif'], ['raison_sociale'])
                ->get(['id', 'code', 'raison_sociale', 'telephone'])
                ->map(fn (Fournisseur $fournisseur) => [
                    'id' => $fournisseur->id,
                    'title' => $fournisseur->raison_sociale,
                    'subtitle' => $this->join([$fournisseur->code, $fournisseur->telephone ? "Tél. {$fournisseur->telephone}" : null]),
                    'url' => route('fournisseurs.show', $fournisseur),
                ]);
        }

        if ($user->can('marches.view')) {
            $sections['marches'] = $this->ranked(Marche::query(), $term, ['numero'], ['objet'])
                ->get(['id', 'type', 'numero', 'objet', 'montant'])
                ->map(fn (Marche $marche) => [
                    'id' => $marche->id,
                    'title' => $marche->auditLabel(),
                    'subtitle' => $this->join([$marche->objet, number_format((float) $marche->montant, 2, ',', ' ').' DA']),
                    'url' => route('marches.show', $marche),
                ]);
        }

        if ($user->can('bordereaux.view')) {
            $sections['bordereaux'] = $this->ranked(Bordereau::query(), $term, ['numero'], [])
                ->get(['id', 'numero', 'date_envoi'])
                ->map(fn (Bordereau $bordereau) => [
                    'id' => $bordereau->id,
                    'title' => 'Bordereau n° '.$bordereau->numero,
                    'subtitle' => 'Envoyé le '.$bordereau->date_envoi?->format('d/m/Y'),
                    'url' => route('bordereaux.show', $bordereau),
                ]);
        }

        return response()->json(array_filter($sections, fn ($items) => $items->isNotEmpty()));
    }

    /** Codes et numeros : debut de valeur (exact en premier). Libelles : contient le terme. */
    private function ranked(Builder $query, string $term, array $codes, array $labels): Builder
    {
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
        $query->where(function (Builder $query) use ($codes, $labels, $like) {
            foreach ($codes as $column) {
                $query->orWhere($column, 'like', "{$like}%");
            }
            foreach ($labels as $column) {
                $query->orWhere($column, 'like', "%{$like}%");
            }
        });
        $exact = implode(' OR ', array_map(fn ($column) => "{$column} = ?", $codes));

        return $query->orderByRaw("CASE WHEN {$exact} THEN 0 ELSE 1 END", array_fill(0, count($codes), $term))->orderByDesc('id')->limit(self::LIMIT);
    }

    private function join(array $parts): string
    {
        return implode(' · ', array_filter($parts, fn ($part) => $part !== null && $part !== ''));
    }
}
