<?php

namespace App\Services;

use App\Models\Facture;
use App\Notifications\AlertesRetardNotification;
use App\Support\AlertesSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/** Prepare et envoie le recapitulatif des factures en retard. */
class AlertesRetard
{
    /** Nombre de factures les plus anciennes detaillees dans l e-mail. */
    public const DETAIL = 15;

    /** @return array{total: int, montant: float, etapes: Collection, factures: Collection} */
    public function recapitulatif(): array
    {
        $seuils = AlertesSettings::current()['seuils'];
        $parEtape = AlertesSettings::requeteRetards($seuils)->selectRaw('statut, count(*) as nombre, sum(montant_ttc) as montant')
            ->groupBy('statut')->get()->keyBy(fn ($row) => $row->statut->value);

        $etapes = collect($seuils)
            ->map(fn (int $jours, string $statut) => [
                'statut' => $statut,
                'label' => AlertesSettings::libelleEtape($statut),
                'seuil' => $jours,
                'nombre' => (int) ($parEtape[$statut]->nombre ?? 0),
                'montant' => (float) ($parEtape[$statut]->montant ?? 0),
            ])
            ->filter(fn (array $etape) => $etape['nombre'] > 0)->values();

        $factures = AlertesSettings::requeteRetards($seuils)->with('fournisseur:id,raison_sociale')
            ->orderBy('statut_at')->limit(self::DETAIL)->get()
            ->map(fn (Facture $facture) => [
                'numero' => $facture->numero_facture,
                'fournisseur' => $facture->fournisseur?->raison_sociale,
                'label' => $facture->statut->label(),
                'jours' => $facture->joursALEtape(),
                'montant' => (float) $facture->montant_ttc,
            ]);

        return ['total' => $etapes->sum('nombre'), 'montant' => $etapes->sum('montant'), 'etapes' => $etapes, 'factures' => $factures];
    }

    /**
     * Envoie le recapitulatif. Rien n est envoye quand aucune facture n est en retard.
     *
     * @return array{total: int, envoyes: int}
     */
    public function envoyer(?Collection $destinataires = null): array
    {
        $destinataires ??= AlertesSettings::destinataires();
        $recap = $this->recapitulatif();
        if ($recap['total'] === 0 || $destinataires->isEmpty()) {
            return ['total' => $recap['total'], 'envoyes' => 0];
        }

        Notification::send($destinataires, new AlertesRetardNotification($recap['etapes'], $recap['factures'], $recap['total'], $recap['montant']));

        return ['total' => $recap['total'], 'envoyes' => $destinataires->count()];
    }
}
