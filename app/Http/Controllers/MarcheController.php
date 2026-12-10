<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Exercice;
use App\Models\Fournisseur;
use App\Models\Marche;
use App\Models\Rappel;
use App\Support\Referentiels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Bons de commande, conventions et marches, et leur consommation par les factures. */
class MarcheController extends Controller
{
    public function index(Request $request): Response
    {
        $filtres = array_filter($request->only('recherche', 'type', 'statut', 'exercice_id'), fn ($value) => $value !== null && $value !== '');

        $marches = Marche::query()
            ->with('fournisseur:id,code,raison_sociale', 'exercice:id,annee')
            ->when($filtres['recherche'] ?? null, fn (Builder $query, $recherche) => $query->where(fn (Builder $query) => $query
                ->where('numero', 'like', "%{$recherche}%")->orWhere('objet', 'like', "%{$recherche}%")
                ->orWhereHas('fournisseur', fn (Builder $query) => $query->where('raison_sociale', 'like', "%{$recherche}%"))))
            ->when($filtres['type'] ?? null, fn (Builder $query, $type) => $query->where('type', $type))
            ->when($filtres['statut'] ?? null, fn (Builder $query, $statut) => $query->where('statut', $statut))
            ->when($filtres['exercice_id'] ?? null, fn (Builder $query, $id) => $query->where('exercice_id', $id))
            ->withSum(['factures as facture_sum' => fn (Builder $query) => $query->whereIn('statut', StatutFacture::consommateurs())], 'montant_ttc')
            ->latest('date_signature')
            ->paginate(30)->withQueryString();

        return Inertia::render('Marches/Index', [
            'marches' => $marches,
            'filtres' => $filtres,
            'types' => Marche::TYPES,
            'statutsMarche' => Marche::STATUTS,
            'exercices' => Exercice::query()->orderByDesc('annee')->get(['id', 'annee']),
        ]);
    }

    public function create(Request $request): Response
    {
        $fournisseur = $request->filled('fournisseur_id') ? Fournisseur::query()->find($request->integer('fournisseur_id'), ['id', 'code', 'raison_sociale']) : null;

        return Inertia::render('Marches/Create', [
            'marche' => ['type' => 'bon_commande', 'numero' => '', 'objet' => '', 'fournisseur_id' => $fournisseur?->id, 'exercice_id' => Exercice::courant()?->id,
                'imputation_id' => null, 'service_id' => null, 'date_signature' => now()->toDateString(), 'date_fin' => '', 'montant' => '', 'statut' => 'en_cours', 'observation' => ''],
            'fournisseur' => $fournisseur,
            ...$this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $marche = Marche::create($this->valider($request));

        return redirect()->route('marches.show', $marche)->with('success', 'Enregistré.');
    }

    public function show(Request $request, Marche $marche): Response
    {
        $marche->load('fournisseur:id,code,raison_sociale', 'exercice:id,annee', 'imputation:id,code,libelle', 'service:id,code,nom', 'creator:id,name', 'editor:id,name');

        return Inertia::render('Marches/Show', [
            'marche' => [...$marche->toArray(), 'libelle' => $marche->auditLabel(), 'type_label' => Marche::TYPES[$marche->type] ?? $marche->type, 'statut_label' => Marche::STATUTS[$marche->statut] ?? $marche->statut],
            'facture' => $marche->facture(),
            'factures' => $marche->factures()->latest('date_facture')->get(['id', 'numero_facture', 'date_facture', 'montant_ttc', 'statut'])
                ->map(fn ($facture) => [...$facture->only('id', 'numero_facture', 'date_facture', 'montant_ttc'), 'statut' => $facture->statut->value]),
            'rappels' => Rappel::enCoursSurFiche($marche, $request->user()),
            'statuts' => StatutFacture::options(),
        ]);
    }

    public function edit(Marche $marche): Response
    {
        return Inertia::render('Marches/Edit', [
            'marche' => [...$marche->toArray(), 'date_signature' => $marche->date_signature?->toDateString(), 'date_fin' => $marche->date_fin?->toDateString()],
            'fournisseur' => $marche->fournisseur?->only('id', 'code', 'raison_sociale'),
            ...$this->options(),
        ]);
    }

    public function update(Request $request, Marche $marche): RedirectResponse
    {
        $donnees = $this->valider($request, $marche);
        if ((float) $donnees['montant'] < $marche->facture()) {
            return back()->withErrors(['montant' => 'Le montant ne peut pas être inférieur à ce qui est déjà facturé ('.number_format($marche->facture(), 2, ',', ' ').' DA).']);
        }
        $marche->update($donnees);

        return redirect()->route('marches.show', $marche)->with('success', 'Mis à jour.');
    }

    public function destroy(Marche $marche): RedirectResponse
    {
        if ($marche->factures()->exists()) {
            return back()->with('error', 'Des factures sont rattachées : passez-le plutôt en « soldé » ou « résilié ».');
        }
        $marche->delete();

        return redirect()->route('marches.index')->with('success', 'Supprimé.');
    }

    private function options(): array
    {
        $references = Referentiels::pourFormulaire();

        return ['services' => $references['services'], 'imputations' => $references['imputations'], 'exercices' => Exercice::query()->orderByDesc('annee')->get(['id', 'annee']),
            'types' => Marche::TYPES, 'statutsMarche' => Marche::STATUTS];
    }

    private function valider(Request $request, ?Marche $marche = null): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(array_keys(Marche::TYPES))],
            'numero' => ['required', 'string', 'max:50', Rule::unique('marches')->where('type', $request->input('type'))->ignore($marche)],
            'objet' => ['required', 'string', 'max:255'],
            'fournisseur_id' => ['required', 'integer', Rule::exists('fournisseurs', 'id')],
            'exercice_id' => ['required', 'integer', Rule::exists('exercices', 'id')],
            'imputation_id' => ['nullable', 'integer', Rule::exists('imputations', 'id')],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')],
            'date_signature' => ['required', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_signature'],
            'montant' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'statut' => ['required', Rule::in(array_keys(Marche::STATUTS))],
            'observation' => ['nullable', 'string', 'max:2000'],
        ], ['numero.unique' => 'Ce numéro existe déjà pour ce type.', 'date_fin.after_or_equal' => 'La date de fin ne peut pas précéder la signature.']);
    }
}
