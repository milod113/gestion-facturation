<?php

namespace App\Services;

use App\Enums\StatutFacture;
use App\Models\ActivityLog;
use App\Models\Credit;
use App\Models\Facture;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fait avancer une facture dans son circuit (reçue -> ... -> payée) en appliquant les controles
 * de chaque etape, et garde la trace de chaque passage.
 */
class CircuitFacture
{
    /**
     * @param  array{commentaire?: ?string, motif_rejet?: ?string, n_mandat?: ?string, date_mandat?: ?string, date_paiement?: ?string}  $donnees
     *
     * @throws ValidationException quand le passage est interdit ou incomplet
     */
    public function avancer(Facture $facture, StatutFacture $vers, User $user, array $donnees = []): void
    {
        $de = $facture->statut;
        $permission = $de->transitions()[$vers->value] ?? null;

        if ($permission === null) {
            $this->refuser("Une facture « {$de->label()} » ne peut pas passer à « {$vers->label()} ».");
        }
        if (! $user->can($permission)) {
            $this->refuser("Vous n'avez pas le droit de faire passer une facture à « {$vers->label()} ».");
        }
        if (! $facture->exercice->estOuvert()) {
            $this->refuser("L'exercice {$facture->exercice->annee} est clos : la facture ne peut plus avancer.");
        }

        DB::transaction(function () use ($facture, $de, $vers, $user, $donnees) {
            // Verrouille la facture : deux engagements simultanes ne doivent pas depasser le credit.
            $facture = Facture::query()->lockForUpdate()->findOrFail($facture->id);

            match ($vers) {
                StatutFacture::Verifiee => $de === StatutFacture::Recue ? $this->controlerServiceFait($facture) : null,
                StatutFacture::Engagee => $this->controlerEngagement($facture),
                StatutFacture::Rejetee => $this->exiger($donnees, 'motif_rejet', 'Indiquez le motif du rejet du contrôle financier.'),
                StatutFacture::Mandatee => $this->exiger($donnees, 'n_mandat', 'Indiquez le numéro de mandat.') && $this->exiger($donnees, 'date_mandat', 'Indiquez la date du mandat.'),
                StatutFacture::Payee => $this->exiger($donnees, 'date_paiement', 'Indiquez la date de paiement.'),
                default => null,
            };

            $facture->statut = $vers;
            $facture->statut_at = now();
            match ($vers) {
                StatutFacture::Rejetee => $facture->motif_rejet = $donnees['motif_rejet'],
                StatutFacture::Mandatee => $facture->fill(['n_mandat' => $donnees['n_mandat'], 'date_mandat' => $donnees['date_mandat']]),
                StatutFacture::Payee => $facture->date_paiement = $donnees['date_paiement'],
                default => null,
            };
            $facture->save();

            $facture->etapes()->create([
                'de' => $de->value,
                'vers' => $vers->value,
                'commentaire' => $donnees['motif_rejet'] ?? $donnees['commentaire'] ?? null,
                'user_id' => $user->id,
                'user_name' => $user->name,
            ]);
            ActivityLog::record('circuit', $facture, ['statut' => $de->label()], ['statut' => $vers->label()], $user, motif: $donnees['motif_rejet'] ?? $donnees['commentaire'] ?? null);
        });
    }

    /** Premiere etape, enregistree a la creation de la facture. */
    public function demarrer(Facture $facture, User $user): void
    {
        $facture->etapes()->create(['de' => null, 'vers' => StatutFacture::Recue->value, 'user_id' => $user->id, 'user_name' => $user->name]);
    }

    /** Pas de verification sans l attestation du service destinataire. */
    private function controlerServiceFait(Facture $facture): void
    {
        if (! $facture->serviceFait()) {
            $this->refuser("Enregistrez d'abord l'attestation de service fait : le service destinataire doit confirmer la livraison ou la prestation.");
        }
    }

    /** Engager suppose une imputation, un montant, et un credit suffisant sur l exercice. */
    private function controlerEngagement(Facture $facture): void
    {
        if (! $facture->imputation_id) {
            $this->refuser("Choisissez l'imputation budgétaire de la facture avant de l'engager.");
        }
        if ((float) $facture->montant_ttc <= 0) {
            $this->refuser('Le montant TTC de la facture doit être supérieur à zéro pour l\'engager.');
        }

        $credit = Credit::query()->with('imputation', 'exercice')
            ->where('exercice_id', $facture->exercice_id)->where('imputation_id', $facture->imputation_id)
            ->lockForUpdate()->first();
        if (! $credit) {
            $this->refuser("Aucun crédit n'est ouvert sur l'imputation {$facture->imputation->code} pour {$facture->exercice->annee}.");
        }

        $disponible = (float) $credit->montant - $credit->engage($facture->id);
        if ((float) $facture->montant_ttc > $disponible + 0.001) {
            $this->refuser(sprintf(
                'Crédit insuffisant sur %s : disponible %s DA, facture %s DA.',
                $credit->imputation->code,
                number_format($disponible, 2, ',', ' '),
                number_format((float) $facture->montant_ttc, 2, ',', ' '),
            ));
        }

        if ($facture->marche_id) {
            $marche = $facture->marche;
            $reste = (float) $marche->montant - $marche->facture($facture->id);
            if ((float) $facture->montant_ttc > $reste + 0.001) {
                $this->refuser(sprintf('Le montant dépasse le reste à facturer du %s (%s DA).', strtolower($marche->auditLabel()), number_format($reste, 2, ',', ' ')));
            }
        }
    }

    private function exiger(array $donnees, string $champ, string $message): bool
    {
        if (blank($donnees[$champ] ?? null)) {
            throw ValidationException::withMessages([$champ => $message]);
        }

        return true;
    }

    private function refuser(string $message): never
    {
        throw ValidationException::withMessages(['circuit' => $message]);
    }
}
