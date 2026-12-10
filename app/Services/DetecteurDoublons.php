<?php

namespace App\Services;

use App\Models\Facture;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Repere les factures deja saisies qui ressemblent a une nouvelle saisie :
 *  - meme fournisseur et meme numero ecrit autrement (« FA-012 », « fa 12 ») ;
 *  - meme fournisseur et meme montant TTC, a quelques jours d ecart ;
 *  - meme numero et meme montant chez un autre fournisseur (fournisseur cree deux fois ?).
 */
class DetecteurDoublons
{
    /** Ecart maximal, en jours, entre les dates de deux factures de meme montant. */
    public const FENETRE_JOURS = 30;

    /** Nombre maximal de factures proposees. */
    public const LIMITE = 5;

    /**
     * @param  array{fournisseur_id?: mixed, numero_facture?: ?string, date_facture?: ?string, montant_ttc?: mixed}  $saisie
     * @return Collection<int, array> factures ressemblantes, avec les raisons
     */
    public function chercher(array $saisie, ?int $ignorer = null): Collection
    {
        $fournisseurId = (int) ($saisie['fournisseur_id'] ?? 0);
        $numero = self::normaliser($saisie['numero_facture'] ?? '');
        $montant = round((float) ($saisie['montant_ttc'] ?? 0), 2);
        $date = filled($saisie['date_facture'] ?? null) ? Carbon::parse($saisie['date_facture']) : null;
        if (! $fournisseurId && $numero === '') {
            return collect();
        }

        $base = fn () => Facture::query()->when($ignorer, fn (Builder $query) => $query->whereKeyNot($ignorer))
            ->with('fournisseur:id,code,raison_sociale');
        /** @var array<int, array{facture: Facture, raisons: list<string>}> $trouvees */
        $trouvees = [];
        $ajouter = function (Facture $facture, string $raison) use (&$trouvees) {
            $trouvees[$facture->id] ??= ['facture' => $facture, 'raisons' => []];
            $trouvees[$facture->id]['raisons'][] = $raison;
        };

        if ($fournisseurId && $numero !== '') {
            // Peu de factures par fournisseur : la comparaison du numero normalise se fait ici.
            $base()->where('fournisseur_id', $fournisseurId)->get()
                ->filter(fn (Facture $facture) => self::normaliser($facture->numero_facture) === $numero)
                ->each(fn (Facture $facture) => $ajouter($facture, 'Même numéro de facture chez ce fournisseur'));
        }

        if ($fournisseurId && $montant > 0 && $date) {
            $base()->where('fournisseur_id', $fournisseurId)->where('montant_ttc', $montant)
                ->whereBetween('date_facture', [$date->copy()->subDays(self::FENETRE_JOURS)->toDateString(), $date->copy()->addDays(self::FENETRE_JOURS)->toDateString()])
                ->get()
                ->each(function (Facture $facture) use ($ajouter, $date) {
                    $ecart = (int) abs($facture->date_facture->diffInDays($date));
                    $ajouter($facture, $ecart === 0 ? 'Même montant TTC, même date' : "Même montant TTC, à {$ecart} jour".($ecart > 1 ? 's' : '').' d\'écart');
                });
        }

        if ($numero !== '' && $montant > 0) {
            $base()->where('montant_ttc', $montant)->when($fournisseurId, fn (Builder $query) => $query->where('fournisseur_id', '!=', $fournisseurId))->get()
                ->filter(fn (Facture $facture) => self::normaliser($facture->numero_facture) === $numero)
                ->each(fn (Facture $facture) => $ajouter($facture, 'Même numéro et même montant chez un autre fournisseur (fournisseur saisi deux fois ?)'));
        }

        return collect($trouvees)->values()
            ->sortByDesc(fn (array $trouvee) => count($trouvee['raisons']))
            ->take(self::LIMITE)
            ->map(fn (array $trouvee) => [
                ...$trouvee['facture']->only('id', 'numero_facture', 'montant_ttc'),
                'date_facture' => $trouvee['facture']->date_facture?->toDateString(),
                'statut' => $trouvee['facture']->statut->value,
                'fournisseur' => $trouvee['facture']->fournisseur?->raison_sociale,
                'raisons' => $trouvee['raisons'],
            ])
            ->values();
    }

    /** « FA-0012 / 2026 » et « fa 12/2026 » donnent la meme chose : lettres et chiffres seuls, sans zeros de tete. */
    public static function normaliser(?string $numero): string
    {
        $propre = preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower(\Illuminate\Support\Str::ascii((string) $numero)));
        $morceaux = preg_split('/(?<=\d)(?=[a-z])|(?<=[a-z])(?=\d)|\s+/', trim($propre), -1, PREG_SPLIT_NO_EMPTY);

        return implode('', array_map(fn (string $morceau) => ctype_digit($morceau) ? (ltrim($morceau, '0') ?: '0') : $morceau, $morceaux));
    }

    /** Pour la page Qualite : factures ayant une autre facture du meme fournisseur et du meme montant a moins de 30 jours. */
    public static function requeteQualite(): Builder
    {
        $ecart = DB::getDriverName() === 'sqlite'
            ? 'abs(julianday(autre.date_facture) - julianday(factures.date_facture))'
            : 'abs(datediff(autre.date_facture, factures.date_facture))';

        return Facture::query()->where('montant_ttc', '>', 0)->whereExists(fn ($query) => $query->selectRaw(1)->from('factures as autre')
            ->whereColumn('autre.fournisseur_id', 'factures.fournisseur_id')
            ->whereColumn('autre.montant_ttc', 'factures.montant_ttc')
            ->whereColumn('autre.id', '!=', 'factures.id')
            ->whereRaw("{$ecart} <= ?", [self::FENETRE_JOURS]));
    }
}
