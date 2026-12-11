<?php

namespace App\Models;

use App\Enums\StatutFacture;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Bon de commande, convention ou marche auquel des factures se rattachent. */
class Marche extends Model
{
    use Audited, HasFactory;

    public const TYPES = ['bon_commande' => 'Bon de commande', 'convention' => 'Convention', 'marche' => 'Marché'];

    public const STATUTS = ['en_cours' => 'En cours', 'solde' => 'Soldé', 'resilie' => 'Résilié'];

    protected string $auditLabelColumn = 'numero';

    protected $fillable = [
        'type', 'numero', 'objet', 'fournisseur_id', 'exercice_id', 'imputation_id', 'service_id',
        'date_signature', 'date_fin', 'montant', 'statut', 'observation',
    ];

    protected function casts(): array
    {
        return ['montant' => 'decimal:2', 'date_signature' => 'date:Y-m-d', 'date_fin' => 'date:Y-m-d'];
    }

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function exercice(): BelongsTo
    {
        return $this->belongsTo(Exercice::class);
    }

    public function imputation(): BelongsTo
    {
        return $this->belongsTo(Imputation::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }

    public function auditLabel(): string
    {
        return (self::TYPES[$this->type] ?? $this->type).' '.$this->numero;
    }

    /** Montant deja facture sur ce marche (factures verifiees ou plus loin dans le circuit). */
    public function facture(?int $saufFactureId = null): float
    {
        return (float) $this->factures()
            ->whereIn('statut', StatutFacture::consommateurs())
            ->when($saufFactureId, fn ($query) => $query->whereKeyNot($saufFactureId))
            ->sum('montant_ttc');
    }
}
