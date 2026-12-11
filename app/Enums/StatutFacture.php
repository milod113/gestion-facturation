<?php

namespace App\Enums;

/**
 * Etapes d une facture fournisseur suivie par le bureau de la facturation (direction des moyens materiels).
 *
 * Le bureau recoit la facture, obtient l attestation de service fait, la verifie puis la transmet a la
 * sous-direction des finances par bordereau. Engagement, visa du controleur financier, mandat et paiement
 * relevent des finances : le bureau ne fait qu en noter le retour pour suivre ses dossiers.
 */
enum StatutFacture: string
{
    case Recue = 'recue';
    case Verifiee = 'verifiee';
    case Transmise = 'transmise';
    case Engagee = 'engagee';
    case Visee = 'visee';
    case Rejetee = 'rejetee';
    case Mandatee = 'mandatee';
    case Payee = 'payee';

    /** Permission pour noter un retour des finances (engagement, visa, rejet, mandat, paiement). */
    public const SUIVI_FINANCES = 'factures.suivi_finances';

    public function label(): string
    {
        return match ($this) {
            self::Recue => 'Reçue',
            self::Verifiee => 'Vérifiée',
            self::Transmise => 'Transmise aux finances',
            self::Engagee => 'Engagée',
            self::Visee => 'Visée par le CF',
            self::Rejetee => 'Retournée par les finances',
            self::Mandatee => 'Mandatée',
            self::Payee => 'Payée',
        };
    }

    /** Couleur du badge dans l interface. */
    public function tone(): string
    {
        return match ($this) {
            self::Recue => 'slate',
            self::Verifiee => 'sky',
            self::Transmise => 'amber',
            self::Engagee => 'violet',
            self::Visee => 'teal',
            self::Rejetee => 'red',
            self::Mandatee => 'indigo',
            self::Payee => 'emerald',
        };
    }

    /**
     * Etapes atteignables depuis celle-ci, avec la permission requise.
     * La transmission aux finances se fait par un bordereau d envoi. Les retours des finances peuvent
     * sauter des etapes : le bureau n apprend parfois l engagement qu avec le mandat.
     *
     * @return array<string, string> statut cible => permission
     */
    public function transitions(): array
    {
        $suivi = self::SUIVI_FINANCES;

        return match ($this) {
            self::Recue => [self::Verifiee->value => 'factures.verifier'],
            self::Verifiee => [self::Transmise->value => 'bordereaux.create', self::Recue->value => 'factures.verifier'],
            self::Transmise => [self::Engagee->value => $suivi, self::Visee->value => $suivi, self::Mandatee->value => $suivi, self::Rejetee->value => $suivi],
            self::Engagee => [self::Visee->value => $suivi, self::Mandatee->value => $suivi, self::Rejetee->value => $suivi],
            self::Visee => [self::Mandatee->value => $suivi, self::Rejetee->value => $suivi],
            self::Rejetee => [self::Verifiee->value => 'factures.verifier'],
            self::Mandatee => [self::Payee->value => $suivi],
            self::Payee => [],
        };
    }

    /** Libelle du bouton qui fait passer a cette etape. */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Recue => 'Revenir à « reçue »',
            self::Verifiee => 'Marquer vérifiée',
            self::Transmise => 'Transmettre aux finances',
            self::Engagee => "Noter l'engagement",
            self::Visee => 'Noter le visa du CF',
            self::Rejetee => 'Noter un retour des finances',
            self::Mandatee => 'Noter le mandat',
            self::Payee => 'Noter le paiement',
        };
    }

    /** Etape tenue par la sous-direction des finances : le bureau attend son retour. */
    public function chezLesFinances(): bool
    {
        return in_array($this, [self::Transmise, self::Engagee, self::Visee], true);
    }

    /** Retour d information venu des finances (et non une action du bureau). */
    public function retourDesFinances(): bool
    {
        return in_array($this, [self::Engagee, self::Visee, self::Rejetee, self::Mandatee, self::Payee], true);
    }

    /** Montants, fournisseur, imputation... restent modifiables tant que la facture n est pas transmise, ou apres un retour. */
    public function modifiable(): bool
    {
        return in_array($this, [self::Recue, self::Verifiee, self::Rejetee], true);
    }

    /** Ordre d affichage du circuit (le retour est une branche, place apres le visa). */
    public static function ordre(): array
    {
        return [self::Recue, self::Verifiee, self::Transmise, self::Engagee, self::Visee, self::Rejetee, self::Mandatee, self::Payee];
    }

    /**
     * Factures retenues sur un marche ou un bon de commande : verifiees par le bureau, ou plus loin.
     *
     * @return list<string>
     */
    public static function consommateurs(): array
    {
        return array_values(array_map(fn (self $statut) => $statut->value, array_filter(self::cases(), fn (self $statut) => $statut !== self::Recue)));
    }

    /** @return list<string> */
    public static function valeurs(array $statuts): array
    {
        return array_map(fn (self $statut) => $statut->value, $statuts);
    }

    /** Donnees envoyees a l interface : value => {label, tone}. */
    public static function options(): array
    {
        return collect(self::ordre())->mapWithKeys(fn (self $statut) => [$statut->value => ['label' => $statut->label(), 'tone' => $statut->tone()]])->all();
    }
}
