<?php

namespace App\Support;

/**
 * Ecrit un montant en toutes lettres pour les documents administratifs :
 * 1 280,50 -> "Mille deux cent quatre-vingts dinars algériens et cinquante centimes".
 * Orthographe traditionnelle (traits d union sous cent, "et" pour 21, 31... 71).
 */
class MontantEnLettres
{
    private const UNITES = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix',
        'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];

    private const DIZAINES = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante', 8 => 'quatre-vingt'];

    public static function dinars(float|string|null $montant): string
    {
        $centimesTotal = (int) round(abs((float) $montant) * 100);
        $dinars = intdiv($centimesTotal, 100);
        $centimes = $centimesTotal % 100;

        // "un million de dinars", mais "un million deux cents dinars".
        $de = $dinars > 0 && $dinars % 1_000_000 === 0 ? 'de ' : '';
        $texte = self::nombre($dinars).' '.$de.($dinars > 1 ? 'dinars algériens' : 'dinar algérien');
        if ($centimes > 0) {
            $texte .= ' et '.self::nombre($centimes).' '.($centimes > 1 ? 'centimes' : 'centime');
        }

        return mb_strtoupper(mb_substr($texte, 0, 1)).mb_substr($texte, 1);
    }

    /** Nombre entier en lettres (jusqu aux milliards). */
    public static function nombre(int $nombre): string
    {
        if ($nombre === 0) {
            return 'zéro';
        }

        $parties = [];
        foreach ([[1_000_000_000, 'milliard'], [1_000_000, 'million']] as [$valeur, $nom]) {
            if ($nombre >= $valeur) {
                $quantite = intdiv($nombre, $valeur);
                $parties[] = self::moinsDeMille($quantite, false).' '.$nom.($quantite > 1 ? 's' : '');
                $nombre %= $valeur;
            }
        }
        if ($nombre >= 1000) {
            $milliers = intdiv($nombre, 1000);
            // "mille" est invariable et ne prend pas "un" devant ; "deux cent mille" sans s.
            $parties[] = $milliers === 1 ? 'mille' : self::moinsDeMille($milliers, false).' mille';
            $nombre %= 1000;
        }
        if ($nombre > 0) {
            $parties[] = self::moinsDeMille($nombre, true);
        }

        return implode(' ', $parties);
    }

    /** $final : le nombre termine l expression, donc "cents" et "quatre-vingts" prennent un s. */
    private static function moinsDeMille(int $nombre, bool $final): string
    {
        $centaines = intdiv($nombre, 100);
        $reste = $nombre % 100;
        $mots = [];

        if ($centaines > 0) {
            $cent = $centaines === 1 ? 'cent' : self::UNITES[$centaines].' cent';
            if ($centaines > 1 && $reste === 0 && $final) {
                $cent .= 's';
            }
            $mots[] = $cent;
        }
        if ($reste > 0) {
            $mots[] = self::moinsDeCent($reste, $final);
        }

        return implode(' ', $mots);
    }

    private static function moinsDeCent(int $nombre, bool $final): string
    {
        if ($nombre < 20) {
            return self::UNITES[$nombre];
        }

        $dizaine = intdiv($nombre, 10);
        $unite = $nombre % 10;

        // 70-79 et 90-99 se construisent sur soixante et quatre-vingt : soixante-dix, quatre-vingt-onze.
        if ($dizaine === 7 || $dizaine === 9) {
            $base = $dizaine === 7 ? 'soixante' : 'quatre-vingt';
            $suite = self::UNITES[10 + $unite];

            return $dizaine === 7 && $unite === 1 ? 'soixante et onze' : $base.'-'.$suite;
        }

        $mot = self::DIZAINES[$dizaine];
        if ($unite === 0) {
            return $dizaine === 8 && $final ? 'quatre-vingts' : $mot;
        }
        if ($unite === 1 && $dizaine !== 8) {
            return $mot.' et un';
        }

        return $mot.'-'.self::UNITES[$unite];
    }
}
