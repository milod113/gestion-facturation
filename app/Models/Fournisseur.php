<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fournisseur extends Model
{
    use Audited, HasFactory;

    protected string $auditLabelColumn = 'raison_sociale';

    protected $fillable = [
        'code', 'raison_sociale', 'adresse', 'telephone', 'email', 'nif', 'nis', 'rc',
        'article_imposition', 'rib', 'banque', 'observation', 'actif',
    ];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }

    public function marches(): HasMany
    {
        return $this->hasMany(Marche::class);
    }

    /** Informations fiscales et bancaires manquantes, signalees par la qualite des donnees. */
    public function champsManquants(): array
    {
        return array_keys(array_filter(['NIF' => $this->nif, 'RC' => $this->rc, 'RIB' => $this->rib], fn ($value) => blank($value)));
    }
}
