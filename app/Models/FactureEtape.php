<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Passage d une facture d une etape du circuit a une autre. */
class FactureEtape extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['de', 'vers', 'commentaire', 'user_id', 'user_name'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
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
