<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pièces jointes multiples, communes au courrier arrivée (documents
 * supplémentaires, réponse du service) et au courrier départ. La colonne
 * historique tabdepot.piece_jointe reste le scan principal du dépôt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pieces_jointes', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            // original : document déposé ; reponse : réponse jointe par le
            // destinataire à la clôture ; depart : courrier départ.
            $table->string('categorie', 20)->default('original');
            $table->string('chemin');
            $table->string('nom_original');
            $table->unsignedBigInteger('taille')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pieces_jointes');
    }
};
