<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "typdm" (type de demande) n'est plus renseigné depuis la suppression de la
 * table typedem : aucun formulaire ni aucune page ne l'utilise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tabdepot', function (Blueprint $table) {
            $table->dropColumn('typdm');
        });
    }

    public function down(): void
    {
        Schema::table('tabdepot', function (Blueprint $table) {
            $table->string('typdm')->nullable()->after('id');
        });
    }
};
