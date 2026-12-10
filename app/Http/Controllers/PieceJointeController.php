<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use App\Models\PieceJointe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Scans des factures (PDF ou image), stockes hors du dossier public. */
class PieceJointeController extends Controller
{
    public function store(Request $request, Facture $facture): RedirectResponse
    {
        $request->validate(['fichiers' => ['required', 'array', 'max:10'], 'fichiers.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240']], [
            'fichiers.*.mimes' => 'Seuls les fichiers PDF, JPG et PNG sont acceptés.',
            'fichiers.*.max' => 'Un fichier ne doit pas dépasser 10 Mo.',
        ]);

        foreach ($request->file('fichiers') as $fichier) {
            $facture->piecesJointes()->create([
                'nom_original' => $fichier->getClientOriginalName(),
                'chemin' => $fichier->store("factures/{$facture->id}", 'local'),
                'mime' => $fichier->getMimeType(),
                'taille' => $fichier->getSize(),
                'user_id' => $request->user()->id,
            ]);
        }

        return back()->with('success', count($request->file('fichiers')) > 1 ? 'Pièces jointes ajoutées.' : 'Pièce jointe ajoutée.');
    }

    /** Affiche le fichier dans le navigateur (PDF et images). */
    public function show(PieceJointe $piece): StreamedResponse
    {
        return Storage::disk('local')->response($piece->chemin, $piece->nom_original, ['Content-Type' => $piece->mime], 'inline');
    }

    public function destroy(PieceJointe $piece): RedirectResponse
    {
        $piece->delete();

        return back()->with('success', 'Pièce jointe supprimée.');
    }
}
