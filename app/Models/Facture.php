<?php

namespace App\Models;

use App\Enums\StatutFacture;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facture extends Model
{
    use Audited, HasFactory;

    protected string $auditLabelColumn = 'numero_facture';

    protected array $auditExcept = ['statut_at', 'service_fait_at'];

    protected $fillable = [
        'numero_facture', 'fournisseur_id', 'exercice_id', 'service_id', 'imputation_id', 'marche_id',
        'date_facture', 'date_reception', 'n_bon', 'n_journal', 'n_inventaire', 'cfac',
        'n_mandat', 'date_mandat', 'date_paiement', 'montant_ht', 'montant_tva', 'montant_ttc', 'observation',
        'service_fait_le', 'service_fait_signataire', 'service_fait_observation',
    ];

    protected $attributes = ['statut' => 'recue'];

    protected function casts(): array
    {
        return [
            'statut' => StatutFacture::class,
            'statut_at' => 'datetime',
            'date_facture' => 'date:Y-m-d',
            'date_reception' => 'date:Y-m-d',
            'date_mandat' => 'date:Y-m-d',
            'date_paiement' => 'date:Y-m-d',
            'service_fait_le' => 'date:Y-m-d',
            'service_fait_at' => 'datetime',
            'montant_ht' => 'decimal:2',
            'montant_tva' => 'decimal:2',
            'montant_ttc' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $facture) {
            $facture->statut_at ??= now();
        });
    }

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function exercice(): BelongsTo
    {
        return $this->belongsTo(Exercice::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function imputation(): BelongsTo
    {
        return $this->belongsTo(Imputation::class);
    }

    public function marche(): BelongsTo
    {
        return $this->belongsTo(Marche::class);
    }

    /** Utilisateur qui a enregistre l attestation de service fait. */
    public function attestePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'service_fait_par');
    }

    public function serviceFait(): bool
    {
        return $this->service_fait_le !== null;
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(FactureLigne::class)->orderBy('position');
    }

    public function etapes(): HasMany
    {
        return $this->hasMany(FactureEtape::class)->orderBy('created_at')->orderBy('id');
    }

    public function piecesJointes(): HasMany
    {
        return $this->hasMany(PieceJointe::class)->latest();
    }

    public function bordereaux(): BelongsToMany
    {
        return $this->belongsToMany(Bordereau::class);
    }

    public function relances(): BelongsToMany
    {
        return $this->belongsToMany(Relance::class)->withPivot('jours', 'etape');
    }

    public function auditLabel(): string
    {
        return 'Facture '.$this->numero_facture;
    }

    /** Les montants et les references ne changent plus une fois la facture transmise aux finances (sauf apres un retour). */
    public function estModifiable(): bool
    {
        return $this->statut->modifiable() && ($this->exercice?->estOuvert() ?? true);
    }

    /** Recalcule HT, TVA et TTC a partir des lignes, quand la facture en a. */
    public function recalculerDepuisLignes(): void
    {
        $lignes = $this->lignes()->get();
        if ($lignes->isEmpty()) {
            return;
        }

        $this->montant_ht = round($lignes->sum(fn (FactureLigne $ligne) => $ligne->montantHt()), 2);
        $this->montant_tva = round($lignes->sum(fn (FactureLigne $ligne) => $ligne->montantTva()), 2);
        $this->montant_ttc = round((float) $this->montant_ht + (float) $this->montant_tva, 2);
    }

    /** Jours passes a l etape actuelle. */
    public function joursALEtape(): int
    {
        return (int) ($this->statut_at ?? $this->created_at ?? now())->diffInDays(now());
    }

    /** Recherche et filtres de la liste des factures (aussi utilises par les exports et l etat imprime). */
    public function scopeFiltrer(Builder $query, array $filtres): Builder
    {
        $recherche = trim((string) ($filtres['recherche'] ?? ''));

        return $query
            ->when($recherche !== '', function (Builder $query) use ($recherche) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $recherche).'%';
                $query->where(fn (Builder $query) => $query
                    ->where('numero_facture', 'like', $like)
                    ->orWhere('n_bon', 'like', $like)
                    ->orWhere('n_mandat', 'like', $like)
                    ->orWhere('observation', 'like', $like)
                    ->orWhereHas('fournisseur', fn (Builder $query) => $query->where('raison_sociale', 'like', $like)->orWhere('code', 'like', $like)));
            })
            ->when($filtres['statut'] ?? null, fn (Builder $query, $statut) => $query->where('statut', $statut))
            ->when(($filtres['service_fait'] ?? null) === 'oui', fn (Builder $query) => $query->whereNotNull('service_fait_le'))
            ->when(($filtres['service_fait'] ?? null) === 'non', fn (Builder $query) => $query->whereNull('service_fait_le'))
            ->when($filtres['fournisseur_id'] ?? null, fn (Builder $query, $id) => $query->where('fournisseur_id', $id))
            ->when($filtres['service_id'] ?? null, fn (Builder $query, $id) => $query->where('service_id', $id))
            ->when($filtres['imputation_id'] ?? null, fn (Builder $query, $id) => $query->where('imputation_id', $id))
            ->when($filtres['exercice_id'] ?? null, fn (Builder $query, $id) => $query->where('exercice_id', $id))
            ->when($filtres['marche_id'] ?? null, fn (Builder $query, $id) => $query->where('marche_id', $id))
            ->when($filtres['du'] ?? null, fn (Builder $query, $date) => $query->whereDate('date_facture', '>=', $date))
            ->when($filtres['au'] ?? null, fn (Builder $query, $date) => $query->whereDate('date_facture', '<=', $date));
    }
}
