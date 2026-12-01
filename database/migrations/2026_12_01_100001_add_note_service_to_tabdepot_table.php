<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ce que le destinataire a fait du courrier, saisi à la clôture
 * (Traiter / Classer / Convoquer) : sans cette note, on ne sait plus, des
 * mois plus tard, comment la demande a réellement été réglée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tabdepot', function (Blueprint $table) {
            $table->text('note_service')->nullable()->after('resolution_service');
            $table->timestamp('cloture_le')->nullable()->after('note_service');
        });
    }

    public function down(): void
    {
        Schema::table('tabdepot', function (Blueprint $table) {
            $table->dropColumn(['note_service', 'cloture_le']);
        });
    }
};
