<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Imputation budgetaire (chapitre / article) sur laquelle une depense est engagee. */
class Imputation extends Model
{
    use Audited, HasFactory;

    protected string $auditLabelColumn = 'code';

    protected $fillable = ['code', 'libelle', 'chapitre', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    public function credits(): HasMany
    {
        return $this->hasMany(Credit::class);
    }

    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }

    public function libelleComplet(): string
    {
        return $this->code.' — '.$this->libelle;
    }
}
