<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DemandeHistorique;
use App\Models\Tabdepot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_plain_user_cannot_access_fatou_pages(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->get('/circuit/fatou')->assertForbidden();
    }

    public function test_fatou_can_access_fatou_pages(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);

        $this->actingAs($fatou)->get('/circuit/fatou')->assertOk();
    }

    public function test_non_admin_cannot_access_admin_config_pages(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        // Le Cabinet gère ses propres comptes (Adjoints, Conseillers...) depuis
        // /utilisateurs, mais pas les pages de configuration réservées aux admins.
        $this->actingAs($fatou)->get('/orientation')->assertForbidden();
        $this->actingAs($fatou)->get('/utilisateurs/journal')->assertForbidden();
        $this->actingAs($fatou)->get('/utilisateurs/export')->assertForbidden();
        $this->actingAs($serviceUser)->get('/utilisateurs')->assertForbidden();
    }

    public function test_admin_can_access_every_role_gated_page(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get('/circuit/fatou')->assertOk();
        $this->actingAs($admin)->get('/utilisateurs')->assertOk();
    }

    public function test_admin_without_can_manage_users_keeps_other_admin_access(): void
    {
        $restrictedAdmin = User::factory()->create(['role' => UserRole::Admin, 'can_manage_users' => false, 'can_access_cabinet' => false]);

        $this->actingAs($restrictedAdmin)->get('/utilisateurs')->assertForbidden();
        // La liste des services est réservée à un administrateur complet.
        $this->actingAs($restrictedAdmin)->get('/orientation')->assertForbidden();
        $this->actingAs($restrictedAdmin)->get('/depot')->assertOk();

        // Avec l'accès Cabinet, il voit seulement "Destinataires" (pas tous les comptes).
        $cabinetAdmin = User::factory()->create(['role' => UserRole::Admin, 'can_manage_users' => false, 'can_access_cabinet' => true]);
        $this->actingAs($cabinetAdmin)->get('/utilisateurs')->assertOk()->assertViewHas('cabinetScoped', true);
    }

    public function test_cannot_remove_the_last_user_manager(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Jean Dupont', 'can_manage_users' => true]);

        $response = $this->actingAs($admin)->put("/utilisateurs/{$admin->id}", [
            'name' => 'Jean Dupont',
            'email' => $admin->email,
            'tel' => '22334455',
            'role' => 'admin',
            'can_manage_users' => '0',
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertTrue($admin->fresh()->can_manage_users);
    }

    public function test_can_remove_can_manage_users_when_another_admin_still_has_it(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'can_manage_users' => true]);
        $target = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Jean Dupont', 'can_manage_users' => true]);

        $this->actingAs($admin)->put("/utilisateurs/{$target->id}", [
            'name' => 'Jean Dupont',
            'email' => $target->email,
            'tel' => '22334455',
            'role' => 'admin',
            'can_manage_users' => '0',
        ])->assertRedirect(route('users.index'));

        $this->assertFalse($target->fresh()->can_manage_users);
    }

    public function test_restricted_admin_like_accueil_loses_cabinet_and_all_services_access(): void
    {
        $accueilLikeAdmin = User::factory()->create([
            'role' => UserRole::Admin,
            'can_access_cabinet' => false,
            'can_access_all_services' => false,
        ]);

        $this->actingAs($accueilLikeAdmin)->get('/circuit/fatou')->assertForbidden();
        $this->actingAs($accueilLikeAdmin)->get('/depot')->assertOk();
    }

    public function test_accueil_cannot_manage_services_nor_delete_permanently_but_a_full_admin_can(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::Admin, 'can_manage_users' => false, 'can_access_cabinet' => false, 'can_access_all_services' => false]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $service = \App\Models\Orientation::create(['name' => 'Service Foncier']);
        $courrier = Tabdepot::create(['daterecp' => '2026-11-30']);
        $courrier->delete();

        // Orientation : ni la page, ni création / modification / suppression.
        $this->actingAs($accueil)->get('/orientation')->assertForbidden();
        $this->actingAs($accueil)->post('/orientation', ['name' => 'Service Pirate'])->assertForbidden();
        $this->actingAs($accueil)->put("/orientation/{$service->id}", ['name' => 'Renommé'])->assertForbidden();
        $this->actingAs($accueil)->delete("/orientation/{$service->id}")->assertForbidden();
        $this->actingAs($accueil)->get('/')->assertDontSee(route('orientation.index'));

        // Corbeille : restaurer oui, supprimer définitivement non.
        $this->actingAs($accueil)->delete("/depot-corbeille/{$courrier->id}")->assertForbidden();
        $this->actingAs($accueil)->delete('/depot-corbeille')->assertForbidden();
        $this->assertNotNull(Tabdepot::withTrashed()->find($courrier->id));

        $this->actingAs($admin)->get('/orientation')->assertOk();
        $this->actingAs($admin)->delete("/depot-corbeille/{$courrier->id}");
        $this->assertNull(Tabdepot::withTrashed()->find($courrier->id));
    }

    public function test_an_accueil_account_can_be_deleted_but_not_a_full_admin(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $autreAdmin = User::factory()->create(['role' => UserRole::Admin]);
        $accueil = User::factory()->create(['role' => UserRole::Admin, 'can_manage_users' => false, 'can_access_cabinet' => false, 'can_access_all_services' => false]);

        $this->actingAs($admin)->delete("/utilisateurs/{$accueil->id}")->assertSessionHas('success');
        $this->assertNull($accueil->fresh());

        $this->actingAs($admin)->delete("/utilisateurs/{$autreAdmin->id}")->assertSessionHas('error');
        $this->assertNotNull($autreAdmin->fresh());
    }

    public function test_restricted_admin_sees_the_minimal_accueil_dashboard(): void
    {
        $accueilLikeAdmin = User::factory()->create([
            'role' => UserRole::Admin,
            'can_manage_users' => false,
            'can_access_cabinet' => false,
            'can_access_all_services' => false,
        ]);

        $response = $this->actingAs($accueilLikeAdmin)->get('/');

        $response->assertOk();
        $response->assertSee('Guichet');
    }

    public function test_admin_missing_only_can_manage_users_still_sees_the_full_dashboard(): void
    {
        // Manquer uniquement can_manage_users ne retire rien côté Cabinet de Maire
        // ou Services : ce n'est pas un profil "Accueil" et ne doit pas être
        // réduit au dashboard minimal.
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'can_manage_users' => false,
        ]);

        $response = $this->actingAs($admin)->get('/');

        $response->assertOk();
        $response->assertDontSee('Guichet');
        $response->assertSee('Nombre de Courriers');
    }

    public function test_unrestricted_admin_still_sees_the_full_dashboard(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get('/');

        $response->assertOk();
        $response->assertDontSee('Guichet');
        $response->assertSee('Nombre de Courriers');
    }

    public function test_dashboard_does_not_leak_raw_demande_list_to_cabinet(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        $cabinetResponse = $this->actingAs($cabinet)->get('/');
        $cabinetResponse->assertOk();
        $cabinetResponse->assertSee("En attente d'annotations");
        $cabinetResponse->assertDontSee('Derniers Courriers Déposés');
        $cabinetResponse->assertDontSee(route('depot.index'), false);
    }

    public function test_cabinet_mini_dashboard_shows_total_annotees(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        $depotA = Tabdepot::create(['nom' => 'A', 'tel' => '22222222', 'daterecp' => now()->format('Y-m-d')]);
        $depotB = Tabdepot::create(['nom' => 'B', 'tel' => '22222223', 'daterecp' => now()->format('Y-m-d')]);

        $this->actingAs($accueil)->post("/circuit/{$depotA->id}/envoyer-fatou");
        $this->actingAs($accueil)->post("/circuit/{$depotB->id}/envoyer-fatou");
        $this->actingAs($cabinet)->post("/circuit/{$depotA->id}/decider", ['remarque_maire' => 'Vu, à traiter.']);
        $this->actingAs($cabinet)->post("/circuit/{$depotB->id}/decider", ['remarque_maire' => 'Vu, à traiter.', 'destination_category' => 'service', 'service_destination' => 'Etat Civil']);

        $response = $this->actingAs($cabinet)->get('/');

        $response->assertOk();
        $response->assertSee('Annotées');
        $response->assertSee('2');
    }

    public function test_cabinet_does_not_see_suivi_des_demandes_link(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        $response = $this->actingAs($cabinet)->get('/');

        $response->assertOk();
        $response->assertDontSee('Suivi des Courriers');
    }

    public function test_cabinet_mini_dashboard_does_not_show_decision_totals(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        $response = $this->actingAs($cabinet)->get('/');

        $response->assertOk();
        $response->assertDontSee('Mes décisions');
    }

    public function test_cabinet_mini_dashboard_shows_the_workload_charts(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Informatique']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'service', 'destination_type' => 'maire_adjoint', 'service_assigne' => 'Zeroug']);

        $response = $this->actingAs($cabinet)->get('/');

        $response->assertOk();
        $response->assertSee('Courriers par Service');
        $response->assertSee('Courriers par Adjoint au Maire');
        $response->assertViewHas('serviceLabels', function ($labels) {
            return $labels->contains('Informatique') && ! $labels->contains('Adjoint au Maire');
        });
        // Sans rang renseigné : libellé générique, jamais le nom.
        $response->assertViewHas('maireAdjointLabels', function ($labels) {
            return $labels->toArray() === ['Adjoint au Maire'];
        });
    }

    public function test_service_dashboard_hides_the_type_and_acceptance_charts(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        $response = $this->actingAs($serviceUser)->get('/');

        $response->assertOk();
        $response->assertDontSee('Type de Demande');
        $response->assertDontSee('Acceptées / Refusées');
        $response->assertDontSee("Taux d'Acceptation", false);
        $response->assertSee('Évolution des Courriers');
    }

    public function test_admin_dashboard_no_longer_shows_type_or_acceptance_charts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get('/');

        $response->assertOk();
        $response->assertDontSee('Type de Demande');
        $response->assertDontSee('Acceptées / Refusées');
        $response->assertDontSee("Taux d'Acceptation", false);
        $response->assertSee('Évolution des Courriers');
    }

    public function test_admin_dashboard_workload_chart_groups_chefs_under_their_service_and_keeps_special_roles_separate(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $makeDepot = fn (array $overrides) => Tabdepot::create(array_merge([
            'daterecp' => now()->format('Y-m-d'),
        ], $overrides));

        // Trois demandes directement affectées au service Informatique.
        $makeDepot(['statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Informatique']);
        $makeDepot(['statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Informatique']);
        $makeDepot(['statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Informatique']);

        // Transmis hors circuit (autorité externe, "Autre") : la charge
        // d'aucun service, donc absent de ce graphique.
        $makeDepot(['statut_circuit' => 'cloture', 'destination_type' => 'externe', 'service_assigne' => 'Wali (Gouverneur)']);
        $makeDepot(['statut_circuit' => 'cloture', 'destination_type' => 'autre', 'service_assigne' => 'Secrétaire Général']);

        // Un Chef de Service d'Informatique : compté avec son service.
        User::factory()->create([
            'role' => UserRole::User,
            'role_kind' => 'chef_service',
            'division_of' => 'Informatique',
            'name' => 'Chef Informatique',
            'service' => 'Chef Informatique',
        ]);
        $makeDepot(['statut_circuit' => 'service', 'destination_type' => 'chef_service', 'service_assigne' => 'Chef Informatique']);

        // Deux Adjoints au Maire différents : ne doivent pas apparaître dans
        // le graphique global "Courriers par Service" — seulement dans leur
        // propre détail, par rang (sans nom de personne), ci-dessous.
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Zeroug', 'service' => 'Zeroug', 'ordre' => 1]);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Guiya', 'service' => 'Guiya', 'ordre' => 2]);
        $makeDepot(['statut_circuit' => 'service', 'destination_type' => 'maire_adjoint', 'service_assigne' => 'Zeroug']);
        $makeDepot(['statut_circuit' => 'service', 'destination_type' => 'maire_adjoint', 'service_assigne' => 'Zeroug']);
        $makeDepot(['statut_circuit' => 'service', 'destination_type' => 'maire_adjoint', 'service_assigne' => 'Guiya']);

        $makeDepot(['statut_circuit' => 'service', 'destination_type' => 'conseiller', 'service_assigne' => 'Vall']);

        $response = $this->actingAs($admin)->get('/');

        $response->assertOk();
        $response->assertViewHas('serviceLabels', function ($labels) {
            return $labels->toArray() === ['Informatique'];
        });
        $response->assertViewHas('serviceCounts', function ($counts) {
            return $counts->toArray() === [4];
        });

        // Détail individuel : un graphique séparé par Adjoint au Maire et par
        // Conseiller, pour voir la charge de chaque personne.
        $response->assertViewHas('maireAdjointLabels', function ($labels) {
            return $labels->toArray() === ['1er Adjoint au Maire', '2e Adjoint au Maire'];
        });
        $response->assertViewHas('maireAdjointCounts', function ($counts) {
            return $counts->toArray() === [2, 1];
        });
        $response->assertViewHas('conseillerLabels', function ($labels) {
            return $labels->toArray() === ['Vall'];
        });
        $response->assertViewHas('conseillerCounts', function ($counts) {
            return $counts->toArray() === [1];
        });
        $response->assertSee('Courriers par Adjoint au Maire');
        $response->assertSee('Courriers par Conseiller');

        // Vue d'ensemble par étape : "Chez un service" (3 Informatique + 1
        // Chef de Service = 4), Adjoint au Maire (3) et
        // Conseiller (1) comptés à part, pas mélangés dans un seul bloc ; les
        // 2 transmis hors circuit sont simplement clôturés.
        $response->assertViewHas('stageLabels', function ($labels) {
            return $labels->toArray() === ['Chez un service', "Chez l'Adjoint au Maire", 'Chez le Conseiller', 'Clôturée'];
        });
        $response->assertViewHas('stageCounts', function ($counts) {
            return $counts->toArray() === [4, 3, 1, 2];
        });
    }

    public function test_service_dashboard_recent_demandes_are_ordered_and_labeled_by_last_update(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $old = Tabdepot::create(['reference' => 'ANCIEN-1', 'daterecp' => '2026-01-01', 'service_assigne' => 'Etat Civil']);
        $recent = Tabdepot::create(['reference' => 'RECENT-1', 'daterecp' => '2026-01-01', 'service_assigne' => 'Etat Civil']);
        // Eloquent ecrase updated_at a chaque save() : on force la valeur directement
        // en base pour simuler un ordre de derniere mise a jour realiste.
        \Illuminate\Support\Facades\DB::table('tabdepot')->where('id', $old->id)->update(['updated_at' => now()->subDays(10)]);
        \Illuminate\Support\Facades\DB::table('tabdepot')->where('id', $recent->id)->update(['updated_at' => now()]);

        $response = $this->actingAs($serviceUser)->get('/');

        $response->assertOk();
        $response->assertSee('Dernière mise à jour');
        $response->assertSeeInOrder(['RECENT-1', 'ANCIEN-1']);
    }

    public function test_accueil_sees_a_navbar_bell_with_the_pending_count(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        Tabdepot::create(['nom' => 'A', 'tel' => '22222222', 'daterecp' => now()->format('Y-m-d')]);
        Tabdepot::create(['nom' => 'B', 'tel' => '22222223', 'daterecp' => now()->format('Y-m-d')]);
        Tabdepot::create(['nom' => 'C', 'tel' => '22222224', 'daterecp' => now()->format('Y-m-d')]);

        $response = $this->actingAs($accueil)->get('/');

        $response->assertOk();
        $response->assertSee('circuitBellDropdown', false);
        $response->assertSee('3 courrier(s) à transmettre au Cabinet');
    }

    public function test_cabinet_sees_a_navbar_bell_with_the_pending_count(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        Tabdepot::create(['nom' => 'A', 'tel' => '22222222', 'daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou']);
        Tabdepot::create(['nom' => 'B', 'tel' => '22222223', 'daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou']);

        $response = $this->actingAs($cabinet)->get('/');

        $response->assertOk();
        $response->assertSee('circuitBellDropdown', false);
        $response->assertSee("2 courrier(s) en attente d'annotations");
    }

    public function test_plain_service_user_does_not_see_the_circuit_bell(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        $response = $this->actingAs($serviceUser)->get('/');

        $response->assertOk();
        $response->assertDontSee('circuitBellDropdown', false);
    }

    public function test_accueil_mini_dashboard_shows_the_corbeille_count(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = Tabdepot::create(['nom' => 'A', 'tel' => '22222222', 'daterecp' => now()->format('Y-m-d')]);
        $depot->delete();

        $response = $this->actingAs($accueil)->get('/');

        $response->assertOk();
        $response->assertSee('En Corbeille');
        $response->assertSee(route('depot.trashed'), false);
    }

    public function test_accueil_mini_dashboard_no_longer_shows_type_or_acceptance_charts(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        Tabdepot::create(['reference' => 'A', 'daterecp' => now()->format('Y-m-d')]);
        Tabdepot::create(['reference' => 'B', 'daterecp' => now()->format('Y-m-d')]);

        $response = $this->actingAs($accueil)->get('/');

        $response->assertOk();
        $response->assertDontSee('Type de Demande');
        $response->assertSee('Évolution des Courriers');
        $response->assertDontSee('Acceptées / Refusées');
        $response->assertDontSee("Taux d'Acceptation", false);
    }

    public function test_accueil_dashboard_shows_only_what_concerns_the_accueil(): void
    {
        // La charge des services et les résolutions relèvent du pilotage
        // (Cabinet, admin), pas du guichet.
        $accueil = User::factory()->create(['role' => UserRole::User]);

        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Informatique']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'resolution_service' => 'traiter']);

        $response = $this->actingAs($accueil)->get('/');

        $response->assertOk();
        $response->assertDontSee('Courriers par Service');
        $response->assertDontSee('Clôtures par Résolution');
        $response->assertSee('Courriers par Étape du Circuit');
        $response->assertSee('Évolution des Courriers');
    }

    public function test_cabinet_dashboard_ignores_courriers_not_yet_sent_to_it(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        Tabdepot::create(['daterecp' => now()->format('Y-m-d')]); // encore à l'Accueil
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou']);

        $response = $this->actingAs($cabinet)->get('/');

        $response->assertOk();
        $response->assertViewHas('stageLabels', fn ($labels) => ! $labels->contains("À l'accueil") && $labels->contains('Chez le Cabinet de Maire'));
        // Le graphique ne compte que ce qui est parvenu au Cabinet.
        $response->assertViewHas('monthCounts', fn ($counts) => end($counts) === 1);
    }

    public function test_accueil_mini_dashboard_shows_origine_badge(): void
    {
        $accueilLikeAdmin = User::factory()->create([
            'role' => UserRole::Admin,
            'can_manage_users' => false,
            'can_access_cabinet' => false,
            'can_access_all_services' => false,
        ]);
        Tabdepot::create([
            'reference' => 'MI/2026/010',
            'daterecp' => now()->format('Y-m-d'),
            'origine' => 'interne',
            'origine_detail' => 'Etat Civil',
        ]);

        $response = $this->actingAs($accueilLikeAdmin)->get('/');

        $response->assertOk();
        $response->assertSee('Interne');
        $response->assertSee('Etat Civil');
        $response->assertSee('MI/2026/010');
    }

    public function test_accueil_mini_dashboard_shows_institution_name_objet_and_a_localized_date(): void
    {
        $accueilLikeAdmin = User::factory()->create([
            'role' => UserRole::Admin,
            'can_manage_users' => false,
            'can_access_cabinet' => false,
            'can_access_all_services' => false,
        ]);
        $demande = Tabdepot::create([
            'origine' => 'externe',
            'origine_detail' => "Ministère de l'Intérieur",
            'objet' => 'Demande de raccordement eau',
            'daterecp' => '2026-08-01',
        ]);
        $demande->timestamps = false;
        $demande->created_at = '2026-08-30 16:45:00';
        $demande->save();

        $response = $this->actingAs($accueilLikeAdmin)->get('/');

        // La colonne affiche désormais quand la demande a été enregistrée
        // (created_at, avec l'heure), pas seulement la date de réception.
        $response->assertOk();
        $response->assertSee("Ministère de l&#039;Intérieur", false);
        $response->assertSee('Demande de raccordement eau');
        $response->assertSee('30/08/2026 16:45');
        $response->assertDontSee('2026-08-30');
    }

    public function test_is_maire_adjoint_matches_the_role_kind(): void
    {
        $adjointUser = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'service' => 'Ould Mohamed Lagdhaf']);
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $accueil = User::factory()->create(['role' => UserRole::User]);

        $this->assertTrue($adjointUser->isMaireAdjoint());
        $this->assertFalse($serviceUser->isMaireAdjoint());
        $this->assertFalse($accueil->isMaireAdjoint());
    }

    public function test_sidebar_shows_mes_courriers_for_a_maire_adjoint_and_courriers_du_service_for_a_plain_service(): void
    {
        // "Adjoint au Maire" (ou tout autre rôle "à la carte") tout seul dans
        // la barre latérale ne dit rien sur ce que contient la page : "Mes
        // Courriers" est plus parlant, cohérent avec le reste du menu.
        $adjointUser = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'service' => 'Ould Mohamed Lagdhaf']);
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        $adjointResponse = $this->actingAs($adjointUser)->get('/');
        $adjointResponse->assertSee('Mes Courriers');
        $adjointResponse->assertDontSee('Courriers du Service');

        $serviceResponse = $this->actingAs($serviceUser)->get('/');
        $serviceResponse->assertSee('Courriers du Service');
        $serviceResponse->assertDontSee('Mes Courriers');
    }

    public static function otherSpecialKindsProvider(): array
    {
        return [
            'Chef de Service' => ['chef_service'],
            'Conseiller' => ['conseiller'],
        ];
    }

    #[DataProvider('otherSpecialKindsProvider')]
    public function test_sidebar_shows_mes_courriers_for_the_other_special_roles(string $kind): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'role_kind' => $kind, 'service' => 'Compte Test']);

        $response = $this->actingAs($user)->get('/');

        $response->assertSee('Mes Courriers');
        $response->assertDontSee('Courriers du Service');
    }
}
