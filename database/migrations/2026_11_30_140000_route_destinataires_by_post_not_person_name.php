<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les Adjoints au Maire et Chefs de Service étaient identifiés (colonne
 * users.service, reprise dans tabdepot.service_assigne) par le NOM de la
 * personne : corriger ce nom, ou remplacer la personne, laissait ses
 * courriers orphelins. Ils sont désormais identifiés par leur POSTE :
 * « 1er Adjoint au Maire », « Chef de Service — Service Informatique »
 * (voir User::posteKey()). Les courriers et notifications suivent.
 */
return new class extends Migration
{
    private function rang(int $ordre): string
    {
        return ($ordre === 1 ? '1er' : $ordre . 'e') . ' Adjoint au Maire';
    }

    public function up(): void
    {
        DB::transaction(function () {
            foreach (DB::table('users')->whereIn('role_kind', ['maire_adjoint', 'chef_service'])->get() as $u) {
                $new = match ($u->role_kind) {
                    'maire_adjoint' => $u->ordre ? $this->rang((int) $u->ordre) : null,
                    'chef_service' => $u->division_of ? 'Chef de Service — ' . $u->division_of : null,
                };

                // Sans rang/service, impossible de nommer le poste : laissé tel
                // quel (le formulaire exigera ces champs à la prochaine modification).
                if (! $new || $new === $u->service) {
                    continue;
                }

                DB::table('tabdepot')->where('service_assigne', $u->service)->where('destination_type', $u->role_kind)
                    ->update(['service_assigne' => $new]);
                DB::table('service_notifications')->where('service', $u->service)->update(['service' => $new]);
                DB::table('users')->where('id', $u->id)->update(['service' => $new]);
            }
        });
    }

    /**
     * Retour à l'identification par nom de personne.
     */
    public function down(): void
    {
        DB::transaction(function () {
            foreach (DB::table('users')->whereIn('role_kind', ['maire_adjoint', 'chef_service'])->get() as $u) {
                if ($u->service === $u->name) {
                    continue;
                }

                DB::table('tabdepot')->where('service_assigne', $u->service)->where('destination_type', $u->role_kind)
                    ->update(['service_assigne' => $u->name]);
                DB::table('service_notifications')->where('service', $u->service)->update(['service' => $u->name]);
                DB::table('users')->where('id', $u->id)->update(['service' => $u->name]);
            }
        });
    }
};
