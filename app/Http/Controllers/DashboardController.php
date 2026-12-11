<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\Marche;
use App\Models\Rappel;
use App\Support\AlertesSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $exercice = $request->filled('exercice_id') ? Exercice::query()->find($request->integer('exercice_id')) : Exercice::courant();
        $base = fn () => Facture::query()->when($exercice, fn ($query) => $query->where('exercice_id', $exercice->id));

        $parStatut = $base()->selectRaw('statut, count(*) as nombre, sum(montant_ttc) as montant')->groupBy('statut')->get()->keyBy(fn ($row) => $row->statut->value);
        $circuit = collect(StatutFacture::ordre())->map(fn (StatutFacture $statut) => [
            'statut' => $statut->value,
            'nombre' => (int) ($parStatut[$statut->value]->nombre ?? 0),
            'montant' => (float) ($parStatut[$statut->value]->montant ?? 0),
        ]);

        $nonPayees = $circuit->reject(fn ($etape) => $etape['statut'] === StatutFacture::Payee->value);
        $somme = fn (array $statuts) => ['nombre' => $circuit->whereIn('statut', StatutFacture::valeurs($statuts))->sum('nombre'), 'montant' => $circuit->whereIn('statut', StatutFacture::valeurs($statuts))->sum('montant')];

        return Inertia::render('Dashboard', [
            'exercice' => $exercice,
            'exercices' => Exercice::query()->orderByDesc('annee')->get(['id', 'annee']),
            'indicateurs' => [
                'en_cours' => ['nombre' => $nonPayees->sum('nombre'), 'montant' => $nonPayees->sum('montant')],
                'service_fait_attente' => $base()->where('statut', StatutFacture::Recue->value)->whereNull('service_fait_le')->count(),
                'au_bureau' => $somme([StatutFacture::Recue, StatutFacture::Verifiee, StatutFacture::Rejetee]),
                'a_transmettre' => $somme([StatutFacture::Verifiee]),
                'chez_finances' => $somme([StatutFacture::Transmise, StatutFacture::Engagee, StatutFacture::Visee]),
                'rejetees' => $somme([StatutFacture::Rejetee]),
                'delai_moyen' => $this->delaiTransmission($exercice),
            ],
            'circuit' => $circuit,
            'parMois' => $this->parMois($base()),
            'topFournisseurs' => $base()->join('fournisseurs', 'fournisseurs.id', '=', 'factures.fournisseur_id')
                ->selectRaw('fournisseurs.id, fournisseurs.raison_sociale, count(*) as nombre, sum(factures.montant_ttc) as montant')
                ->groupBy('fournisseurs.id', 'fournisseurs.raison_sociale')->orderByDesc('montant')->limit(5)->get(),
            'parService' => $base()->leftJoin('services', 'services.id', '=', 'factures.service_id')
                ->selectRaw("coalesce(services.code, 'Sans service') as service, count(*) as nombre, sum(factures.montant_ttc) as montant")
                ->groupBy('services.code')->orderByDesc('montant')->get(),
            'marches' => $this->marchesConsommes(),
            'bloquees' => AlertesSettings::requeteRetards()->when($exercice, fn ($query) => $query->where('exercice_id', $exercice->id))
                ->with('fournisseur:id,raison_sociale')->orderBy('statut_at')->limit(8)
                ->get(['id', 'numero_facture', 'fournisseur_id', 'statut', 'statut_at', 'montant_ttc'])
                ->map(fn (Facture $facture) => [...$facture->only('id', 'numero_facture', 'montant_ttc'), 'statut' => $facture->statut->value,
                    'jours' => $facture->joursALEtape(), 'fournisseur' => $facture->fournisseur?->raison_sociale]),
            'nombreEnRetard' => AlertesSettings::requeteRetards()->when($exercice, fn ($query) => $query->where('exercice_id', $exercice->id))->count(),
            'rappels' => Rappel::query()->ouverts()->where('assigne_a', $request->user()->id)->chronologique()
                ->with('auteur:id,name', 'assigne:id,name', 'rappelable')->limit(5)->get()->map->presenter($request->user()),
            'statuts' => StatutFacture::options(),
        ]);
    }

    /** Marches et bons de commande en cours les plus avances : le bureau voit ceux qui arrivent au bout. */
    private function marchesConsommes(): array
    {
        return Marche::query()->where('statut', 'en_cours')->where('montant', '>', 0)
            ->with('fournisseur:id,raison_sociale')
            ->withSum(['factures as facture_sum' => fn ($query) => $query->whereIn('statut', StatutFacture::consommateurs())], 'montant_ttc')
            ->get(['id', 'type', 'numero', 'objet', 'montant', 'fournisseur_id'])
            ->map(fn (Marche $marche) => [
                'id' => $marche->id,
                'libelle' => $marche->auditLabel(),
                'fournisseur' => $marche->fournisseur?->raison_sociale,
                'montant' => (float) $marche->montant,
                'facture' => (float) $marche->facture_sum,
                'taux' => round((float) $marche->facture_sum / (float) $marche->montant * 100, 1),
            ])
            ->sortByDesc('taux')->take(6)->values()->all();
    }

    /** Delai moyen, en jours, entre la reception d une facture et sa premiere transmission aux finances : le delai propre au bureau. */
    private function delaiTransmission(?Exercice $exercice): ?float
    {
        $dates = DB::table('factures')->join('facture_etapes', 'facture_etapes.facture_id', '=', 'factures.id')
            ->where('facture_etapes.vers', StatutFacture::Transmise->value)
            ->when($exercice, fn ($query) => $query->where('factures.exercice_id', $exercice->id))
            ->groupBy('factures.id', 'factures.date_reception')
            ->selectRaw('factures.date_reception, min(facture_etapes.created_at) as transmise_le')
            ->get();
        if ($dates->isEmpty()) {
            return null;
        }

        return round($dates->avg(fn ($ligne) => max(0, \Illuminate\Support\Carbon::parse($ligne->date_reception)->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($ligne->transmise_le)->startOfDay()))), 1);
    }

    /** Montants recus (date de reception) et mandates (date de mandat) par mois. */
    private function parMois($query): array
    {
        $mois = fn (string $colonne) => DB::getDriverName() === 'sqlite' ? "strftime('%m', {$colonne})" : "MONTH({$colonne})";
        $recus = (clone $query)->selectRaw($mois('date_reception').' as mois, sum(montant_ttc) as montant')->groupBy('mois')->pluck('montant', 'mois');
        $mandates = (clone $query)->whereNotNull('date_mandat')->selectRaw($mois('date_mandat').' as mois, sum(montant_ttc) as montant')->groupBy('mois')->pluck('montant', 'mois');

        return collect(range(1, 12))->map(fn (int $m) => [
            'mois' => $m,
            'recu' => (float) ($recus[$m] ?? $recus[sprintf('%02d', $m)] ?? 0),
            'mandate' => (float) ($mandates[$m] ?? $mandates[sprintf('%02d', $m)] ?? 0),
        ])->all();
    }
}
