<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Lettre de relance adressee aux finances pour des factures transmises restees sans suite. */
class Relance extends Model
{
    use Audited;

    protected string $auditLabelColumn = 'numero';

    protected $fillable = ['numero', 'date_relance', 'destinataire', 'observation'];

    protected function casts(): array
    {
        return ['date_relance' => 'date:Y-m-d'];
    }

    /** Factures relancees, avec leur anciennete (jours sans nouvelle) et leur etape au jour de la lettre. */
    public function factures(): BelongsToMany
    {
        return $this->belongsToMany(Facture::class)->withPivot('jours', 'etape');
    }

    /** Numero suivant de l annee : 2026/R001, 2026/R002... */
    public static function prochainNumero(int $annee): string
    {
        $dernier = static::query()->where('numero', 'like', $annee.'/R%')->orderByDesc('numero')->value('numero');

        return sprintf('%d/R%03d', $annee, $dernier ? (int) substr($dernier, 6) + 1 : 1);
    }
}
