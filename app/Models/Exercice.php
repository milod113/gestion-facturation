<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exercice extends Model
{
    protected $fillable = ['annee', 'statut'];

    protected function casts(): array
    {
        return ['annee' => 'integer', 'cloture_at' => 'datetime'];
    }

    public function credits(): HasMany
    {
        return $this->hasMany(Credit::class);
    }

    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }

    public function cloturePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cloture_par');
    }

    public function estOuvert(): bool
    {
        return $this->statut === 'ouvert';
    }

    public function scopeOuverts(Builder $query): Builder
    {
        return $query->where('statut', 'ouvert');
    }

    /** Exercice de l annee en cours s il existe, sinon le plus recent. */
    public static function courant(): ?self
    {
        return static::query()->where('annee', now()->year)->first()
            ?? static::query()->orderByDesc('annee')->first();
    }
}
