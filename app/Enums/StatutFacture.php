<?php

namespace App\Enums;

/** Etapes du circuit d une facture fournisseur, de sa reception a son paiement. */
enum StatutFacture: string
{
    case Recue = 'recue';
    case Verifiee = 'verifiee';
    case Engagee = 'engagee';
    case TransmiseCf = 'transmise_cf';
    case Visee = 'visee';
    case Rejetee = 'rejetee';
    case Mandatee = 'mandatee';
    case Payee = 'payee';

    public function label(): string
    {
        return match ($this) {
            self::Recue => 'Reçue',
            self::Verifiee => 'Vérifiée',
            self::Engagee => 'Engagée',
            self::TransmiseCf => 'Transmise au CF',
            self::Visee => 'Visée par le CF',
            self::Rejetee => 'Rejetée par le CF',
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
            self::Engagee => 'violet',
            self::TransmiseCf => 'amber',
            self::Visee => 'teal',
            self::Rejetee => 'red',
            self::Mandatee => 'indigo',
            self::Payee => 'emerald',
        };
    }

    /**
     * Etapes atteignables depuis celle-ci, avec la permission requise.
     * Le passage vers "transmise au CF" se fait par un bordereau d envoi.
     *
     * @return array<string, string> statut cible => permission
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Recue => [self::Verifiee->value => 'factures.verifier'],
            self::Verifiee => [self::Engagee->value => 'factures.engager', self::Recue->value => 'factures.verifier'],
            self::Engagee => [self::TransmiseCf->value => 'factures.engager', self::Verifiee->value => 'factures.engager'],
            self::TransmiseCf => [self::Visee->value => 'factures.viser', self::Rejetee->value => 'factures.viser'],
            self::Rejetee => [self::Engagee->value => 'factures.engager'],
            self::Visee => [self::Mandatee->value => 'factures.mandater'],
            self::Mandatee => [self::Payee->value => 'factures.mandater'],
            self::Payee => [],
        };
    }

    /** Libelle du bouton qui fait passer a cette etape. */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Recue => 'Revenir à « reçue »',
            self::Verifiee => 'Marquer vérifiée',
            self::Engagee => 'Engager',
            self::TransmiseCf => 'Transmettre au CF',
            self::Visee => 'Enregistrer le visa du CF',
            self::Rejetee => 'Enregistrer un rejet du CF',
            self::Mandatee => 'Mandater',
            self::Payee => 'Marquer payée',
        };
    }

    /** La facture consomme le credit de son imputation a partir de l engagement (rejet compris : le credit reste reserve). */
    public function consommeCredit(): bool
    {
        return ! in_array($this, [self::Recue, self::Verifiee], true);
    }

    /** Montants, fournisseur, imputation... restent modifiables tant que la facture n est pas engagee, ou apres un rejet. */
    public function modifiable(): bool
    {
        return in_array($this, [self::Recue, self::Verifiee, self::Rejetee], true);
    }

    /** Ordre d affichage du circuit (le rejet est une branche, place apres le visa). */
    public static function ordre(): array
    {
        return [self::Recue, self::Verifiee, self::Engagee, self::TransmiseCf, self::Visee, self::Rejetee, self::Mandatee, self::Payee];
    }

    /** @return list<string> */
    public static function consommateurs(): array
    {
        return array_values(array_map(fn (self $statut) => $statut->value, array_filter(self::cases(), fn (self $statut) => $statut->consommeCredit())));
    }

    /** Donnees envoyees a l interface : value => {label, tone}. */
    public static function options(): array
    {
        return collect(self::ordre())->mapWithKeys(fn (self $statut) => [$statut->value => ['label' => $statut->label(), 'tone' => $statut->tone()]])->all();
    }
}
