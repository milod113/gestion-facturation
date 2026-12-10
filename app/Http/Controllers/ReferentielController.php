<?php

namespace App\Http\Controllers;

use App\Models\Imputation;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Services destinataires et imputations budgetaires. */
class ReferentielController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Referentiels/Index', [
            'services' => Service::query()->withCount('factures')->orderBy('code')->get(),
            'imputations' => Imputation::query()->withCount('factures', 'credits')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $this->modele($type)::create($this->valider($request, $type));

        return back()->with('success', $type === 'services' ? 'Service ajouté.' : 'Imputation ajoutée.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $enregistrement = $this->modele($type)::query()->findOrFail($id);
        $enregistrement->update($this->valider($request, $type, $enregistrement));

        return back()->with('success', 'Modification enregistrée.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $enregistrement = $this->modele($type)::query()->findOrFail($id);
        if ($enregistrement->factures()->exists() || ($enregistrement instanceof Imputation && $enregistrement->credits()->exists())) {
            return back()->with('error', 'Déjà utilisé par des factures ou des crédits : désactivez-le plutôt.');
        }
        $enregistrement->delete();

        return back()->with('success', 'Supprimé.');
    }

    /** @return class-string<Model> */
    private function modele(string $type): string
    {
        return $type === 'services' ? Service::class : Imputation::class;
    }

    private function valider(Request $request, string $type, ?Model $enregistrement = null): array
    {
        return $type === 'services'
            ? $request->validate([
                'code' => ['required', 'string', 'max:20', Rule::unique('services', 'code')->ignore($enregistrement)],
                'nom' => ['required', 'string', 'max:255'],
                'actif' => ['boolean'],
            ], ['code.unique' => 'Ce code de service existe déjà.'])
            : $request->validate([
                'code' => ['required', 'string', 'max:30', Rule::unique('imputations', 'code')->ignore($enregistrement)],
                'libelle' => ['required', 'string', 'max:255'],
                'chapitre' => ['nullable', 'string', 'max:60'],
                'actif' => ['boolean'],
            ], ['code.unique' => 'Cette imputation existe déjà.']);
    }
}
