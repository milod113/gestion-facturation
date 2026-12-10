<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Facture;
use App\Support\DocumentPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Attestation de service fait : le service destinataire confirme la livraison ou la prestation.
 * Elle est exigee pour passer la facture de « reçue » a « vérifiée ».
 */
class ServiceFaitController extends Controller
{
    public function store(Request $request, Facture $facture): RedirectResponse
    {
        $facture->load('exercice');
        if (! $facture->exercice->estOuvert()) {
            return back()->with('error', "L'exercice {$facture->exercice->annee} est clos : l'attestation ne peut plus être enregistrée.");
        }
        // Une fois la facture verifiee, l attestation sert de piece justificative : on ne la change plus.
        if ($facture->serviceFait() && $facture->statut !== StatutFacture::Recue) {
            return back()->with('error', "La facture a déjà avancé dans le circuit : l'attestation ne peut plus être modifiée.");
        }
        if (! $facture->service_id) {
            return back()->withErrors(['service_fait' => "Indiquez d'abord le service destinataire de la facture (« Modifier »)."]);
        }

        $donnees = $request->validate([
            'service_fait_le' => ['required', 'date', 'before_or_equal:today'],
            'service_fait_signataire' => ['required', 'string', 'max:120'],
            'service_fait_observation' => ['nullable', 'string', 'max:1000'],
        ], [
            'service_fait_le.required' => 'Indiquez la date à laquelle le service a constaté la livraison ou la prestation.',
            'service_fait_le.before_or_equal' => 'La date du service fait ne peut pas être dans le futur.',
            'service_fait_signataire.required' => 'Indiquez qui atteste le service fait (nom et fonction).',
        ]);

        $nouvelle = ! $facture->serviceFait();
        $facture->fill($donnees);
        $facture->forceFill(['service_fait_par' => $request->user()->id, 'service_fait_at' => now()])->save();

        return back()->with('success', $nouvelle ? 'Attestation de service fait enregistrée.' : 'Attestation de service fait mise à jour.');
    }

    public function destroy(Facture $facture): RedirectResponse
    {
        $facture->load('exercice');
        if ($facture->statut !== StatutFacture::Recue || ! $facture->exercice->estOuvert()) {
            return back()->with('error', "L'attestation ne peut être annulée que tant que la facture est « reçue ».");
        }

        $facture->forceFill([
            'service_fait_le' => null, 'service_fait_signataire' => null, 'service_fait_observation' => null,
            'service_fait_par' => null, 'service_fait_at' => null,
        ])->save();

        return back()->with('success', 'Attestation de service fait annulée.');
    }

    /** Attestation a imprimer : vierge (a faire signer par le service) ou remplie si elle est enregistree. */
    public function pdf(Facture $facture)
    {
        $facture->load('fournisseur', 'service', 'exercice', 'marche', 'lignes');

        return DocumentPdf::make('attestation', ['facture' => $facture])
            ->stream('attestation-service-fait-'.str($facture->numero_facture)->slug().'.pdf');
    }
}
