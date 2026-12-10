<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Service destinataire d une facture (DIE, DMM, Pharmacie, Economat...). */
class Service extends Model
{
    use Audited, HasFactory;

    protected string $auditLabelColumn = 'nom';

    protected $fillable = ['code', 'nom', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }
}
