<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lettres de relance adressees aux finances pour les factures transmises restees sans suite.
 * Chaque lettre garde la liste de ses factures et leur anciennete au jour de la relance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relances', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();
            $table->date('date_relance');
            $table->string('destinataire');
            $table->text('observation')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('facture_relance', function (Blueprint $table) {
            $table->foreignId('relance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facture_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('jours')->default(0);
            $table->string('etape', 20);
            $table->primary(['relance_id', 'facture_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facture_relance');
        Schema::dropIfExists('relances');
    }
};
