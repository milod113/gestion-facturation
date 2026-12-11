<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Bordereau;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\Relance;
use App\Support\AlertesSettings;
use App\Support\DocumentPdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Suivi des dossiers envoyes aux finances : factures restees sans nouvelle, lettres de relance,
 * et factures retournees que le bureau doit corriger puis renvoyer.
 */
class SuiviFinancesController extends Controller
{
    /** Au-dela, la liste a cocher et la lettre deviennent illisibles : on montre les plus anciennes. */
    private const LIGNES_MAX = 500;

    public function index(Request $request): Response
    {
        $filtres = $request->validate([
            'jours' => ['nullable', 'integer', 'min:0', 'max:999'],
            'exercice_id' => ['nullable', 'integer'],
            'onglet' => ['nullable', Rule::in(['sans_retour', 'retournees'])],
        ]);
        $jours = (int) ($filtres['jours'] ?? self::seuilParDefaut());
        $exerciceId = $filtres['exercice_id'] ?? null;

        $sansRetour = self::sansRetour($jours, $exerciceId);
        $total = (clone $sansRetour)->count();
        $retournees = Facture::query()->where('statut', StatutFacture::Rejetee->value)
            ->when($exerciceId, fn (Builder $query) => $query->where('exercice_id', $exerciceId));

        return Inertia::render('SuiviFinances/Index', [
            'filtres' => ['jours' => $jours, 'exercice_id' => $exerciceId, 'onglet' => $filtres['onglet'] ?? 'sans_retour'],
            'seuil' => self::seuilParDefaut(),
            'sansRetour' => [
                'total' => $total,
                'montant' => (float) (clone $sansRetour)->sum('montant_ttc'),
                'tronque' => $total > self::LIGNES_MAX,
                'factures' => self::lignes((clone $sansRetour)->orderBy('statut_at')->orderBy('id')->limit(self::LIGNES_MAX)->get()),
            ],
            'retournees' => [
                'total' => (clone $retournees)->count(),
                'montant' => (float) (clone $retournees)->sum('montant_ttc'),
                'factures' => self::lignes((clone $retournees)->orderBy('statut_at')->orderBy('id')->limit(self::LIGNES_MAX)->get()),
            ],
            'relances' => Relance::query()->with('creator:id,name')->withCount('factures')
                ->latest('date_relance')->latest('id')->limit(12)->get(),
            'exercices' => Exercice::query()->orderByDesc('annee')->get(['id', 'annee', 'statut']),
            'prochainNumero' => Relance::prochainNumero(now()->year),
            'destinataire' => Bordereau::DESTINATAIRE,
            'aujourdhui' => now()->toDateString(),
        ]);
    }

    /** Enregistre une lettre de relance pour les factures cochees, encore chez les finances. */
    public function store(Request $request): RedirectResponse
    {
        $chezFinances = StatutFacture::valeurs([StatutFacture::Transmise, StatutFacture::Engagee, StatutFacture::Visee]);
        $donnees = $request->validate([
            'date_relance' => ['required', 'date', 'before_or_equal:today'],
            'destinataire' => ['required', 'string', 'max:255'],
            'observation' => ['nullable', 'string', 'max:1000'],
            'factures' => ['required', 'array', 'min:1', 'max:'.self::LIGNES_MAX],
            'factures.*' => ['integer', Rule::exists('factures', 'id')->whereIn('statut', $chezFinances)],
        ], [
            'factures.required' => 'Cochez au moins une facture à relancer.',
            'factures.*.exists' => 'Une des factures n\'est plus chez les finances : rechargez la page.',
            'date_relance.before_or_equal' => 'La date de la relance ne peut pas être dans le futur.',
        ]);

        $relance = DB::transaction(function () use ($donnees) {
            $date = \Illuminate\Support\Carbon::parse($donnees['date_relance']);
            $relance = Relance::create([
                'numero' => Relance::prochainNumero($date->year),
                'date_relance' => $date->toDateString(),
                'destinataire' => $donnees['destinataire'],
                'observation' => $donnees['observation'] ?? null,
            ]);
            $factures = Facture::query()->whereKey($donnees['factures'])->get(['id', 'statut', 'statut_at', 'created_at']);
            $relance->factures()->attach($factures->mapWithKeys(fn (Facture $facture) => [
                $facture->id => ['jours' => $facture->joursALEtape(), 'etape' => $facture->statut->value],
            ])->all());

            return $relance;
        });

        return back()->with('success', "Relance n° {$relance->numero} enregistrée : ".count($donnees['factures']).' facture(s).')
            ->with('relance_id', $relance->id);
    }

    public function pdf(Relance $relance)
    {
        $factures = $relance->factures()
            ->with('fournisseur:id,code,raison_sociale', 'bordereaux:id,numero,date_envoi')
            ->orderBy('fournisseur_id')->orderBy('date_reception')->get();

        return DocumentPdf::make('relance', ['relance' => $relance, 'factures' => $factures])
            ->stream('relance-'.str_replace('/', '-', $relance->numero).'.pdf');
    }

    /** Factures chez les finances (transmises, engagees ou visees) sans nouvelle depuis au moins $jours jours. */
    public static function sansRetour(int $jours, ?int $exerciceId = null): Builder
    {
        return Facture::query()
            ->whereIn('statut', StatutFacture::valeurs([StatutFacture::Transmise, StatutFacture::Engagee, StatutFacture::Visee]))
            ->where('statut_at', '<=', now()->subDays($jours))
            ->when($exerciceId, fn (Builder $query) => $query->where('exercice_id', $exerciceId));
    }

    /** Seuil propose par defaut : celui des alertes pour l etape « transmise aux finances ». */
    private static function seuilParDefaut(): int
    {
        return AlertesSettings::current()['seuils'][StatutFacture::Transmise->value] ?? 15;
    }

    private static function lignes($factures): array
    {
        $factures->load('fournisseur:id,code,raison_sociale', 'exercice:id,annee',
            'bordereaux:id,numero,date_envoi', 'relances:id,numero,date_relance');

        return $factures->map(fn (Facture $facture) => [
            ...$facture->only('id', 'numero_facture', 'date_facture', 'montant_ttc', 'motif_rejet'),
            'statut' => $facture->statut->value,
            'jours' => $facture->joursALEtape(),
            'exercice' => $facture->exercice?->annee,
            'fournisseur' => $facture->fournisseur?->only('id', 'code', 'raison_sociale'),
            'bordereau' => ($bordereau = $facture->bordereaux->sortByDesc('date_envoi')->first()) ? $bordereau->only('id', 'numero', 'date_envoi') : null,
            'relances' => $facture->relances->count(),
            'derniere_relance' => $facture->relances->sortByDesc('date_relance')->first()?->date_relance?->toDateString(),
            'modifiable' => $facture->estModifiable(),
        ])->values()->all();
    }
}
