<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->string('numero_facture', 60);
            $table->foreignId('fournisseur_id')->constrained()->restrictOnDelete();
            $table->foreignId('exercice_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('imputation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('marche_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date_facture');
            $table->date('date_reception');
            $table->string('n_bon', 40)->nullable();
            $table->string('n_journal', 40)->nullable();
            $table->string('n_inventaire', 60)->nullable();
            $table->string('cfac', 40)->nullable();
            $table->string('n_mandat', 40)->nullable();
            $table->date('date_mandat')->nullable();
            $table->date('date_paiement')->nullable();
            // Montants : saisis directement, ou calcules a partir des lignes quand il y en a.
            $table->decimal('montant_ht', 15, 2)->default(0);
            $table->decimal('montant_tva', 15, 2)->default(0);
            $table->decimal('montant_ttc', 15, 2)->default(0);
            // Etape du circuit (voir App\Enums\StatutFacture) et date a laquelle elle a ete atteinte.
            $table->string('statut', 20)->default('recue')->index();
            $table->timestamp('statut_at')->nullable();
            $table->text('motif_rejet')->nullable();
            $table->text('observation')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Un fournisseur n emet pas deux fois le meme numero : evite les doubles saisies.
            $table->unique(['fournisseur_id', 'numero_facture']);
            $table->index(['exercice_id', 'imputation_id', 'statut']);
            $table->index('date_facture');
        });

        Schema::create('facture_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('designation');
            $table->decimal('quantite', 12, 3);
            $table->decimal('prix_unitaire', 15, 2);
            $table->decimal('taux_tva', 5, 2)->default(19);
            $table->timestamps();
        });

        // Historique du circuit : chaque passage d une etape a une autre.
        Schema::create('facture_etapes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained()->cascadeOnDelete();
            $table->string('de', 20)->nullable();
            $table->string('vers', 20);
            $table->text('commentaire')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('pieces_jointes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained()->cascadeOnDelete();
            $table->string('nom_original');
            $table->string('chemin');
            $table->string('mime', 100);
            $table->unsignedInteger('taille');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Bordereau d envoi d un lot de factures au controle financier.
        Schema::create('bordereaux', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();
            $table->foreignId('exercice_id')->constrained()->restrictOnDelete();
            $table->date('date_envoi');
            $table->string('destinataire')->default('Monsieur le Controleur financier');
            $table->text('observation')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bordereau_facture', function (Blueprint $table) {
            $table->foreignId('bordereau_id')->constrained('bordereaux')->cascadeOnDelete();
            $table->foreignId('facture_id')->constrained()->cascadeOnDelete();
            $table->primary(['bordereau_id', 'facture_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bordereau_facture');
        Schema::dropIfExists('bordereaux');
        Schema::dropIfExists('pieces_jointes');
        Schema::dropIfExists('facture_etapes');
        Schema::dropIfExists('facture_lignes');
        Schema::dropIfExists('factures');
    }
};
