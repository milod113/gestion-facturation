<?php

namespace App\Http\Controllers;

use App\Models\Exercice;
use App\Models\Imputation;
use App\Models\Service;
use App\Services\RapportsOfficiels;
use App\Support\DocumentPdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Rapports officiels prets a imprimer : situation des credits, etat des mandats, etat des dettes fournisseurs. */
class RapportController extends Controller
{
    public function index(Request $request): Response
    {
        $exercice = Exercice::courant();
        $dettes = RapportsOfficiels::dettes([]);
        $mandats = $exercice ? RapportsOfficiels::mandats(['exercice_id' => $exercice->id]) : null;
        $credits = $exercice && $request->user()->can('budget.view') ? RapportsOfficiels::credits($exercice)['totaux'] : null;

        return Inertia::render('Rapports/Index', [
            'exercice' => $exercice?->only('id', 'annee'),
            'exercices' => Exercice::query()->orderByDesc('annee')->get(['id', 'annee', 'statut']),
            'imputations' => Imputation::query()->orderBy('code')->get(['id', 'code', 'libelle']),
            'services' => Service::query()->orderBy('code')->get(['id', 'code', 'nom']),
            'apercu' => [
                'credits' => $credits,
                'mandats' => $mandats ? ['nombre' => count($mandats['lignes']), 'total' => $mandats['total'], 'paye' => $mandats['paye']] : null,
                'dettes' => ['nombre' => $dettes['nombre'], 'total' => $dettes['total'], 'mandate' => $dettes['mandate'], 'anciennete' => $dettes['anciennete'], 'fournisseurs' => count($dettes['fournisseurs'])],
            ],
        ]);
    }

    public function credits(Request $request)
    {
        $donnees = $request->validate(['exercice_id' => ['required', 'integer', Rule::exists('exercices', 'id')]]);
        $exercice = Exercice::query()->findOrFail($donnees['exercice_id']);

        return DocumentPdf::make('credits', RapportsOfficiels::credits($exercice), orientation: 'landscape')
            ->stream("situation-credits-{$exercice->annee}.pdf");
    }

    public function mandats(Request $request)
    {
        $filtres = $request->validate([
            'exercice_id' => ['nullable', 'integer', Rule::exists('exercices', 'id')],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
            'imputation_id' => ['nullable', 'integer', Rule::exists('imputations', 'id')],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')],
        ], ['au.after_or_equal' => 'La date de fin doit suivre la date de début.']);

        return DocumentPdf::make('mandats', RapportsOfficiels::mandats(array_filter($filtres)), orientation: 'landscape')
            ->stream('etat-mandats.pdf');
    }

    public function dettes(Request $request)
    {
        $filtres = $request->validate([
            'arrete_au' => ['nullable', 'date', 'before_or_equal:today'],
            'exercice_id' => ['nullable', 'integer', Rule::exists('exercices', 'id')],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')],
        ], ['arrete_au.before_or_equal' => "La date d'arrêté ne peut pas être dans le futur."]);

        return DocumentPdf::make('dettes', RapportsOfficiels::dettes(array_filter($filtres)), orientation: 'landscape')
            ->stream('etat-dettes-fournisseurs.pdf');
    }
}
