<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Bordereau d envoi d un lot de factures verifiees a la sous-direction des finances. */
class Bordereau extends Model
{
    use Audited;

    protected $table = 'bordereaux';

    protected string $auditLabelColumn = 'numero';

    /** Destinataire propose par defaut sur un nouveau bordereau. */
    public const DESTINATAIRE = 'Monsieur le Sous-directeur des finances';

    protected $fillable = ['numero', 'exercice_id', 'date_envoi', 'destinataire', 'observation'];

    protected function casts(): array
    {
        return ['date_envoi' => 'date:Y-m-d'];
    }

    public function exercice(): BelongsTo
    {
        return $this->belongsTo(Exercice::class);
    }

    public function factures(): BelongsToMany
    {
        return $this->belongsToMany(Facture::class);
    }

    /** Numero suivant de l exercice : 2026/001, 2026/002... */
    public static function prochainNumero(Exercice $exercice): string
    {
        $dernier = static::query()->where('exercice_id', $exercice->id)->where('numero', 'like', $exercice->annee.'/%')
            ->orderByDesc('numero')->value('numero');

        return sprintf('%d/%03d', $exercice->annee, $dernier ? (int) substr($dernier, 5) + 1 : 1);
    }
}
