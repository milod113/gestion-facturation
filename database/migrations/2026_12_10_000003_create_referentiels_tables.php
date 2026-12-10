<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Exercice budgetaire (annee civile). Une fois clos, ses factures ne sont plus modifiables.
        Schema::create('exercices', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('annee')->unique();
            $table->string('statut', 10)->default('ouvert');
            $table->timestamp('cloture_at')->nullable();
            $table->foreignId('cloture_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Services destinataires des factures (DIE, DMM, Pharmacie, Economat...).
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('nom');
            $table->boolean('actif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Imputations budgetaires (chapitre / article) sur lesquelles les factures sont engagees.
        Schema::create('imputations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('libelle');
            $table->string('chapitre', 60)->nullable();
            $table->boolean('actif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Credit ouvert pour une imputation sur un exercice.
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

        Schema::create('fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('raison_sociale');
            $table->string('adresse')->nullable();
            $table->string('telephone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('nif', 30)->nullable();
            $table->string('nis', 30)->nullable();
            $table->string('rc', 40)->nullable();
            $table->string('article_imposition', 30)->nullable();
            $table->string('rib', 40)->nullable();
            $table->string('banque')->nullable();
            $table->text('observation')->nullable();
            $table->boolean('actif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('raison_sociale');
        });

        // Bons de commande, conventions et marches auxquels les factures se rattachent.
        Schema::create('marches', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('numero', 50);
            $table->string('objet');
            $table->foreignId('fournisseur_id')->constrained()->restrictOnDelete();
            $table->foreignId('exercice_id')->constrained()->restrictOnDelete();
            $table->foreignId('imputation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date_signature');
            $table->date('date_fin')->nullable();
            $table->decimal('montant', 15, 2);
            $table->string('statut', 15)->default('en_cours');
            $table->text('observation')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['type', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marches');
        Schema::dropIfExists('fournisseurs');
        Schema::dropIfExists('credits');
        Schema::dropIfExists('imputations');
        Schema::dropIfExists('services');
        Schema::dropIfExists('exercices');
    }
};
