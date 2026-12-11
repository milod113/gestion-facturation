<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\ActivityLog;
use App\Models\Exercice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Exercices du bureau de la facturation : ouverture de l annee, puis cloture quand toutes ses factures
 * sont parties aux finances. Les credits budgetaires relevent des finances et ne sont pas suivis ici.
 */
class ExerciceController extends Controller
{
    /** Factures encore au bureau : pas encore transmises, ou revenues des finances. */
    private const AU_BUREAU = [StatutFacture::Recue, StatutFacture::Verifiee, StatutFacture::Rejetee];

    public function index(): Response
    {
        $auBureau = StatutFacture::valeurs(self::AU_BUREAU);
        $chezFinances = StatutFacture::valeurs([StatutFacture::Transmise, StatutFacture::Engagee, StatutFacture::Visee]);

        return Inertia::render('Exercices/Index', [
            'exercices' => Exercice::query()->with('cloturePar:id,name')->orderByDesc('annee')
                ->withCount(['factures', 'factures as au_bureau_count' => fn ($query) => $query->whereIn('statut', $auBureau),
                    'factures as chez_finances_count' => fn ($query) => $query->whereIn('statut', $chezFinances),
                    'factures as mandatees_count' => fn ($query) => $query->whereIn('statut', [StatutFacture::Mandatee->value, StatutFacture::Payee->value])])
                ->withSum('factures', 'montant_ttc')
                ->get(),
            'suivante' => (int) (Exercice::query()->max('annee') ?? now()->year - 1) + 1,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate(['annee' => ['required', 'integer', 'min:2000', 'max:2100', Rule::unique('exercices', 'annee')]], ['annee.unique' => 'Cet exercice existe déjà.']);
        $exercice = Exercice::create([...$donnees, 'statut' => 'ouvert']);

        return back()->with('success', "Exercice {$exercice->annee} ouvert.");
    }

    /**
     * Clot ou rouvre un exercice. Clos, ses factures ne sont plus modifiables et n avancent plus au bureau ;
     * les retours des finances (mandat, paiement) peuvent encore y etre notes.
     */
    public function toggle(Request $request, Exercice $exercice): RedirectResponse
    {
        $clore = $exercice->estOuvert();
        $restantes = $clore ? $exercice->factures()->whereIn('statut', StatutFacture::valeurs(self::AU_BUREAU))->count() : 0;
        if ($restantes > 0 && ! $request->boolean('forcer')) {
            return back()->with('error', "{$restantes} facture(s) de {$exercice->annee} ne sont pas encore transmises aux finances. Confirmez la clôture pour clore malgré tout.");
        }

        $exercice->forceFill($clore
            ? ['statut' => 'clos', 'cloture_at' => now(), 'cloture_par' => $request->user()->id]
            : ['statut' => 'ouvert', 'cloture_at' => null, 'cloture_par' => null])->save();
        ActivityLog::record($clore ? 'exercice_clos' : 'exercice_rouvert', label: "Exercice {$exercice->annee}");

        return back()->with('success', $clore ? "Exercice {$exercice->annee} clôturé." : "Exercice {$exercice->annee} rouvert.");
    }
}
