<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactureLigne extends Model
{
    protected $fillable = ['position', 'designation', 'quantite', 'prix_unitaire', 'taux_tva'];

    protected function casts(): array
    {
        return ['quantite' => 'decimal:3', 'prix_unitaire' => 'decimal:2', 'taux_tva' => 'decimal:2'];
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    public function montantHt(): float
    {
        return round((float) $this->quantite * (float) $this->prix_unitaire, 2);
    }

    public function montantTva(): float
    {
        return round($this->montantHt() * (float) $this->taux_tva / 100, 2);
    }
}
