<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Facture;
use App\Services\CircuitFacture;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Fait passer une facture a l etape suivante (ou precedente) de son circuit. */
class FactureCircuitController extends Controller
{
    public function __invoke(Request $request, Facture $facture, CircuitFacture $circuit): RedirectResponse
    {
        $donnees = $request->validate([
            'statut' => ['required', Rule::enum(StatutFacture::class)],
            'commentaire' => ['nullable', 'string', 'max:1000'],
            'motif_rejet' => ['nullable', 'string', 'max:1000'],
            'n_mandat' => ['nullable', 'string', 'max:40'],
            'date_mandat' => ['nullable', 'date'],
            'date_paiement' => ['nullable', 'date'],
        ]);
        $vers = StatutFacture::from($donnees['statut']);

        $circuit->avancer($facture->load('exercice', 'imputation', 'marche'), $vers, $request->user(), $donnees);

        return back()->with('success', 'Facture passée à « '.$vers->label().' ».');
    }
}
