<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\Rappel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** Au-dela de ce nombre de jours a la meme etape, une facture est signalee comme bloquee. */
    public const JOURS_BLOCAGE = 30;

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
        $mandatees = $circuit->whereIn('statut', [StatutFacture::Mandatee->value, StatutFacture::Payee->value]);

        return Inertia::render('Dashboard', [
            'exercice' => $exercice,
            'exercices' => Exercice::query()->orderByDesc('annee')->get(['id', 'annee']),
            'indicateurs' => [
                'en_cours' => ['nombre' => $nonPayees->sum('nombre'), 'montant' => $nonPayees->sum('montant')],
                'service_fait_attente' => $base()->where('statut', StatutFacture::Recue->value)->whereNull('service_fait_le')->count(),
                'rejetees' => $circuit->firstWhere('statut', StatutFacture::Rejetee->value),
                'mandate' => ['nombre' => $mandatees->sum('nombre'), 'montant' => $mandatees->sum('montant')],
                'delai_moyen' => $this->delaiMoyen($base()),
            ],
            'circuit' => $circuit,
            'parMois' => $this->parMois($base()),
            'topFournisseurs' => $base()->join('fournisseurs', 'fournisseurs.id', '=', 'factures.fournisseur_id')
                ->selectRaw('fournisseurs.id, fournisseurs.raison_sociale, count(*) as nombre, sum(factures.montant_ttc) as montant')
                ->groupBy('fournisseurs.id', 'fournisseurs.raison_sociale')->orderByDesc('montant')->limit(5)->get(),
            'parService' => $base()->leftJoin('services', 'services.id', '=', 'factures.service_id')
                ->selectRaw("coalesce(services.code, 'Sans service') as service, count(*) as nombre, sum(factures.montant_ttc) as montant")
                ->groupBy('services.code')->orderByDesc('montant')->get(),
            'budget' => $exercice ? collect(BudgetController::situation($exercice))->filter(fn ($ligne) => $ligne['ouvert'] > 0)->sortByDesc('taux')->take(6)->values() : [],
            'bloquees' => $base()->whereNotIn('statut', [StatutFacture::Payee->value])->where('statut_at', '<', now()->subDays(self::JOURS_BLOCAGE))
                ->with('fournisseur:id,raison_sociale')->orderBy('statut_at')->limit(8)
                ->get(['id', 'numero_facture', 'fournisseur_id', 'statut', 'statut_at', 'montant_ttc'])
                ->map(fn (Facture $facture) => [...$facture->only('id', 'numero_facture', 'montant_ttc'), 'statut' => $facture->statut->value,
                    'jours' => $facture->joursALEtape(), 'fournisseur' => $facture->fournisseur?->raison_sociale]),
            'joursBlocage' => self::JOURS_BLOCAGE,
            'rappels' => Rappel::query()->ouverts()->where('assigne_a', $request->user()->id)->chronologique()
                ->with('auteur:id,name', 'assigne:id,name', 'rappelable')->limit(5)->get()->map->presenter($request->user()),
            'statuts' => StatutFacture::options(),
        ]);
    }

    /** Delai moyen, en jours, entre la reception et le mandat des factures mandatees. */
    private function delaiMoyen($query): ?float
    {
        $dates = $query->whereNotNull('date_mandat')->get(['date_reception', 'date_mandat']);
        if ($dates->isEmpty()) {
            return null;
        }

        return round($dates->avg(fn (Facture $facture) => $facture->date_reception->diffInDays($facture->date_mandat)), 1);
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
