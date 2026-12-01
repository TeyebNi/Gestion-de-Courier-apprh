<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registre du courrier départ (ce que la commune envoie), tenu à côté du
 * registre arrivée (tabdepot), avec sa propre numérotation (D-001...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courriers_depart', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->nullable()->unique();
            $table->date('date_envoi');
            $table->string('destinataire');
            $table->string('objet');
            $table->string('expediteur')->nullable();
            $table->string('signataire')->nullable();
            $table->string('mode_envoi', 30)->nullable();
            // Réponse à un courrier arrivée (facultatif).
            // tabdepot.id est un INT signé (table historique), pas un BIGINT.
            $table->integer('tabdepot_id')->nullable();
            $table->foreign('tabdepot_id')->references('id')->on('tabdepot')->nullOnDelete();
            $table->text('observations')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('date_envoi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courriers_depart');
    }
};
