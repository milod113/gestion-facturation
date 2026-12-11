<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Bordereau;
use App\Models\Exercice;
use App\Models\Facture;
use App\Services\CircuitFacture;
use App\Support\DocumentPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Bordereaux d envoi des factures verifiees par le bureau a la sous-direction des finances. */
class BordereauController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Bordereaux/Index', [
            'bordereaux' => Bordereau::query()->with('creator:id,name')->withCount('factures')->withSum('factures', 'montant_ttc')
                ->latest('date_envoi')->latest('id')->paginate(30),
            'aTransmettre' => Facture::query()->where('statut', StatutFacture::Verifiee->value)->count(),
        ]);
    }

    public function create(): Response
    {
        $exercice = Exercice::courant();

        return Inertia::render('Bordereaux/Create', [
            'factures' => Facture::query()->where('statut', StatutFacture::Verifiee->value)
                ->with('fournisseur:id,code,raison_sociale', 'imputation:id,code', 'exercice:id,annee')
                ->orderBy('exercice_id')->orderBy('date_reception')
                ->get(['id', 'numero_facture', 'fournisseur_id', 'imputation_id', 'exercice_id', 'date_facture', 'montant_ttc']),
            'numero' => $exercice ? Bordereau::prochainNumero($exercice) : null,
            'aujourdhui' => now()->toDateString(),
        ]);
    }

    public function store(Request $request, CircuitFacture $circuit): RedirectResponse
    {
        $donnees = $request->validate([
            'date_envoi' => ['required', 'date'],
            'destinataire' => ['required', 'string', 'max:255'],
            'observation' => ['nullable', 'string', 'max:1000'],
            'factures' => ['required', 'array', 'min:1'],
            'factures.*' => ['integer', Rule::exists('factures', 'id')->where('statut', StatutFacture::Verifiee->value)],
        ], ['factures.required' => 'Cochez au moins une facture vérifiée.', 'factures.*.exists' => 'Une des factures n\'est plus « vérifiée » : rechargez la page.']);

        $factures = Facture::query()->with('exercice', 'imputation', 'marche')->whereKey($donnees['factures'])->get();
        if ($factures->pluck('exercice_id')->unique()->count() > 1) {
            return back()->withErrors(['factures' => 'Un bordereau ne regroupe que des factures d\'un même exercice.']);
        }

        $bordereau = DB::transaction(function () use ($donnees, $factures, $request, $circuit) {
            $exercice = $factures->first()->exercice;
            $bordereau = Bordereau::create([
                'numero' => Bordereau::prochainNumero($exercice),
                'exercice_id' => $exercice->id,
                'date_envoi' => $donnees['date_envoi'],
                'destinataire' => $donnees['destinataire'],
                'observation' => $donnees['observation'] ?? null,
            ]);
            $bordereau->factures()->attach($factures->pluck('id'));
            foreach ($factures as $facture) {
                $circuit->avancer($facture, StatutFacture::Transmise, $request->user(), ['commentaire' => "Bordereau n° {$bordereau->numero}"]);
            }

            return $bordereau;
        });

        return redirect()->route('bordereaux.show', $bordereau)->with('success', "Bordereau n° {$bordereau->numero} créé : {$factures->count()} facture(s) transmise(s) aux finances.");
    }

    public function show(Bordereau $bordereau): Response
    {
        $bordereau->load('creator:id,name', 'exercice:id,annee');

        return Inertia::render('Bordereaux/Show', [
            'bordereau' => $bordereau,
            'factures' => $bordereau->factures()->with('fournisseur:id,code,raison_sociale', 'imputation:id,code')->orderBy('date_reception')->get()
                ->map(fn (Facture $facture) => [...$facture->only('id', 'numero_facture', 'date_facture', 'montant_ttc'), 'statut' => $facture->statut->value,
                    'fournisseur' => $facture->fournisseur?->raison_sociale, 'imputation' => $facture->imputation?->code]),
            'statuts' => StatutFacture::options(),
        ]);
    }

    public function pdf(Bordereau $bordereau)
    {
        $factures = $bordereau->factures()->with('fournisseur:id,code,raison_sociale', 'imputation:id,code')->orderBy('date_reception')->get();

        return DocumentPdf::make('bordereau', ['bordereau' => $bordereau, 'factures' => $factures])
            ->stream('bordereau-'.str_replace('/', '-', $bordereau->numero).'.pdf');
    }
}
