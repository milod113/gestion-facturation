<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Credit;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\Imputation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Exercices budgetaires et credits ouverts par imputation, avec leur consommation. */
class BudgetController extends Controller
{
    public function index(Request $request): Response
    {
        $exercice = $request->filled('exercice_id') ? Exercice::query()->findOrFail($request->integer('exercice_id')) : Exercice::courant();

        return Inertia::render('Budget/Index', [
            'exercice' => $exercice,
            'exercices' => Exercice::query()->withCount('factures')->orderByDesc('annee')->get(),
            'lignes' => $exercice ? self::situation($exercice) : [],
            'imputations' => Imputation::query()->where('actif', true)->orderBy('code')->get(['id', 'code', 'libelle']),
        ]);
    }

    /** Pour chaque imputation ayant un credit ou des factures : ouvert, engage, mandate, disponible. */
    public static function situation(Exercice $exercice): array
    {
        $consommateurs = StatutFacture::consommateurs();
        $factures = Facture::query()->where('exercice_id', $exercice->id)->whereNotNull('imputation_id')
            ->selectRaw('imputation_id')
            ->selectRaw('sum(case when statut in ('.implode(',', array_fill(0, count($consommateurs), '?')).') then montant_ttc else 0 end) as engage', $consommateurs)
            ->selectRaw("sum(case when statut in ('mandatee', 'payee') then montant_ttc else 0 end) as mandate")
            ->selectRaw("sum(case when statut in ('recue', 'verifiee') then montant_ttc else 0 end) as en_attente")
            ->groupBy('imputation_id')->get()->keyBy('imputation_id');
        $credits = Credit::query()->where('exercice_id', $exercice->id)->get()->keyBy('imputation_id');

        $ids = $credits->keys()->merge($factures->keys())->unique();

        return Imputation::query()->whereKey($ids)->orderBy('code')->get()->map(function (Imputation $imputation) use ($credits, $factures) {
            $credit = $credits->get($imputation->id);
            $ouvert = (float) ($credit?->montant ?? 0);
            $engage = (float) ($factures->get($imputation->id)?->engage ?? 0);

            return [
                'imputation' => $imputation->only('id', 'code', 'libelle', 'chapitre'),
                'credit_id' => $credit?->id,
                'observation' => $credit?->observation,
                'ouvert' => $ouvert,
                'engage' => $engage,
                'mandate' => (float) ($factures->get($imputation->id)?->mandate ?? 0),
                'en_attente' => (float) ($factures->get($imputation->id)?->en_attente ?? 0),
                'disponible' => $ouvert - $engage,
                'taux' => $ouvert > 0 ? round($engage / $ouvert * 100, 1) : null,
            ];
        })->values()->all();
    }

    public function storeCredit(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'exercice_id' => ['required', 'integer', Rule::exists('exercices', 'id')->where('statut', 'ouvert')],
            'imputation_id' => ['required', 'integer', Rule::exists('imputations', 'id'), Rule::unique('credits')->where('exercice_id', $request->input('exercice_id'))],
            'montant' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'observation' => ['nullable', 'string', 'max:255'],
        ], ['imputation_id.unique' => 'Un crédit existe déjà pour cette imputation sur cet exercice : modifiez-le.', 'exercice_id.exists' => 'Cet exercice est clos.']);
        Credit::create($donnees);

        return back()->with('success', 'Crédit ouvert.');
    }

    public function updateCredit(Request $request, Credit $credit): RedirectResponse
    {
        abort_unless($credit->exercice->estOuvert(), 422, 'Exercice clos.');
        $donnees = $request->validate(['montant' => ['required', 'numeric', 'gt:0', 'max:9999999999999'], 'observation' => ['nullable', 'string', 'max:255']]);
        $engage = $credit->engage();
        if ((float) $donnees['montant'] < $engage) {
            return back()->withErrors(['montant' => 'Le crédit ne peut pas être inférieur à ce qui est déjà engagé ('.number_format($engage, 2, ',', ' ').' DA).']);
        }
        $credit->update($donnees);

        return back()->with('success', 'Crédit modifié.');
    }

    public function destroyCredit(Credit $credit): RedirectResponse
    {
        if ($credit->engage() > 0) {
            return back()->with('error', 'Des factures sont engagées sur ce crédit : il ne peut pas être supprimé.');
        }
        $credit->delete();

        return back()->with('success', 'Crédit supprimé.');
    }

    public function storeExercice(Request $request): RedirectResponse
    {
        $donnees = $request->validate(['annee' => ['required', 'integer', 'min:2000', 'max:2100', Rule::unique('exercices', 'annee')]], ['annee.unique' => 'Cet exercice existe déjà.']);
        $exercice = Exercice::create([...$donnees, 'statut' => 'ouvert']);

        return redirect()->route('budget.index', ['exercice_id' => $exercice->id])->with('success', "Exercice {$exercice->annee} ouvert.");
    }

    /** Clot ou rouvre un exercice. Clos, ses factures et credits ne bougent plus. */
    public function toggleExercice(Request $request, Exercice $exercice): RedirectResponse
    {
        $clore = $exercice->estOuvert();
        if ($clore && ($attente = $exercice->factures()->whereNotIn('statut', [StatutFacture::Payee->value])->count()) > 0 && ! $request->boolean('forcer')) {
            return back()->with('error', "{$attente} facture(s) de {$exercice->annee} ne sont pas payées. Confirmez la clôture pour clore malgré tout.");
        }

        $exercice->forceFill($clore
            ? ['statut' => 'clos', 'cloture_at' => now(), 'cloture_par' => $request->user()->id]
            : ['statut' => 'ouvert', 'cloture_at' => null, 'cloture_par' => null])->save();
        \App\Models\ActivityLog::record($clore ? 'exercice_clos' : 'exercice_rouvert', label: "Exercice {$exercice->annee}");

        return back()->with('success', $clore ? "Exercice {$exercice->annee} clôturé." : "Exercice {$exercice->annee} rouvert.");
    }
}
