<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Scan ou document joint a une facture, stocke sur le disque prive. */
class PieceJointe extends Model
{
    protected $table = 'pieces_jointes';

    protected $fillable = ['nom_original', 'chemin', 'mime', 'taille', 'user_id'];

    protected static function booted(): void
    {
        static::deleted(fn (self $piece) => Storage::disk('local')->delete($piece->chemin));
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
