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

/** Rapports prets a imprimer du bureau de la facturation : factures mandatees, dettes fournisseurs. */
class RapportController extends Controller
{
    /** Au-dela, le PDF ne tient plus en memoire (dompdf) : on demande de restreindre la selection. */
    private const LIGNES_MAX = 3000;

    public function index(): Response
    {
        $exercice = Exercice::courant();
        $dettes = RapportsOfficiels::dettes([]);
        $mandats = $exercice ? RapportsOfficiels::mandats(['exercice_id' => $exercice->id]) : null;

        return Inertia::render('Rapports/Index', [
            'exercice' => $exercice?->only('id', 'annee'),
            'exercices' => Exercice::query()->orderByDesc('annee')->get(['id', 'annee', 'statut']),
            'imputations' => Imputation::query()->orderBy('code')->get(['id', 'code', 'libelle']),
            'services' => Service::query()->orderBy('code')->get(['id', 'code', 'nom']),
            'apercu' => [
                'mandats' => $mandats ? ['nombre' => count($mandats['lignes']), 'total' => $mandats['total'], 'paye' => $mandats['paye']] : null,
                'dettes' => ['nombre' => $dettes['nombre'], 'total' => $dettes['total'], 'mandate' => $dettes['mandate'], 'anciennete' => $dettes['anciennete'], 'fournisseurs' => count($dettes['fournisseurs'])],
            ],
        ]);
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

        $etat = RapportsOfficiels::mandats(array_filter($filtres));
        if (count($etat['lignes']) > self::LIGNES_MAX) {
            return back()->with('error', sprintf('L\'état compterait %s mandats : choisissez un exercice ou une période plus courte (%s lignes au plus).',
                number_format(count($etat['lignes']), 0, ',', ' '), number_format(self::LIGNES_MAX, 0, ',', ' ')));
        }

        return DocumentPdf::make('mandats', $etat, orientation: 'landscape')
            ->stream('etat-factures-mandatees.pdf');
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
