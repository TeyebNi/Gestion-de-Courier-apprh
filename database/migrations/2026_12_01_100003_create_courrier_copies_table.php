<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Copies « pour information » d'un courrier arrivée : d'autres destinataires
 * que celui qui le traite peuvent le consulter (lecture seule) et sont
 * notifiés, sans pouvoir le clôturer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courrier_copies', function (Blueprint $table) {
            $table->id();
            // tabdepot.id est un INT signé (table historique), pas un BIGINT.
            $table->integer('tabdepot_id');
            $table->foreign('tabdepot_id')->references('id')->on('tabdepot')->cascadeOnDelete();
            // Même identifiant de file que tabdepot.service_assigne.
            $table->string('destinataire');
            $table->string('destination_type', 30)->nullable();
            $table->timestamps();

            $table->unique(['tabdepot_id', 'destinataire']);
            $table->index('destinataire');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courrier_copies');
    }
};
