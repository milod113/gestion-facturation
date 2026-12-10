<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('event', 30)->index();
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('label')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('motif', 600)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('rappels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // auteur
            $table->foreignId('assigne_a')->constrained('users')->cascadeOnDelete();
            $table->text('texte');
            $table->date('echeance');
            $table->time('heure')->nullable();
            // Fiche liee (facture, fournisseur ou marche), facultative.
            $table->nullableMorphs('rappelable');
            $table->timestamp('termine_at')->nullable();
            $table->foreignId('termine_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['assigne_a', 'termine_at', 'echeance']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rappels');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('activity_logs');
    }
};
