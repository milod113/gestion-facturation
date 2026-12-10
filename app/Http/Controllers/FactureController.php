<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\ActivityLog;
use App\Models\Credit;
use App\Models\Exercice;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\Marche;
use App\Models\Rappel;
use App\Services\CircuitFacture;
use App\Services\DetecteurDoublons;
use App\Services\SaisieAssistee;
use App\Support\AlertesSettings;
use App\Support\MontantEnLettres;
use App\Support\Referentiels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FactureController extends Controller
{
    public const FILTRES = ['recherche', 'statut', 'service_fait', 'fournisseur_id', 'service_id', 'imputation_id', 'exercice_id', 'marche_id', 'du', 'au'];

    public function index(Request $request): Response
    {
        $filtres = self::filtresDepuis($request);
        $sansStatut = array_diff_key($filtres, ['statut' => true]);
        $seuils = AlertesSettings::current()['seuils'];

        $factures = Facture::query()->filtrer($filtres)
            ->with('fournisseur:id,code,raison_sociale', 'service:id,code', 'imputation:id,code', 'exercice:id,statut')
            ->latest('date_reception')->latest('id')
            ->paginate(30)->withQueryString()
            ->through(fn (Facture $facture) => [
                ...$facture->only('id', 'numero_facture', 'date_facture', 'date_reception', 'montant_ttc', 'n_mandat'),
                'en_retard' => AlertesSettings::enRetard($facture, $seuils),
                'service_fait' => $facture->serviceFait(),
                'statut' => $facture->statut->value,
                'jours' => $facture->statut === StatutFacture::Payee ? null : $facture->joursALEtape(),
                'fournisseur' => $facture->fournisseur?->only('id', 'code', 'raison_sociale'),
                'service' => $facture->service?->code,
                'imputation' => $facture->imputation?->code,
            ]);

        return Inertia::render('Factures/Index', [
            'factures' => $factures,
            'filtres' => $filtres,
            'compteurs' => Facture::query()->filtrer($sansStatut)->selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut'),
            'total' => (float) Facture::query()->filtrer($filtres)->sum('montant_ttc'),
            'fournisseur' => ! empty($filtres['fournisseur_id']) ? Fournisseur::query()->find($filtres['fournisseur_id'], ['id', 'code', 'raison_sociale']) : null,
            ...Referentiels::pourFiltres(),
        ]);
    }

    public function create(Request $request): Response
    {
        $marche = $request->filled('marche_id') ? Marche::query()->find($request->integer('marche_id')) : null;
        $fournisseurId = $marche?->fournisseur_id ?? $request->integer('fournisseur_id') ?: null;

        return Inertia::render('Factures/Create', [
            'facture' => [
                'numero_facture' => '', 'fournisseur_id' => $fournisseurId, 'exercice_id' => $marche?->exercice_id ?? Exercice::courant()?->id,
                'service_id' => $marche?->service_id, 'imputation_id' => $marche?->imputation_id, 'marche_id' => $marche?->id,
                'date_facture' => '', 'date_reception' => now()->toDateString(),
                'n_bon' => '', 'n_journal' => '', 'n_inventaire' => '', 'cfac' => '', 'observation' => '',
                'montant_ht' => '', 'montant_tva' => '', 'lignes' => [],
            ],
            'fournisseur' => $fournisseurId ? Fournisseur::query()->find($fournisseurId, ['id', 'code', 'raison_sociale']) : null,
            ...Referentiels::pourFormulaire(),
        ]);
    }

    public function store(Request $request, CircuitFacture $circuit, DetecteurDoublons $detecteur): RedirectResponse
    {
        [$donnees, $lignes] = $this->valider($request);
        $doublons = $this->controlerDoublons($request, $detecteur, $donnees, $lignes);

        $facture = DB::transaction(function () use ($donnees, $lignes, $request, $circuit, $doublons) {
            $facture = Facture::create($donnees);
            $this->enregistrerLignes($facture, $lignes);
            $circuit->demarrer($facture, $request->user());
            $this->tracerDoublonConfirme($facture, $doublons);

            return $facture;
        });

        return redirect()->route('factures.show', $facture)->with('success', 'Facture enregistrée.');
    }

    public function show(Request $request, Facture $facture): Response
    {
        $facture->load(
            'fournisseur', 'service:id,code,nom', 'imputation:id,code,libelle', 'exercice:id,annee,statut', 'marche:id,type,numero,objet,montant',
            'lignes', 'etapes', 'piecesJointes.user:id,name', 'bordereaux:id,numero,date_envoi', 'creator:id,name', 'editor:id,name', 'attestePar:id,name',
        );
        $user = $request->user();

        return Inertia::render('Factures/Show', [
            'facture' => [
                ...$facture->toArray(),
                'statut' => $facture->statut->value,
                'jours' => $facture->joursALEtape(),
                'en_retard' => AlertesSettings::enRetard($facture),
                'seuil' => AlertesSettings::current()['seuils'][$facture->statut->value] ?? null,
                'montant_lettres' => MontantEnLettres::dinars($facture->montant_ttc),
                'modifiable' => $facture->estModifiable(),
                'supprimable' => in_array($facture->statut, [StatutFacture::Recue, StatutFacture::Verifiee], true),
                'service_fait' => [
                    'fait' => $facture->serviceFait(),
                    'modifiable' => $facture->statut === StatutFacture::Recue && $facture->exercice->estOuvert(),
                    'par' => $facture->attestePar?->name,
                ],
                'marche' => $facture->marche ? [...$facture->marche->only('id', 'numero', 'objet', 'montant'), 'libelle' => $facture->marche->auditLabel(), 'deja_facture' => $facture->marche->facture($facture->id)] : null,
                'lignes' => $facture->lignes->map(fn ($ligne) => [...$ligne->only('id', 'designation', 'quantite', 'prix_unitaire', 'taux_tva'), 'montant_ht' => $ligne->montantHt()]),
            ],
            'actions' => collect($facture->statut->transitions())
                ->filter(fn (string $permission) => $user->can($permission))
                ->keys()
                ->reject(fn (string $statut) => $statut === StatutFacture::TransmiseCf->value && ! $user->can('bordereaux.create'))
                ->map(fn (string $statut) => ['statut' => $statut, 'label' => StatutFacture::from($statut)->actionLabel()])
                ->values(),
            'budget' => $this->budget($facture),
            'historique' => ActivityLog::query()->where('subject_type', 'Facture')->where('subject_id', $facture->id)->latest('id')->limit(50)
                ->get(['id', 'user_name', 'event', 'old_values', 'new_values', 'motif', 'created_at']),
            'rappels' => Rappel::enCoursSurFiche($facture, $user),
            'statuts' => StatutFacture::options(),
        ]);
    }

    public function edit(Request $request, Facture $facture): Response|RedirectResponse
    {
        if (! $facture->estModifiable()) {
            return redirect()->route('factures.show', $facture)->with('error', 'Cette facture est engagée ou son exercice est clos : elle n\'est plus modifiable.');
        }
        $facture->load('lignes', 'fournisseur:id,code,raison_sociale');

        return Inertia::render('Factures/Edit', [
            'facture' => [
                ...$facture->only('id', 'numero_facture', 'fournisseur_id', 'exercice_id', 'service_id', 'imputation_id', 'marche_id',
                    'n_bon', 'n_journal', 'n_inventaire', 'cfac', 'observation', 'montant_ht', 'montant_tva'),
                'date_facture' => $facture->date_facture?->toDateString(),
                'date_reception' => $facture->date_reception?->toDateString(),
                'lignes' => $facture->lignes->map->only('designation', 'quantite', 'prix_unitaire', 'taux_tva')->values(),
                'statut' => $facture->statut->value,
            ],
            'fournisseur' => $facture->fournisseur?->only('id', 'code', 'raison_sociale'),
            ...Referentiels::pourFormulaire(),
        ]);
    }

    public function update(Request $request, Facture $facture): RedirectResponse
    {
        if (! $facture->estModifiable()) {
            return redirect()->route('factures.show', $facture)->with('error', 'Cette facture n\'est plus modifiable.');
        }
        [$donnees, $lignes] = $this->valider($request, $facture);
        $doublons = $this->controlerDoublons($request, app(DetecteurDoublons::class), $donnees, $lignes, $facture);

        DB::transaction(function () use ($facture, $donnees, $lignes, $doublons) {
            $facture->fill($donnees);
            $this->enregistrerLignes($facture, $lignes);
            $this->tracerDoublonConfirme($facture, $doublons);
        });

        return redirect()->route('factures.show', $facture)->with('success', 'Facture mise à jour.');
    }

    public function destroy(Facture $facture): RedirectResponse
    {
        if (! in_array($facture->statut, [StatutFacture::Recue, StatutFacture::Verifiee], true)) {
            return back()->with('error', 'Une facture engagée ne peut pas être supprimée.');
        }
        $facture->piecesJointes->each->delete();
        $facture->delete();

        return redirect()->route('factures.index')->with('success', 'Facture supprimée.');
    }

    /** Verification pendant la saisie : factures deja enregistrees qui ressemblent a celle en cours. */
    public function doublons(Request $request, DetecteurDoublons $detecteur)
    {
        $saisie = $request->validate([
            'fournisseur_id' => ['nullable', 'integer'],
            'numero_facture' => ['nullable', 'string', 'max:60'],
            'date_facture' => ['nullable', 'date'],
            'montant_ttc' => ['nullable', 'numeric'],
            'ignorer' => ['nullable', 'integer'],
        ]);

        return response()->json(['doublons' => $detecteur->chercher($saisie, $saisie['ignorer'] ?? null)]);
    }

    /** Valeurs proposees pour pre-remplir le formulaire quand on choisit le fournisseur. */
    public function saisieAssistee(Request $request, SaisieAssistee $saisie)
    {
        $donnees = $request->validate(['fournisseur_id' => ['required', 'integer', Rule::exists('fournisseurs', 'id')], 'ignorer' => ['nullable', 'integer']]);

        return response()->json($saisie->pour(Fournisseur::query()->findOrFail($donnees['fournisseur_id']), $donnees['ignorer'] ?? null));
    }

    /**
     * Bloque l enregistrement d un doublon possible tant que l utilisateur n a pas confirme
     * (case « ce n est pas un doublon »). En modification, seulement si les references ont change.
     *
     * @return list<string> numeros des factures ressemblantes, confirmees par l utilisateur
     */
    private function controlerDoublons(Request $request, DetecteurDoublons $detecteur, array $donnees, array $lignes, ?Facture $facture = null): array
    {
        $saisie = [...$donnees, 'montant_ttc' => $lignes === [] ? $donnees['montant_ttc'] : self::ttcDesLignes($lignes)];
        if ($facture && (string) $facture->numero_facture === (string) $saisie['numero_facture']
            && (int) $facture->fournisseur_id === (int) $saisie['fournisseur_id']
            && $facture->date_facture?->toDateString() === Carbon::parse($saisie['date_facture'])->toDateString()
            && abs((float) $facture->montant_ttc - (float) $saisie['montant_ttc']) < 0.005) {
            return [];
        }

        $doublons = $detecteur->chercher($saisie, $facture?->id);
        if ($doublons->isNotEmpty() && ! $request->boolean('confirmer_doublon')) {
            throw ValidationException::withMessages(['doublons' => 'Cette facture ressemble à une facture déjà enregistrée. Vérifiez la liste, puis cochez « Ce n\'est pas un doublon » pour enregistrer quand même.']);
        }

        return $doublons->pluck('numero_facture')->all();
    }

    private function tracerDoublonConfirme(Facture $facture, array $numeros): void
    {
        if ($numeros !== []) {
            ActivityLog::record('doublon', $facture, motif: 'Enregistrée malgré la ressemblance avec : '.implode(', ', $numeros).'.');
        }
    }

    /** Meme calcul que Facture::recalculerDepuisLignes, avant l enregistrement. */
    private static function ttcDesLignes(array $lignes): float
    {
        return round(collect($lignes)->sum(function (array $ligne) {
            $ht = round((float) $ligne['quantite'] * (float) $ligne['prix_unitaire'], 2);

            return $ht + round($ht * (float) $ligne['taux_tva'] / 100, 2);
        }), 2);
    }

    /** Credit de l imputation sur l exercice, avec ce qui est deja engage et ce qu il resterait apres cette facture. */
    private function budget(Facture $facture): ?array
    {
        if (! $facture->imputation_id) {
            return null;
        }
        $credit = Credit::query()->where('exercice_id', $facture->exercice_id)->where('imputation_id', $facture->imputation_id)->first();
        if (! $credit) {
            return ['credit' => null];
        }
        $engage = $credit->engage($facture->id);
        $compte = $facture->statut->consommeCredit() ? (float) $facture->montant_ttc : 0;

        return [
            'credit' => (float) $credit->montant,
            'engage_autres' => $engage,
            'cette_facture' => (float) $facture->montant_ttc,
            'disponible' => (float) $credit->montant - $engage - $compte,
            'disponible_si_engagee' => (float) $credit->montant - $engage - (float) $facture->montant_ttc,
        ];
    }

    /** Filtres de la liste (exercice en cours par defaut, "tous" pour tous les exercices). */
    public static function filtresDepuis(Request $request): array
    {
        $filtres = array_filter($request->only(self::FILTRES), fn ($value) => $value !== null && $value !== '');
        // Par defaut, l exercice en cours ; "tous" montre tous les exercices.
        if (! $request->has('exercice_id')) {
            $filtres['exercice_id'] = Exercice::courant()?->id;
        } elseif ($request->input('exercice_id') === 'tous') {
            unset($filtres['exercice_id']);
        }

        return array_filter($filtres, fn ($value) => $value !== null);
    }

    /** @return array{0: array, 1: list<array>} donnees de la facture et lignes */
    private function valider(Request $request, ?Facture $facture = null): array
    {
        $avecLignes = count($request->input('lignes', [])) > 0;

        $donnees = $request->validate([
            'numero_facture' => ['required', 'string', 'max:60', Rule::unique('factures')->where('fournisseur_id', $request->input('fournisseur_id'))->ignore($facture)],
            'fournisseur_id' => ['required', 'integer', Rule::exists('fournisseurs', 'id')],
            'exercice_id' => ['required', 'integer', Rule::exists('exercices', 'id')->where('statut', 'ouvert')],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')],
            'imputation_id' => ['nullable', 'integer', Rule::exists('imputations', 'id')],
            'marche_id' => ['nullable', 'integer', Rule::exists('marches', 'id')],
            'date_facture' => ['required', 'date'],
            'date_reception' => ['required', 'date', 'after_or_equal:date_facture'],
            'n_bon' => ['nullable', 'string', 'max:40'],
            'n_journal' => ['nullable', 'string', 'max:40'],
            'n_inventaire' => ['nullable', 'string', 'max:60'],
            'cfac' => ['nullable', 'string', 'max:40'],
            'observation' => ['nullable', 'string', 'max:2000'],
            'montant_ht' => [$avecLignes ? 'nullable' : 'required', 'numeric', 'min:0', 'max:9999999999999'],
            'montant_tva' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'lignes' => ['array', 'max:200'],
            'lignes.*.designation' => ['required', 'string', 'max:255'],
            'lignes.*.quantite' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'lignes.*.prix_unitaire' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'lignes.*.taux_tva' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'numero_facture.unique' => 'Ce fournisseur a déjà une facture avec ce numéro.',
            'exercice_id.exists' => 'L\'exercice choisi est clos ou n\'existe pas.',
            'date_reception.after_or_equal' => 'La date de réception ne peut pas précéder la date de la facture.',
        ]);

        if (! empty($donnees['marche_id'])) {
            $marche = Marche::query()->find($donnees['marche_id']);
            if ((int) $marche->fournisseur_id !== (int) $donnees['fournisseur_id']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['marche_id' => 'Ce marché appartient à un autre fournisseur.']);
            }
        }

        $lignes = $donnees['lignes'] ?? [];
        unset($donnees['lignes']);
        if (! $avecLignes) {
            $donnees['montant_ht'] = round((float) $donnees['montant_ht'], 2);
            $donnees['montant_tva'] = round((float) ($donnees['montant_tva'] ?? 0), 2);
            $donnees['montant_ttc'] = round($donnees['montant_ht'] + $donnees['montant_tva'], 2);
        } else {
            unset($donnees['montant_ht'], $donnees['montant_tva']);
        }

        return [$donnees, $lignes];
    }

    private function enregistrerLignes(Facture $facture, array $lignes): void
    {
        $facture->save();
        $facture->lignes()->delete();
        foreach (array_values($lignes) as $position => $ligne) {
            $facture->lignes()->create([...$ligne, 'position' => $position]);
        }
        if ($lignes !== []) {
            $facture->recalculerDepuisLignes();
            $facture->save();
        }
    }
}
