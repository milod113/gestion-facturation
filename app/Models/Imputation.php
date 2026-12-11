<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Imputation budgetaire (chapitre / article) indiquee sur la facture et reportee sur le bordereau d envoi. */
class Imputation extends Model
{
    use Audited, HasFactory;

    protected string $auditLabelColumn = 'code';

    protected $fillable = ['code', 'libelle', 'chapitre', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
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
