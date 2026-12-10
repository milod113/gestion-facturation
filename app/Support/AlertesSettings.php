<?php

namespace App\Support;

use App\Enums\StatutFacture;
use App\Models\Facture;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Alertes de retard (Administration > Parametres > Alertes) : nombre de jours au-dela duquel une facture
 * est en retard a chaque etape, et envoi d un e-mail recapitulatif chaque matin.
 */
class AlertesSettings
{
    public const KEY = 'alertes';

    /** Etapes surveillees et seuil par defaut, en jours passes a l etape. */
    public const SEUILS = [
        'recue' => 7,
        'verifiee' => 10,
        'engagee' => 7,
        'transmise_cf' => 15,
        'visee' => 10,
        'rejetee' => 7,
        'mandatee' => 30,
    ];

    /** En Algerie, la semaine de travail va du dimanche au jeudi (0 = dimanche ... 6 = samedi). */
    public const JOURS_OUVRES = [0, 1, 2, 3, 4];

    public static function defaults(): array
    {
        return [
            'seuils' => self::SEUILS,
            'email' => ['actif' => false, 'heure' => '08:00', 'jours_ouvres' => true, 'destinataires' => []],
        ];
    }

    public static function current(): array
    {
        return self::normalize(Setting::read(self::KEY));
    }

    public static function save(array $settings, ?int $userId): void
    {
        Setting::write(self::KEY, self::normalize($settings), $userId);
    }

    public static function normalize(array $settings): array
    {
        $defaults = self::defaults();
        $seuils = [];
        foreach (self::SEUILS as $statut => $defaut) {
            $seuils[$statut] = max(1, min(365, (int) ($settings['seuils'][$statut] ?? $defaut)));
        }
        $email = [...$defaults['email'], ...array_intersect_key($settings['email'] ?? [], $defaults['email'])];

        return [
            'seuils' => $seuils,
            'email' => [
                'actif' => (bool) $email['actif'],
                'heure' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $email['heure']) ? $email['heure'] : '08:00',
                'jours_ouvres' => (bool) $email['jours_ouvres'],
                'destinataires' => array_values(array_unique(array_map('intval', (array) $email['destinataires']))),
            ],
        ];
    }

    public static function rules(): array
    {
        $rules = [
            'seuils' => ['required', 'array'],
            'email' => ['required', 'array'],
            'email.actif' => ['required', 'boolean'],
            'email.heure' => ['required', 'date_format:H:i'],
            'email.jours_ouvres' => ['required', 'boolean'],
            'email.destinataires' => ['present', 'array', 'max:50'],
            'email.destinataires.*' => ['integer', 'exists:users,id'],
        ];
        foreach (array_keys(self::SEUILS) as $statut) {
            $rules["seuils.{$statut}"] = ['required', 'integer', 'min:1', 'max:365'];
        }

        return $rules;
    }

    /**
     * Factures restees trop longtemps a leur etape, selon le seuil de chaque etape.
     * Celles d un exercice clos ne peuvent plus avancer : elles ne sont pas comptees.
     */
    public static function requeteRetards(?array $seuils = null): Builder
    {
        $seuils ??= self::current()['seuils'];

        return Facture::query()->whereHas('exercice', fn (Builder $query) => $query->where('statut', 'ouvert'))->where(function (Builder $query) use ($seuils) {
            foreach ($seuils as $statut => $jours) {
                $query->orWhere(fn (Builder $query) => $query->where('statut', $statut)->where('statut_at', '<', now()->subDays($jours)));
            }
        });
    }

    public static function enRetard(Facture $facture, ?array $seuils = null): bool
    {
        $seuils ??= self::current()['seuils'];
        $seuil = $seuils[$facture->statut->value] ?? null;

        return $seuil !== null && $facture->statut_at !== null && ($facture->exercice?->estOuvert() ?? true) && $facture->statut_at->lt(now()->subDays($seuil));
    }

    /** Utilisateurs actifs, avec une adresse e-mail, choisis pour recevoir l alerte. */
    public static function destinataires(?array $settings = null): Collection
    {
        $ids = ($settings ?? self::current())['email']['destinataires'];

        return $ids === [] ? collect() : User::query()->whereIn('id', $ids)->where('is_active', true)->whereNotNull('email')->get();
    }

    /** Vrai a l heure choisie (minute pres), un jour ouvre si demande : appele chaque minute par le planificateur. */
    public static function doitEnvoyerMaintenant(?Carbon $maintenant = null): bool
    {
        $settings = self::current();
        $maintenant ??= now()->timezone(config('backup.timezone', 'Africa/Algiers'));

        return $settings['email']['actif']
            && $maintenant->format('H:i') === $settings['email']['heure']
            && (! $settings['email']['jours_ouvres'] || in_array($maintenant->dayOfWeek, self::JOURS_OUVRES, true));
    }

    public static function libelleEtape(string $statut): string
    {
        return StatutFacture::from($statut)->label();
    }
}
