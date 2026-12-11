<?php

use App\Models\Setting;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * L application sert le bureau de la facturation de la direction des moyens materiels, pas la direction
 * des finances. La facture est verifiee puis transmise aux finances par bordereau ; l engagement, le visa
 * du CF, le mandat et le paiement ne sont plus des actes du bureau, seulement des retours qu il note.
 * Les credits budgetaires sont geres par les finances : leur table est retiree.
 */
return new class extends Migration
{
    private const ANCIENNES_PERMISSIONS = ['factures.engager', 'factures.viser', 'factures.mandater', 'budget.view', 'budget.manage'];

    public function up(): void
    {
        // Ancien circuit : "engagee" venait avant l envoi au CF. C est desormais une facture verifiee qui attend son bordereau.
        DB::table('factures')->where('statut', 'engagee')->update(['statut' => 'verifiee']);
        DB::table('factures')->where('statut', 'transmise_cf')->update(['statut' => 'transmise']);
        DB::table('facture_etapes')->where('de', 'transmise_cf')->update(['de' => 'transmise']);
        DB::table('facture_etapes')->where('vers', 'transmise_cf')->update(['vers' => 'transmise']);
        $this->renommerSeuil('transmise_cf', 'transmise');

        Schema::dropIfExists('credits');

        if (DB::table('roles')->exists()) {
            DB::table('roles')->where('name', 'Comptable')->where('guard_name', 'web')->update(['name' => 'Chef de bureau']);
            DB::table('permissions')->whereIn('name', self::ANCIENNES_PERMISSIONS)->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            (new RolesAndPermissionsSeeder)->run();
        }
    }

    public function down(): void
    {
        Schema::create('credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('imputation_id')->constrained()->restrictOnDelete();
            $table->decimal('montant', 15, 2);
            $table->string('observation')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['exercice_id', 'imputation_id']);
        });
        DB::table('factures')->where('statut', 'transmise')->update(['statut' => 'transmise_cf']);
        DB::table('facture_etapes')->where('de', 'transmise')->update(['de' => 'transmise_cf']);
        DB::table('facture_etapes')->where('vers', 'transmise')->update(['vers' => 'transmise_cf']);
        $this->renommerSeuil('transmise', 'transmise_cf');
        DB::table('roles')->where('name', 'Chef de bureau')->where('guard_name', 'web')->update(['name' => 'Comptable']);
    }

    /** Garde le seuil d alerte choisi par l administrateur quand l etape change de nom. */
    private function renommerSeuil(string $ancien, string $nouveau): void
    {
        $alertes = Setting::query()->find('alertes');
        if (! $alertes || ! isset($alertes->value['seuils'][$ancien])) {
            return;
        }
        $valeur = $alertes->value;
        $valeur['seuils'][$nouveau] = $valeur['seuils'][$ancien];
        unset($valeur['seuils'][$ancien]);
        $alertes->forceFill(['value' => $valeur])->save();
    }
};
