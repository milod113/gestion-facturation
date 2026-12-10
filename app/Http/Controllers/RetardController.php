<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Exercice;
use App\Models\Facture;
use App\Support\AlertesSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Factures restees trop longtemps a la meme etape, selon les seuils des parametres d alertes. */
class RetardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $seuils = AlertesSettings::current()['seuils'];
        // Tous les exercices ouverts par defaut (ceux qui sont clos sont exclus des retards).
        $exerciceId = $request->input('exercice_id', 'tous');
        $exerciceId = $exerciceId === 'tous' ? null : $exerciceId;
        $statut = array_key_exists((string) $request->input('statut'), $seuils) ? $request->input('statut') : null;

        $base = fn () => AlertesSettings::requeteRetards($seuils)->when($exerciceId, fn ($query) => $query->where('exercice_id', $exerciceId));
        $parEtape = $base()->selectRaw('statut, count(*) as nombre, sum(montant_ttc) as montant')->groupBy('statut')->get()->keyBy(fn ($row) => $row->statut->value);

        $factures = $base()->when($statut, fn ($query) => $query->where('statut', $statut))
            ->with('fournisseur:id,code,raison_sociale', 'service:id,code')
            ->orderBy('statut_at')->orderBy('id')
            ->paginate(30)->withQueryString()
            ->through(fn (Facture $facture) => [
                ...$facture->only('id', 'numero_facture', 'date_facture', 'montant_ttc'),
                'statut' => $facture->statut->value,
                'jours' => $facture->joursALEtape(),
                'seuil' => $seuils[$facture->statut->value],
                'service_fait' => $facture->serviceFait(),
                'fournisseur' => $facture->fournisseur?->only('id', 'code', 'raison_sociale'),
                'service' => $facture->service?->code,
            ]);

        return Inertia::render('Retards/Index', [
            'etapes' => collect($seuils)->map(fn (int $jours, string $cle) => [
                'statut' => $cle,
                'seuil' => $jours,
                'nombre' => (int) ($parEtape[$cle]->nombre ?? 0),
                'montant' => (float) ($parEtape[$cle]->montant ?? 0),
            ])->values(),
            'factures' => $factures,
            'filtres' => ['statut' => $statut, 'exercice_id' => $exerciceId ? (int) $exerciceId : 'tous'],
            'exercices' => Exercice::query()->where('statut', 'ouvert')->orderByDesc('annee')->get(['id', 'annee']),
            'statuts' => StatutFacture::options(),
        ]);
    }
}
