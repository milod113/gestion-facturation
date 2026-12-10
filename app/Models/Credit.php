<?php

namespace App\Models;

use App\Enums\StatutFacture;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Credit ouvert sur une imputation pour un exercice. */
class Credit extends Model
{
    use Audited;

    protected $fillable = ['exercice_id', 'imputation_id', 'montant', 'observation'];

    protected function casts(): array
    {
        return ['montant' => 'decimal:2'];
    }

    public function exercice(): BelongsTo
    {
        return $this->belongsTo(Exercice::class);
    }

    public function imputation(): BelongsTo
    {
        return $this->belongsTo(Imputation::class);
    }

    public function auditLabel(): string
    {
        return ($this->imputation?->code ?? "#{$this->imputation_id}").' / '.($this->exercice?->annee ?? $this->exercice_id);
    }

    /** Montant deja engage sur ce credit, en excluant eventuellement une facture (celle qu on engage). */
    public function engage(?int $saufFactureId = null): float
    {
        return (float) Facture::query()
            ->where('exercice_id', $this->exercice_id)
            ->where('imputation_id', $this->imputation_id)
            ->whereIn('statut', StatutFacture::consommateurs())
            ->when($saufFactureId, fn ($query) => $query->whereKeyNot($saufFactureId))
            ->sum('montant_ttc');
    }
}
