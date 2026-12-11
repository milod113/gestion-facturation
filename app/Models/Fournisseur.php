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

    /** Code propose a la creation : F suivi du plus grand numero existant + 1 (F0001 au depart). */
    public static function prochainCode(): string
    {
        $max = static::query()->where('code', 'like', 'F%')->pluck('code')
            ->map(fn (string $code) => preg_match('/^F(\d+)$/', $code, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return sprintf('F%04d', $max + 1);
    }

    /** Informations fiscales et bancaires manquantes, signalees par la qualite des donnees. */
    public function champsManquants(): array
    {
        return array_keys(array_filter(['NIF' => $this->nif, 'RC' => $this->rc, 'RIB' => $this->rib], fn ($value) => blank($value)));
    }
}
