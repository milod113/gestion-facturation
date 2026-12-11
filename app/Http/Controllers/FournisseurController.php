<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\Rappel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FournisseurController extends Controller
{
    public function index(Request $request): Response
    {
        $recherche = $request->string('recherche')->trim()->value();
        $actifs = $request->string('etat')->value();

        return Inertia::render('Fournisseurs/Index', [
            'fournisseurs' => Fournisseur::query()
                ->when($recherche !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('raison_sociale', 'like', "%{$recherche}%")->orWhere('code', 'like', "%{$recherche}%")
                    ->orWhere('nif', 'like', "%{$recherche}%")->orWhere('telephone', 'like', "%{$recherche}%")))
                ->when($actifs === 'actifs', fn (Builder $query) => $query->where('actif', true))
                ->when($actifs === 'inactifs', fn (Builder $query) => $query->where('actif', false))
                ->withCount('factures')
                ->withSum('factures', 'montant_ttc')
                ->orderBy('raison_sociale')
                ->paginate(30)->withQueryString(),
            'filtres' => ['recherche' => $recherche, 'etat' => $actifs],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Fournisseurs/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $fournisseur = Fournisseur::create($this->valider($request));

        return redirect()->route('fournisseurs.show', $fournisseur)->with('success', 'Fournisseur créé.');
    }

    public function show(Request $request, Fournisseur $fournisseur): Response
    {
        $parAnnee = $fournisseur->factures()
            ->join('exercices', 'exercices.id', '=', 'factures.exercice_id')
            ->selectRaw('exercices.annee as annee, count(*) as nombre, sum(factures.montant_ttc) as montant')
            ->selectRaw("sum(case when factures.statut in ('mandatee', 'payee') then factures.montant_ttc else 0 end) as mandate")
            ->groupBy('exercices.annee')->orderByDesc('exercices.annee')->get();

        return Inertia::render('Fournisseurs/Show', [
            'fournisseur' => [...$fournisseur->load('creator:id,name', 'editor:id,name')->toArray(), 'champs_manquants' => $fournisseur->champsManquants()],
            'parAnnee' => $parAnnee,
            'factures' => $fournisseur->factures()->with('exercice:id,annee')->latest('date_facture')->limit(15)
                ->get(['id', 'numero_facture', 'date_facture', 'montant_ttc', 'statut', 'exercice_id'])
                ->map(fn ($facture) => [...$facture->only('id', 'numero_facture', 'date_facture', 'montant_ttc'), 'statut' => $facture->statut->value]),
            'marches' => $fournisseur->marches()->latest('date_signature')->get(['id', 'type', 'numero', 'objet', 'montant', 'statut', 'date_signature']),
            'enAttente' => (float) $fournisseur->factures()->whereNotIn('statut', [StatutFacture::Payee->value])->sum('montant_ttc'),
            'rappels' => Rappel::enCoursSurFiche($fournisseur, $request->user()),
            'statuts' => StatutFacture::options(),
        ]);
    }

    public function edit(Fournisseur $fournisseur): Response
    {
        return Inertia::render('Fournisseurs/Edit', ['fournisseur' => $fournisseur]);
    }

    public function update(Request $request, Fournisseur $fournisseur): RedirectResponse
    {
        $fournisseur->update($this->valider($request, $fournisseur));

        return redirect()->route('fournisseurs.show', $fournisseur)->with('success', 'Fournisseur mis à jour.');
    }

    public function destroy(Fournisseur $fournisseur): RedirectResponse
    {
        if ($fournisseur->factures()->exists() || $fournisseur->marches()->exists()) {
            return back()->with('error', 'Ce fournisseur a des factures ou des marchés : désactivez-le plutôt que de le supprimer.');
        }
        $fournisseur->delete();

        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur supprimé.');
    }

    /** Recherche pour le selecteur de fournisseur des formulaires (code, nom, NIF). */
    public function search(Request $request): JsonResponse
    {
        $terme = $request->string('q')->trim()->value();
        if ($terme === '') {
            // Sans saisie : les fournisseurs des dernieres factures enregistrees, pour aller vite.
            $recents = Facture::query()->select('fournisseur_id')->groupBy('fournisseur_id')
                ->orderByRaw('MAX(id) DESC')->limit(8)->pluck('fournisseur_id');

            return response()->json(Fournisseur::query()->where('actif', true)->whereIn('id', $recents)
                ->get(['id', 'code', 'raison_sociale', 'nif'])
                ->sortBy(fn (Fournisseur $fournisseur) => $recents->search($fournisseur->id))->values());
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $terme).'%';

        return response()->json(Fournisseur::query()->where('actif', true)
            ->where(fn (Builder $query) => $query->where('code', 'like', $like)->orWhere('raison_sociale', 'like', $like)->orWhere('nif', 'like', $like))
            ->orderByRaw('CASE WHEN code = ? THEN 0 ELSE 1 END', [$terme])->orderBy('raison_sociale')
            ->limit(12)->get(['id', 'code', 'raison_sociale', 'nif']));
    }

    public function prochainCode(): JsonResponse
    {
        return response()->json(['code' => Fournisseur::prochainCode()]);
    }

    /** Creation rapide depuis le formulaire de facture, sans le quitter. */
    public function storeQuick(Request $request): JsonResponse
    {
        if (blank($request->input('code'))) {
            $request->merge(['code' => Fournisseur::prochainCode()]);
        }
        $fournisseur = Fournisseur::create($request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('fournisseurs', 'code')],
            'raison_sociale' => ['required', 'string', 'max:255'],
            'nif' => ['nullable', 'string', 'max:30'],
            'telephone' => ['nullable', 'string', 'max:40'],
        ], ['code.unique' => 'Ce code fournisseur existe déjà.']));

        return response()->json($fournisseur->only('id', 'code', 'raison_sociale', 'nif'), 201);
    }

    private function valider(Request $request, ?Fournisseur $fournisseur = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('fournisseurs', 'code')->ignore($fournisseur)],
            'raison_sociale' => ['required', 'string', 'max:255'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'nif' => ['nullable', 'string', 'max:30'],
            'nis' => ['nullable', 'string', 'max:30'],
            'rc' => ['nullable', 'string', 'max:40'],
            'article_imposition' => ['nullable', 'string', 'max:30'],
            'rib' => ['nullable', 'string', 'max:40'],
            'banque' => ['nullable', 'string', 'max:255'],
            'observation' => ['nullable', 'string', 'max:2000'],
            'actif' => ['boolean'],
        ], ['code.unique' => 'Ce code fournisseur existe déjà.']);
    }
}
