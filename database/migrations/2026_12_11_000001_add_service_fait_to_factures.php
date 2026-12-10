<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Attestation de service fait : le service destinataire confirme que la livraison ou la prestation
 * a bien ete faite. Elle est exigee avant de marquer la facture verifiee.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->date('service_fait_le')->nullable()->after('date_reception');
            $table->string('service_fait_signataire', 120)->nullable()->after('service_fait_le');
            $table->text('service_fait_observation')->nullable()->after('service_fait_signataire');
            $table->foreignId('service_fait_par')->nullable()->after('service_fait_observation')->constrained('users')->nullOnDelete();
            $table->timestamp('service_fait_at')->nullable()->after('service_fait_par');
        });
    }

    public function down(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_fait_par');
            $table->dropColumn(['service_fait_le', 'service_fait_signataire', 'service_fait_observation', 'service_fait_at']);
        });
    }
};
