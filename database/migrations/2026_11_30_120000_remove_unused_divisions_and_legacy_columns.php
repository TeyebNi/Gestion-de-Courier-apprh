<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nettoyage de ce qui n'est plus utilisé par l'application :
 *
 * - Divisions : le Cabinet ne leur envoie plus de courrier. Les courriers
 *   encore en cours chez une Division sont renvoyés au Cabinet pour être
 *   réorientés, puis les comptes Division et leurs notifications sont
 *   supprimés.
 * - Table "affectation" : ancien système de répartition, remplacé par le
 *   circuit Accueil → Cabinet → Service.
 * - tabdepot.decision_maire (accepté/refusé), tabdepot.adresse,
 *   tabdepot.type_expediteur : plus aucun formulaire ne les renseigne.
 * - service_notifications.affectation_id/response/responded_at : liés à
 *   l'ancienne affectation et à une réponse du service qui n'existe plus.
 */
return new class extends Migration
{
    public function up(): void
    {
        $divisionQueues = DB::table('users')->where('role_kind', 'division')->pluck('service')->filter()->all();
        $now = now();

        foreach (DB::table('tabdepot')->where('destination_type', 'division')->where('statut_circuit', 'service')->get(['id', 'service_assigne']) as $d) {
            DB::table('tabdepot')->where('id', $d->id)->update([
                'statut_circuit' => 'fatou',
                'service_assigne' => null,
                'destination_type' => null,
                'remarque_maire' => null,
                'resolution_service' => null,
                'updated_at' => $now,
            ]);
            DB::table('demande_historiques')->insert([
                'tabdepot_id' => $d->id,
                'de_statut' => 'service',
                'vers_statut' => 'fatou',
                'user_id' => null,
                'commentaire' => "Renvoyé au Cabinet pour réorientation : les Divisions ne reçoivent plus de courrier (était chez la Division {$d->service_assigne}).",
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if ($divisionQueues) {
            DB::table('service_notifications')->whereIn('service', $divisionQueues)->delete();
        }
        DB::table('users')->where('role_kind', 'division')->delete();

        Schema::dropIfExists('affectation');

        Schema::table('tabdepot', function (Blueprint $table) {
            $table->dropIndex(['decision_maire']);
        });
        Schema::table('tabdepot', function (Blueprint $table) {
            $table->dropColumn(['decision_maire', 'adresse', 'type_expediteur']);
        });

        Schema::table('service_notifications', function (Blueprint $table) {
            $table->dropColumn(['affectation_id', 'response', 'responded_at']);
        });
    }

    /**
     * Recrée la structure (vide). Les comptes Division supprimés et les
     * anciennes données ne sont pas restaurables : voir la sauvegarde de la
     * base faite avant cette migration (storage/app/backups).
     */
    public function down(): void
    {
        Schema::table('service_notifications', function (Blueprint $table) {
            $table->unsignedBigInteger('affectation_id')->nullable();
            $table->string('response')->nullable();
            $table->timestamp('responded_at')->nullable();
        });

        Schema::table('tabdepot', function (Blueprint $table) {
            $table->string('decision_maire')->nullable()->index();
            $table->string('adresse')->nullable();
            $table->string('type_expediteur')->nullable();
        });

        Schema::create('affectation', function (Blueprint $table) {
            $table->id();
            $table->string('sevice');
            $table->string('dateaff', 100);
            $table->string('iddmd', 11)->nullable();
            $table->timestamps();
        });
    }
};
